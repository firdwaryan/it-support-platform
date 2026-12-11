<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Location;
use Database\Seeders\AdministrationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase2AAdministrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        AppSetting::clearCache();
        $this->signInAsRole();
    }

    public function test_dashboard_activates_administration_tile_while_keeping_unbuilt_modules_placeholder(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('href="'.route('admin.index').'"', false);
        $response->assertSee('data-module-key="administration"', false);
        $response->assertSee('IT Asset Management');
    }

    public function test_admin_overview_and_settings_page_render_cleanly(): void
    {
        $this->seed(AdministrationSeeder::class);

        $overview = $this->get(route('admin.index'));
        $overview->assertStatus(200);
        $overview->assertSee('System Configuration &amp; Administration', false);
        $overview->assertSee('18 aktif dari 18 departemen terdaftar.');
        $overview->assertSee('11 aktif dari 11 lokasi terdaftar.');

        $settingsPage = $this->get(route('admin.settings.edit'));
        $settingsPage->assertStatus(200);
        $settingsPage->assertSee('Konfigurasi Perusahaan &amp; Sistem', false);
        $settingsPage->assertSee('Regional &amp; Standar Penomoran Dokumen', false);
        $settingsPage->assertSee('Standar Lingkungan IT Perusahaan', false);
        $settingsPage->assertSee('Tersedia (aplikasi terpisah)');
        $settingsPage->assertSee('Belum dikonfigurasi');
    }

    public function test_updating_app_settings_persists_profile_updates_itam_shortcut_and_writes_audit_log(): void
    {
        $response = $this->put(route('admin.settings.update'), [
            'app_name' => 'Toolkit Internal PT Maju',
            'company_name' => 'PT Maju Bersama',
            'company_code' => 'mjb',
            'company_address' => 'Jl. Sudirman No. 1, Jakarta',
            'it_department_name' => 'IT Infrastructure & Support',
            'support_email' => 'helpdesk@majubersama.test',
            'support_phone' => 'Ext. 201',
            'service_hours' => 'Sen-Jum, 08:00-17:00',
            'timezone' => 'Asia/Makassar',
            'currency' => 'USD',
            'date_format' => 'Y-m-d',
            'prefix_pr' => 'PR-MJB-',
            'prefix_report' => 'ACT-MJB-',
            'prefix_sop' => 'SOP-MJB-',
            'ad_domain' => 'majubersama.local',
            'internal_dns' => '10.10.0.2, 8.8.8.8',
            'network_gateway' => '10.10.0.1 /24',
            'proxy_or_ntp' => 'ntp.majubersama.local',
            'hostname_standard' => 'LT-{DEPT}-{NO}',
            'itam_url' => 'https://itam.majubersama.test',
            'ticketing_url' => 'https://tickets.majubersama.test',
            'monitoring_url' => 'https://monitor.majubersama.test',
        ]);

        $response->assertRedirect(route('admin.settings.edit'));

        // Pastikan kode perusahaan tersimpan uppercase & setting portable terbaca
        $this->assertSame('MJB', AppSetting::getValue('company_code'));
        $this->assertSame('Asia/Makassar', AppSetting::getValue('timezone'));
        $this->assertSame('USD', AppSetting::getValue('currency'));
        $this->assertSame('majubersama.local', AppSetting::getValue('ad_domain'));
        $this->assertSame('LT-{DEPT}-{NO}', AppSetting::getValue('hostname_standard'));

        // Pastikan nama aplikasi & shortcut ITAM langsung terbaca di Dashboard
        config()->set('toolkit.itam.sso_secret', '');
        $dashboard = $this->get('/');
        $dashboard->assertStatus(200);
        $dashboard->assertSee('Toolkit Internal PT Maju');
        $dashboard->assertSee('href="https://itam.majubersama.test"', false);

        // Pastikan Audit Log mencatat perubahan dengan diff
        $log = AuditLog::query()->where('entity_type', 'app_setting')->first();
        $this->assertNotNull($log);
        $this->assertSame('updated', $log->action);
        $this->assertArrayHasKey('Nama Perusahaan / Organisasi', $log->changes);
        $this->assertSame('PT Maju Bersama', $log->changes['Nama Perusahaan / Organisasi']['to']);
        $this->assertArrayHasKey('Domain / Active Directory', $log->changes);

        // Kosongkan kembali URL ITAM -> kembali ke status belum dikonfigurasi
        $this->put(route('admin.settings.update'), [
            'app_name' => 'Toolkit Internal PT Maju',
            'itam_url' => '',
        ]);

        config()->set('toolkit.itam.url', null);
        $settings = $this->get('/settings');
        $settings->assertStatus(200);
        $settings->assertSee('Belum dikonfigurasi');
        $settings->assertSee('PT Maju Bersama');
    }

    public function test_app_settings_validation_rejects_invalid_email_and_itam_url(): void
    {
        $response = $this->put(route('admin.settings.update'), [
            'app_name' => '',
            'support_email' => 'bukan-email',
            'itam_url' => 'javascript:alert(1)',
        ]);

        $response->assertSessionHasErrors(['app_name', 'support_email', 'itam_url']);
    }

    public function test_department_crud_toggle_filter_and_audit_logging(): void
    {
        // Create
        $create = $this->post(route('admin.departments.store'), [
            'name' => 'General Affairs Test',
            'description' => 'Fasilitas dan umum.',
            'is_active' => '1',
        ]);
        $create->assertRedirect(route('admin.departments.index'));

        $department = Department::query()->where('name', 'General Affairs Test')->first();
        $this->assertNotNull($department);
        $this->assertTrue($department->is_active);

        // Duplicate name rejected
        $dup = $this->post(route('admin.departments.store'), [
            'name' => 'General Affairs Test',
        ]);
        $dup->assertSessionHasErrors(['name']);

        // Update
        $this->put(route('admin.departments.update', $department), [
            'name' => 'General Affairs & Facility (GA)',
            'description' => 'Fasilitas kantor.',
            'is_active' => '1',
        ])->assertRedirect(route('admin.departments.index'));

        $department->refresh();
        $this->assertSame('GA', $department->code);

        // Toggle inactive
        $this->from(route('admin.departments.index'))
            ->post(route('admin.departments.toggle', $department))
            ->assertRedirect(route('admin.departments.index'));
        $this->assertFalse($department->fresh()->is_active);

        // Filter status inactive & search
        $filtered = $this->get(route('admin.departments.index', ['status' => 'inactive', 'q' => 'Facility']));
        $filtered->assertStatus(200);
        $filtered->assertSee('General Affairs &amp; Facility', false);

        // Delete
        $this->delete(route('admin.departments.destroy', $department))
            ->assertRedirect(route('admin.departments.index'));
        $this->assertDatabaseMissing('departments', ['id' => $department->id]);

        // 4 audit logs: created, updated, toggled, deleted
        $actions = AuditLog::query()
            ->where('entity_type', 'department')
            ->pluck('action')
            ->all();

        $this->assertSame(['created', 'updated', 'toggled', 'deleted'], $actions);
    }

    public function test_location_crud_toggle_and_audit_logging(): void
    {
        // Create
        $this->post(route('admin.locations.store'), [
            'name' => 'Cabang Surabaya',
            'address' => 'Jl. Basuki Rahmat No. 10',
            'city' => 'Surabaya',
            'notes' => 'Kantor area Jawa Timur.',
            'is_active' => '1',
        ])->assertRedirect(route('admin.locations.index'));

        $location = Location::query()->where('name', 'Cabang Surabaya')->first();
        $this->assertNotNull($location);

        // Update
        $this->put(route('admin.locations.update', $location), [
            'name' => 'Cabang Surabaya Utama',
            'address' => 'Jl. Basuki Rahmat No. 12',
            'city' => 'Surabaya',
            'notes' => 'Area Timur.',
            'is_active' => '1',
        ])->assertRedirect(route('admin.locations.index'));

        // Toggle
        $this->post(route('admin.locations.toggle', $location));
        $this->assertFalse($location->fresh()->is_active);

        // Delete
        $this->delete(route('admin.locations.destroy', $location))
            ->assertRedirect(route('admin.locations.index'));
        $this->assertDatabaseMissing('locations', ['id' => $location->id]);

        $this->assertSame(
            ['created', 'updated', 'toggled', 'deleted'],
            AuditLog::query()->where('entity_type', 'location')->pluck('action')->all()
        );
    }

    public function test_audit_log_index_filters_by_entity_action_and_search(): void
    {
        $this->post(route('admin.departments.store'), [
            'name' => 'Security Operations',
            'is_active' => '1',
        ]);

        $this->post(route('admin.locations.store'), [
            'name' => 'Cabang Bandung',
            'is_active' => '1',
        ]);

        $deptOnly = $this->get(route('admin.audit-logs.index', ['entity' => 'department', 'action' => 'created']));
        $deptOnly->assertStatus(200);
        $deptOnly->assertSee('Security Operations');
        $deptOnly->assertDontSee('Cabang Bandung');

        $searched = $this->get(route('admin.audit-logs.index', ['q' => 'Bandung']));
        $searched->assertStatus(200);
        $searched->assertSee('Cabang Bandung');
        $searched->assertDontSee('Security Operations');
    }

    public function test_administration_seeder_is_idempotent_and_does_not_invent_itam_url(): void
    {
        $this->seed(AdministrationSeeder::class);
        $deptCount = Department::query()->count();
        $locCount = Location::query()->count();

        $this->seed(AdministrationSeeder::class);

        $this->assertSame(18, $deptCount);
        $this->assertSame(11, $locCount);
        $this->assertSame($deptCount, Department::query()->count());
        $this->assertSame($locCount, Location::query()->count());
        $this->assertNull(AppSetting::getValue('itam_url'));
    }
}
