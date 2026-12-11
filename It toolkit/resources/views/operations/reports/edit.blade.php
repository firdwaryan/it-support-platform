@extends('layouts.app', ['title' => 'Edit Laporan — ' . $report->report_code])

@section('content')
    <div class="mx-auto max-w-3xl space-y-6">
        <div class="flex items-start justify-between gap-4">
            <div>
                <div class="mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                    <a href="{{ route('operations.reports.index') }}" class="hover:underline" style="color: var(--text-secondary);">Diagnostic Reports</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <a href="{{ route('operations.reports.show', $report) }}" class="hover:underline" style="color: var(--text-secondary);">{{ $report->report_code }}</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <span>Edit</span>
                </div>
                <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                    Edit Laporan {{ $report->report_code }}
                </h1>
            </div>

            <x-ui.button variant="secondary" size="sm" :href="route('operations.reports.show', $report)">
                <x-ui.icon name="arrow-left" :size="14" />
                <span>Detail</span>
            </x-ui.button>
        </div>

        <form method="POST" action="{{ route('operations.reports.update', $report) }}">
            @csrf
            @method('PUT')
            @include('operations.reports._form', ['report' => $report, 'submitLabel' => 'Simpan Perubahan'])
        </form>
    </div>
@endsection
