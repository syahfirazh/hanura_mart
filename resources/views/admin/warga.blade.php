@extends('layouts.panel')
@section('title', 'Data Warga')
@section('heading', 'Data Warga')
@section('subheading', 'Daftar warga per transaksi/dokumen PAC, NIK transparan, validasi foto KTP, & rekap warga unik.')
@section('actions')
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.warga.pdf', request()->query()) }}" class="btn-press bg-rose-700 text-white px-4 py-3 rounded-2xl text-sm font-bold">
            <i class="fa-solid fa-file-pdf mr-2"></i>Export PDF
        </a>
        <a href="{{ route('admin.warga.excel', request()->query()) }}" class="btn-press bg-emerald-700 text-white px-5 py-3 rounded-2xl text-sm font-bold">
            <i class="fa-solid fa-file-excel mr-2"></i>Export Excel
        </a>
    </div>
@endsection
@section('content')
<div class="grid lg:grid-cols-12 gap-4 mb-5">
    <div class="lg:col-span-3 rounded-[1.75rem] p-5 bg-forest text-white">
        <p class="text-[11px] font-extrabold uppercase tracking-wider opacity-70">Total Warga Unik (Keseluruhan)</p>
        <p class="font-display font-extrabold text-3xl mt-2 font-num">{{ \App\Support\Fmt::num($total) }}</p>
        <p class="text-[11px] text-sage mt-1">Warga berulang tetap dihitung 1 orang.</p>
    </div>
    <div class="lg:col-span-3 rounded-[1.75rem] p-5 bg-white border border-forest/10 shadow-sm">
        <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Warga Unik Sesuai Filter</p>
        <p class="font-display font-extrabold text-3xl mt-2 font-num text-forest">{{ \App\Support\Fmt::num($uniqueTotal ?? $warga->total()) }}</p>
        <p class="text-[11px] text-slate-500 mt-1">Total entri/transaksi tercatat: <b class="font-num">{{ \App\Support\Fmt::num($recordsCount ?? $warga->total()) }}</b></p>
    </div>
    <div class="lg:col-span-6 bg-white rounded-[1.75rem] p-5 border border-forest/5 shadow-sm">
        <p class="text-xs font-extrabold uppercase tracking-wider text-slate-400 mb-2">Dokumen / Transaksi Terbaru</p>
        @forelse ($imports as $im)
            <div class="flex flex-wrap items-center justify-between gap-2 py-1.5 text-sm border-b border-forest/5 last:border-0">
                <span class="font-bold truncate max-w-[40%]">{{ $im->original_name }}</span>
                <span class="text-slate-500">{{ $im->user?->pacProfile?->pac_name }}</span>
                <span class="font-num">{{ $im->valid_rows }} warga</span>
                <a href="{{ route('admin.warga.file', $im) }}" class="text-xs font-bold text-deep hover:underline"><i class="fa-solid fa-download mr-1"></i>Berkas asli</a>
            </div>
        @empty
            <p class="text-sm text-slate-400">Belum ada dokumen.</p>
        @endforelse
    </div>
</div>

<form class="bg-white rounded-[2rem] p-5 border border-forest/5 shadow-sm grid md:grid-cols-12 gap-3 mb-5">
    <input name="q" value="{{ request('q') }}" placeholder="Cari nama / telepon warga…" class="fm-input md:col-span-3">
    <select name="pac_id" class="fm-input md:col-span-3">
        <option value="">Semua PAC</option>
        @foreach ($pacs as $u)
            <option value="{{ $u->id }}" @selected(request('pac_id') == $u->id)>
                {{ $u->pacProfile?->pac_name ?? $u->name }} ({{ $u->pacProfile?->dapil?->name ?? 'Tanpa Dapil' }})
            </option>
        @endforeach
    </select>
    <select name="dapil_id" class="fm-input md:col-span-2">
        <option value="">Semua Dapil PAC</option>
        @foreach ($dapils as $d)
            <option value="{{ $d->id }}" @selected(request('dapil_id') == $d->id)>{{ $d->name }}</option>
        @endforeach
    </select>
    <select name="district_id" class="fm-input md:col-span-2">
        <option value="">Semua Kecamatan</option>
        @foreach ($districts as $k)
            <option value="{{ $k->id }}" @selected(request('district_id') == $k->id)>{{ $k->name }}</option>
        @endforeach
    </select>
    <select name="repeat_status" class="fm-input md:col-span-2">
        <option value="">Semua Status Warga</option>
        <option value="new" @selected(request('repeat_status') === 'new')>Warga Baru</option>
        <option value="repeat" @selected(request('repeat_status') === 'repeat')>Sudah Terdaftar (Berulang)</option>
    </select>
    <select name="ktp_status" class="fm-input md:col-span-2">
        <option value="">Semua Validasi KTP</option>
        <option value="pending" @selected(request('ktp_status') === 'pending')>Menunggu Cek</option>
        <option value="verified" @selected(request('ktp_status') === 'verified')>Terverifikasi</option>
        <option value="rejected" @selected(request('ktp_status') === 'rejected')>Ditolak</option>
    </select>
    <select name="import_id" class="fm-input md:col-span-3">
        <option value="">Semua Dokumen / Transaksi</option>
        @foreach ($allImports ?? [] as $imp)
            <option value="{{ $imp->id }}" @selected(request('import_id') == $imp->id)>
                #{{ $imp->id }} — {{ $imp->original_name }} ({{ $imp->user?->pacProfile?->pac_name ?? $imp->user?->name }})
            </option>
        @endforeach
    </select>
    <select name="source" class="fm-input md:col-span-2">
        <option value="">Semua sumber</option>
        @foreach ($sources as $src)
            <option value="{{ $src }}" @selected(request('source') === $src)>{{ $src }}</option>
        @endforeach
    </select>
    <div class="md:col-span-5 flex justify-end gap-2">
        <a href="{{ route('admin.warga') }}" class="btn-press bg-cream text-slate-600 px-4 py-2.5 rounded-2xl text-xs font-bold">Reset</a>
        <button class="btn-press bg-forest text-white px-6 py-2.5 rounded-2xl text-xs font-bold">Terapkan Filter</button>
    </div>
</form>

<div class="flex items-center justify-end mb-3">
    @include('partials.per-page', ['id' => 'admin_warga'])
</div>

<div class="bg-white rounded-[2rem] border border-forest/5 shadow-sm overflow-x-auto">
<table class="w-full text-sm min-w-[1140px]"><thead class="bg-cream text-[11px] uppercase tracking-wider text-slate-500"><tr>
    <th class="text-left p-4">Foto KTP</th>
    <th class="text-left">Nama</th>
    <th class="text-left">NIK</th>
    <th class="text-left">Telepon</th>
    <th class="text-left">Status</th>
    <th class="text-left">PAC</th>
    <th class="text-left">Dapil PAC</th>
    <th class="text-left">Validasi KTP</th>
    <th class="text-left">Aksi Admin</th>
</tr></thead><tbody class="divide-y divide-forest/5">
@forelse ($warga as $w)
@php($profile = $w->pac?->pacProfile)
<tr class="hover:bg-cream/50 align-top">
    <td class="p-3">
        @if ($w->ktp_path)
            <a href="{{ route('admin.warga.ktp', $w) }}" target="_blank" class="inline-block group">
                <img src="{{ route('admin.warga.ktp', $w) }}" alt="KTP {{ $w->name }}" class="h-12 w-20 object-cover rounded-xl border border-forest/15 group-hover:scale-105 transition">
                <span class="block text-[10px] font-bold text-deep mt-1">Buka Foto</span>
            </a>
        @else
            <span class="text-xs text-red-500 font-semibold">Belum ada</span>
        @endif
    </td>
    <td class="p-4 font-bold">{{ $w->name }}</td>
    <td class="font-num text-slate-700 pt-4">{{ $w->nik ?: '-' }}</td>
    <td class="font-num pt-4">{{ $w->phone }}</td>
    <td class="pt-4">
        @if ($w->is_repeat)
            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800">
                Berulang ke-{{ max(2, (int) ($w->repeat_count ?? 2)) }}
            </span>
        @else
            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800">
                Warga Baru
            </span>
        @endif
    </td>
    <td class="pt-4"><b>{{ $profile?->pac_name ?? '-' }}</b><p class="text-xs text-slate-400">{{ $profile?->district?->name ?? '-' }}</p></td>
    <td class="text-xs font-semibold pt-4">{{ $profile?->dapil?->name ?? '-' }}</td>
    <td class="pt-4">
        @php($ktpBadge = $w->ktp_status === 'verified' ? 'bg-emerald-100 text-emerald-800' : ($w->ktp_status === 'rejected' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800'))
        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold {{ $ktpBadge }}">{{ $w->ktp_status_label }}</span>
        @if ($w->ktp_note)
            <p class="text-[11px] text-slate-500 mt-1 max-w-[180px]">{{ $w->ktp_note }}</p>
        @endif
    </td>
    <td class="p-3">
        <form method="POST" action="{{ route('admin.warga.ktp.verify', $w) }}" class="space-y-1.5 min-w-[210px]">
            @csrf
            <input type="text" name="ktp_note" value="{{ $w->ktp_note }}" placeholder="Catatan / alasan tolak…" class="fm-input !py-1.5 !px-2.5 text-xs">
            <div class="flex items-center gap-1.5">
                <button type="submit" name="ktp_status" value="verified" class="btn-press bg-emerald-700 text-white text-[11px] font-bold px-2.5 py-1.5 rounded-lg">Valid</button>
                <button type="submit" name="ktp_status" value="rejected" class="btn-press bg-red-600 text-white text-[11px] font-bold px-2.5 py-1.5 rounded-lg">Tolak</button>
            </div>
        </form>
    </td>
</tr>
@empty<tr><td colspan="9" class="p-10 text-center text-slate-400">Belum ada data warga.</td></tr>@endforelse</tbody></table></div>
<div class="mt-5">{{ $warga->links() }}</div>
@endsection