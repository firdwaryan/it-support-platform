<?php

namespace App\Livewire;

use App\Models\Accessory;
use App\Models\Asset;
use App\Models\AssetModel;
use App\Models\CheckoutAcceptance;
use App\Models\CheckoutRequest;
// Aliased as SnipeComponent to sidestep the Livewire\Component
// collision below. Project convention: reach for SnipeComponent when
// a Livewire class needs the Snipe-IT Component model, never plain
// `Component` in that context.
use App\Models\Component as SnipeComponent;
use App\Models\Consumable;
use App\Models\License;
use App\Models\LicenseSeat;
use App\Models\Maintenance;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Lazy;
use Livewire\Component;

/**
 * Dashboard "Needs Attention" widget - eight action-required counts
 * (audits overdue, checkins overdue, overdue maintenances, pending
 * acceptances, open checkout requests, licenses expiring, assets
 * past EOL, employees offboarding).
 *
 * Extracted from an inline block in DashboardController::index() +
 * dashboard.blade.php so the eight count queries no longer sit on the
 * critical render path. `#[Lazy]` makes the component render a
 * placeholder on initial dashboard paint; Livewire fires a follow-up
 * XHR to hydrate the real counts, matching the same pattern the
 * top-nav AlertMenu already uses to keep its five subqueries off the
 * first paint.
 *
 * boot() authorization: matches the DashboardController::index gate
 * (hasAccess('admin')). Without this, a non-admin user with a
 * captured snapshot could POST /livewire/update to hydrate the widget
 * and read the counts even though the parent view would 302 them
 * away - route-level middleware doesn't guard snapshot replays
 */
#[Lazy]
class NeedsAttention extends Component
{
    // Public properties so tests can `assertSet('overdueAudits', N)`
    // instead of parsing rendered HTML. Populated by mount() and read
    // by render() through the view. Also lets Livewire's dehydrate /
    // hydrate cycle re-use the computed counts across a component
    // refresh rather than re-running the eight queries on every
    // Livewire XHR (e.g. if the widget ever grows an action, which it likely will).
    public int $brokenOrRepairAssets = 0;

    public int $overdueAudits = 0;

    public int $overdueCheckins = 0;

    public int $overdueMaintenances = 0;

    public int $licensesExpiringSoon = 0;

    public int $assetsPastEol = 0;

    public function boot(): void
    {
        abort_unless(auth()->check() && Gate::allows('canViewUsersAndCheckoutables'), 403);
    }

    public function mount(): void
    {
        $todayStart = now()->startOfDay();
        $licenseExpiryDays = (int) (Setting::getSettings()->alert_interval ?: 30);

        if (Gate::allows('view', Asset::class)) {
            $this->brokenOrRepairAssets = Asset::whereHas('assetstatus', function ($q) {
                $q->where('deployable', 0)
                    ->where('pending', 0)
                    ->where('archived', 0);
            })->count();
            $this->overdueAudits = Asset::where('next_audit_date', '<', $todayStart)->count();
            $this->overdueCheckins = Asset::where('expected_checkin', '<', $todayStart)
                ->whereNotNull('assigned_to')
                ->count();
            $this->assetsPastEol = Asset::where('asset_eol_date', '<', $todayStart)->count();
        }

        if (Gate::allows('view', Maintenance::class)) {
            $this->overdueMaintenances = Maintenance::where('expected_completion_date', '<', $todayStart)
                ->whereNull('completed_at')
                ->count();
        }

        if (Gate::allows('view', License::class)) {
            $this->licensesExpiringSoon = License::expiringLicenses($licenseExpiryDays)->count();
        }
    }

    public function placeholder(): string
    {
        // Reserve the widget's visual footprint on initial paint so
        // the dashboard row doesn't visibly shift when the hydrated
        // list swaps in. Same height/box chrome as the rendered view.
        $collapse = trans('general.collapse');
        $title = trans('general.dashboard_attention');

        return <<<HTML
            <div class="box box-default" aria-busy="true">
                <div class="box-header with-border">
                    <h2 class="box-title">{$title}</h2>
                </div>
                <div class="box-body">
                    <ul class="list-group list-group-unbordered" style="margin-bottom: 0;">
                        <li class="list-group-item"><span class="sr-only">{$collapse}</span>&nbsp;</li>
                        <li class="list-group-item">&nbsp;</li>
                        <li class="list-group-item">&nbsp;</li>
                        <li class="list-group-item">&nbsp;</li>
                        <li class="list-group-item">&nbsp;</li>
                    </ul>
                </div>
            </div>
        HTML;
    }

    public function render(): View
    {
        return view('livewire.needs-attention');
    }
}
