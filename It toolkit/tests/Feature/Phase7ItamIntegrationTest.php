<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\Company;
use App\Models\Department;
use App\Models\DiagnosticReport;
use App\Models\ItamAsset;
use App\Models\ItamCategory;
use App\Models\ItamModel;
use App\Models\ItamStatusLabel;
use App\Models\Location;
use App\Models\PurchaseRequest;
use App\Models\Role;
use App\Models\Supplier;
use Database\Seeders\AccessControlSeeder;
use Database\Seeders\AdministrationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase7ItamIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        AppSetting::clearCache();
    }

    public function test_itam_inventory_auto_lookup_global_search_shared_company_and_suppliers(): void
    {
        $this->seed([AdministrationSeeder::class, AccessControlSeeder::class]);
        $this->signInAsRole(Role::ADMIN_SLUG);

        $itDept = Department::query()->where('name', 'like', '%(IT)%')->firstOrFail();
        $loc = Location::query()->where('name', 'Ruang Server')->firstOrFail();

        // Shared company name is read from `companies` table
        $this->get(route('settings'))
            ->assertStatus(200)
            ->assertSee('PT. Bali Maya Permai');

        // Seed shared ITAM asset & supplier
        $cat = ItamCategory::query()->forceCreate(['name' => 'Laptop', 'category_type' => 'asset']);
        $status = ItamStatusLabel::query()->forceCreate(['name' => 'Siap Digunakan', 'deployable' => true]);
        $model = ItamModel::query()->forceCreate(['name' => 'ThinkPad T14 Gen 4', 'category_id' => $cat->id]);

        $asset = ItamAsset::query()->forceCreate([
            'name' => 'NB-IT-001',
            'asset_tag' => 'BMP-AST-001',
            'model_id' => $model->id,
            'serial' => 'PF4X9988',
            'status_id' => $status->id,
            'department_id' => $itDept->id,
            'location_id' => $loc->id,
            '_snipeit_hostname_3' => 'NB-IT-001',
            '_snipeit_ip_address_2' => '10.10.20.45',
            '_snipeit_mac_address_1' => 'AA:BB:CC:11:22:33',
        ]);

        // ITAM index & detail
        $this->get(route('itam.index'))
            ->assertStatus(200)
            ->assertSee('BMP-AST-001')
            ->assertSee('ThinkPad T14 Gen 4');

        $this->get(route('itam.show', $asset))
            ->assertStatus(200)
            ->assertSee('PF4X9988')
            ->assertSee('10.10.20.45')
            ->assertSee('AA:BB:CC:11:22:33');

        // Diagnostic Report auto-detects matching ITAM asset by serial number
        $diag = DiagnosticReport::query()->create([
            'report_code' => 'DIAG-202612-777',
            'hostname' => 'NB-IT-001',
            'serial_number' => 'PF4X9988',
            'symptom' => 'Cek performa RAM',
            'verdict' => 'normal',
            'summary' => 'Kondisi normal.',
            'checked_at' => now(),
        ]);

        $this->get(route('operations.reports.show', $diag))
            ->assertStatus(200)
            ->assertSee('Aset ITAM Terdeteksi:')
            ->assertSee('BMP-AST-001');

        // Global Search finds ITAM asset
        $this->get(route('search.index', ['q' => 'PF4X9988']))
            ->assertStatus(200)
            ->assertSee('BMP-AST-001');

        // Shared Supplier in Procurement Purchasing
        $supplier = Supplier::query()->create([
            'name' => 'PT Solusi Teknologi Bali',
            'contact' => 'Bagus',
            'phone' => '0361-555123',
        ]);

        $pr = PurchaseRequest::query()->create([
            'pr_number' => 'PR-IT-202612-777',
            'title' => 'Pengadaan RAM Laptop',
            'category' => 'hardware',
            'priority' => 'normal',
            'status' => PurchaseRequest::STATUS_APPROVED,
            'requester_name' => 'Admin',
            'department_id' => $itDept->id,
            'location_id' => $loc->id,
            'justification' => 'Upgrade RAM.',
            'currency' => 'IDR',
            'estimated_total' => 800000,
        ]);

        $this->put(route('procurement.requests.purchasing', $pr), [
            'status' => PurchaseRequest::STATUS_ORDERED,
            'supplier_id' => $supplier->id,
            'po_number' => 'PO-2026-777',
        ])->assertRedirect(route('procurement.requests.show', $pr));

        $this->assertSame($supplier->id, $pr->fresh()->supplier_id);
        $this->assertSame('PT Solusi Teknologi Bali', $pr->fresh()->vendor_name);

        // Updating company_name in Toolkit settings syncs shared `companies` table
        $this->put(route('admin.settings.update'), [
            'app_name' => 'IT Support Toolkit',
            'company_name' => 'PT. Bali Maya Permai Tbk',
            'timezone' => 'Asia/Jakarta',
            'currency' => 'IDR',
            'date_format' => 'd/m/Y',
            'prefix_pr' => 'PR-IT-',
            'prefix_report' => 'ACT-',
            'prefix_sop' => 'SOP-IT-',
        ])->assertRedirect(route('admin.settings.edit'));

        $this->assertSame('PT. Bali Maya Permai Tbk', Company::query()->value('name'));
    }

    public function test_itam_is_hidden_for_non_it_roles_and_sso_redirects_with_signed_token(): void
    {
        $this->seed([AdministrationSeeder::class, AccessControlSeeder::class]);

        AppSetting::setValue('itam_url', 'http://127.0.0.1:8001');
        config()->set('toolkit.itam.sso_secret', 'test-sso-secret');

        // Purchasing / non-IT tanpa itam.view: ITAM hilang dari Dashboard dan 403 di /itam & /itam/sso
        $purchasingRole = Role::query()->firstOrCreate(
            ['slug' => 'purchasing'],
            ['name' => 'Purchasing', 'description' => 'Tim Purchasing', 'is_system' => false]
        );
        $purchasingUser = \App\Models\User::factory()->create(['username' => 'purchasing.test']);
        $purchasingUser->assignRole($purchasingRole);
        $this->actingAs($purchasingUser);

        $this->get('/')
            ->assertStatus(200)
            ->assertDontSee('IT Asset Management');
        $this->get(route('itam.index'))->assertForbidden();
        $this->get(route('itam.sso'))->assertForbidden();

        // IT Support / Admin dengan itam.view: ITAM tampil & /itam/sso mengarah ke Snipe-IT dengan token bertanda tangan
        $itUser = $this->signInAsRole(Role::SUPPORT_SLUG);
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('IT Asset Management')
            ->assertSee(route('itam.sso'));

        $response = $this->get(route('itam.sso', ['next' => '/admin/settings']));
        $response->assertRedirect();

        $location = (string) $response->headers->get('Location');
        $this->assertStringStartsWith('http://127.0.0.1:8001/toolkit-sso?token=', $location);

        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $token = (string) ($query['token'] ?? '');
        $this->assertStringContainsString('.', $token);

        [$encoded, $signature] = explode('.', $token, 2);
        $this->assertTrue(hash_equals(hash_hmac('sha256', $encoded, 'test-sso-secret'), $signature));

        $padded = str_pad(strtr($encoded, '-_', '+/'), strlen($encoded) % 4 === 0 ? strlen($encoded) : strlen($encoded) + 4 - (strlen($encoded) % 4), '=');
        $payload = json_decode((string) base64_decode($padded, true), true);
        $this->assertSame($itUser->id, $payload['uid'] ?? null);
        $this->assertSame('/admin/settings', $payload['next'] ?? null);
    }

    public function test_admin_can_manage_shared_suppliers_in_toolkit(): void
    {
        $this->seed([AdministrationSeeder::class, AccessControlSeeder::class]);
        $this->signInAsRole(Role::ADMIN_SLUG);

        $this->post(route('admin.suppliers.store'), [
            'name' => 'PT Vendor Terpadu',
            'contact' => 'Andi',
            'phone' => '08123456789',
            'email' => 'andi@vendor.test',
            'city' => 'Jakarta',
        ])->assertRedirect(route('admin.suppliers.index'));

        $supplier = Supplier::query()->where('name', 'PT Vendor Terpadu')->firstOrFail();

        $this->get(route('admin.suppliers.index'))
            ->assertStatus(200)
            ->assertSee('PT Vendor Terpadu')
            ->assertSee('Jakarta');

        $this->post(route('admin.suppliers.toggle', $supplier))
            ->assertRedirect(route('admin.suppliers.index'));
        $this->assertTrue($supplier->fresh()->trashed());

        $this->post(route('admin.suppliers.toggle', $supplier))
            ->assertRedirect(route('admin.suppliers.index'));
        $this->assertFalse($supplier->fresh()->trashed());

        $this->delete(route('admin.suppliers.destroy', $supplier))
            ->assertRedirect(route('admin.suppliers.index'));
        $this->assertNull(Supplier::withTrashed()->find($supplier->id));
    }

    public function test_remote_directory_searches_by_user_anydesk_remote_ip_and_extension(): void
    {
        $this->seed([AdministrationSeeder::class, AccessControlSeeder::class]);
        $this->signInAsRole(Role::SUPPORT_SLUG);

        $dewi = \App\Models\User::factory()->create([
            'username' => 'dewi.hrga',
            'name' => 'Dewi HRGA',
        ]);

        $cat = ItamCategory::query()->forceCreate(['name' => 'Mini PC', 'category_type' => 'asset']);
        $status = ItamStatusLabel::query()->forceCreate(['name' => 'Sedang Dipakai', 'deployable' => true]);
        $model = ItamModel::query()->forceCreate(['name' => 'Mini PC N3050', 'category_id' => $cat->id]);

        ItamAsset::query()->forceCreate([
            'name' => 'BMP-RESEPSIONIS',
            'asset_tag' => 'BMP-PC-010',
            'model_id' => $model->id,
            'status_id' => $status->id,
            'assigned_to' => $dewi->id,
            '_snipeit_mac_address_1' => 'AA:BB:CC:11:22:33',
            '_snipeit_ip_address_2' => '192.168.1.109',
            '_snipeit_hostname_3' => 'BMP-RESEPSIONIS',
            '_snipeit_anydesk_id_8' => '987654321',
            '_snipeit_ekstensi_ip_phone_9' => '104',
            '_snipeit_remote_ip_rustdesk_22' => '10.8.0.15',
        ]);

        $this->get(route('directory', ['q' => 'Dewi']))
            ->assertStatus(200)
            ->assertSee('BMP-RESEPSIONIS')
            ->assertSee('192.168.1.109')
            ->assertSee('AA:BB:CC:11:22:33')
            ->assertSee('987654321')
            ->assertSee('10.8.0.15')
            ->assertSee('104');

        $this->get(route('directory', ['q' => '987654321']))
            ->assertStatus(200)
            ->assertSee('Dewi HRGA');

        $this->get(route('directory', ['focus' => 'phone', 'q' => '104']))
            ->assertStatus(200)
            ->assertSee('Dewi HRGA');
    }

    public function test_master_data_csv_export_and_import_for_departments_locations_and_suppliers(): void
    {
        $this->seed([AdministrationSeeder::class, AccessControlSeeder::class]);
        $this->signInAsRole(Role::ADMIN_SLUG);

        $deptCsv = \Illuminate\Http\UploadedFile::fake()->createWithContent(
            'depts.csv',
            "Kode;Nama Departemen;Catatan\nQA;Quality Assurance;Tim QA\n"
        );
        $this->post(route('admin.departments.import-csv'), ['csv_file' => $deptCsv])
            ->assertRedirect(route('admin.departments.index'));
        $this->assertDatabaseHas('departments', ['name' => 'Quality Assurance']);
        $this->get(route('admin.departments.export-csv'))->assertStatus(200);

        $locCsv = \Illuminate\Http\UploadedFile::fake()->createWithContent(
            'locs.csv',
            "Kode;Nama Lokasi;Catatan\nGDG-2;Gudang Timur;Area logistik\n"
        );
        $this->post(route('admin.locations.import-csv'), ['csv_file' => $locCsv])
            ->assertRedirect(route('admin.locations.index'));
        $this->assertDatabaseHas('locations', ['name' => 'Gudang Timur']);
        $this->get(route('admin.locations.export-csv'))->assertStatus(200);

        $supCsv = \Illuminate\Http\UploadedFile::fake()->createWithContent(
            'suppliers.csv',
            "Nama Vendor;Kontak PIC;Telepon\nPT Nusantara Tech;Andi;0812345678\n"
        );
        $this->post(route('admin.suppliers.import-csv'), ['csv_file' => $supCsv])
            ->assertRedirect(route('admin.suppliers.index'));
        $this->assertDatabaseHas('suppliers', ['name' => 'PT Nusantara Tech', 'contact' => 'Andi']);
        $this->get(route('admin.suppliers.export-csv'))->assertStatus(200);
    }
}
