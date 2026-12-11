<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\Document;
use App\Models\ExternalTool;
use App\Models\Script;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PortabilityController extends Controller
{
    /**
     * Kunci pengaturan standar yang aman diekspor sebagai template (tidak membawa profil spesifik kantor lama).
     *
     * @var list<string>
     */
    private const PORTABLE_SETTING_KEYS = [
        'timezone',
        'currency',
        'date_format',
        'prefix_pr',
        'prefix_report',
        'prefix_sop',
        'hostname_standard',
    ];

    public function index(): View
    {
        return view('admin.portability', [
            'counts' => [
                'scripts' => Script::query()->count(),
                'documents' => Document::query()->count(),
                'tools' => ExternalTool::query()->count(),
            ],
        ]);
    }

    /**
     * Unduh paket portable JSON (Script Library, Template KB/SOP, Katalog Aplikasi, dan Standar Penomoran)
     * tanpa data operasional/user/PR perusahaan lama.
     */
    public function export(Request $request): StreamedResponse
    {
        $includeScripts = $request->boolean('include_scripts', true);
        $includeDocs = $request->boolean('include_documents', true);
        $includeTools = $request->boolean('include_tools', true);
        $includeSettings = $request->boolean('include_settings', true);

        $payload = [
            'format' => 'it-support-toolkit-portable',
            'version' => 1,
            'exported_at' => now()->toIso8601String(),
            'data' => [],
        ];

        if ($includeSettings) {
            $settings = [];
            foreach (self::PORTABLE_SETTING_KEYS as $key) {
                $value = AppSetting::getValue($key);
                if ($value !== null) {
                    $settings[$key] = $value;
                }
            }
            $payload['data']['settings'] = $settings;
        }

        if ($includeScripts) {
            $payload['data']['scripts'] = Script::query()
                ->orderBy('category')
                ->orderBy('title')
                ->get([
                    'title',
                    'slug',
                    'filename',
                    'category',
                    'description',
                    'content',
                    'requires_admin',
                    'usage_notes',
                    'is_pinned',
                ])
                ->toArray();
        }

        if ($includeDocs) {
            $payload['data']['documents'] = Document::query()
                ->orderBy('type')
                ->orderBy('title')
                ->get([
                    'type',
                    'title',
                    'slug',
                    'category',
                    'summary',
                    'content',
                    'version',
                    'status',
                ])
                ->toArray();
        }

        if ($includeTools) {
            $payload['data']['external_tools'] = ExternalTool::query()
                ->orderBy('category')
                ->orderBy('name')
                ->get([
                    'name',
                    'category',
                    'platform',
                    'url',
                    'description',
                    'is_free',
                    'notes',
                ])
                ->toArray();
        }

        $filename = 'it-toolkit-portable-'.now()->format('Ymd-His').'.json';
        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return response()->streamDownload(function () use ($json): void {
            echo $json;
        }, $filename, [
            'Content-Type' => 'application/json; charset=UTF-8',
        ]);
    }

    /**
     * Impor paket portable JSON secara idempoten (aman jika dijalankan ulang).
     */
    public function import(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $request->validate([
            'bundle' => ['required', 'file', 'max:5120', 'mimes:json,txt'],
        ], [
            'bundle.required' => 'Pilih file JSON paket portable terlebih dahulu.',
            'bundle.mimes' => 'File harus berformat JSON.',
        ]);

        $raw = file_get_contents($request->file('bundle')->getRealPath());
        $decoded = is_string($raw) ? json_decode($raw, true) : null;

        if (
            ! is_array($decoded)
            || ($decoded['format'] ?? null) !== 'it-support-toolkit-portable'
            || ! is_array($decoded['data'] ?? null)
        ) {
            return back()->withErrors([
                'bundle' => 'Format file tidak dikenali sebagai paket portable IT Support Toolkit.',
            ]);
        }

        $data = $decoded['data'];
        $stats = ['settings' => 0, 'scripts' => 0, 'documents' => 0, 'tools' => 0];
        $userId = $request->user()?->id;

        if (is_array($data['settings'] ?? null)) {
            foreach ($data['settings'] as $key => $value) {
                if (in_array($key, self::PORTABLE_SETTING_KEYS, true) && is_string($value) && trim($value) !== '') {
                    AppSetting::setValue($key, trim($value));
                    $stats['settings']++;
                }
            }
        }

        if (is_array($data['scripts'] ?? null)) {
            foreach ($data['scripts'] as $item) {
                if (! is_array($item) || empty($item['title']) || empty($item['filename']) || empty($item['content'])) {
                    continue;
                }

                $category = array_key_exists((string) ($item['category'] ?? ''), Script::CATEGORIES)
                    ? (string) $item['category']
                    : 'system';

                $filename = Script::sanitizeFilename((string) $item['filename'], (string) $item['title']);
                $slug = ! empty($item['slug']) ? (string) $item['slug'] : Script::generateUniqueSlug((string) $item['title']);

                Script::query()->updateOrCreate(
                    ['slug' => $slug],
                    [
                        'title' => mb_substr(trim((string) $item['title']), 0, 150),
                        'filename' => $filename,
                        'category' => $category,
                        'description' => trim((string) ($item['description'] ?? 'Script utilitas IT Support.')),
                        'content' => (string) $item['content'],
                        'requires_admin' => (bool) ($item['requires_admin'] ?? false),
                        'usage_notes' => isset($item['usage_notes']) ? (string) $item['usage_notes'] : null,
                        'is_pinned' => (bool) ($item['is_pinned'] ?? false),
                    ]
                );
                $stats['scripts']++;
            }
        }

        if (is_array($data['documents'] ?? null)) {
            foreach ($data['documents'] as $item) {
                if (! is_array($item) || empty($item['title']) || empty($item['content'])) {
                    continue;
                }

                $type = array_key_exists((string) ($item['type'] ?? ''), Document::TYPES)
                    ? (string) $item['type']
                    : Document::TYPE_KB;
                $category = array_key_exists((string) ($item['category'] ?? ''), Document::CATEGORIES)
                    ? (string) $item['category']
                    : 'general';
                $status = array_key_exists((string) ($item['status'] ?? ''), Document::STATUSES)
                    ? (string) $item['status']
                    : 'published';

                $slug = ! empty($item['slug']) ? (string) $item['slug'] : Document::generateUniqueSlug((string) $item['title']);
                $existing = Document::query()->where('slug', $slug)->first();

                if ($existing) {
                    $existing->update([
                        'type' => $type,
                        'title' => mb_substr(trim((string) $item['title']), 0, 180),
                        'category' => $category,
                        'summary' => mb_substr(trim((string) ($item['summary'] ?? $item['title'])), 0, 400),
                        'content' => (string) $item['content'],
                        'version' => mb_substr(trim((string) ($item['version'] ?? '1.0')), 0, 20),
                        'status' => $status,
                        'updated_by_id' => $userId,
                    ]);
                } else {
                    Document::query()->create([
                        'doc_code' => Document::generateCode($type),
                        'type' => $type,
                        'title' => mb_substr(trim((string) $item['title']), 0, 180),
                        'slug' => $slug,
                        'category' => $category,
                        'summary' => mb_substr(trim((string) ($item['summary'] ?? $item['title'])), 0, 400),
                        'content' => (string) $item['content'],
                        'version' => mb_substr(trim((string) ($item['version'] ?? '1.0')), 0, 20),
                        'status' => $status,
                        'author_id' => $userId,
                        'updated_by_id' => $userId,
                    ]);
                }
                $stats['documents']++;
            }
        }

        if (is_array($data['external_tools'] ?? null)) {
            foreach ($data['external_tools'] as $item) {
                if (! is_array($item) || empty($item['name']) || empty($item['url'])) {
                    continue;
                }

                $url = trim((string) $item['url']);
                if (! filter_var($url, FILTER_VALIDATE_URL)) {
                    continue;
                }

                $category = array_key_exists((string) ($item['category'] ?? ''), ExternalTool::CATEGORIES)
                    ? (string) $item['category']
                    : 'system';

                ExternalTool::query()->updateOrCreate(
                    ['name' => mb_substr(trim((string) $item['name']), 0, 120)],
                    [
                        'category' => $category,
                        'platform' => mb_substr(trim((string) ($item['platform'] ?? 'Windows')), 0, 60),
                        'url' => mb_substr($url, 0, 255),
                        'description' => mb_substr(trim((string) ($item['description'] ?? '')), 0, 300),
                        'is_free' => (bool) ($item['is_free'] ?? true),
                        'notes' => isset($item['notes']) ? mb_substr(trim((string) $item['notes']), 0, 500) : null,
                    ]
                );
                $stats['tools']++;
            }
        }

        $auditLogger->record(
            action: 'updated',
            entityType: 'settings',
            entityId: null,
            entityLabel: 'Portabilitas',
            summary: sprintf(
                'Mengimpor paket portable (%d script, %d dokumen KB/SOP, %d aplikasi katalog, %d standar).',
                $stats['scripts'],
                $stats['documents'],
                $stats['tools'],
                $stats['settings'],
            ),
        );

        return redirect()
            ->route('admin.portability.index')
            ->with(
                'status',
                sprintf(
                    'Impor paket portable selesai: %d script, %d dokumen KB/SOP, %d aplikasi katalog, dan %d pengaturan standar.',
                    $stats['scripts'],
                    $stats['documents'],
                    $stats['tools'],
                    $stats['settings'],
                )
            );
    }
}
