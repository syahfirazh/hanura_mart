<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>{{ $title }}</title>
<style>
    * { box-sizing: border-box; }
    body {
        font-family: DejaVu Sans, Arial, sans-serif;
        font-size: 9.5px;
        color: #1f2937;
        margin: 18px 20px;
        background: #ffffff;
    }
    .header-box {
        border-bottom: 3px solid #143326;
        padding-bottom: 10px;
        margin-bottom: 14px;
    }
    .header-table {
        width: 100%;
        border-collapse: collapse;
    }
    .header-table td {
        border: 0 !important;
        padding: 0 !important;
        vertical-align: middle;
        background: transparent !important;
    }
    .brand-row img {
        height: 40px;
        width: auto;
        vertical-align: middle;
        margin-right: 6px;
    }
    .brand-circle {
        border-radius: 50%;
    }
    h1 {
        font-size: 15px;
        margin: 0 0 3px;
        color: #143326;
        letter-spacing: 0.2px;
    }
    .meta {
        font-size: 8.5px;
        color: #6b7280;
        margin: 0;
    }
    .summary-pill {
        display: inline-block;
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        color: #143326;
        padding: 5px 10px;
        border-radius: 8px;
        font-size: 8.5px;
        font-weight: bold;
    }
    table.data-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }
    table.data-table th, table.data-table td {
        border: 1px solid #cbd5e1;
        padding: 7px 8px;
        vertical-align: middle;
        word-wrap: break-word;
    }
    table.data-table th {
        background: #143326;
        color: #ffffff;
        font-size: 8px;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        text-align: center;
    }
    table.data-table tbody tr:nth-child(even) td {
        background: #f8fafc;
    }
    .ktp-img {
        width: 92px;
        height: 58px;
        object-fit: cover;
        border-radius: 5px;
        border: 1px solid #cbd5e1;
        display: block;
        margin: 0 auto;
    }
    .no-ktp {
        display: inline-block;
        font-size: 8px;
        color: #9ca3af;
        font-style: italic;
    }
    .badge {
        display: inline-block;
        padding: 3px 8px;
        border-radius: 999px;
        font-size: 8px;
        font-weight: bold;
        white-space: nowrap;
    }
    .ok { background: #dcfce7; color: #166534; }
    .warn { background: #fef3c7; color: #92400e; }
    .bad { background: #fee2e2; color: #991b1b; }
    .note-text {
        font-size: 8.5px;
        color: #334155;
        line-height: 1.35;
    }
    .sub-muted {
        color: #64748b;
        font-size: 8px;
        display: block;
        margin-top: 2px;
    }
    .btn-print {
        background: #143326;
        color: #ffffff;
        border: 0;
        padding: 7px 14px;
        border-radius: 8px;
        font-size: 11px;
        font-weight: bold;
        cursor: pointer;
        margin-bottom: 12px;
    }
    @media print {
        body { margin: 10px; }
        .no-print { display: none !important; }
    }
</style>
</head>
<body>
@if (!empty($printMode))
    <div class="no-print">
        <button type="button" class="btn-print" onclick="window.print()">Cetak / Simpan sebagai PDF</button>
    </div>
@endif

<div class="header-box">
    <table class="header-table">
        <tr>
            <td style="width: 170px;" class="brand-row">
                @if (!empty($logos['hanura']))
                    <img src="{{ $logos['hanura'] }}" alt="Logo Hanura">
                @endif
                @if (!empty($logos['gph']))
                    <img src="{{ $logos['gph'] }}" alt="Logo GPH" class="brand-circle">
                @endif
                @if (!empty($logos['gpn']))
                    <img src="{{ $logos['gpn'] }}" alt="Logo GPN" class="brand-circle">
                @endif
            </td>
            <td>
                <h1>{{ $title }}</h1>
                <p class="meta">Gerai Pangan Nurani · Dicetak pada: {{ $generated }}</p>
            </td>
            <td style="width: 165px; text-align: right;">
                <span class="summary-pill">Total Data: {{ count($items) }} Warga</span>
            </td>
        </tr>
    </table>
</div>

<table class="data-table">
    <thead>
        <tr>
            <th style="width: 36px;">No</th>
            <th style="width: 106px;">Foto KTP</th>
            <th style="width: 150px;">Nama Warga</th>
            <th style="width: 125px;">NIK</th>
            <th style="width: 105px;">No. Telepon</th>
            <th style="width: 95px;">Validasi KTP</th>
            <th style="width: 175px;">Catatan</th>
            <th style="width: 130px;">Asal PAC / Dapil</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($items as $idx => $item)
            @php($w = $item['warga'])
            @php($profile = $w->pac?->pacProfile)
            @php($badgeClass = $w->ktp_status === 'verified' ? 'ok' : ($w->ktp_status === 'rejected' ? 'bad' : 'warn'))
            <tr>
                <td style="text-align: center; font-weight: bold;">{{ $idx + 1 }}</td>
                <td style="text-align: center;">
                    @if (!empty($item['ktp_src']))
                        <img src="{{ $item['ktp_src'] }}" alt="KTP {{ $w->name }}" class="ktp-img">
                    @else
                        <span class="no-ktp">Tidak ada</span>
                    @endif
                </td>
                <td>
                    <b>{{ $w->name }}</b>
                    <span class="sub-muted">{{ $w->is_repeat ? 'Berulang' : 'Warga Baru' }}</span>
                </td>
                <td style="text-align: center; font-family: DejaVu Sans Mono, monospace; font-size: 8.5px;">
                    {{ $w->nik ?: '-' }}
                </td>
                <td style="text-align: center;">{{ $w->phone ?: '-' }}</td>
                <td style="text-align: center;">
                    <span class="badge {{ $badgeClass }}">{{ $w->ktp_status_label }}</span>
                </td>
                <td class="note-text">{{ $item['catatan'] ?? '-' }}</td>
                <td>
                    <b>{{ $profile?->pac_name ?? ($w->pac?->name ?? '-') }}</b>
                    <span class="sub-muted">{{ $profile?->dapil?->name ?? '-' }}</span>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8" style="text-align: center; padding: 18px; color: #6b7280;">
                    Tidak ada data warga sesuai filter.
                </td>
            </tr>
        @endforelse
    </tbody>
</table>
</body>
</html>