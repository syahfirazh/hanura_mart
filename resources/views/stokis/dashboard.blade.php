@extends('layouts.panel')
@section('title', 'Dashboard Stokis')
@section('heading', 'Dashboard Gudang')
@section('subheading', $w->name . ' · ' . $w->district?->name . ' · ' . $w->dapil?->name)
@section('content')
<div class="grid grid-cols-2 lg:grid-cols-6 gap-4">
    @foreach ([['Total Pesanan', $stats['total'], 'fa-clipboard-list', 'bg-white'], ['Pesanan Baru', $stats['new'], 'fa-bell', $stats['new'] ? 'bg-amber-100 text-amber-800' : 'bg-white'], ['Diterima', $stats['received'], 'fa-inbox', 'bg-white'], ['Diproses', $stats['processing'], 'fa-box-open', 'bg-white'], ['Dalam Pengiriman', $stats['shipping'], 'fa-truck-fast', 'bg-white'], ['Selesai', $stats['delivered'], 'fa-circle-check', 'bg-emerald-50 text-emerald-700']] as [$t, $v, $ic, $c])
        <div class="rounded-[1.5rem] p-4 border border-forest/5 shadow-sm {{ $c }}"><div class="flex justify-between"><p class="text-[10px] font-extrabold uppercase tracking-wider opacity-70 leading-tight">{{ $t }}</p><i class="fa-solid {{ $ic }} opacity-50"></i></div><p class="font-display font-extrabold text-2xl mt-2 font-num">{{ $v }}</p></div>
    @endforeach
</div>

@if (!empty($dpcShipments) && $dpcShipments->count() > 0)
<div class="mt-6 rounded-[2rem] bg-emerald-50 border border-emerald-200 p-5 shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
        <div class="flex items-center gap-2.5">
            <span class="inline-flex items-center justify-center w-9 h-9 rounded-2xl bg-forest text-white text-sm">
                <i class="fa-solid fa-truck-ramp-box"></i>
            </span>
            <div>
                <h3 class="font-display font-extrabold text-base text-forest">
                    Pemberitahuan Kiriman Barang dari DPC ({{ $dpcShipments->count() }} invoice terbaru)
                </h3>
                <p class="text-xs text-emerald-900/75">Pengiriman langsung dari DPC tanpa pembayaran; stok gudang stokis otomatis bertambah.</p>
            </div>
        </div>
        <a href="{{ route('stokis.gudang.history', ['from_dpc' => 1]) }}" class="text-xs font-extrabold text-forest hover:underline">
            Lihat semua kiriman DPC →
        </a>
    </div>
    <div class="grid md:grid-cols-2 xl:grid-cols-3 gap-3">
        @foreach ($dpcShipments as $ship)
            <div class="bg-white rounded-2xl border border-emerald-200/80 p-3.5 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-extrabold font-num text-forest truncate">{{ $ship->number }}</p>
                    <p class="text-[11px] text-slate-500 font-num mt-0.5">{{ $ship->created_at?->format('d/m/Y H:i') }} · Total <b class="text-slate-800">{{ \App\Support\Fmt::num($ship->total_qty) }}</b> qty</p>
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

<div class="grid lg:grid-cols-3 gap-6 mt-6">
    <div class="lg:col-span-2 bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm">
        <div class="flex justify-between mb-3"><h3 class="font-display font-extrabold text-lg">Pesanan Terbaru</h3><a href="{{ route('stokis.orders') }}" class="text-xs font-bold text-deep hover:underline">Semua →</a></div>
        @forelse ($recent as $d)
            <a href="{{ route('stokis.orders.show', $d) }}" class="flex flex-wrap items-center justify-between gap-2 py-3 border-b border-forest/5 last:border-0 hover:bg-cream/50 rounded-xl px-2">
                <div><p class="font-bold font-num text-sm">{{ $d->order->invoice_no }}</p><p class="text-xs text-slate-500">{{ $d->order->user?->pacProfile?->pac_name }}</p></div>@include('partials.dist-badge', ['status' => $d->status])</a>
        @empty<p class="text-sm text-slate-400 py-6 text-center">Belum ada pesanan dari admin.</p>@endforelse
    </div>
    <div class="space-y-6">
        <div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm"><div class="flex justify-between mb-3"><h3 class="font-display font-extrabold text-lg">Stok Gudang</h3><a href="{{ route('stokis.stock') }}" class="text-xs font-bold text-deep hover:underline">Kelola →</a></div>
            @forelse ($stocks as $s)<div class="flex justify-between text-sm py-1.5"><span class="truncate pr-2">{{ $s->product?->name }}</span><b class="font-num">{{ $s->qty }}</b></div>@empty<p class="text-sm text-slate-400">Stok belum diisi. <a class="font-bold text-deep underline" href="{{ route('stokis.stock') }}">Tambah stok</a></p>@endforelse</div>
        <div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm"><h3 class="font-display font-extrabold text-lg mb-3">Aktivitas Terbaru</h3>
            @forelse ($activity as $h)<div class="py-1.5"><p class="text-xs font-bold">{{ \App\Models\DistributionOrder::labelFor($h->to_status) }}</p><p class="text-[10px] text-slate-400">{{ $h->created_at->format('d/m H:i') }} · {{ $h->user?->name }}</p></div>@empty<p class="text-sm text-slate-400">Belum ada aktivitas.</p>@endforelse</div>
    </div>
</div>
@endsection