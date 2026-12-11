@props(['counts'])

@php
    $supportStockTotal = ($counts['accessory'] ?? 0) + ($counts['component'] ?? 0) + ($counts['consumable'] ?? 0);
@endphp

<style>
    .itam-stat-card {
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 16px 18px;
        margin-bottom: 18px;
        text-decoration: none !important;
        color: #0f172a;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        transition: border-color 0.15s ease, box-shadow 0.15s ease, transform 0.12s ease;
    }
    .itam-stat-card:hover {
        border-color: #94a3b8;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.06);
        transform: translateY(-1px);
        color: #0f172a;
    }
    [data-theme="dark"] .itam-stat-card {
        background: #1e293b;
        border-color: #334155;
        color: #f8fafc;
    }
    [data-theme="dark"] .itam-stat-card:hover {
        border-color: #64748b;
        color: #ffffff;
    }
    [data-theme="dark"] .itam-stat-value {
        color: #f8fafc;
    }
    [data-theme="dark"] .itam-stat-label,
    [data-theme="dark"] .itam-stat-sub {
        color: #94a3b8;
    }
    [data-theme="dark"] .itam-stat-icon {
        background: #0f172a;
        color: #cbd5e1;
    }
    .itam-stat-label {
        font-size: 12px;
        font-weight: 600;
        color: #64748b;
        margin-bottom: 4px;
    }
    .itam-stat-value {
        font-size: 26px;
        font-weight: 700;
        line-height: 1.15;
        color: #0f172a;
    }
    .itam-stat-sub {
        font-size: 11px;
        color: #94a3b8;
        margin-top: 4px;
    }
    .itam-stat-icon {
        width: 44px;
        height: 44px;
        border-radius: 10px;
        background: #f1f5f9;
        color: #334155;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        flex-shrink: 0;
    }
    .itam-stat-card:hover .itam-stat-icon {
        background: #e2e8f0;
        color: #0f172a;
    }
    [data-theme="dark"] .itam-stat-card:hover .itam-stat-icon {
        background: #334155;
        color: #ffffff;
    }
</style>

{{-- Ringkasan Inventaris ITAM (Minimalis: 3 Pilar Inventaris) --}}
<div class="row">

    <div class="col-md-4 col-sm-6 col-xs-12">
        <a href="{{ route('hardware.index') }}" class="itam-stat-card">
            <div>
                <div class="itam-stat-label">Perangkat IT</div>
                <div class="itam-stat-value">{{ number_format(\App\Models\Asset::AssetsForShow()->count()) }}</div>
                <div class="itam-stat-sub">Lihat semua perangkat &rarr;</div>
            </div>
            <div class="itam-stat-icon" aria-hidden="true">
                <x-icon type="assets"/>
            </div>
        </a>
    </div>

    <div class="col-md-4 col-sm-6 col-xs-12">
        <a href="{{ route('licenses.index') }}" class="itam-stat-card">
            <div>
                <div class="itam-stat-label">Software &amp; Lisensi</div>
                <div class="itam-stat-value">{{ number_format($counts['license'] ?? 0) }}</div>
                <div class="itam-stat-sub">Kelola lisensi &amp; kuota &rarr;</div>
            </div>
            <div class="itam-stat-icon" aria-hidden="true">
                <x-icon type="licenses"/>
            </div>
        </a>
    </div>

    <div class="col-md-4 col-sm-12 col-xs-12">
        <a href="{{ route('accessories.index') }}" class="itam-stat-card" title="Aksesoris: {{ number_format($counts['accessory'] ?? 0) }} · Komponen: {{ number_format($counts['component'] ?? 0) }} · Habis Pakai: {{ number_format($counts['consumable'] ?? 0) }}">
            <div>
                <div class="itam-stat-label">Stok Pendukung</div>
                <div class="itam-stat-value">{{ number_format($supportStockTotal) }}</div>
                <div class="itam-stat-sub">Aks {{ number_format($counts['accessory'] ?? 0) }} · Komp {{ number_format($counts['component'] ?? 0) }} · BHP {{ number_format($counts['consumable'] ?? 0) }}</div>
            </div>
            <div class="itam-stat-icon" aria-hidden="true">
                <i class="fa-solid fa-boxes-stacked"></i>
            </div>
        </a>
    </div>

</div>
