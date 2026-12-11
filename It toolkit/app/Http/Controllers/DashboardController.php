<?php

namespace App\Http\Controllers;

use App\Models\ActivityReport;
use App\Models\DiagnosticReport;
use App\Models\PurchaseRequest;
use App\Models\Script;
use App\Support\ToolkitRegistry;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ToolkitRegistry $registry): View
    {
        $user = $request->user();
        $attentionItems = [];
        $pinnedScripts = collect();

        if ($user) {
            try {
                if ($user->hasPermission('procurement.approve')) {
                    $pendingPr = PurchaseRequest::query()
                        ->where('status', PurchaseRequest::STATUS_SUBMITTED)
                        ->count();

                    if ($pendingPr > 0) {
                        $attentionItems[] = [
                            'label' => "{$pendingPr} Purchase Request menunggu persetujuan Supervisor IT",
                            'meta' => 'Procurement Management',
                            'url' => route('procurement.approvals'),
                            'tone' => 'unconfigured',
                            'badge' => 'Perlu Tinjau',
                        ];
                    }
                }

                if ($user->hasPermission('procurement.create')) {
                    $myRevisionPr = PurchaseRequest::query()
                        ->where('requester_id', $user->id)
                        ->where('status', PurchaseRequest::STATUS_REVISION)
                        ->count();

                    if ($myRevisionPr > 0) {
                        $attentionItems[] = [
                            'label' => "{$myRevisionPr} Purchase Request Anda perlu direvisi",
                            'meta' => 'Procurement Management',
                            'url' => route('procurement.index', ['status' => PurchaseRequest::STATUS_REVISION]),
                            'tone' => 'unconfigured',
                            'badge' => 'Revisi',
                        ];
                    }
                }

                if ($user->hasPermission('scripts.view')) {
                    $issueDiagnostics = DiagnosticReport::query()
                        ->where('verdict', 'issue_found')
                        ->count();

                    if ($issueDiagnostics > 0) {
                        $attentionItems[] = [
                            'label' => "{$issueDiagnostics} Diagnostic Report berstatus Perlu Tindakan",
                            'meta' => 'IT Operations & Diagnostic Tools',
                            'url' => route('operations.reports.index', ['verdict' => 'issue_found']),
                            'tone' => 'unconfigured',
                            'badge' => 'Tindak Lanjut',
                        ];
                    }

                    $pinnedScripts = Script::query()
                        ->where('is_pinned', true)
                        ->orderBy('title')
                        ->limit(5)
                        ->get(['id', 'title', 'slug', 'filename', 'category']);
                }

                if ($user->hasPermission('docs.view')) {
                    $openActivities = ActivityReport::query()
                        ->whereIn('status', ['in_progress', 'pending'])
                        ->count();

                    if ($openActivities > 0) {
                        $attentionItems[] = [
                            'label' => "{$openActivities} Activity Report masih dalam proses atau tertunda",
                            'meta' => 'Documentation & Reporting',
                            'url' => route('documentation.activities.index', ['status' => 'in_progress']),
                            'tone' => 'neutral',
                            'badge' => 'Terbuka',
                        ];
                    }
                }
            } catch (Throwable) {
                $attentionItems = [];
                $pinnedScripts = collect();
            }
        }

        return view('dashboard.index', [
            'appName' => $registry->appName(),
            'userName' => $registry->userName(),
            'modules' => $registry->modules(),
            'attentionItems' => $attentionItems,
            'pinnedScripts' => $pinnedScripts,
        ]);
    }
}
