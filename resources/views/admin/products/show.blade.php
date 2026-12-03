@extends('layouts.panel')
@section('title', $product->name)
@section('heading', $product->name)
@section('subheading', 'Detail produk & riwayat perubahan stok.')
@section('actions')
    <a href="{{ route('admin.products.index') }}" class="btn-press bg-white border border-forest/10 px-5 py-3 rounded-2xl text-sm font-bold"><i class="fa-solid fa-arrow-left mr-2"></i>Kembali</a>
    <a href="{{ route('admin.products.edit', $product) }}" class="btn-press bg-forest text-white px-5 py-3 rounded-2xl text-sm font-bold"><i class="fa-solid fa-pen mr-2"></i>Edit</a>
@endsection

@section('content')
<div class="grid lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm">
        <img src="{{ $product->image_url }}" class="w-full aspect-square object-cover rounded-2xl bg-cream" alt="">
        <div class="mt-5 space-y-2.5 text-sm">
            @foreach ([['Kategori', $product->category->name], ['SKU', $product->sku ?: '-'], ['Satuan', $product->unit], ['Harga jual', \App\Support\Fmt::rp($product->price)],
                ['Harga diskon', $product->discount_price ? \App\Support\Fmt::rp($product->discount_price) : '-'], ['Harga akhir (aktif)', \App\Support\Fmt::rp($product->final_price)],
                ['Jalur penjualan', $product->channel_label], ['Barcode', $product->barcode ?: '-'], ['Batas stok menipis', $product->min_stock]] as [$k, $v])
                <div class="flex justify-between gap-4"><span class="text-slate-500">{{ $k }}</span><b class="font-num text-right">{{ $v }}</b></div>
            @endforeach
            <div class="flex justify-between"><span class="text-slate-500">Status</span><span class="px-3 py-0.5 rounded-full text-[11px] font-extrabold {{ $product->is_active ? 'bg-lime text-forest' : 'bg-slate-200 text-slate-500' }}">{{ $product->is_active ? 'Aktif' : 'Nonaktif' }}</span></div>
        </div>
        @if ($product->description)<p class="text-xs text-slate-500 leading-relaxed mt-5 pt-5 border-t border-forest/10">{{ $product->description }}</p>@endif
    </div>

    <div class="lg:col-span-2 space-y-6">
        <div class="bg-forest text-white rounded-[2rem] p-6 md:p-8 relative overflow-hidden">
            <div class="absolute -right-8 -top-8 w-44 h-44 bg-lime/20 rounded-full blur-2xl"></div>
            <p class="text-xs font-bold uppercase tracking-widest text-sage">Stok Saat Ini</p>
            <p class="font-display font-extrabold text-5xl font-num mt-1">{{ $product->stock }} <span class="text-xl text-sage font-medium">{{ $product->unit }}</span></p>
            @if ($product->stock < 1)<p class="mt-2 text-clay font-bold text-sm"><i class="fa-solid fa-circle-exclamation mr-1"></i>Stok habis</p>
            @elseif ($product->is_low_stock)<p class="mt-2 text-clay font-bold text-sm"><i class="fa-solid fa-triangle-exclamation mr-1"></i>Stok menipis (batas {{ $product->min_stock }})</p>@endif

            <form method="POST" action="{{ route('admin.products.stock', $product) }}" class="relative mt-6 grid sm:grid-cols-12 gap-3">@csrf
                <select name="type" class="sm:col-span-3 bg-white text-forest rounded-2xl px-4 py-3 text-sm font-bold">
                    <option value="in">+ Barang masuk</option><option value="out">− Barang keluar</option><option value="set">= Stok opname (set)</option></select>
                <input name="quantity" type="number" min="0" required placeholder="Jumlah" class="sm:col-span-2 bg-white text-forest rounded-2xl px-4 py-3 text-sm font-bold font-num">
                <input name="note" placeholder="Catatan (opsional)" maxlength="200" class="sm:col-span-5 bg-white text-forest rounded-2xl px-4 py-3 text-sm font-medium">
                <button class="btn-press sm:col-span-2 bg-lime text-forest rounded-2xl font-extrabold text-sm py-3">Simpan</button>
            </form>
        </div>

        <div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm">
            <h2 class="font-display font-extrabold text-lg mb-4">Riwayat Perubahan Stok</h2>
            <div class="overflow-x-auto"><table class="w-full text-sm">
                <thead><tr class="text-left text-[11px] uppercase tracking-wider text-slate-400"><th class="pb-3">Waktu</th><th class="pb-3">Jenis</th><th class="pb-3 text-right">Perubahan</th><th class="pb-3 text-right">Sebelum → Sesudah</th><th class="pb-3">Catatan / Oleh</th></tr></thead>
                <tbody class="divide-y divide-forest/5">
                @forelse ($movements as $m)
                    <tr><td class="py-3 text-xs text-slate-500 whitespace-nowrap">{{ $m->created_at->format('d/m/y H:i') }}</td>
                        <td class="py-3 text-xs font-bold">{{ $m->type_label }}</td>
                        <td class="py-3 text-right font-num font-bold {{ $m->quantity >= 0 ? 'text-emerald-600' : 'text-red-500' }}">{{ $m->quantity >= 0 ? '+' : '' }}{{ $m->quantity }}</td>
                        <td class="py-3 text-right font-num text-xs">{{ $m->stock_before }} → <b>{{ $m->stock_after }}</b></td>
                        <td class="py-3 text-xs text-slate-500">{{ $m->note }}<span class="text-slate-300"> · {{ $m->user?->name ?? 'Sistem' }}</span></td></tr>
                @empty<tr><td colspan="5" class="py-10 text-center text-slate-400">Belum ada riwayat.</td></tr>@endforelse
                </tbody></table></div>
            <div class="mt-4">{{ $movements->links() }}</div>
        </div>
    </div>
</div>
@endsection
