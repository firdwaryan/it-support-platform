<?php

namespace Tests\Feature;

use App\Models\Script;
use Database\Seeders\ScriptSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class Phase2ScriptLibraryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->signInAsRole();
    }

    public function test_dashboard_activates_operations_tile_while_keeping_other_modules_placeholder(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('href="'.route('operations.index').'"', false);
        $response->assertSee('data-module-key="operations"', false);

        // ITAM tetap terpisah
        $response->assertSee('IT Asset Management');
    }

    public function test_operations_index_lists_filters_by_category_and_searches_scripts(): void
    {
        $this->seed(ScriptSeeder::class);

        $response = $this->get('/operations');
        $response->assertStatus(200);
        $response->assertSee('Script Library (.bat)');
        $response->assertSee('Diagnostik Koneksi Internet &amp; DNS', false);
        $response->assertSee('Pemulihan Print Spooler &amp; Bersihkan Antrean Macet', false);

        // Filter kategori
        $filtered = $this->get('/operations?category=printer');
        $filtered->assertStatus(200);
        $filtered->assertSee('Pemulihan Print Spooler &amp; Bersihkan Antrean Macet', false);
        $filtered->assertDontSee('Diagnostik Koneksi Internet &amp; DNS', false);

        // Pencarian modul Script Library
        $searched = $this->get('/operations?q=flushdns');
        $searched->assertStatus(200);
        $searched->assertSee('Pemulihan Jaringan Windows (DNS, Winsock &amp; TCP/IP)', false);
        $searched->assertDontSee('Audit Kapasitas &amp; Sisa Ruang Disk', false);
    }

    public function test_script_detail_displays_monospace_preview_copy_download_and_admin_indicator(): void
    {
        $script = Script::query()->create([
            'title' => 'Reset Winsock',
            'slug' => 'reset-winsock',
            'category' => 'network',
            'description' => 'Mengatur ulang katalog Winsock Windows.',
            'filename' => 'reset-winsock.bat',
            'content' => "@echo off\nnetsh winsock reset\npause",
            'requires_admin' => true,
            'notes' => 'Restart komputer setelah selesai.',
        ]);

        $response = $this->get(route('operations.scripts.show', $script));

        $response->assertStatus(200);
        $response->assertSee('Reset Winsock');
        $response->assertSee('Tips Menjalankan di Windows');
        $response->assertSee('Run as administrator');
        $response->assertSee('netsh winsock reset');
        $response->assertSee('data-copy-script=', false);
        $response->assertSee(route('operations.scripts.download', $script), false);
        $response->assertSee('Restart komputer setelah selesai.');
    }

    public function test_user_can_create_update_and_delete_script(): void
    {
        // Create
        $createResponse = $this->post(route('operations.scripts.store'), [
            'title' => 'Cek Ping Gateway',
            'category' => 'network',
            'description' => 'Menguji koneksi ke gateway lokal.',
            'filename' => 'Cek Ping Gateway',
            'content' => "@echo off\r\nping -n 4 192.168.1.1\npause",
            'requires_admin' => '0',
            'notes' => 'Gunakan untuk pengecekan cepat LAN.',
        ]);

        $script = Script::query()->where('slug', 'cek-ping-gateway')->first();
        $this->assertNotNull($script);
        $this->assertSame('cek-ping-gateway.bat', $script->filename);
        $this->assertFalse($script->requires_admin);
        $createResponse->assertRedirect(route('operations.scripts.show', $script));

        // Update
        $updateResponse = $this->put(route('operations.scripts.update', $script), [
            'title' => 'Cek Ping Gateway Utama',
            'category' => 'maintenance',
            'description' => 'Menguji koneksi ke gateway utama kantor.',
            'filename' => 'ping-gateway-utama.bat',
            'content' => "@echo off\nping -n 5 10.0.0.1\npause",
            'requires_admin' => '1',
            'notes' => 'Catatan diperbarui.',
        ]);

        $script->refresh();
        $this->assertSame('cek-ping-gateway-utama', $script->slug);
        $this->assertSame('maintenance', $script->category);
        $this->assertSame('ping-gateway-utama.bat', $script->filename);
        $this->assertTrue($script->requires_admin);
        $updateResponse->assertRedirect(route('operations.scripts.show', $script));

        // Delete
        $deleteResponse = $this->delete(route('operations.scripts.destroy', $script));
        $deleteResponse->assertRedirect(route('operations.index'));
        $this->assertDatabaseMissing('tk_scripts', ['id' => $script->id]);
    }

    public function test_validation_rejects_invalid_script_input(): void
    {
        $response = $this->post(route('operations.scripts.store'), [
            'title' => '',
            'category' => 'tidak-valid',
            'description' => '',
            'filename' => '../../../evil.exe',
            'content' => '',
        ]);

        $response->assertSessionHasErrors([
            'title',
            'category',
            'description',
            'filename',
            'content',
        ]);
    }

    public function test_download_returns_bat_file_with_windows_crlf_line_endings(): void
    {
        $script = Script::query()->create([
            'title' => 'Uji CRLF',
            'slug' => 'uji-crlf',
            'category' => 'system',
            'description' => 'Memastikan format CRLF.',
            'filename' => 'uji-crlf.bat',
            'content' => "@echo off\necho Baris 1\necho Baris 2\npause",
            'requires_admin' => false,
            'notes' => null,
        ]);

        $response = $this->get(route('operations.scripts.download', $script));

        $response->assertStatus(200);
        $response->assertHeader('Content-Disposition', 'attachment; filename="uji-crlf.bat"');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');

        $expectedPayload = "@echo off\r\necho Baris 1\r\necho Baris 2\r\npause";
        $this->assertSame($expectedPayload, $response->getContent());
    }

    public function test_script_seeder_is_idempotent_and_covers_all_categories_with_bat_extension(): void
    {
        $this->seed(ScriptSeeder::class);
        $initialCount = Script::query()->count();

        $this->seed(ScriptSeeder::class);

        $this->assertSame(47, $initialCount);
        $this->assertSame($initialCount, Script::query()->count());

        // Pastikan seluruh 5 kategori terisi (termasuk Pemeliharaan)
        foreach (array_keys(Script::categories()) as $category) {
            $this->assertGreaterThan(
                0,
                Script::query()->where('category', $category)->count(),
                "Kategori {$category} seharusnya memiliki minimal 1 script bawaan."
            );
        }

        $scripts = Script::query()->get();

        // Pastikan tidak ada nama file atau judul yang terulang
        $this->assertSame($scripts->count(), $scripts->pluck('filename')->unique()->count());
        $this->assertSame($scripts->count(), $scripts->pluck('title')->unique()->count());

        // Pastikan seluruh file benar-benar berekstensi .bat dan punya evaluasi IF + kesimpulan + langkah lanjut
        $scripts->each(function (Script $script): void {
            $this->assertStringEndsWith('.bat', $script->filename);
            $this->assertMatchesRegularExpression('/\bif\b/i', $script->content, "Script {$script->filename} harus memiliki logika IF.");
            $this->assertStringContainsString('KESIMPULAN', $script->content, "Script {$script->filename} harus memiliki bagian KESIMPULAN.");
            $this->assertStringContainsString('INCONCLUSIVE', $script->content, "Script {$script->filename} harus menangani kondisi INCONCLUSIVE.");
            $this->assertStringContainsString('LANGKAH SELANJUTNYA', $script->content, "Script {$script->filename} harus memberi LANGKAH SELANJUTNYA.");
        });
    }

    public function test_filename_always_enforces_bat_extension_even_when_omitted_or_mixed_case(): void
    {
        $script = Script::query()->create([
            'title' => 'Tanpa Ekstensi',
            'slug' => 'tanpa-ekstensi',
            'category' => 'maintenance',
            'description' => 'Menguji penegakan ekstensi .bat otomatis.',
            'filename' => 'Cek_Sistem.TXT',
            'content' => "@echo off\necho OK",
            'requires_admin' => false,
            'notes' => null,
        ]);

        $this->assertSame('cek_sistem.bat', $script->filename);

        $download = $this->get(route('operations.scripts.download', $script));
        $download->assertStatus(200);
        $download->assertHeader('Content-Disposition', 'attachment; filename="cek_sistem.bat"');
    }

    public function test_user_can_toggle_pin_and_pinned_scripts_appear_first(): void
    {
        $first = Script::query()->create([
            'title' => 'Script Pertama',
            'slug' => 'script-pertama',
            'category' => 'network',
            'description' => 'Deskripsi pertama.',
            'filename' => 'script-pertama.bat',
            'content' => "@echo off\necho 1",
            'is_pinned' => false,
        ]);

        $second = Script::query()->create([
            'title' => 'Script Kedua',
            'slug' => 'script-kedua',
            'category' => 'network',
            'description' => 'Deskripsi kedua.',
            'filename' => 'script-kedua.bat',
            'content' => "@echo off\necho 2",
            'is_pinned' => false,
        ]);

        // Pin script kedua
        $pinResponse = $this->from(route('operations.index'))
            ->post(route('operations.scripts.pin', $second));
        $pinResponse->assertRedirect(route('operations.index'));
        $this->assertTrue($second->fresh()->is_pinned);

        // Pastikan script kedua muncul sebelum script pertama
        $listResponse = $this->get(route('operations.index'));
        $listResponse->assertStatus(200);
        $listResponse->assertSeeInOrder(['Script Kedua', 'Script Pertama']);

        // Filter khusus tab Dipin hanya menampilkan script yang dipin
        $pinnedOnly = $this->get(route('operations.index', ['category' => 'pinned']));
        $pinnedOnly->assertStatus(200);
        $pinnedOnly->assertSee('Script Kedua');
        $pinnedOnly->assertDontSee('Script Pertama');

        // Lepas pin
        $this->post(route('operations.scripts.pin', $second));
        $this->assertFalse($second->fresh()->is_pinned);
    }

    public function test_export_zip_bundles_all_bat_scripts_with_crlf_and_readme(): void
    {
        Script::query()->create([
            'title' => 'Cek Jaringan Zip',
            'slug' => 'cek-jaringan-zip',
            'category' => 'network',
            'description' => 'Uji ekspor zip.',
            'filename' => 'cek-jaringan-zip.bat',
            'content' => "@echo off\necho Baris A\necho Baris B",
            'requires_admin' => true,
        ]);

        $response = $this->get(route('operations.export-zip'));
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/zip');

        $zipPath = $response->baseResponse->getFile()->getPathname();
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($zipPath) === true);

        $batContent = $zip->getFromName('jaringan/cek-jaringan-zip.bat');
        $readmeContent = $zip->getFromName('README-CARA-PAKAI.txt');
        $zip->close();

        $this->assertSame("@echo off\r\necho Baris A\r\necho Baris B", $batContent);
        $this->assertIsString($readmeContent);
        $this->assertStringContainsString('jaringan/cek-jaringan-zip.bat [Run as Admin]', $readmeContent);
    }
}
