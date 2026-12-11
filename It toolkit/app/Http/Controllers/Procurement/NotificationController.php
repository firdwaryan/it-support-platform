<?php

namespace App\Http\Controllers\Procurement;

use App\Http\Controllers\Controller;
use App\Models\ProcurementNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $filter = $request->query('filter', 'all');

        $query = ProcurementNotification::query()
            ->with('purchaseRequest')
            ->where('user_id', $user?->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($filter === 'unread') {
            $query->unread();
        }

        $notifications = $query->limit(100)->get();
        $unreadCount = ProcurementNotification::query()
            ->where('user_id', $user?->id)
            ->unread()
            ->count();

        return view('procurement.notifications', [
            'notifications' => $notifications,
            'filter' => $filter,
            'unreadCount' => $unreadCount,
        ]);
    }

    public function open(Request $request, ProcurementNotification $notification): RedirectResponse
    {
        abort_unless((int) $notification->user_id === (int) $request->user()?->id, 403);

        if ($notification->isUnread()) {
            $notification->forceFill(['read_at' => now()])->save();
        }

        return redirect()->route('procurement.requests.show', $notification->purchase_request_id);
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        ProcurementNotification::query()
            ->where('user_id', $request->user()?->id)
            ->unread()
            ->update(['read_at' => now()]);

        return redirect()
            ->route('procurement.notifications.index')
            ->with('status', 'Semua notifikasi pengadaan ditandai telah dibaca.');
    }
}
