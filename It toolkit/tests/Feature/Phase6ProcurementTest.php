<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Location;
use App\Models\Permission;
use App\Models\ProcurementActivity;
use App\Models\ProcurementHandover;
use App\Models\ProcurementNotification;
use App\Models\PurchaseRequest;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Database\Seeders\AdministrationSeeder;
use Database\Seeders\ProcurementSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase6ProcurementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        AppSetting::clearCache();
    }

    public function test_dashboard_activates_procurement_tile_and_keeps_itam_separated(): void
    {
        $this->signInAsRole();

        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('href="'.route('procurement.index').'"', false);
        $response->assertSee('data-module-key="procurement"', false);
        $response->assertSee('IT Asset Management');
    }

    public function test_full_procurement_workflow_with_revision_approval_purchasing_notifications_and_no_audit_bloat(): void
    {
        $this->seed([AdministrationSeeder::class, AccessControlSeeder::class]);

        AppSetting::setValue('prefix_pr', 'PR-NSM-');
        AppSetting::setValue('currency', 'IDR');

        $itDept = Department::query()->where('name', 'like', '%(IT)%')->first();
        $hqLoc = Location::query()->where('name', 'Ruang Server')->first();

        $supportRole = Role::query()->where('slug', Role::SUPPORT_SLUG)->firstOrFail();
        $supervisorRole = Role::query()->where('slug', Role::SUPERVISOR_SLUG)->firstOrFail();

        $supportUser = User::query()->create([
            'name' => 'Raka Support',
            'username' => 'raka',
            'password' => 'password',
            'role_id' => $supportRole->id,
            'department_id' => $itDept?->id,
            'location_id' => $hqLoc?->id,
            'is_active' => true,
        ]);

        $supervisorUser = User::query()->create([
            'name' => 'Dewi Supervisor',
            'username' => 'dewi',
            'password' => 'password',
            'role_id' => $supervisorRole->id,
            'department_id' => $itDept?->id,
            'location_id' => $hqLoc?->id,
            'is_active' => true,
        ]);

        // 1. IT Support creates draft PR and submits
        $this->actingAs($supportUser);

        $this->post(route('procurement.requests.store'), [
            'title' => 'Pengadaan 2 Unit Monitor 24 Inch',
            'category' => 'peripheral',
            'priority' => 'high',
            'department_id' => $itDept?->id,
            'location_id' => $hqLoc?->id,
            'needed_by' => now()->addWeek()->format('Y-m-d'),
            'justification' => 'Mengganti monitor berkedip di meja layanan helpdesk.',
            'submit_action' => 'submit',
            'items' => [
                [
                    'item_name' => 'Monitor IPS 24 Inch Full HD',
                    'specification' => 'HDMI + DisplayPort, garansi 3 tahun',
                    'quantity' => 2,
                    'unit' => 'unit',
                    'estimated_unit_price' => 2100000,
                ],
                [
                    'item_name' => 'Kabel HDMI 2 Meter',
                    'specification' => 'HDMI 2.0 braided',
                    'quantity' => 2,
                    'unit' => 'pcs',
                    'estimated_unit_price' => 75000,
                ],
            ],
        ])->assertRedirect();

        $pr = PurchaseRequest::query()->firstOrFail();
        $this->assertStringStartsWith('PR-NSM-', $pr->pr_number);
        $this->assertSame(PurchaseRequest::STATUS_SUBMITTED, $pr->status);
        $this->assertEquals(4350000.00, (float) $pr->estimated_total);
        $this->assertSame(2, $pr->items()->count());

        // Supervisor receives unread approval notification
        $supNotif = ProcurementNotification::query()
            ->where('user_id', $supervisorUser->id)
            ->where('purchase_request_id', $pr->id)
            ->where('type', 'approval_needed')
            ->first();
        $this->assertNotNull($supNotif);

        // 2. Supervisor requests revision (must require notes)
        $this->actingAs($supervisorUser);

        $this->get(route('procurement.approvals'))
            ->assertStatus(200)
            ->assertSee($pr->pr_number);

        $this->post(route('procurement.requests.decide', $pr), [
            'decision' => 'revision',
            'approval_notes' => '',
        ])->assertSessionHasErrors('approval_notes');

        $this->post(route('procurement.requests.decide', $pr), [
            'decision' => 'revision',
            'approval_notes' => 'Tambahkan keterangan kebutuhan garansi onsite.',
        ])->assertRedirect(route('procurement.requests.show', $pr));

        $this->assertSame(PurchaseRequest::STATUS_REVISION, $pr->fresh()->status);

        // 3. Support receives notification, edits PR, and resubmits
        $this->actingAs($supportUser);

        $this->get(route('procurement.notifications.index', ['filter' => 'unread']))
            ->assertStatus(200)
            ->assertSee('PR Perlu Revisi');

        $this->put(route('procurement.requests.update', $pr), [
            'title' => 'Pengadaan 2 Unit Monitor 24 Inch (Revisi)',
            'category' => 'peripheral',
            'priority' => 'high',
            'department_id' => $itDept?->id,
            'location_id' => $hqLoc?->id,
            'needed_by' => now()->addWeek()->format('Y-m-d'),
            'justification' => 'Mengganti monitor berkedip, wajib garansi resmi onsite 3 tahun.',
            'submit_action' => 'submit',
            'items' => [
                [
                    'item_name' => 'Monitor IPS 24 Inch Full HD',
                    'specification' => 'HDMI + DP, garansi onsite 3 tahun',
                    'quantity' => 2,
                    'unit' => 'unit',
                    'estimated_unit_price' => 2100000,
                ],
            ],
        ])->assertRedirect(route('procurement.requests.show', $pr));

        $this->assertSame(PurchaseRequest::STATUS_SUBMITTED, $pr->fresh()->status);
        $this->assertEquals(4200000.00, (float) $pr->fresh()->estimated_total);

        // 4. Supervisor approves PR and processes Purchasing (PO -> Completed)
        $this->actingAs($supervisorUser);

        $this->post(route('procurement.requests.decide', $pr), [
            'decision' => 'approve',
            'approval_notes' => 'Disetujui.',
        ])->assertRedirect(route('procurement.requests.show', $pr));

        $this->assertSame(PurchaseRequest::STATUS_APPROVED, $pr->fresh()->status);

        $this->put(route('procurement.requests.purchasing', $pr), [
            'status' => PurchaseRequest::STATUS_ORDERED,
            'vendor_name' => 'PT Layar Prima',
            'vendor_contact' => '021-555999',
            'po_number' => 'PO-2026-9901',
            'actual_total' => 4100000,
            'ordered_at' => now()->format('Y-m-d'),
            'expected_delivery_date' => now()->addDays(3)->format('Y-m-d'),
            'purchasing_notes' => 'PO diterbitkan ke vendor.',
        ])->assertRedirect(route('procurement.requests.show', $pr));

        $this->assertSame(PurchaseRequest::STATUS_ORDERED, $pr->fresh()->status);
        $this->assertSame('PO-2026-9901', $pr->fresh()->po_number);

        $this->put(route('procurement.requests.purchasing', $pr), [
            'status' => PurchaseRequest::STATUS_COMPLETED,
            'vendor_name' => 'PT Layar Prima',
            'po_number' => 'PO-2026-9901',
            'actual_total' => 4100000,
            'received_at' => now()->format('Y-m-d'),
            'purchasing_notes' => 'Barang diterima dan diserahkan ke meja helpdesk.',
        ])->assertRedirect(route('procurement.requests.show', $pr));

        $this->assertSame(PurchaseRequest::STATUS_COMPLETED, $pr->fresh()->status);

        // 5. Activity log & reports work cleanly, and system audit_logs remains untouched
        $this->assertGreaterThanOrEqual(6, ProcurementActivity::query()->where('purchase_request_id', $pr->id)->count());
        $this->assertSame(0, AuditLog::query()->count());

        $this->get(route('procurement.reports', ['year' => now()->format('Y'), 'month' => 'all']))
            ->assertStatus(200)
            ->assertSee($pr->pr_number)
            ->assertSee('PT Layar Prima');

        $this->get(route('procurement.activities', ['q' => $pr->pr_number]))
            ->assertStatus(200)
            ->assertSee('PO-2026-9901');
    }

    public function test_rbac_separation_of_duties_and_notifications_read_actions(): void
    {
        $this->seed([AdministrationSeeder::class, AccessControlSeeder::class, ProcurementSeeder::class]);

        // Idempotency check on ProcurementSeeder
        $this->seed(ProcurementSeeder::class);
        $this->assertSame(3, PurchaseRequest::query()->count());

        $submittedPr = PurchaseRequest::query()->where('status', PurchaseRequest::STATUS_SUBMITTED)->firstOrFail();

        // IT Support can view & create PR, but CANNOT open approvals, decide, or process purchasing
        $this->signInAsRole(Role::SUPPORT_SLUG);
        $this->get(route('procurement.index'))->assertStatus(200)->assertSee('Buat PR');
        $this->get(route('procurement.approvals'))->assertStatus(403);
        $this->post(route('procurement.requests.decide', $submittedPr), ['decision' => 'approve'])->assertStatus(403);
        $this->put(route('procurement.requests.purchasing', $submittedPr), [
            'status' => PurchaseRequest::STATUS_ORDERED,
            'vendor_name' => 'Vendor X',
        ])->assertStatus(403);

        // View-only role cannot create PR
        $viewerRole = Role::query()->create([
            'slug' => 'proc-viewer',
            'name' => 'Procurement Viewer',
            'is_system' => false,
        ]);
        $viewId = Permission::query()->where('slug', 'procurement.view')->value('id');
        $viewerRole->permissions()->sync([$viewId]);

        $this->signInAsRole('proc-viewer');
        $this->get(route('procurement.index'))->assertStatus(200)->assertDontSee('Buat PR');
        $this->get(route('procurement.requests.create'))->assertStatus(403);

        // Admin opens notification -> marked as read & redirects to PR detail
        $admin = User::query()->where('username', 'admin')->firstOrFail();
        $this->actingAs($admin);

        $notif = ProcurementNotification::query()->where('user_id', $admin->id)->unread()->firstOrFail();
        $this->post(route('procurement.notifications.open', $notif))
            ->assertRedirect(route('procurement.requests.show', $notif->purchase_request_id));

        $this->assertNotNull($notif->fresh()->read_at);

        $this->post(route('procurement.notifications.read-all'))
            ->assertRedirect(route('procurement.notifications.index'));
        $this->assertSame(0, ProcurementNotification::query()->where('user_id', $admin->id)->unread()->count());
    }

    public function test_staged_handovers_bast_crud_csv_search_rbac_and_master_data_protection(): void
    {
        $this->seed([AdministrationSeeder::class, AccessControlSeeder::class, ProcurementSeeder::class]);

        $admin = User::query()->where('username', 'admin')->firstOrFail();
        $this->actingAs($admin);

        // Seeded BAST is present
        $this->assertDatabaseHas('tk_procurement_handovers', ['handover_code' => 'BAST-202612-001']);

        $orderedPr = PurchaseRequest::query()->where('pr_number', 'PR-IT-202612-002')->firstOrFail();
        $submittedPr = PurchaseRequest::query()->where('pr_number', 'PR-IT-202612-003')->firstOrFail();
        $finDept = Department::query()->where('name', 'Finance')->firstOrFail();
        $slsDept = Department::query()->where('name', 'Sales')->firstOrFail();
        $hqLoc = Location::query()->where('name', 'Lantai 1')->firstOrFail();

        // Cannot create handover for submitted (unapproved) PR
        $this->post(route('procurement.handovers.store'), [
            'purchase_request_id' => $submittedPr->id,
            'handover_date' => '2026-12-10',
            'recipient_name' => 'Budi',
            'items_summary' => '1 unit laptop',
        ])->assertSessionHasErrors('purchase_request_id');

        // Staged handover #1 (partial to Finance)
        $this->post(route('procurement.handovers.store'), [
            'purchase_request_id' => $orderedPr->id,
            'handover_date' => '2026-12-10',
            'recipient_name' => 'Sinta Finance',
            'recipient_title' => 'Finance Lead',
            'department_id' => $finDept->id,
            'location_id' => $hqLoc->id,
            'items_summary' => '- Patch Cord Cat6a 2m (6 pcs)',
            'condition_notes' => 'Tahap 1 diterima baik.',
        ])->assertRedirect();

        // Staged handover #2 (partial to Sales on different date)
        $this->post(route('procurement.handovers.store'), [
            'purchase_request_id' => $orderedPr->id,
            'handover_date' => '2026-12-12',
            'recipient_name' => 'Dimas Sales',
            'recipient_title' => 'Sales Coordinator',
            'department_id' => $slsDept->id,
            'location_id' => $hqLoc->id,
            'items_summary' => '- Switch Managed 24-Port (1 unit)\n- Patch Cord Cat6a 2m (6 pcs)',
            'condition_notes' => 'Tahap 2 lengkap.',
        ])->assertRedirect();

        $this->assertSame(2, $orderedPr->handovers()->count());

        $handoverSales = ProcurementHandover::query()->where('recipient_name', 'Dimas Sales')->firstOrFail();

        // Printable BAST detail & PR show timeline reflect handover
        $this->get(route('procurement.handovers.show', $handoverSales))
            ->assertStatus(200)
            ->assertSee('Berita Acara Serah Terima Barang (BAST)')
            ->assertSee('Dimas Sales')
            ->assertSee('Yang Menyerahkan,')
            ->assertSee('Yang Menerima,');

        $this->get(route('procurement.requests.show', $orderedPr))
            ->assertStatus(200)
            ->assertSee('Riwayat Serah Terima / BAST (2)')
            ->assertSee('Sinta Finance')
            ->assertSee('Dimas Sales');

        // Filter by department, CSV export, and Global Search
        $this->get(route('procurement.handovers.index', ['department' => $slsDept->id]))
            ->assertStatus(200)
            ->assertSee('Dimas Sales')
            ->assertDontSee('Sinta Finance');

        $csv = $this->get(route('procurement.handovers.export-csv'));
        $csv->assertStatus(200);
        $this->assertStringContainsString('Dimas Sales', $csv->streamedContent());

        $this->get(route('search.index', ['q' => $handoverSales->handover_code]))
            ->assertStatus(200)
            ->assertSee('Dimas Sales');

        // Master Data protection blocks deleting Sales department because it is linked to handover
        $this->delete(route('admin.departments.destroy', $slsDept))->assertSessionHas('error');
        $this->assertDatabaseHas('departments', ['id' => $slsDept->id]);

        // RBAC: IT Support (no procurement.process) can view/print handovers, but cannot create/edit/delete
        $this->signInAsRole(Role::SUPPORT_SLUG);
        $this->get(route('procurement.handovers.index'))->assertStatus(200)->assertDontSee('Catat Serah Terima');
        $this->get(route('procurement.handovers.show', $handoverSales))->assertStatus(200);
        $this->get(route('procurement.handovers.create'))->assertStatus(403);
        $this->delete(route('procurement.handovers.destroy', $handoverSales))->assertStatus(403);
    }

    public function test_procurement_report_export_xlsx_returns_excel_workbook(): void
    {
        $this->seed([AdministrationSeeder::class, AccessControlSeeder::class, ProcurementSeeder::class]);

        $admin = User::query()->where('username', 'admin')->firstOrFail();
        $this->actingAs($admin);

        $response = $this->get(route('procurement.reports.export-xlsx', [
            'year' => 2026,
            'month' => 'all',
        ]));

        $response->assertStatus(200);
        $response->assertHeader(
            'content-type',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        );
        $binary = $response->streamedContent();
        $this->assertStringStartsWith('PK', $binary);
    }
}
