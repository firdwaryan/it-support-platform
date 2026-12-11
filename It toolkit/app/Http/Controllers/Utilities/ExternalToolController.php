<?php

namespace App\Http\Controllers\Utilities;

use App\Http\Controllers\Controller;
use App\Http\Requests\Utilities\ExternalToolRequest;
use App\Models\ExternalTool;
use App\Support\ToolkitRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExternalToolController extends Controller
{
    public function index(Request $request, ToolkitRegistry $registry): View
    {
        $categories = ExternalTool::CATEGORIES;
        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $rawCategory = is_string($request->query('category')) ? trim($request->query('category')) : '';
        $selectedCategory = array_key_exists($rawCategory, $categories) ? $rawCategory : '';

        $baseQuery = ExternalTool::query()->filter($search, null);

        $tools = (clone $baseQuery)
            ->filter(null, $selectedCategory)
            ->orderBy('name')
            ->get();

        $categoryCounts = (clone $baseQuery)
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category')
            ->all();

        $profile = $registry->companyProfile();
        $itam = $registry->itamStatus();

        $internalPortals = array_values(array_filter([
            $itam['url'] ? [
                'name' => 'IT Asset Management (ITAM)',
                'url' => $itam['url'],
                'note' => 'Tautan aplikasi ITAM terpisah yang terkonfigurasi.',
            ] : null,
            ! empty($profile['ticketing_url']) ? [
                'name' => 'Sistem Ticketing / Helpdesk',
                'url' => $profile['ticketing_url'],
                'note' => 'Portal tiket layanan IT perusahaan.',
            ] : null,
            ! empty($profile['monitoring_url']) ? [
                'name' => 'Portal Monitoring / Intranet',
                'url' => $profile['monitoring_url'],
                'note' => 'Portal pemantauan jaringan atau intranet perusahaan.',
            ] : null,
        ]));

        return view('utilities.catalog.index', [
            'tools' => $tools,
            'categories' => $categories,
            'search' => $search,
            'selectedCategory' => $selectedCategory,
            'matchingTotal' => (clone $baseQuery)->count(),
            'categoryCounts' => $categoryCounts,
            'internalPortals' => $internalPortals,
        ]);
    }

    public function create(): View
    {
        return view('utilities.catalog.create', [
            'categories' => ExternalTool::CATEGORIES,
            'platforms' => ExternalTool::PLATFORMS,
        ]);
    }

    public function store(ExternalToolRequest $request): RedirectResponse
    {
        $tool = ExternalTool::query()->create($request->validated());

        return redirect()
            ->route('utilities.catalog.index')
            ->with('status', "Aplikasi \"{$tool->name}\" berhasil ditambahkan ke katalog.");
    }

    public function edit(ExternalTool $tool): View
    {
        return view('utilities.catalog.edit', [
            'tool' => $tool,
            'categories' => ExternalTool::CATEGORIES,
            'platforms' => ExternalTool::PLATFORMS,
        ]);
    }

    public function update(ExternalToolRequest $request, ExternalTool $tool): RedirectResponse
    {
        $tool->update($request->validated());

        return redirect()
            ->route('utilities.catalog.index')
            ->with('status', "Aplikasi \"{$tool->name}\" berhasil diperbarui.");
    }

    public function destroy(ExternalTool $tool): RedirectResponse
    {
        $name = $tool->name;
        $tool->delete();

        return redirect()
            ->route('utilities.catalog.index')
            ->with('status', "Aplikasi \"{$name}\" berhasil dihapus dari katalog.");
    }

    public function exportCsv(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        [$headers, $rows] = $this->buildExportData($request);

        return \App\Support\CsvExporter::download(
            'katalog-aplikasi-it-'.now()->format('Ymd').'.csv',
            $headers,
            $rows
        );
    }

    public function exportXlsx(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        [$headers, $rows] = $this->buildExportData($request);

        return \App\Support\XlsxExporter::download(
            'katalog-aplikasi-it-'.now()->format('Ymd').'.xlsx',
            'Katalog Aplikasi IT',
            'KATALOG APLIKASI EKSTERNAL IT — '.now()->format('d/m/Y'),
            $headers,
            $rows
        );
    }

    public function exportDocx(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        [$headers, $rows] = $this->buildExportData($request);

        return \App\Support\DocxExporter::download(
            'katalog-aplikasi-it-'.now()->format('Ymd').'.docx',
            'Katalog Aplikasi Eksternal IT',
            $headers,
            $rows
        );
    }

    /**
     * @return array{0: list<string>, 1: \Illuminate\Support\Collection<int, list<mixed>>}
     */
    private function buildExportData(Request $request): array
    {
        $tools = ExternalTool::query()
            ->filter(
                is_string($request->query('q')) ? trim($request->query('q')) : '',
                is_string($request->query('category')) ? trim($request->query('category')) : '',
            )
            ->orderBy('name')
            ->get();

        $headers = ['Nama Aplikasi', 'Kategori', 'Platform', 'Lisensi', 'URL', 'Deskripsi', 'Catatan'];
        $rows = $tools->map(static fn (ExternalTool $t): array => [
            $t->name,
            $t->categoryLabel(),
            $t->platform,
            $t->is_free ? 'Gratis' : 'Berbayar / Lisensi',
            $t->url,
            $t->description,
            $t->notes,
        ]);

        return [$headers, $rows];
    }
}
