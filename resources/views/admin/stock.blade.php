@extends('layouts.panel')
@section('title', 'Stok')
@section('heading', 'Stok Toko & Gudang')
@section('subheading', 'Stok toko dipakai penjualan online & POS. Stok gudang dikelola masing-masing stokis (distribusi borongan).')
@section('content')
<form class="bg-white rounded-[2rem] p-5 border border-forest/5 shadow-sm flex flex-wrap gap-3 mb-5">
    <input name="q" value="{{ request('q') }}" placeholder="Cari produk…" class="fm-input flex-1 min-w-[200px]">
    <label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="low" value="1" @checked(request('low')) onchange="this.form.submit()" class="accent-forest w-4 h-4">Menipis saja</label>
    <button class="btn-press bg-forest text-white px-6 rounded-2xl font-bold">Cari</button></form>

<div class="flex items-center justify-end mb-3">
    @include('partials.per-page', ['id' => 'admin_stock'])
</div>

<div class="bg-white rounded-[2rem] border border-forest/5 shadow-sm overflow-x-auto">
<table class="w-full text-sm min-w-[720px]"><thead class="bg-cream text-[11px] uppercase tracking-wider text-slate-500"><tr><th class="text-left p-4">Produk</th><th class="text-left">Kategori</th><th>Stok Toko</th><th>Min.</th><th>Stok Gudang (total)</th><th>Atur Stok Toko</th></tr></thead><tbody class="divide-y divide-forest/5">
@foreach ($products as $p)
<tr><td class="p-4"><div class="flex items-center gap-3"><img src="{{ $p->image_url }}" class="w-10 h-10 rounded-xl object-cover" alt=""><a href="{{ route('admin.products.show', $p) }}" class="font-bold hover:text-deep">{{ $p->name }}</a></div></td><td>{{ $p->category->name }}</td>
    <td class="text-center"><span class="px-3 py-1 rounded-full text-xs font-extrabold font-num {{ $p->stock < 1 ? 'bg-red-100 text-red-600' : ($p->is_low_stock ? 'bg-orange-100 text-orange-600' : 'bg-emerald-100 text-emerald-700') }}">{{ $p->stock }}</span></td>
    <td class="text-center font-num text-slate-400">{{ $p->min_stock }}</td><td class="text-center font-num">{{ (int) $p->warehouse_qty }}</td>
    <td class="p-3"><form method="POST" action="{{ route('admin.products.stock', $p) }}" class="flex gap-1.5 items-center">@csrf
        <select name="type" class="fm-input !py-2 !w-24 text-xs"><option value="in">Masuk</option><option value="out">Keluar</option><option value="set">Set</option></select>
        <input name="quantity" type="number" min="0" required class="fm-input !py-2 !w-20 font-num text-xs" placeholder="Qty"><input type="hidden" name="note" value="Penyesuaian dari menu Stok">
        <button class="btn-press bg-forest text-white text-xs font-bold px-3 py-2 rounded-xl">OK</button></form></td></tr>
@endforeach</tbody></table></div>
<div class="mt-5">{{ $products->links() }}</div>
<div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm mt-6 overflow-x-auto"><h3 class="font-display font-extrabold text-lg mb-3">Riwayat Pergerakan Stok Terakhir</h3>
    <table class="w-full text-sm min-w-[620px]"><thead class="text-[11px] uppercase text-slate-400"><tr><th class="text-left py-2">Waktu</th><th class="text-left">Produk</th><th class="text-left">Lokasi</th><th>Jenis</th><th class="text-right">Perubahan</th><th class="text-right">Sisa</th><th class="text-left pl-4">Oleh</th></tr></thead><tbody class="divide-y divide-forest/5">
    @foreach ($movements as $m)<tr><td class="py-2 font-num text-xs">{{ $m->created_at->format('d/m H:i') }}</td><td class="font-bold">{{ $m->product?->name }}</td><td class="text-xs">{{ $m->warehouse?->name ?? 'Toko / DPC' }}</td><td class="text-center text-xs">{{ $m->type_label }}</td>
        <td class="text-right font-num font-bold {{ $m->quantity < 0 ? 'text-red-500' : 'text-emerald-600' }}">{{ $m->quantity > 0 ? '+' : '' }}{{ $m->quantity }}</td><td class="text-right font-num">{{ $m->stock_after }}</td><td class="pl-4 text-xs">{{ $m->user?->name }}</td></tr>@endforeach</tbody></table></div>
@endsection