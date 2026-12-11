<?php

namespace Tests\Feature;

use App\Models\ActivityReport;
use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\DiagnosticReport;
use App\Models\Document;
use App\Models\Location;
use App\Models\Permission;
use App\Models\Role;
use Database\Seeders\AccessControlSeeder;
use Database\Seeders\AdministrationSeeder;
use Database\Seeders\DocumentationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase4DocumentationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        AppSetting::clearCache();
    }

    public function test_dashboard_activates_documentation_tile_while_keeping_utilities_and_procurement_placeholder(): void
    {
        $this->signInAsRole();

        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('href="'.route('documentation.index').'"', false);
        $response->assertSee('data-module-key="documentation"', false);
        $response->assertSee('IT Asset Management');
    }

    public function test_kb_and_sop_crud_uses_company_sop_prefix_and_keeps_audit_log_clean(): void
    {
        $this->seed(AccessControlSeeder::class);
        $this->signInAsRole(Role::SUPPORT_SLUG);

        AppSetting::setValue('prefix_sop', 'SOP-NSM-');

        // Create SOP
        $this->post(route('documentation.documents.store'), [
            'type' => Document::TYPE_SOP,
            'title' => 'SOP Backup Server Mingguan',
            'category' => 'security',
            'summary' => 'Prosedur backup rutin setiap Jumat malam.',
            'content' => "1. Verifikasi ruang NAS.\n2. Jalankan backup terjadwal.",
            'version' => '1.0',
            'status' => 'published',
        ])->assertRedirect();

        $sop = Document::query()->where('slug', 'sop-backup-server-mingguan')->first();
        $this->assertNotNull($sop);
        $this->assertStringStartsWith('SOP-NSM-', $sop->doc_code);

        // SOP list & KB list are cleanly separated
        $this->get(route('documentation.sop'))
            ->assertStatus(200)
            ->assertSee('SOP Backup Server Mingguan');

        $this->get(route('documentation.index'))
            ->assertStatus(200)
            ->assertDontSee('SOP Backup Server Mingguan');

        // Update SOP
        $this->put(route('documentation.documents.update', $sop), [
            'type' => Document::TYPE_SOP,
            'title' => 'SOP Backup Server Mingguan',
            'category' => 'security',
            'summary' => 'Diperbarui dengan verifikasi restore.',
            'content' => 'Isi diperbarui.',
            'version' => '1.1',
            'status' => 'published',
        ])->assertRedirect(route('documentation.documents.show', $sop));

        $this->assertSame('1.1', $sop->fresh()->version);

        // Delete SOP
        $this->delete(route('documentation.documents.destroy', $sop))
            ->assertRedirect(route('documentation.sop'));
        $this->assertDatabaseMissing('tk_documents', ['id' => $sop->id]);

        // Pastikan aktivitas operasional dokumen tidak membebani audit_logs
        $this->assertSame(0, AuditLog::query()->count());
    }

    public function test_activity_report_crud_and_monthly_report_aggregation(): void
    {
        $this->seed([AdministrationSeeder::class, AccessControlSeeder::class]);
        $tech = $this->signInAsRole(Role::SUPPORT_SLUG, ['name' => 'Teknisi Dokumentasi']);

        AppSetting::setValue('company_name', 'PT Nusantara Mandiri');
        AppSetting::setValue('prefix_report', 'ACT-NSM-');

        $dept = Department::query()->where('name', 'Finance')->firstOrFail();
        $loc = Location::query()->where('name', 'Lantai 1')->firstOrFail();

        // Create Activity Report
        $this->post(route('documentation.activities.store'), [
            'activity_date' => '2026-12-09',
            'title' => 'Perbaikan VPN Finance',
            'category' => 'network',
            'department_id' => $dept->id,
            'location_id' => $loc->id,
            'requester_name' => 'Budi Finance',
            'status' => 'completed',
            'duration_minutes' => 45,
            'description' => 'Reset koneksi VPN dan flush DNS klien.',
            'resolution' => 'VPN kembali tersambung stabil.',
        ])->assertRedirect();

        $activity = ActivityReport::query()->where('title', 'Perbaikan VPN Finance')->first();
        $this->assertNotNull($activity);
        $this->assertStringStartsWith('ACT-NSM-20261209-', $activity->activity_code);
        $this->assertSame($tech->id, $activity->technician_id);

        // Tambah 1 Diagnostic Report pada bulan yang sama untuk verifikasi ringkasan Monthly Report
        DiagnosticReport::query()->create([
            'report_code' => 'DIAG-20261209-001',
            'hostname' => 'PC-FIN-01',
            'department_id' => $dept->id,
            'technician_id' => $tech->id,
            'symptom' => 'Disk hampir penuh',
            'verdict' => 'issue_found',
            'summary' => 'Drive C sisa 7%.',
            'checked_at' => '2026-12-09 10:00:00',
        ]);

        // Monthly Report untuk 2026-12
        $monthly = $this->get(route('documentation.monthly-report', ['month' => '2026-12']));
        $monthly->assertStatus(200);
        $monthly->assertSee('PT Nusantara Mandiri');
        $monthly->assertSee('Perbaikan VPN Finance');
        $monthly->assertSee('100% tingkat selesai');
        $monthly->assertSee('1 perlu tindakan');

        // Export Excel (.xlsx) Monthly Report
        $xlsx = $this->get(route('documentation.monthly-report.export-xlsx', ['month' => '2026-12']));
        $xlsx->assertStatus(200);
        $xlsx->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        // Delete activity
        $this->delete(route('documentation.activities.destroy', $activity))
            ->assertRedirect(route('documentation.activities.index'));
        $this->assertDatabaseMissing('tk_activity_reports', ['id' => $activity->id]);
    }

    public function test_documentation_seeder_and_rbac_view_only_restriction(): void
    {
        $this->seed([AdministrationSeeder::class, AccessControlSeeder::class, DocumentationSeeder::class]);

        $this->assertSame(14, Document::query()->where('type', Document::TYPE_KB)->count());
        $this->assertSame(2, Document::query()->where('type', Document::TYPE_SOP)->count());
        $this->assertSame(3, ActivityReport::query()->count());

        // Custom role hanya docs.view (tanpa docs.manage)
        $viewerRole = Role::query()->create([
            'slug' => 'docs-viewer',
            'name' => 'Docs Viewer',
            'is_system' => false,
        ]);
        $docsViewId = Permission::query()->where('slug', 'docs.view')->value('id');
        $viewerRole->permissions()->sync([$docsViewId]);

        $this->signInAsRole('docs-viewer');

        $this->get(route('documentation.index'))->assertStatus(200)->assertDontSee('Tambah Artikel');
        $this->get(route('documentation.sop'))->assertStatus(200)->assertDontSee('Tambah SOP');
        $this->get(route('documentation.activities.index'))->assertStatus(200)->assertDontSee('Catat Aktivitas');
        $this->get(route('documentation.monthly-report'))->assertStatus(200);
        $this->get(route('documentation.documents.create'))->assertStatus(403);
        $this->get(route('documentation.activities.create'))->assertStatus(403);
    }
}
