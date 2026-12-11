<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\XlsxExporter;
use Database\Seeders\AccessControlSeeder;
use Database\Seeders\AdministrationSeeder;
use Database\Seeders\DocumentationSeeder;
use Database\Seeders\ProcurementSeeder;
use Database\Seeders\ScriptSeeder;
use Database\Seeders\UtilityCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class Phase8ExportImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_excel_and_word_exports_produce_valid_office_documents(): void
    {
        $this->seed([
            AdministrationSeeder::class,
            AccessControlSeeder::class,
            ScriptSeeder::class,
            DocumentationSeeder::class,
            UtilityCatalogSeeder::class,
            ProcurementSeeder::class,
        ]);

        $admin = User::query()->where('username', 'admin')->firstOrFail();
        $this->actingAs($admin);

        $xlsxRoutes = [
            route('procurement.export-xlsx'),
            route('procurement.reports.export-xlsx', ['year' => now()->year, 'month' => 'all']),
            route('procurement.handovers.export-xlsx'),
            route('procurement.activities.export-xlsx'),
            route('documentation.activities.export-xlsx'),
            route('documentation.monthly-report.export-xlsx', ['month' => now()->format('Y-m')]),
            route('documentation.documents.export-xlsx'),
            route('operations.reports.export-xlsx'),
            route('utilities.catalog.export-xlsx'),
            route('admin.departments.export-xlsx'),
            route('admin.locations.export-xlsx'),
            route('admin.suppliers.export-xlsx'),
            route('admin.audit-logs.export-xlsx'),
        ];

        foreach ($xlsxRoutes as $url) {
            $res = $this->get($url);
            $res->assertStatus(200);
            $res->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            $binary = $res->streamedContent();
            $this->assertStringStartsWith('PK', $binary, "Invalid XLSX zip header for {$url}");

            $tmp = tempnam(sys_get_temp_dir(), 'chk_xlsx_');
            file_put_contents($tmp, $binary);
            $zip = new \ZipArchive();
            $this->assertTrue($zip->open($tmp) === true, "Cannot open XLSX archive for {$url}");
            $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
            $stylesXml = $zip->getFromName('xl/styles.xml');
            $zip->close();
            @unlink($tmp);

            $this->assertIsString($sheetXml);
            $this->assertIsString($stylesXml);
            $dom = new \DOMDocument();
            $this->assertTrue(@$dom->loadXML($sheetXml), "Malformed sheet1.xml for {$url}");
            $this->assertTrue(@$dom->loadXML($stylesXml), "Malformed styles.xml for {$url}");
        }

        $docxRoutes = [
            route('procurement.export-docx'),
            route('procurement.reports.export-docx', ['year' => now()->year, 'month' => 'all']),
            route('procurement.handovers.export-docx'),
            route('procurement.activities.export-docx'),
            route('documentation.activities.export-docx'),
            route('documentation.monthly-report.export-docx', ['month' => now()->format('Y-m')]),
            route('documentation.documents.export-docx'),
            route('operations.reports.export-docx'),
            route('utilities.catalog.export-docx'),
            route('admin.departments.export-docx'),
            route('admin.locations.export-docx'),
            route('admin.suppliers.export-docx'),
            route('admin.audit-logs.export-docx'),
        ];

        foreach ($docxRoutes as $url) {
            $res = $this->get($url);
            $res->assertStatus(200);
            $res->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
            $binary = $res->streamedContent();
            $this->assertStringStartsWith('PK', $binary, "Invalid DOCX zip header for {$url}");

            $tmp = tempnam(sys_get_temp_dir(), 'chk_docx_');
            file_put_contents($tmp, $binary);
            $zip = new \ZipArchive();
            $this->assertTrue($zip->open($tmp) === true, "Cannot open DOCX archive for {$url}");
            $docXml = $zip->getFromName('word/document.xml');
            $zip->close();
            @unlink($tmp);

            $this->assertIsString($docXml);
            $dom = new \DOMDocument();
            $this->assertTrue(@$dom->loadXML($docXml), "Malformed word/document.xml for {$url}");
        }
    }

    public function test_activity_diagnostic_and_procurement_importers_accept_csv_and_xlsx(): void
    {
        $this->seed([
            AdministrationSeeder::class,
            AccessControlSeeder::class,
        ]);

        $admin = User::query()->where('username', 'admin')->firstOrFail();
        $this->actingAs($admin);

        // 1. Activity CSV import
        $actCsv = UploadedFile::fake()->createWithContent(
            'activities.csv',
            "Tanggal,Judul Aktivitas,Kategori,Status,Pelapor,Solusi\n2026-12-01,Perbaikan Printer Finance,Troubleshooting,Selesai,Sinta,Ganti kabel USB\n"
        );
        $this->post(route('documentation.activities.import'), ['import_file' => $actCsv])
            ->assertRedirect()
            ->assertSessionHas('status');
        $this->assertDatabaseHas('tk_activity_reports', ['title' => 'Perbaikan Printer Finance']);

        // 2. Diagnostic CSV import
        $diagCsv = UploadedFile::fake()->createWithContent(
            'diagnostics.csv',
            "Hostname,Keluhan,Kesimpulan,Ringkasan\nPC-FIN-09,Lambat saat buka ERP,Bermasalah,RAM penuh 98%\n"
        );
        $this->post(route('operations.reports.import'), ['import_file' => $diagCsv])
            ->assertRedirect()
            ->assertSessionHas('status');
        $this->assertDatabaseHas('tk_diagnostic_reports', ['hostname' => 'PC-FIN-09']);

        // 3. Procurement XLSX import
        $xlsxStream = XlsxExporter::download(
            'pr-import.xlsx',
            'Import PR',
            'IMPORT PR',
            ['NOMOR NK', 'PERMINTAAN', 'JUMLAH', 'HARGA', 'ONGKIR', 'DIVISI', 'PENERIMA', 'KETERANGAN'],
            [['NK/99/XII/2026/001', 'SSD NVMe 1TB Samsung', 2, 1200000, 25000, 'IT', 'Budi', 'Upgrade PC']]
        );
        ob_start();
        $xlsxStream->sendContent();
        $xlsxBytes = ob_get_clean();

        $prXlsx = UploadedFile::fake()->createWithContent('pr-import.xlsx', $xlsxBytes);
        $this->post(route('procurement.import'), ['import_file' => $prXlsx])
            ->assertRedirect()
            ->assertSessionHas('status');
        $this->assertDatabaseHas('tk_purchase_requests', ['pr_number' => 'NK/99/XII/2026/001']);

        // 4. Duplicate/similar warning preview + user decision (update vs duplicate vs skip)
        $actCsv2 = UploadedFile::fake()->createWithContent(
            'activities_v2.csv',
            "Tanggal,Judul Aktivitas,Kategori,Status,Pelapor,Solusi\n2026-12-01,Perbaikan Printer Finance,Troubleshooting,Selesai,Sinta,Ganti kabel USB baru\n2026-12-02,Setup WiFi Lantai 2,Network,Selesai,Budi,Reset AP\n"
        );
        $previewRes = $this->post(route('documentation.activities.import'), ['import_file' => $actCsv2]);
        $previewRes->assertStatus(200)
            ->assertSee('Konfirmasi Impor Activity Report')
            ->assertSee('Sama Persis')
            ->assertSee('Perbaikan Printer Finance');

        preg_match('/name="token"\s+value="([^"]+)"/', $previewRes->getContent(), $m);
        $this->assertNotEmpty($m[1] ?? '');

        $this->post(route('documentation.activities.import.confirm'), [
            'token' => $m[1],
            'decisions' => [0 => 'update'],
        ])
            ->assertRedirect(route('documentation.activities.index'))
            ->assertSessionHas('status');

        $this->assertSame(1, \App\Models\ActivityReport::query()->where('title', 'Perbaikan Printer Finance')->count());
        $this->assertSame(2, \App\Models\ActivityReport::query()->count());
        $this->assertDatabaseHas('tk_activity_reports', ['resolution' => 'Ganti kabel USB baru']);

        // 5. Unmapped Excel columns & empty cells show clear warning box on import preview
        $actCsv3 = UploadedFile::fake()->createWithContent(
            'activities_extra.csv',
            "Tanggal,Judul Aktivitas,Solusi,Kolom Ekstra\n2026-12-03,Ganti Mouse Lab,,Catatan luar\n"
        );
        $this->post(route('documentation.activities.import'), ['import_file' => $actCsv3])
            ->assertStatus(200)
            ->assertSee('Pemeriksaan Kolom')
            ->assertSee('Kolom Ekstra')
            ->assertSee('Solusi (1 baris kosong)');
    }
}
