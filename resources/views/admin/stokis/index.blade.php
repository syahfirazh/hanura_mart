@extends('layouts.panel')
@section('title', 'Stokis')
@section('heading', 'Manajemen Stokis / Gudang')
@section('subheading', 'Verifikasi pendaftaran, kirim barang dari DPC (tanpa pembayaran & terbit invoice), dan pantau gudang.')
@section('actions')
    <a href="{{ route('admin.stokis.ship') }}" class="btn-press bg-forest text-white px-5 py-3 rounded-2xl text-sm font-bold">
        <i class="fa-solid fa-truck-ramp-box mr-2"></i>Kirim ke Stokis
    </a>
    <a href="{{ route('admin.stokis.index', ['status' => 'pending']) }}" class="btn-press bg-amber-100 text-amber-800 px-5 py-3 rounded-2xl text-sm font-bold">Menunggu verifikasi</a>
    <a href="{{ route('admin.stokis.index') }}" class="btn-press bg-white border border-forest/10 px-5 py-3 rounded-2xl text-sm font-bold">Semua</a>
@endsection
@section('content')
<div class="flex items-center justify-end mb-3">
    @include('partials.per-page', ['id' => 'admin_stokis'])
</div>

<div class="bg-white rounded-[2rem] border border-forest/5 shadow-sm overflow-x-auto">
<table class="w-full text-sm min-w-[860px]"><thead class="bg-cream text-[11px] uppercase tracking-wider text-slate-500"><tr><th class="text-left p-4">Stokis / Gudang</th><th class="text-left">Wilayah</th><th class="text-left">Kontak</th><th>Pesanan Aktif</th><th>Status</th><th></th></tr></thead><tbody class="divide-y divide-forest/5">
@forelse ($stokis as $u)@php($w = $u->warehouse)
<tr class="hover:bg-cream/50"><td class="p-4"><b>{{ $w?->name }}</b><p class="text-xs text-slate-400">{{ $u->name }} · {{ $u->email }}</p></td><td>{{ $w?->district?->name }}<p class="text-xs text-slate-400">{{ $w?->dapil?->name }}</p></td>
    <td class="font-num">{{ \App\Support\Fmt::localPhone($w?->phone) }}</td><td class="text-center font-num">{{ $active[$w?->id] ?? 0 }}</td>
    <td class="text-center"><span class="text-[10px] font-extrabold px-2.5 py-1 rounded-full {{ $u->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">{{ $u->is_active ? 'Aktif' : 'Menunggu verifikasi' }}</span></td>
    <td class="p-4 text-right whitespace-nowrap">
        @if ($w)
            <a href="{{ route('admin.stokis.ship', ['warehouse_id' => $w->id]) }}" class="btn-press inline-block bg-amber-600 text-white text-xs font-bold px-3.5 py-2 rounded-xl mr-1">Kirim Barang</a>
        @endif
        <a href="{{ route('admin.stokis.show', $u) }}" class="btn-press inline-block bg-forest text-white text-xs font-bold px-3.5 py-2 rounded-xl">Detail</a>
        <form method="POST" action="{{ route('admin.stokis.verify', $u) }}" class="inline" data-confirm="{{ $u->is_active ? 'Nonaktifkan' : 'Verifikasi & aktifkan' }} stokis ini?">@csrf<button class="btn-press text-xs font-bold px-3.5 py-2 rounded-xl ml-1 {{ $u->is_active ? 'bg-slate-200 text-slate-600' : 'bg-hred text-white' }}">{{ $u->is_active ? 'Nonaktifkan' : 'Verifikasi' }}</button></form>
    </td></tr>
@empty<tr><td colspan="6" class="p-10 text-center text-slate-400">Tidak ada stokis.</td></tr>@endforelse</tbody></table></div>
<div class="mt-5">{{ $stokis->links() }}</div>
@endsection