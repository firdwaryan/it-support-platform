<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Department;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BastToolsController extends Controller
{
    public function generator(Request $request): View
    {
        $this->authorize('index', Asset::class);

        $params = array_merge($request->query(), ['embed' => '1']);
        $iframeUrl = url('bast/generator.html').'?'.http_build_query($params);

        return view('tools.generator', [
            'iframeUrl' => $iframeUrl,
        ]);
    }

    public function bastIndex(Request $request): View
    {
        $this->authorize('index', Asset::class);

        $q = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $query = $this->buildBastQuery($q);
        $handovers = $query
            ? $query->orderByDesc('h.handover_date')->orderByDesc('h.id')->paginate(20)->appends($request->query())
            : new LengthAwarePaginator([], 0, 20);

        return view('tools.bast-index', [
            'handovers' => $handovers,
            'q' => $q,
            'toolkitUrl' => rtrim((string) env('TOOLKIT_URL', 'http://127.0.0.1:8000'), '/'),
        ]);
    }

    public function bastExportCsv(Request $request): StreamedResponse
    {
        $this->authorize('index', Asset::class);

        $q = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $query = $this->buildBastQuery($q);
        $rows = $query ? $query->orderByDesc('h.handover_date')->orderByDesc('h.id')->get() : collect();
        $filename = 'bast-serah-terima-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Nomor BAST', 'Tanggal Serah Terima', 'Penerima', 'Jabatan',
                'Departemen', 'Lokasi', 'Diserahkan Oleh', 'Ringkasan Barang',
                'Catatan Kondisi', 'Nomor PR',
            ]);

            foreach ($rows as $row) {
                $safe = static function ($v): string {
                    $s = (string) ($v ?? '');
                    return ($s !== '' && in_array($s[0], ['=', '+', '-', '@', "\t", "\r"], true)) ? "'".$s : $s;
                };
                fputcsv($handle, array_map($safe, [
                    $row->handover_code,
                    $row->handover_date,
                    $row->recipient_name,
                    $row->recipient_title,
                    $row->department_name,
                    $row->location_name,
                    $row->handed_over_by_name,
                    $row->items_summary,
                    $row->condition_notes,
                    $row->pr_number,
                ]));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function bastExportXlsx(Request $request): StreamedResponse
    {
        $this->authorize('index', Asset::class);
        [$headers, $rows] = $this->buildBastExportData($request);

        return \App\Support\XlsxExporter::download(
            'bast-serah-terima-'.now()->format('Ymd-His').'.xlsx',
            'BAST Serah Terima',
            'DAFTAR BERITA ACARA SERAH TERIMA (BAST) — '.now()->format('d/m/Y'),
            $headers,
            $rows
        );
    }

    public function bastExportDocx(Request $request): StreamedResponse
    {
        $this->authorize('index', Asset::class);
        [$headers, $rows] = $this->buildBastExportData($request);

        return \App\Support\DocxExporter::download(
            'bast-serah-terima-'.now()->format('Ymd-His').'.docx',
            'Daftar Berita Acara Serah Terima (BAST)',
            $headers,
            $rows
        );
    }

    /**
     * @return array{0: list<string>, 1: list<list<string>>}
     */
    private function buildBastExportData(Request $request): array
    {
        $q = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $query = $this->buildBastQuery($q);
        $records = $query ? $query->orderByDesc('h.handover_date')->orderByDesc('h.id')->get() : collect();

        $headers = [
            'Nomor BAST', 'Tanggal Serah Terima', 'Penerima', 'Jabatan',
            'Departemen', 'Lokasi', 'Diserahkan Oleh', 'Ringkasan Barang',
            'Catatan Kondisi', 'Nomor PR',
        ];

        $rows = [];
        foreach ($records as $row) {
            $rows[] = [
                (string) ($row->handover_code ?? ''),
                (string) ($row->handover_date ?? ''),
                (string) ($row->recipient_name ?? ''),
                (string) ($row->recipient_title ?? ''),
                (string) ($row->department_name ?? ''),
                (string) ($row->location_name ?? ''),
                (string) ($row->handed_over_by_name ?? ''),
                (string) ($row->items_summary ?? ''),
                (string) ($row->condition_notes ?? ''),
                (string) ($row->pr_number ?? ''),
            ];
        }

        return [$headers, $rows];
    }

    private function buildBastQuery(string $q)
    {
        if (! Schema::hasTable('tk_procurement_handovers')) {
            return null;
        }

        $query = DB::table('tk_procurement_handovers as h')
            ->leftJoin('departments as d', 'd.id', '=', 'h.department_id')
            ->leftJoin('locations as l', 'l.id', '=', 'h.location_id')
            ->leftJoin('tk_purchase_requests as pr', 'pr.id', '=', 'h.purchase_request_id')
            ->select([
                'h.id',
                'h.handover_code',
                'h.handover_date',
                'h.recipient_name',
                'h.recipient_title',
                'h.handed_over_by_name',
                'h.items_summary',
                'h.condition_notes',
                'd.name as department_name',
                'l.name as location_name',
                'pr.id as pr_id',
                'pr.pr_number',
            ]);

        if ($q !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q).'%';
            $query->where(function ($sub) use ($like): void {
                $sub->where('h.handover_code', 'like', $like)
                    ->orWhere('h.recipient_name', 'like', $like)
                    ->orWhere('h.items_summary', 'like', $like)
                    ->orWhere('d.name', 'like', $like)
                    ->orWhere('l.name', 'like', $like)
                    ->orWhere('pr.pr_number', 'like', $like);
            });
        }

        return $query;
    }

    public function bastCreate(): View
    {
        $this->authorize('create', Asset::class);

        return view('tools.bast-form', [
            'handover' => null,
            'departments' => $this->activeDepartments(),
            'locations' => $this->activeLocations(),
            'purchaseRequests' => $this->purchaseRequestsList(),
            'defaultCode' => $this->generateHandoverCode(Carbon::today()),
        ]);
    }

    public function bastStore(Request $request): RedirectResponse
    {
        $this->authorize('create', Asset::class);

        if (! Schema::hasTable('tk_procurement_handovers')) {
            return redirect()->route('tools.bast.index')->with('error', 'Tabel BAST belum tersedia.');
        }

        $validated = $this->validateHandover($request);
        $date = Carbon::parse($validated['handover_date']);
        $code = trim((string) ($validated['handover_code'] ?? ''));
        if ($code === '') {
            $code = $this->generateHandoverCode($date);
        }

        DB::table('tk_procurement_handovers')->insert([
            'handover_code' => $code,
            'purchase_request_id' => ! empty($validated['purchase_request_id']) ? (int) $validated['purchase_request_id'] : null,
            'handover_date' => $date->toDateString(),
            'recipient_name' => $validated['recipient_name'],
            'recipient_title' => ! empty($validated['recipient_title']) ? $validated['recipient_title'] : null,
            'department_id' => ! empty($validated['department_id']) ? (int) $validated['department_id'] : null,
            'location_id' => ! empty($validated['location_id']) ? (int) $validated['location_id'] : null,
            'handed_over_by' => auth()->id(),
            'handed_over_by_name' => ! empty($validated['handed_over_by_name'])
                ? $validated['handed_over_by_name']
                : (trim((auth()->user()?->first_name ?? '').' '.(auth()->user()?->last_name ?? '')) ?: 'IT Support'),
            'items_summary' => $validated['items_summary'],
            'condition_notes' => ! empty($validated['condition_notes']) ? $validated['condition_notes'] : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('tools.bast.index')->with('success', "Dokumen BAST {$code} berhasil disimpan.");
    }

    public function bastEdit(int $id): View
    {
        $this->authorize('update', Asset::class);

        $handover = DB::table('tk_procurement_handovers')->where('id', $id)->first();
        abort_if(! $handover, 404);

        return view('tools.bast-form', [
            'handover' => $handover,
            'departments' => $this->activeDepartments(),
            'locations' => $this->activeLocations(),
            'purchaseRequests' => $this->purchaseRequestsList(),
            'defaultCode' => $handover->handover_code,
        ]);
    }

    public function bastUpdate(Request $request, int $id): RedirectResponse
    {
        $this->authorize('update', Asset::class);

        $existing = DB::table('tk_procurement_handovers')->where('id', $id)->first();
        abort_if(! $existing, 404);

        $validated = $this->validateHandover($request, $id);

        DB::table('tk_procurement_handovers')->where('id', $id)->update([
            'handover_code' => trim((string) (! empty($validated['handover_code']) ? $validated['handover_code'] : $existing->handover_code)),
            'purchase_request_id' => ! empty($validated['purchase_request_id']) ? (int) $validated['purchase_request_id'] : null,
            'handover_date' => Carbon::parse($validated['handover_date'])->toDateString(),
            'recipient_name' => $validated['recipient_name'],
            'recipient_title' => ! empty($validated['recipient_title']) ? $validated['recipient_title'] : null,
            'department_id' => ! empty($validated['department_id']) ? (int) $validated['department_id'] : null,
            'location_id' => ! empty($validated['location_id']) ? (int) $validated['location_id'] : null,
            'handed_over_by_name' => ! empty($validated['handed_over_by_name']) ? $validated['handed_over_by_name'] : $existing->handed_over_by_name,
            'items_summary' => $validated['items_summary'],
            'condition_notes' => ! empty($validated['condition_notes']) ? $validated['condition_notes'] : null,
            'updated_at' => now(),
        ]);

        return redirect()->route('tools.bast.index')->with('success', 'Dokumen BAST berhasil diperbarui.');
    }

    public function bastDestroy(int $id): RedirectResponse
    {
        $this->authorize('delete', Asset::class);

        $existing = DB::table('tk_procurement_handovers')->where('id', $id)->first();
        abort_if(! $existing, 404);

        DB::table('tk_procurement_handovers')->where('id', $id)->delete();

        return redirect()->route('tools.bast.index')->with('success', "Dokumen BAST {$existing->handover_code} berhasil dihapus.");
    }

    public function bastEditor(Request $request): View
    {
        $this->authorize('index', Asset::class);

        $params = array_merge($request->query(), ['embed' => '1']);
        $iframeUrl = url('bast/index.html').'?'.http_build_query($params);

        return view('tools.bast-editor', [
            'iframeUrl' => $iframeUrl,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateHandover(Request $request, ?int $ignoreId = null): array
    {
        $uniqueRule = $ignoreId
            ? 'nullable|string|max:60|unique:tk_procurement_handovers,handover_code,'.$ignoreId
            : 'nullable|string|max:60|unique:tk_procurement_handovers,handover_code';

        return $request->validate([
            'handover_code' => $uniqueRule,
            'handover_date' => 'required|date',
            'purchase_request_id' => 'nullable|integer',
            'recipient_name' => 'required|string|max:150',
            'recipient_title' => 'nullable|string|max:150',
            'department_id' => 'nullable|integer',
            'location_id' => 'nullable|integer',
            'handed_over_by_name' => 'nullable|string|max:150',
            'items_summary' => 'required|string|max:5000',
            'condition_notes' => 'nullable|string|max:2000',
        ]);
    }

    private function generateHandoverCode(Carbon $date): string
    {
        $prefix = 'BAST-'.$date->format('Ym').'-';
        $lastCode = Schema::hasTable('tk_procurement_handovers')
            ? DB::table('tk_procurement_handovers')
                ->where('handover_code', 'like', $prefix.'%')
                ->orderByDesc('handover_code')
                ->value('handover_code')
            : null;

        $seq = $lastCode ? ((int) substr((string) $lastCode, -3)) + 1 : 1;

        do {
            $candidate = $prefix.str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
            $seq++;
        } while (Schema::hasTable('tk_procurement_handovers')
            && DB::table('tk_procurement_handovers')->where('handover_code', $candidate)->exists());

        return $candidate;
    }

    private function activeDepartments()
    {
        $q = Department::query()->orderBy('name');
        if (Schema::hasColumn('departments', 'is_active')) {
            $q->where('is_active', true);
        }

        return $q->get(['id', 'name']);
    }

    private function activeLocations()
    {
        $q = Location::query()->orderBy('name');
        if (Schema::hasColumn('locations', 'is_active')) {
            $q->where('is_active', true);
        }

        return $q->get(['id', 'name']);
    }

    private function purchaseRequestsList()
    {
        if (! Schema::hasTable('tk_purchase_requests')) {
            return collect();
        }

        return DB::table('tk_purchase_requests')
            ->orderByDesc('id')
            ->limit(100)
            ->get(['id', 'pr_number', 'title']);
    }
}
