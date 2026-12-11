<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase1DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        AppSetting::clearCache();
        $this->signInAsRole();
    }

    public function test_dashboard_renders_application_shell_and_all_six_modules(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);

        // Header elements: app name, greeting, search placeholder, theme toggle, settings link
        $response->assertSee('IT Support Toolkit');
        $response->assertSee('Halo,');
        $response->assertSee('Pengguna');
        $response->assertSee('Cari...');
        $response->assertSee('data-theme-toggle', false);
        $response->assertSee(route('settings'), false);

        // All six required applications
        $response->assertSee('IT Asset Management');
        $response->assertSee('IT Operations &amp; Diagnostic Tools', false);
        $response->assertSee('Documentation &amp; Reporting', false);
        $response->assertSee('IT Utilities');
        $response->assertSee('Procurement Management');
        $response->assertSee('System Configuration &amp; Administration', false);
    }

    public function test_itam_is_marked_available_separately_and_unconfigured_by_default(): void
    {
        config()->set('toolkit.itam.url', null);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('IT Asset Management');
        $response->assertDontSee('Tersedia (terintegrasi)');
        $response->assertSee('href="'.route('itam.index').'"', false);
    }

    public function test_itam_renders_external_shortcut_only_when_url_is_configured(): void
    {
        config()->set('toolkit.itam.url', 'https://itam.internal.test');

        $response = $this->get(route('itam.index'));

        $response->assertStatus(200);
        $response->assertSee('href="https://itam.internal.test"', false);
    }

    public function test_unbuilt_modules_display_development_notice(): void
    {
        $modules = config('toolkit.modules', []);
        $modules[] = [
            'key' => 'future_module',
            'name' => 'Future Module',
            'icon' => 'sliders',
            'app_status' => 'in_development',
            'is_external' => false,
        ];
        config()->set('toolkit.modules', $modules);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Belum tersedia — sedang dalam pengembangan.');
    }

    public function test_authenticated_user_name_is_displayed_in_header_greeting(): void
    {
        $this->signInAsRole(overrides: ['name' => 'Budi']);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Budi');
    }

    public function test_basic_settings_page_is_accessible_and_separates_itam_app_and_connection_status(): void
    {
        config()->set('toolkit.itam.url', null);

        $response = $this->get('/settings');

        $response->assertStatus(200);
        $response->assertSee('Pengaturan');
        $response->assertSee('Tema Aplikasi');
        $response->assertSee('Tersedia (aplikasi terpisah)');
        $response->assertSee('Belum dikonfigurasi');
    }
}
