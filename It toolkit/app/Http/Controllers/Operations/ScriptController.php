<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Http\Requests\ScriptRequest;
use App\Models\Script;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class ScriptController extends Controller
{
    /**
     * Tampilkan daftar Script Library (.bat) dengan filter kategori dan pencarian modul.
     * Script yang dipin selalu muncul di bagian paling atas.
     */
    public function index(Request $request): View
    {
        $categories = Script::categories();
        $rawCategory = is_string($request->query('category')) ? trim($request->query('category')) : '';
        $selectedCategory = ($rawCategory === 'pinned' || array_key_exists($rawCategory, $categories))
            ? $rawCategory
            : '';

        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';

        // Query dasar sesuai kata kunci pencarian agar angka setiap tab selalu sinkron
        $searchScopedQuery = Script::query()->filter($search, null);

        $scriptsQuery = (clone $searchScopedQuery);
        if ($selectedCategory === 'pinned') {
            $scriptsQuery->where('is_pinned', true);
        } elseif ($selectedCategory !== '') {
            $scriptsQuery->where('category', $selectedCategory);
        }

        $scripts = $scriptsQuery
            ->orderByDesc('is_pinned')
            ->orderByDesc('updated_at')
            ->orderBy('title')
            ->get();

        $totalScripts = Script::query()->count();
        $matchingTotal = (clone $searchScopedQuery)->count();
        $pinnedCount = (clone $searchScopedQuery)->where('is_pinned', true)->count();
        $categoryCounts = (clone $searchScopedQuery)
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category')
            ->all();

        return view('operations.index', [
            'scripts' => $scripts,
            'categories' => $categories,
            'selectedCategory' => $selectedCategory,
            'search' => $search,
            'totalScripts' => $totalScripts,
            'matchingTotal' => $matchingTotal,
            'pinnedCount' => $pinnedCount,
            'categoryCounts' => $categoryCounts,
        ]);
    }

    /**
     * Tampilkan formulir penambahan script .bat baru.
     */
    public function create(): View
    {
        return view('operations.create', [
            'categories' => Script::categories(),
        ]);
    }

    /**
     * Simpan script .bat baru ke database MySQL Toolkit.
     */
    public function store(ScriptRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $script = Script::query()->create([
            'title' => $validated['title'],
            'slug' => Script::generateUniqueSlug($validated['title']),
            'category' => $validated['category'],
            'description' => $validated['description'],
            'filename' => Script::sanitizeFilename($validated['filename'], $validated['title']),
            'content' => str_replace(["\r\n", "\r"], "\n", $validated['content']),
            'requires_admin' => (bool) ($validated['requires_admin'] ?? false),
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('operations.scripts.show', $script)
            ->with('status', "Script \"{$script->title}\" berhasil ditambahkan ke Script Library.");
    }

    /**
     * Tampilkan detail dan pratinjau kode script .bat.
     */
    public function show(Script $script): View
    {
        return view('operations.show', [
            'script' => $script,
        ]);
    }

    /**
     * Tampilkan formulir edit script .bat.
     */
    public function edit(Script $script): View
    {
        return view('operations.edit', [
            'script' => $script,
            'categories' => Script::categories(),
        ]);
    }

    /**
     * Perbarui data script .bat yang ada.
     */
    public function update(ScriptRequest $request, Script $script): RedirectResponse
    {
        $validated = $request->validated();

        $slug = $script->slug;
        if ($validated['title'] !== $script->title) {
            $slug = Script::generateUniqueSlug($validated['title'], $script->id);
        }

        $script->update([
            'title' => $validated['title'],
            'slug' => $slug,
            'category' => $validated['category'],
            'description' => $validated['description'],
            'filename' => Script::sanitizeFilename($validated['filename'], $validated['title']),
            'content' => str_replace(["\r\n", "\r"], "\n", $validated['content']),
            'requires_admin' => (bool) ($validated['requires_admin'] ?? false),
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('operations.scripts.show', $script)
            ->with('status', "Perubahan pada script \"{$script->title}\" berhasil disimpan.");
    }

    /**
     * Hapus script .bat dari Script Library.
     */
    public function destroy(Script $script): RedirectResponse
    {
        $title = $script->title;
        $script->delete();

        return redirect()
            ->route('operations.index')
            ->with('status', "Script \"{$title}\" berhasil dihapus.");
    }

    /**
     * Sematkan (pin) atau lepas sematan script favorit agar tampil paling atas.
     */
    public function togglePin(Script $script): RedirectResponse
    {
        $script->update([
            'is_pinned' => ! $script->is_pinned,
        ]);

        $message = $script->is_pinned
            ? "Script \"{$script->title}\" disematkan ke bagian atas."
            : "Sematan untuk \"{$script->title}\" dilepas.";

        return back()->with('status', $message);
    }

    /**
     * Unduh script sebagai file .bat dengan line ending Windows (CRLF).
     * Toolkit tidak pernah mengeksekusi script di server.
     */
    public function download(Script $script): Response
    {
        $filename = Script::sanitizeFilename($script->filename, $script->slug);
        $payload = $script->contentWithCrlf();

        return response($payload, 200, [
            'Content-Type' => 'application/octet-stream',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Unduh seluruh Script Library sebagai paket .zip siap salin ke flashdisk darurat
     * untuk menangani perangkat Windows yang sedang offline.
     */
    public function exportZip(): BinaryFileResponse|RedirectResponse
    {
        $scripts = Script::query()
            ->orderBy('category')
            ->orderBy('filename')
            ->get();

        if ($scripts->isEmpty()) {
            return redirect()
                ->route('operations.index')
                ->with('status', 'Belum ada script untuk diekspor ke paket .zip.');
        }

        if (! class_exists(ZipArchive::class)) {
            abort(500, 'Ekstensi PHP ZipArchive tidak tersedia pada server.');
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'toolkit_zip_');
        if ($tempPath === false) {
            abort(500, 'Gagal menyiapkan file arsip sementara.');
        }

        $zipPath = $tempPath.'.zip';
        @unlink($tempPath);

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            abort(500, 'Gagal membuat arsip .zip Script Library.');
        }

        $readmeLines = [
            '==========================================================',
            '  IT SUPPORT TOOLKIT - PAKET FLASHDISK SCRIPT (.BAT)',
            '==========================================================',
            '',
            'Total Script : '.$scripts->count().' file (.bat, format Windows CRLF)',
            'Diekspor Pada: '.now()->format('Y-m-d H:i'),
            '',
            'CARA PENGGUNAAN:',
            '1. Ekstrak folder ini ke flashdisk darurat IT Support.',
            '2. Pilih folder kategori sesuai kendala perangkat Windows.',
            '3. Klik dua kali file .bat (atau klik kanan -> Run as administrator',
            '   khusus untuk script bertanda [Run as Admin] di daftar berikut).',
            '',
            'DAFTAR SCRIPT:',
        ];

        $usedPaths = [];

        foreach ($scripts as $script) {
            $folder = Str::slug($script->categoryLabel()) ?: $script->category;
            $filename = Script::sanitizeFilename($script->filename, $script->slug);
            $entryPath = "{$folder}/{$filename}";

            // Pastikan tidak ada tabrakan path di dalam arsip
            if (isset($usedPaths[$entryPath])) {
                $base = preg_replace('/\.bat$/i', '', $filename) ?? $script->slug;
                $entryPath = "{$folder}/{$base}-{$script->id}.bat";
            }
            $usedPaths[$entryPath] = true;

            $zip->addFromString($entryPath, $script->contentWithCrlf());

            $adminTag = $script->requires_admin ? ' [Run as Admin]' : '';
            $readmeLines[] = "- {$entryPath}{$adminTag} : {$script->title}";
        }

        $zip->addFromString('README-CARA-PAKAI.txt', implode("\r\n", $readmeLines)."\r\n");
        $zip->close();

        return response()
            ->download($zipPath, 'it-support-toolkit-scripts.zip', [
                'Content-Type' => 'application/zip',
                'X-Content-Type-Options' => 'nosniff',
            ])
            ->deleteFileAfterSend(true);
    }
}
