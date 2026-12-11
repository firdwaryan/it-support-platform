<?php

namespace App\Http\Controllers\Documentation;

use App\Http\Controllers\Controller;
use App\Http\Requests\Documentation\DocumentRequest;
use App\Models\ActivityReport;
use App\Models\Document;
use App\Models\Script;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DocumentController extends Controller
{
    public function indexKb(Request $request): View
    {
        return $this->renderList($request, Document::TYPE_KB);
    }

    public function indexSop(Request $request): View
    {
        return $this->renderList($request, Document::TYPE_SOP);
    }

    public function create(Request $request): View
    {
        $rawType = is_string($request->query('type')) ? trim($request->query('type')) : Document::TYPE_KB;
        $type = array_key_exists($rawType, Document::TYPES) ? $rawType : Document::TYPE_KB;

        $prefill = null;
        $activityId = $request->integer('from_activity');
        if ($activityId > 0) {
            $activity = ActivityReport::query()->find($activityId);
            if ($activity) {
                $content = "Latar Belakang / Kendala:\n{$activity->description}";
                if (filled($activity->resolution)) {
                    $content .= "\n\nLangkah Penyelesaian:\n{$activity->resolution}";
                }
                $content .= "\n\nReferensi Activity Report: {$activity->activity_code}";

                $prefill = new Document([
                    'type' => Document::TYPE_KB,
                    'category' => 'general',
                    'title' => mb_substr("Panduan Penanganan: {$activity->title}", 0, 180),
                    'summary' => mb_substr("Dokumentasi solusi dari penanganan {$activity->activity_code}: {$activity->title}.", 0, 400),
                    'content' => $content,
                    'version' => '1.0',
                    'status' => 'draft',
                ]);
                $type = Document::TYPE_KB;
            }
        }

        return view('documentation.documents.create', [
            'document' => $prefill,
            'type' => $type,
            'types' => Document::TYPES,
            'categories' => Document::CATEGORIES,
            'statuses' => Document::STATUSES,
        ]);
    }

    public function store(DocumentRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $userId = $request->user()?->id;

        $document = Document::query()->create(array_merge($validated, [
            'doc_code' => Document::generateCode($validated['type']),
            'slug' => Document::generateUniqueSlug($validated['title']),
            'author_id' => $userId,
            'updated_by_id' => $userId,
        ]));

        return redirect()
            ->route('documentation.documents.show', $document)
            ->with('status', "{$document->typeLabel()} \"{$document->title}\" berhasil ditambahkan.");
    }

    public function show(Request $request, Document $document): View
    {
        $document->load(['author', 'updatedBy']);

        // Deteksi otomatis file .bat yang disebut di isi KB/SOP agar teknisi bisa langsung buka/unduh 1-klik
        $referencedScripts = collect();
        if ($request->user()?->hasPermission('scripts.view') && preg_match_all('/\b([a-z0-9][a-z0-9._-]*\.bat)\b/i', (string) $document->content, $matches)) {
            $filenames = array_values(array_unique(array_map('strtolower', $matches[1])));
            if ($filenames !== []) {
                $referencedScripts = Script::query()
                    ->whereIn('filename', $filenames)
                    ->orderBy('title')
                    ->get(['id', 'title', 'slug', 'filename', 'description']);
            }
        }

        return view('documentation.documents.show', [
            'document' => $document,
            'referencedScripts' => $referencedScripts,
        ]);
    }

    public function edit(Document $document): View
    {
        return view('documentation.documents.edit', [
            'document' => $document,
            'types' => Document::TYPES,
            'categories' => Document::CATEGORIES,
            'statuses' => Document::STATUSES,
        ]);
    }

    public function update(DocumentRequest $request, Document $document): RedirectResponse
    {
        $validated = $request->validated();

        $slug = $document->slug;
        if ($validated['title'] !== $document->title) {
            $slug = Document::generateUniqueSlug($validated['title'], $document->id);
        }

        $docCode = $document->doc_code;
        if ($validated['type'] !== $document->type) {
            $docCode = Document::generateCode($validated['type']);
        }

        $document->update(array_merge($validated, [
            'doc_code' => $docCode,
            'slug' => $slug,
            'updated_by_id' => $request->user()?->id,
        ]));

        return redirect()
            ->route('documentation.documents.show', $document)
            ->with('status', "Perubahan pada \"{$document->title}\" berhasil disimpan.");
    }

    public function destroy(Document $document): RedirectResponse
    {
        $type = $document->type;
        $title = $document->title;
        $document->delete();

        $targetRoute = $type === Document::TYPE_SOP
            ? 'documentation.sop'
            : 'documentation.index';

        return redirect()
            ->route($targetRoute)
            ->with('status', "Dokumen \"{$title}\" berhasil dihapus.");
    }

    private function renderList(Request $request, string $type): View
    {
        $categories = Document::CATEGORIES;
        $statuses = Document::STATUSES;

        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $rawCategory = is_string($request->query('category')) ? trim($request->query('category')) : '';
        $selectedCategory = array_key_exists($rawCategory, $categories) ? $rawCategory : '';

        $rawStatus = is_string($request->query('status')) ? trim($request->query('status')) : '';
        $selectedStatus = array_key_exists($rawStatus, $statuses) ? $rawStatus : '';

        $baseQuery = Document::query()
            ->where('type', $type)
            ->filter($search, null, $selectedStatus);

        $documents = (clone $baseQuery)
            ->filter(null, $selectedCategory, null)
            ->with('updatedBy')
            ->orderByDesc('updated_at')
            ->orderBy('title')
            ->get();

        $categoryCounts = (clone $baseQuery)
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category')
            ->all();

        return view('documentation.documents.index', [
            'type' => $type,
            'documents' => $documents,
            'categories' => $categories,
            'statuses' => $statuses,
            'search' => $search,
            'selectedCategory' => $selectedCategory,
            'selectedStatus' => $selectedStatus,
            'matchingTotal' => (clone $baseQuery)->count(),
            'categoryCounts' => $categoryCounts,
        ]);
    }

    public function exportCsv(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        [$headers, $rows] = $this->buildExportData($request);

        return \App\Support\CsvExporter::download(
            'dokumen-kb-sop-'.now()->format('Ymd').'.csv',
            $headers,
            $rows
        );
    }

    public function exportXlsx(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        [$headers, $rows] = $this->buildExportData($request);

        return \App\Support\XlsxExporter::download(
            'dokumen-kb-sop-'.now()->format('Ymd').'.xlsx',
            'Knowledge Base & SOP',
            'DAFTAR KNOWLEDGE BASE & SOP IT — '.now()->format('d/m/Y'),
            $headers,
            $rows
        );
    }

    public function exportDocx(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        [$headers, $rows] = $this->buildExportData($request);

        return \App\Support\DocxExporter::download(
            'dokumen-kb-sop-'.now()->format('Ymd').'.docx',
            'Daftar Knowledge Base & SOP IT',
            $headers,
            $rows
        );
    }

    /**
     * @return array{0: list<string>, 1: \Illuminate\Support\Collection<int, list<mixed>>}
     */
    private function buildExportData(Request $request): array
    {
        $type = $request->query('type', Document::TYPE_KB);
        $docs = Document::query()
            ->when(in_array($type, [Document::TYPE_KB, Document::TYPE_SOP], true), fn ($q) => $q->where('type', $type))
            ->filter(
                is_string($request->query('q')) ? trim($request->query('q')) : '',
                is_string($request->query('category')) ? trim($request->query('category')) : '',
                is_string($request->query('status')) ? trim($request->query('status')) : '',
            )
            ->with('updatedBy')
            ->orderByDesc('updated_at')
            ->get();

        $headers = ['Kode', 'Tipe', 'Judul Dokumen', 'Kategori', 'Status', 'Versi', 'Diperbarui', 'Oleh'];
        $rows = $docs->map(static fn (Document $d): array => [
            $d->doc_code,
            strtoupper($d->type),
            $d->title,
            Document::CATEGORIES[$d->category] ?? $d->category,
            Document::STATUSES[$d->status] ?? $d->status,
            $d->version ?? '1.0',
            $d->updated_at?->format('Y-m-d'),
            $d->updatedBy?->name ?? 'Sistem',
        ]);

        return [$headers, $rows];
    }
}
