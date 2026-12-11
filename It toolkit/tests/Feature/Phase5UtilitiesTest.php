<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\ExternalTool;
use App\Models\Permission;
use App\Models\Role;
use Database\Seeders\AccessControlSeeder;
use Database\Seeders\AdministrationSeeder;
use Database\Seeders\UtilityCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase5UtilitiesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        AppSetting::clearCache();
    }

    public function test_dashboard_activates_utilities_tile_while_keeping_procurement_placeholder(): void
    {
        $this->signInAsRole();

        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('href="'.route('utilities.index').'"', false);
        $response->assertSee('data-module-key="utilities"', false);
        $response->assertSee('IT Asset Management');
    }

    public function test_calculators_and_reference_pages_render_with_company_defaults(): void
    {
        $this->seed([AdministrationSeeder::class, AccessControlSeeder::class]);
        $this->signInAsRole(Role::SUPPORT_SLUG);

        AppSetting::setValue('network_gateway', '10.20.30.1 /24');
        AppSetting::setValue('hostname_standard', 'PC-{DEPT}-{NO}');

        $calc = $this->get(route('utilities.index'));
        $calc->assertStatus(200);
        $calc->assertSee('Kalkulator IPv4 Subnet');
        $calc->assertSee('Kalkulator Kapasitas RAID');
        $calc->assertSee('Generator Hostname Perangkat');
        $calc->assertSee('Generator Password Sementara');
        $calc->assertSee('10.20.30.1');
        $calc->assertSee('PC-{DEPT}-{NO}');

        $ref = $this->get(route('utilities.reference'));
        $ref->assertStatus(200);
        $ref->assertSee('ncpa.cpl');
        $ref->assertSee('9100');
        $ref->assertSee('Cat6a');
    }

    public function test_external_tool_catalog_crud_filter_internal_portals_and_no_audit_bloat(): void
    {
        $this->seed([AccessControlSeeder::class, UtilityCatalogSeeder::class]);
        $this->signInAsRole(Role::SUPPORT_SLUG);

        AppSetting::setValue('ticketing_url', 'https://helpdesk.kantor.test');

        $index = $this->get(route('utilities.catalog.index'));
        $index->assertStatus(200);
        $index->assertSee('CyberChef');
        $index->assertSee('https://helpdesk.kantor.test');

        // Filter category
        $filtered = $this->get(route('utilities.catalog.index', ['category' => 'network']));
        $filtered->assertStatus(200);
        $filtered->assertSee('MXToolbox');
        $filtered->assertDontSee('CyberChef');

        // Create
        $this->post(route('utilities.catalog.store'), [
            'name' => 'Angry IP Scanner',
            'category' => 'network',
            'platform' => 'Cross-Platform',
            'url' => 'https://angryip.org/',
            'description' => 'Pemindai IP dan port jaringan lokal.',
            'is_free' => '1',
            'notes' => 'Gunakan pada subnet resmi kantor.',
        ])->assertRedirect(route('utilities.catalog.index'));

        $tool = ExternalTool::query()->where('name', 'Angry IP Scanner')->first();
        $this->assertNotNull($tool);

        // Update
        $this->put(route('utilities.catalog.update', $tool), [
            'name' => 'Angry IP Scanner Portable',
            'category' => 'network',
            'platform' => 'Windows',
            'url' => 'https://angryip.org/',
            'description' => 'Pemindai IP cepat.',
            'is_free' => '1',
            'notes' => 'Portable.',
        ])->assertRedirect(route('utilities.catalog.index'));

        $this->assertSame('Angry IP Scanner Portable', $tool->fresh()->name);

        // Delete
        $this->delete(route('utilities.catalog.destroy', $tool))
            ->assertRedirect(route('utilities.catalog.index'));
        $this->assertDatabaseMissing('tk_external_tools', ['id' => $tool->id]);

        // Tidak membebani audit_logs
        $this->assertSame(0, AuditLog::query()->count());
    }

    public function test_viewer_without_utilities_manage_cannot_mutate_catalog(): void
    {
        $this->seed([AccessControlSeeder::class, UtilityCatalogSeeder::class]);

        $viewerRole = Role::query()->create([
            'slug' => 'util-viewer',
            'name' => 'Utilities Viewer',
            'is_system' => false,
        ]);
        $viewId = Permission::query()->where('slug', 'utilities.view')->value('id');
        $viewerRole->permissions()->sync([$viewId]);

        $this->signInAsRole('util-viewer');

        $this->get(route('utilities.index'))->assertStatus(200);
        $this->get(route('utilities.catalog.index'))->assertStatus(200)->assertDontSee('Tambah Aplikasi');
        $this->get(route('utilities.catalog.create'))->assertStatus(403);
    }
}
