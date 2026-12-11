<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\DiagnosticReport;
use App\Models\Location;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Script;
use Database\Seeders\AccessControlSeeder;
use Database\Seeders\AdministrationSeeder;
use Database\Seeders\ScriptSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase3OperationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        AppSetting::clearCache();
    }

    public function test_diagnostic_report_crud_filter_and_no_audit_log_bloat(): void
    {
        $this->seed([AdministrationSeeder::class, AccessControlSeeder::class, ScriptSeeder::class]);
        $tech = $this->signInAsRole(Role::SUPPORT_SLUG, ['name' => 'Teknisi Lapangan']);

        $dept = Department::query()->where('name', 'Finance')->firstOrFail();
        $loc = Location::query()->where('name', 'Lantai 1')->firstOrFail();
        $script = Script::query()->where('slug', 'diagnostik-jaringan-dasar')->firstOrFail();

        // Create report
        $createResponse = $this->post(route('operations.reports.store'), [
            'hostname' => 'LT-FIN-014',
            'serial_number' => 'SN-998877',
            'device_user' => 'Siti Finance',
            'department_id' => $dept->id,
            'location_id' => $loc->id,
            'script_id' => $script->id,
            'symptom' => 'Tidak bisa akses internet kantor',
            'verdict' => 'issue_found',
            'summary' => 'DNS gagal merespons meskipun ping 8.8.8.8 berhasil.',
            'raw_output' => "Komputer : LT-FIN-014\n[HASIL] DNS gagal.",
        ]);

        $report = DiagnosticReport::query()->where('hostname', 'LT-FIN-014')->first();
        $this->assertNotNull($report);
        $this->assertStringStartsWith('DIAG-', $report->report_code);
        $this->assertSame($tech->id, $report->technician_id);
        $createResponse->assertRedirect(route('operations.reports.show', $report));

        // Show detail
        $show = $this->get(route('operations.reports.show', $report));
        $show->assertStatus(200);
        $show->assertSee($report->report_code);
        $show->assertSee('LT-FIN-014');
        $show->assertSee('SN-998877');
        $show->assertSee('Perlu Tindakan');

        // Filter index by verdict, department, and search
        $filtered = $this->get(route('operations.reports.index', [
            'verdict' => 'issue_found',
            'department' => $dept->id,
            'q' => 'SN-998877',
        ]));
        $filtered->assertStatus(200);
        $filtered->assertSee('LT-FIN-014');

        // Update report to resolved
        $this->put(route('operations.reports.update', $report), [
            'hostname' => 'LT-FIN-014',
            'serial_number' => 'SN-998877',
            'device_user' => 'Siti Finance',
            'department_id' => $dept->id,
            'location_id' => $loc->id,
            'script_id' => $script->id,
            'symptom' => 'Tidak bisa akses internet kantor',
            'verdict' => 'resolved',
            'summary' => 'Sudah selesai setelah flush DNS.',
            'raw_output' => 'OK',
        ])->assertRedirect(route('operations.reports.show', $report));

        $this->assertSame('resolved', $report->fresh()->verdict);

        // Delete report
        $this->delete(route('operations.reports.destroy', $report))
            ->assertRedirect(route('operations.reports.index'));
        $this->assertDatabaseMissing('tk_diagnostic_reports', ['id' => $report->id]);

        // Pastikan aktivitas operasional Diagnostic Report tidak memenuhi tabel audit_logs
        $this->assertSame(0, AuditLog::query()->count());
    }

    public function test_troubleshoot_page_renders_symptom_guides_linked_scripts_and_company_infra_standards(): void
    {
        $this->seed([AccessControlSeeder::class, ScriptSeeder::class]);
        $this->signInAsRole(Role::SUPPORT_SLUG);

        AppSetting::setValue('ad_domain', 'kantor.local');
        AppSetting::setValue('internal_dns', '192.168.10.2');
        AppSetting::setValue('network_gateway', '192.168.10.1 /24');

        $response = $this->get(route('operations.troubleshoot'));

        $response->assertStatus(200);
        $response->assertSee('Panduan Troubleshooting Cepat');
        $response->assertSee('kantor.local');
        $response->assertSee('192.168.10.2');
        $response->assertSee('diagnostik-jaringan-dasar.bat');
        $response->assertSee('restart-print-spooler.bat');
    }

    public function test_viewer_without_scripts_manage_can_read_operations_but_cannot_mutate(): void
    {
        $this->seed([AccessControlSeeder::class, ScriptSeeder::class]);

        $viewOnlyRole = Role::query()->create([
            'slug' => 'ops-viewer',
            'name' => 'Operations Viewer',
            'is_system' => false,
        ]);
        $scriptsViewId = Permission::query()->where('slug', 'scripts.view')->value('id');
        $viewOnlyRole->permissions()->sync([$scriptsViewId]);

        $this->signInAsRole('ops-viewer', ['name' => 'Viewer']);

        $opsIndex = $this->get(route('operations.index'));
        $opsIndex->assertStatus(200);
        $opsIndex->assertDontSee('Tambah Script');

        $reportsIndex = $this->get(route('operations.reports.index'));
        $reportsIndex->assertStatus(200);
        $reportsIndex->assertDontSee('Catat Laporan');

        $this->get(route('operations.troubleshoot'))->assertStatus(200);
        $this->get(route('operations.scripts.create'))->assertStatus(403);
        $this->get(route('operations.reports.create'))->assertStatus(403);
    }
}
