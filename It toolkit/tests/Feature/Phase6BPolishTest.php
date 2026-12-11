<?php

namespace Tests\Feature;

use App\Models\ActivityReport;
use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\DiagnosticReport;
use App\Models\Document;
use App\Models\ExternalTool;
use App\Models\Permission;
use App\Models\PurchaseRequest;
use App\Models\Role;
use App\Models\Script;
use Database\Seeders\AccessControlSeeder;
use Database\Seeders\AdministrationSeeder;
use Database\Seeders\DocumentationSeeder;
use Database\Seeders\ProcurementSeeder;
use Database\Seeders\ScriptSeeder;
use Database\Seeders\UtilityCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class Phase6BPolishTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        AppSetting::clearCache();
    }

    public function test_global_search_spans_permitted_modules_and_respects_rbac(): void
    {
        $this->seed([
            AdministrationSeeder::class,
            AccessControlSeeder::class,
            ScriptSeeder::class,
            DocumentationSeeder::class,
            UtilityCatalogSeeder::class,
            ProcurementSeeder::class,
        ]);

        // Admin sees results across modules (e.g., "NVMe" in Procurement, "DNS" in Scripts)
        $this->signInAsRole(Role::ADMIN_SLUG);

        $this->get(route('search.index', ['q' => 'NVMe']))
            ->assertStatus(200)
            ->assertSee('PR-IT-202612-001');

        $this->get(route('search.index', ['q' => 'CrystalDiskInfo']))
            ->assertStatus(200)
            ->assertSee('CrystalDiskInfo');

        // Restricted user with ONLY scripts.view must NOT see Procurement results
        $scriptOnlyRole = Role::query()->create([
            'slug' => 'scripts-only',
            'name' => 'Scripts Only',
            'is_system' => false,
        ]);
        $scriptViewId = Permission::query()->where('slug', 'scripts.view')->value('id');
        $scriptOnlyRole->permissions()->sync([$scriptViewId]);

        $this->signInAsRole('scripts-only');

        $this->get(route('search.index', ['q' => 'NVMe']))
            ->assertStatus(200)
            ->assertDontSee('PR-IT-202612-001');

        $this->get(route('search.index', ['q' => 'DNS']))
            ->assertStatus(200)
            ->assertSee('Diagnostik Koneksi Internet');
    }

    public function test_header_notification_bell_shows_unread_indicator_for_permitted_user(): void
    {
        $this->seed([AdministrationSeeder::class, AccessControlSeeder::class, ProcurementSeeder::class]);

        $admin = \App\Models\User::query()->where('username', 'admin')->firstOrFail();
        $this->actingAs($admin);

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('1 notifikasi pengadaan belum dibaca')
            ->assertSee(route('procurement.notifications.index'), false);
    }

    public function test_cross_module_prefill_shortcuts_work_from_diagnostic_and_activity(): void
    {
        $this->seed([AdministrationSeeder::class, AccessControlSeeder::class]);
        $this->signInAsRole(Role::SUPPORT_SLUG);

        $diagnostic = DiagnosticReport::query()->create([
            'report_code' => 'DIAG-202612-001',
            'hostname' => 'PC-FIN-09',
            'serial_number' => 'SN-998877',
            'device_user' => 'Sinta',
            'symptom' => 'SSD SMART Warning',
            'verdict' => 'issue_found',
            'summary' => 'Kesehatan SSD di bawah 10%, wajib ganti SSD baru.',
            'checked_at' => now(),
        ]);

        // Diagnostic show page exposes both shortcuts
        $this->get(route('operations.reports.show', $diagnostic))
            ->assertStatus(200)
            ->assertSee('Catat ke Activity Report')
            ->assertSee('Ajukan PR Penggantian');

        // Pre-filled Activity Report form
        $this->get(route('documentation.activities.create', ['from_diagnostic' => $diagnostic->id]))
            ->assertStatus(200)
            ->assertSee('PC-FIN-09')
            ->assertSee('DIAG-202612-001');

        // Pre-filled PR form
        $this->get(route('procurement.requests.create', ['from_diagnostic' => $diagnostic->id]))
            ->assertStatus(200)
            ->assertSee('PC-FIN-09')
            ->assertSee('SN-998877');

        // Activity -> KB shortcut
        $activity = ActivityReport::query()->create([
            'activity_code' => 'ACT-202612-001',
            'activity_date' => now()->toDateString(),
            'category' => 'troubleshooting',
            'status' => 'completed',
            'title' => 'Perbaikan Printer Spooler Macet Finance',
            'description' => 'Antrean print menumpuk di Windows 11.',
            'resolution' => 'Hentikan Spooler, hapus file PRINTERS, jalankan ulang layanan.',
        ]);

        $this->get(route('documentation.activities.show', $activity))
            ->assertStatus(200)
            ->assertSee('Jadikan Artikel KB');

        $this->get(route('documentation.documents.create', ['type' => 'kb', 'from_activity' => $activity->id]))
            ->assertStatus(200)
            ->assertSee('Perbaikan Printer Spooler Macet Finance')
            ->assertSee('ACT-202612-001');
    }

    public function test_csv_exports_return_utf8_bom_and_neutralize_excel_formulas(): void
    {
        $this->seed([AdministrationSeeder::class, AccessControlSeeder::class, ProcurementSeeder::class]);
        $this->signInAsRole(Role::ADMIN_SLUG);

        DiagnosticReport::query()->create([
            'report_code' => 'DIAG-202612-009',
            'hostname' => '=HYPERLINK("http://evil")',
            'symptom' => 'Uji CSV',
            'verdict' => 'normal',
            'summary' => 'Aman',
            'checked_at' => now(),
        ]);

        ActivityReport::query()->create([
            'activity_code' => 'ACT-202612-009',
            'activity_date' => now()->toDateString(),
            'category' => 'support',
            'status' => 'completed',
            'title' => 'Bantuan Email',
            'description' => 'Konfigurasi Outlook',
        ]);

        $diagCsv = $this->get(route('operations.reports.export-csv'));
        $diagCsv->assertStatus(200);
        $diagContent = $diagCsv->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $diagContent);
        $this->assertStringContainsString("'=HYPERLINK", $diagContent);

        $actCsv = $this->get(route('documentation.activities.export-csv'));
        $actCsv->assertStatus(200);
        $this->assertStringContainsString('ACT-202612-009', $actCsv->streamedContent());

        $prCsv = $this->get(route('procurement.export-csv'));
        $prCsv->assertStatus(200);
        $this->assertStringContainsString('PR-IT-202612-001', $prCsv->streamedContent());
    }

    public function test_portable_json_export_and_import_transfers_toolkit_assets_without_company_operational_data(): void
    {
        $this->seed([
            AdministrationSeeder::class,
            AccessControlSeeder::class,
            ScriptSeeder::class,
            DocumentationSeeder::class,
            UtilityCatalogSeeder::class,
            ProcurementSeeder::class,
        ]);

        $this->signInAsRole(Role::ADMIN_SLUG);
        AppSetting::setValue('prefix_pr', 'PR-PORT-');

        $this->get(route('admin.portability.index'))->assertStatus(200);

        $exportResponse = $this->get(route('admin.portability.export'));
        $exportResponse->assertStatus(200);
        $json = $exportResponse->streamedContent();
        $decoded = json_decode($json, true);

        $this->assertSame('it-support-toolkit-portable', $decoded['format']);
        $this->assertNotEmpty($decoded['data']['scripts']);
        $this->assertNotEmpty($decoded['data']['documents']);
        $this->assertNotEmpty($decoded['data']['external_tools']);
        $this->assertSame('PR-PORT-', $decoded['data']['settings']['prefix_pr']);

        // Operational data (PRs / users) must NOT be in portable bundle
        $this->assertArrayNotHasKey('purchase_requests', $decoded['data']);
        $this->assertArrayNotHasKey('users', $decoded['data']);

        // Simulate fresh company database for scripts/docs/tools
        Script::query()->delete();
        Document::query()->delete();
        ExternalTool::query()->delete();
        AppSetting::setValue('prefix_pr', 'PR-OLD-');
        AuditLog::query()->delete();

        $file = UploadedFile::fake()->createWithContent('portable.json', $json);

        $this->post(route('admin.portability.import'), [
            'bundle' => $file,
        ])->assertRedirect(route('admin.portability.index'));

        $this->assertSame(47, Script::query()->count());
        $this->assertGreaterThan(0, Document::query()->count());
        $this->assertSame(10, ExternalTool::query()->count());
        $this->assertSame('PR-PORT-', AppSetting::getValue('prefix_pr'));
        $this->assertSame(1, AuditLog::query()->count());
    }

    public function test_settings_renders_username_cleanly_and_dashboard_prevents_unauthorized_403_links(): void
    {
        $this->seed([AdministrationSeeder::class, AccessControlSeeder::class]);
        $this->signInAsRole(Role::SUPPORT_SLUG, ['username' => 'budi.support']);

        $this->get(route('settings'))
            ->assertStatus(200)
            ->assertSee('@budi.support')
            ->assertDontSee('$currentUser->username', false);

        // IT Support does not have admin.access, so Dashboard shows a polite restricted notice instead of a 403 link
        $this->get('/')
            ->assertStatus(200)
            ->assertDontSee('href="'.route('admin.index').'"', false)
            ->assertSee('Akses modul ini dibatasi oleh role akun Anda.');
    }

    public function test_master_data_and_settings_are_fully_intertwined_across_modules(): void
    {
        $this->seed([AdministrationSeeder::class, AccessControlSeeder::class, ProcurementSeeder::class]);
        $admin = \App\Models\User::query()->where('username', 'admin')->firstOrFail();
        $this->actingAs($admin);

        // 1. Timezone & date_format settings apply dynamically
        AppSetting::setValue('timezone', 'Asia/Makassar');
        AppSetting::setValue('date_format', 'Y-m-d');
        $this->assertSame('Asia/Makassar', config('app.timezone'));
        $this->assertSame('2026-12-09', AppSetting::formatDate(\Carbon\Carbon::parse('2026-12-09 02:00:00', 'UTC')));

        // 2. Deleting a referenced department or location is blocked to protect history
        $itDept = \App\Models\Department::query()->where('name', 'like', '%(IT)%')->firstOrFail();
        $hqLoc = \App\Models\Location::query()->where('name', 'Ruang Server')->firstOrFail();

        $this->delete(route('admin.departments.destroy', $itDept))->assertSessionHas('error');
        $this->assertDatabaseHas('departments', ['id' => $itDept->id]);

        $this->delete(route('admin.locations.destroy', $hqLoc))->assertSessionHas('error');
        $this->assertDatabaseHas('locations', ['id' => $hqLoc->id]);

        // 3. Updating user name immediately reflects on existing PR list & detail
        $admin->update(['name' => 'Andi Admin Utama']);
        $this->get(route('procurement.index'))
            ->assertStatus(200)
            ->assertSee('Andi Admin Utama');

        // 4. PR filter by department & search by department name + Monthly Report Procurement summary
        $finDept = \App\Models\Department::query()->where('name', 'Finance')->firstOrFail();
        $this->get(route('procurement.index', ['department' => $finDept->id]))
            ->assertStatus(200)
            ->assertSee('PR-IT-202612-003')
            ->assertDontSee('PR-IT-202612-001');

        $this->get(route('procurement.index', ['q' => 'Finance']))
            ->assertStatus(200)
            ->assertSee('PR-IT-202612-003');

        $this->get(route('documentation.monthly-report', ['month' => now()->format('Y-m')]))
            ->assertStatus(200)
            ->assertSee('Ringkasan Pengadaan IT');

        // 5. Deactivated department remains selectable when editing an existing draft PR
        $draftPr = PurchaseRequest::query()->create([
            'pr_number' => 'PR-IT-202612-099',
            'title' => 'Draft Uji Deaktivasi Dept',
            'category' => 'hardware',
            'priority' => 'normal',
            'status' => PurchaseRequest::STATUS_DRAFT,
            'requester_id' => $admin->id,
            'requester_name' => $admin->name,
            'department_id' => $finDept->id,
            'location_id' => $hqLoc->id,
            'justification' => 'Uji integritas edit.',
            'currency' => 'IDR',
            'estimated_total' => 100000,
        ]);

        $finDept->update(['is_active' => false]);

        $this->get(route('procurement.requests.edit', $draftPr))
            ->assertStatus(200)
            ->assertSee($finDept->name);
    }

    public function test_daily_workflow_shortcuts_connect_dashboard_scripts_kb_procurement_and_master_data(): void
    {
        $this->seed([
            AdministrationSeeder::class,
            AccessControlSeeder::class,
            ScriptSeeder::class,
            DocumentationSeeder::class,
            ProcurementSeeder::class,
        ]);

        $admin = \App\Models\User::query()->where('username', 'admin')->firstOrFail();
        $this->actingAs($admin);

        // 1. Pin a script -> appears on Dashboard alongside pending PR attention item
        $script = Script::query()->where('filename', 'diagnostik-jaringan-dasar.bat')->firstOrFail();
        $script->update(['is_pinned' => true]);

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Perlu Perhatian')
            ->assertSee('1 Purchase Request menunggu persetujuan Supervisor IT')
            ->assertSee('Script Favorit (Dipin)')
            ->assertSee('diagnostik-jaringan-dasar.bat');

        // 2. Script detail links directly to Diagnostic Report create pre-filled with script slug
        $this->get(route('operations.scripts.show', $script))
            ->assertStatus(200)
            ->assertSee('Catat Hasil')
            ->assertSee(route('operations.reports.create', ['script' => $script->slug]), false);

        // 3. KB article mentioning .bat filenames auto-links matching scripts for 1-click download
        $kbWifi = Document::query()->where('slug', 'penanganan-cepat-wifi-connected-tanpa-internet')->firstOrFail();
        $this->get(route('documentation.documents.show', $kbWifi))
            ->assertStatus(200)
            ->assertSee('Script Terkait yang Disebut di Dokumen Ini')
            ->assertSee('diagnostik-jaringan-dasar.bat')
            ->assertSee(route('operations.scripts.download', $script), false);

        // 4. Completed PR links directly to Serah Terima (BAST) & pre-filled Activity Report installation log
        $completedPr = PurchaseRequest::query()->where('status', PurchaseRequest::STATUS_COMPLETED)->firstOrFail();
        $this->get(route('procurement.requests.show', $completedPr))
            ->assertStatus(200)
            ->assertSee('Catat Serah Terima')
            ->assertSee('Catat Instalasi (Activity)');

        $this->get(route('documentation.activities.create', ['from_procurement' => $completedPr->id]))
            ->assertStatus(200)
            ->assertSee($completedPr->pr_number)
            ->assertSee('PT Mitra Solusi Komputasi');

        // 5. Master Departemen & Lokasi display linked record counts
        $this->get(route('admin.departments.index'))
            ->assertStatus(200)
            ->assertSee('Terhubung:');

        $this->get(route('admin.locations.index'))
            ->assertStatus(200)
            ->assertSee('Terhubung:');

        // 6. IT Utilities is intertwined two-way: Global Search, Reference -> .bat, Troubleshoot -> Utilities, and KB-002 is distinct
        $this->get(route('search.index', ['q' => 'subnet']))
            ->assertStatus(200)
            ->assertSee('Kalkulator IPv4 Subnet');

        $this->get(route('search.index', ['q' => 'ncpa.cpl']))
            ->assertStatus(200)
            ->assertSee('Referensi Cepat: Perintah Windows Run');

        $this->get(route('utilities.reference'))
            ->assertStatus(200)
            ->assertSee('uji-server-dan-port-tcp.bat')
            ->assertSee('Uji Port (.bat)');

        $this->get(route('operations.troubleshoot'))
            ->assertStatus(200)
            ->assertSee('Kalkulator Subnet')
            ->assertSee('Referensi Port');

        $this->assertDatabaseHas('tk_documents', ['slug' => 'penanganan-mapped-network-drive-terputus-smb']);
    }
}
