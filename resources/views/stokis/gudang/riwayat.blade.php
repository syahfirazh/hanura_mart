@extends('layouts.panel')
@section('title', 'Riwayat Gudang')
@section('heading', 'Riwayat Gudang & Invoice Stokis')
@section('subheading', 'Seluruh dokumen barang masuk (termasuk invoice kiriman DPC tanpa pembayaran) dan barang keluar ke PAC, lalu cetak ulang bukti.')
@section('actions')<a href="{{ route('stokis.gudang') }}" class="btn-press bg-deep text-white px-5 py-3 rounded-2xl text-sm font-bold"><i class="fa-solid fa-cart-flatbed mr-2"></i>Kasir Gudang</a>@endsection
@section('content')
@if (!empty($dpcShipments) && $dpcShipments->count() > 0)
<div class="mb-5 rounded-[2rem] bg-emerald-50 border border-emerald-200 p-4 md:p-5 shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
        <div class="flex items-center gap-2.5">
            <span class="inline-flex items-center justify-center w-9 h-9 rounded-2xl bg-forest text-white text-sm">
                <i class="fa-solid fa-bell"></i>
            </span>
            <div>
                <h3 class="font-display font-extrabold text-sm md:text-base text-forest">
                    Pemberitahuan Kiriman Barang dari DPC ({{ $dpcShipments->count() }} invoice terbaru)
                </h3>
                <p class="text-xs text-emerald-900/75">Barang masuk langsung dari DPC tanpa pembayaran; stok gudang stokis otomatis bertambah.</p>
            </div>
        </div>
        <a href="{{ route('stokis.gudang.history', ['from_dpc' => 1]) }}" class="text-xs font-extrabold text-forest hover:underline">
            Filter khusus kiriman DPC →
        </a>
    </div>
    <div class="grid md:grid-cols-2 xl:grid-cols-3 gap-2.5">
        @foreach ($dpcShipments as $ship)
            <div class="bg-white rounded-2xl border border-emerald-200/80 p-3 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-extrabold font-num text-forest truncate">{{ $ship->number }}</p>
                    <p class="text-[11px] text-slate-500 font-num">{{ $ship->created_at?->format('d/m/Y H:i') }} · Total <b class="text-slate-800">{{ \App\Support\Fmt::num($ship->total_qty) }}</b> qty</p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <a href="{{ route('stokis.gudang.doc', $ship) }}" target="_blank" class="btn-press bg-forest text-white text-[11px] font-bold px-3 py-1.5 rounded-xl">
                        Invoice
                    </a>
                    <a href="{{ route('stokis.gudang.doc.pdf', $ship) }}" class="btn-press bg-gold text-forest text-[11px] font-bold px-2.5 py-1.5 rounded-xl">
                        PDF
                    </a>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endif

<form class="bg-white rounded-[2rem] p-5 border border-forest/5 shadow-sm grid md:grid-cols-12 gap-3 mb-5">
    <input name="q" value="{{ request('q') }}" placeholder="No. dokumen / nama PAC…" class="fm-input md:col-span-3">
    <select name="type" class="fm-input md:col-span-2"><option value="">Semua jenis</option><option value="out" @selected(request('type') === 'out')>Barang keluar</option><option value="in" @selected(request('type') === 'in')>Barang masuk</option></select>
    <select name="dest" class="fm-input md:col-span-2"><option value="">Semua tujuan</option><option value="pac" @selected(request('dest') === 'pac')>PAC</option></select>
    <input type="date" name="from" value="{{ request('from') }}" class="fm-input md:col-span-2"><input type="date" name="to" value="{{ request('to') }}" class="fm-input md:col-span-2">
    <button class="btn-press md:col-span-1 bg-forest text-white rounded-2xl font-bold">Cari</button>
    @if (request('from_dpc'))
        <input type="hidden" name="from_dpc" value="1">
    @endif
</form>

<div class="flex items-center justify-end mb-3">
    @include('partials.per-page', ['id' => 'stokis_gudang_riwayat'])
</div>

<div class="bg-white rounded-[2rem] border border-forest/5 shadow-sm overflow-x-auto"><table class="w-full text-sm min-w-[820px]"><thead class="bg-cream text-[11px] uppercase tracking-wider text-slate-500"><tr><th class="text-left p-4">No. Dokumen</th><th class="text-left">Tanggal</th><th>Jenis</th><th class="text-left">Tujuan / Asal</th><th class="text-left">Ref. Pesanan</th><th>Item</th><th>Qty</th><th></th></tr></thead><tbody class="divide-y divide-forest/5">
@forelse ($docs as $d)
<tr class="hover:bg-cream/50"><td class="p-4 font-bold font-num">{{ $d->number }}</td><td class="text-xs font-num">{{ $d->created_at->format('d/m/Y H:i') }}</td>
    <td class="text-center"><span class="text-[10px] font-extrabold px-2.5 py-1 rounded-full {{ $d->type === 'in' ? 'bg-sky-100 text-sky-700' : 'bg-orange-100 text-orange-700' }}">{{ $d->type_label }}</span></td>
    <td>
        <span class="font-bold">{{ $d->destination_label }}</span>
        @if ($d->destination_type === 'pac')
            <span class="ml-1 text-[10px] font-extrabold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700">PAC</span>
        @elseif ($d->type === 'in' && str_starts_with((string) $d->number, 'INV-DPC-'))
            <span class="ml-1 text-[10px] font-extrabold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700">KIRIMAN DPC</span>
        @endif
    </td>
    <td class="text-xs font-num">{{ $d->distribution?->order?->invoice_no ?? '—' }}</td><td class="text-center font-num">{{ $d->items_count }}</td><td class="text-center font-num font-bold">{{ $d->total_qty }}</td>
    <td class="p-4 text-right whitespace-nowrap"><a href="{{ route('stokis.gudang.doc', $d) }}" target="_blank" class="btn-press inline-block bg-forest text-white text-xs font-bold px-3.5 py-2 rounded-xl"><i class="fa-solid fa-print mr-1"></i>Cetak</a>
        <a href="{{ route('stokis.gudang.doc.pdf', $d) }}" class="btn-press inline-block bg-gold text-forest text-xs font-bold px-3.5 py-2 rounded-xl">PDF</a></td></tr>
@empty<tr><td colspan="8" class="p-10 text-center text-slate-400">Belum ada dokumen gudang.</td></tr>@endforelse</tbody></table></div>
<div class="mt-5">{{ $docs->links() }}</div>
@endsection