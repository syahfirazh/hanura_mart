@extends('layouts.panel')
@section('title', 'Kelola Produk')
@section('heading', 'Manajemen Produk')
@section('subheading', 'Tambah, ubah, dan pantau stok seluruh produk toko maupun khusus PAC.')
@section('actions')
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.products.create', ['pac' => 1]) }}" class="btn-press bg-gold/25 text-forest border border-gold/50 px-4 py-3 rounded-2xl text-sm font-bold"><i class="fa-solid fa-people-group mr-1.5"></i>+ Produk PAC</a>
        <a href="{{ route('admin.products.create') }}" class="btn-press bg-forest text-white px-5 py-3 rounded-2xl text-sm font-bold"><i class="fa-solid fa-plus mr-2"></i>Tambah Produk</a>
    </div>
@endsection

@section('content')
@if ($lowCount > 0)
    <a href="{{ route('admin.products.index', ['stock' => 'low']) }}" class="mb-5 flex items-center gap-3 bg-clay/30 border border-clay rounded-2xl px-5 py-3.5 text-sm font-semibold hover:bg-clay/40 transition">
        <i class="fa-solid fa-triangle-exclamation text-orange-600"></i><span><b>{{ $lowCount }} produk</b> stoknya menipis atau habis. Klik untuk melihat.</span></a>
@endif

{{-- Tab Kanal: Semua / Khusus PAC / Produk Umum --}}
<div class="flex flex-wrap items-center gap-2 mb-4">
    @php
        $tabs = [
            'all'     => ['label' => 'Semua Produk', 'count' => ($pacCount + $generalCount), 'icon' => 'fa-layer-group'],
            'pac'     => ['label' => 'Khusus PAC',   'count' => $pacCount,                 'icon' => 'fa-people-group'],
            'general' => ['label' => 'Produk Umum',  'count' => $generalCount,             'icon' => 'fa-store'],
        ];
    @endphp
    @foreach ($tabs as $key => $tab)
        @php($activeTab = ($audience ?? 'all') === $key)
        <a href="{{ request()->fullUrlWithQuery(['audience' => $key === 'all' ? null : $key, 'page' => null]) }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl text-xs font-extrabold transition border {{ $activeTab ? 'bg-forest text-white border-forest shadow-sm' : 'bg-white text-slate-600 border-forest/10 hover:border-forest/30 hover:text-forest' }}">
            <i class="fa-solid {{ $tab['icon'] }}"></i>
            <span>{{ $tab['label'] }}</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-num {{ $activeTab ? 'bg-white/20 text-white' : 'bg-cream text-forest' }}">{{ $tab['count'] }}</span>
        </a>
    @endforeach
</div>

<form method="GET" class="bg-white rounded-[2rem] p-4 border border-forest/5 shadow-sm grid md:grid-cols-12 gap-3">
    @if (($audience ?? 'all') !== 'all')
        <input type="hidden" name="audience" value="{{ $audience }}">
    @endif
    <input name="q" value="{{ request('q') }}" placeholder="Cari nama / SKU…" class="fm-input md:col-span-4">
    <select name="category" class="fm-input md:col-span-3"><option value="">Semua kategori</option>
        @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach</select>
    <select name="stock" class="fm-input md:col-span-2"><option value="">Semua stok</option>
        @foreach (['ok' => 'Aman', 'low' => 'Menipis', 'out' => 'Habis'] as $k => $l)<option value="{{ $k }}" @selected(request('stock') === $k)>{{ $l }}</option>@endforeach</select>
    <select name="status" class="fm-input md:col-span-2"><option value="">Semua status</option>
        <option value="active" @selected(request('status') === 'active')>Aktif</option><option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option></select>
    <button class="btn-press md:col-span-1 bg-forest text-white rounded-2xl font-bold text-sm">Filter</button>
</form>

<div class="flex items-center justify-end mt-4 mb-2">
    @include('partials.per-page', ['id' => 'admin_products'])
</div>

<div class="bg-white rounded-[2rem] border border-forest/5 shadow-sm mt-2 overflow-hidden">
    <div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-cream"><tr class="text-left text-[11px] uppercase tracking-wider text-slate-500">
            <th class="p-4">Produk</th><th class="p-4">Kategori</th><th class="p-4 text-right">Harga</th><th class="p-4 text-center">Stok</th><th class="p-4 text-center">Status</th><th class="p-4 text-right">Aksi</th></tr></thead>
        <tbody class="divide-y divide-forest/5">
        @forelse ($products as $p)
            <tr class="hover:bg-cream/50 {{ $p->is_active ? '' : 'opacity-60' }}">
                <td class="p-4">
                    <div class="flex items-center gap-3">
                        <img src="{{ $p->image_url }}" class="w-12 h-12 rounded-xl object-cover bg-cream shrink-0" alt="">
                        <div>
                            <a href="{{ route('admin.products.show', $p) }}" class="font-bold hover:text-deep">{{ $p->name }}</a>
                            <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                <span class="text-[11px] text-slate-400 font-num">{{ $p->sku }}</span>
                                @if ($p->sell_pac)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-gold/25 text-forest">
                                        <i class="fa-solid fa-people-group"></i> Khusus PAC
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-50 text-deep">
                                        <i class="fa-solid fa-store"></i> {{ $p->channel_label }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                </td>
                <td class="p-4 text-xs font-semibold">{{ $p->category->name }}</td>
                <td class="p-4 text-right font-num"><b>@rp($p->price)</b>@if($p->discount_price)<p class="text-[11px] text-emerald-600">Diskon @rp($p->discount_price)</p>@endif</td>
                <td class="p-4 text-center"><span class="inline-block px-3 py-1 rounded-full text-xs font-extrabold font-num {{ $p->stock < 1 ? 'bg-red-100 text-red-600' : ($p->is_low_stock ? 'bg-orange-100 text-orange-600' : 'bg-emerald-100 text-emerald-700') }}">{{ $p->stock }} {{ $p->unit }}</span></td>
                <td class="p-4 text-center">
                    <form method="POST" action="{{ route('admin.products.toggle', $p) }}">@csrf
                        <button class="px-3 py-1 rounded-full text-[11px] font-extrabold {{ $p->is_active ? 'bg-lime text-forest' : 'bg-slate-200 text-slate-500' }}">{{ $p->is_active ? 'Aktif' : 'Nonaktif' }}</button></form></td>
                <td class="p-4"><div class="flex justify-end gap-1.5">
                    <a href="{{ route('admin.products.show', $p) }}" class="w-9 h-9 rounded-xl bg-cream hover:bg-lime/50 flex items-center justify-center btn-press" title="Detail"><i class="fa-solid fa-eye"></i></a>
                    <a href="{{ route('admin.products.edit', $p) }}" class="w-9 h-9 rounded-xl bg-cream hover:bg-lime/50 flex items-center justify-center btn-press" title="Edit"><i class="fa-solid fa-pen"></i></a>
                    <form method="POST" action="{{ route('admin.products.destroy', $p) }}" data-confirm="Hapus produk &quot;{{ $p->name }}&quot;? Jika sudah punya riwayat transaksi, produk hanya akan dinonaktifkan.">@csrf @method('DELETE')
                        <button class="w-9 h-9 rounded-xl bg-red-50 text-red-500 hover:bg-red-500 hover:text-white btn-press" title="Hapus"><i class="fa-solid fa-trash"></i></button></form>
                </div></td>
            </tr>
        @empty
            <tr><td colspan="6" class="p-14 text-center text-slate-400"><i class="fa-solid fa-box-open text-3xl block mb-3"></i>Tidak ada produk ditemukan.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
<div class="mt-6">{{ $products->links() }}</div>
@endsection