@extends('layouts.shop')
@section('title', 'Katalog Produk | ' . config('hanura.name', 'Gerai Pangan Nurani'))
@section('description', 'Belanja beras, minyak goreng, gula, telur, dan kebutuhan pokok hemat di ' . config('hanura.name', 'Gerai Pangan Nurani') . ' Sukabumi. Cari, saring, dan urutkan produk sesuai kebutuhan Anda.')

@section('content')
<section class="max-w-7xl mx-auto px-6 pt-6">
    <div class="bg-forest rounded-[2.5rem] p-8 md:p-12 relative overflow-hidden">
        <div class="absolute -right-12 -top-12 w-64 h-64 bg-lime/20 rounded-full blur-3xl"></div>
        <p class="text-xs font-extrabold tracking-[0.25em] text-lime uppercase">Katalog</p>
        <h1 class="text-3xl md:text-4xl font-extrabold text-white mt-2">Katalog Pangan Hemat</h1>
        <p class="text-sage mt-2 max-w-xl text-sm">{{ $products->total() }} produk ditemukan. Cari, saring, dan urutkan sesuai kebutuhan Anda.</p>

        <form method="GET" action="{{ route('shop.index') }}" class="relative mt-7 grid md:grid-cols-12 gap-3" id="filterForm">
            <div class="md:col-span-5 relative">
                <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-sage"></i>
                <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama produk…" class="w-full bg-white/10 border border-white/15 text-white placeholder-sage rounded-2xl pl-11 pr-4 py-3.5 text-sm font-medium focus:outline-none focus:bg-white/15 focus:border-lime">
            </div>
            <select name="category" onchange="this.form.submit()" class="md:col-span-3 bg-white/10 border border-white/15 text-white rounded-2xl px-4 py-3.5 text-sm font-semibold focus:outline-none">
                <option value="" class="text-forest">Semua kategori</option>
                @foreach ($categories as $c)<option value="{{ $c->slug }}" @selected($cat === $c->slug) class="text-forest">{{ $c->name }}</option>@endforeach
            </select>
            <select name="sort" onchange="this.form.submit()" class="md:col-span-3 bg-white/10 border border-white/15 text-white rounded-2xl px-4 py-3.5 text-sm font-semibold focus:outline-none">
                @foreach (['newest' => 'Terbaru', 'cheapest' => 'Harga termurah', 'priciest' => 'Harga termahal', 'name' => 'Nama A–Z'] as $k => $l)
                    <option value="{{ $k }}" @selected($sort === $k) class="text-forest">{{ $l }}</option>@endforeach
            </select>
            <button class="md:col-span-1 btn-press bg-lime text-forest rounded-2xl font-extrabold py-3.5 text-sm">Cari</button>
            <label class="md:col-span-12 inline-flex items-center gap-2 text-sm text-white font-semibold cursor-pointer w-fit">
                <input type="checkbox" name="promo" value="1" @checked($promo) onchange="this.form.submit()" class="w-4 h-4 rounded accent-lime"> Tampilkan produk promo saja
            </label>
        </form>
    </div>
</section>

<section class="max-w-7xl mx-auto px-6 pt-10">
    @if ($products->count())
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            @foreach ($products as $i => $product)
                <div class="reveal" data-delay="{{ ($i % 4) + 1 }}">@include('partials.product-card', ['product' => $product])</div>
            @endforeach
        </div>
        <div class="mt-10">{{ $products->links() }}</div>
    @else
        <div class="text-center py-24 bg-white rounded-[2.5rem] border border-dashed border-sage">
            <div class="w-20 h-20 mx-auto rounded-full bg-lime/50 flex items-center justify-center text-3xl text-deep mb-4"><i class="fa-solid fa-wheat-awn"></i></div>
            <h3 class="font-display font-extrabold text-xl">Produk tidak ditemukan</h3>
            <p class="text-sm text-slate-500 mt-1">Coba kata kunci atau filter yang berbeda.</p>
            <a href="{{ route('shop.index') }}" class="inline-block mt-6 bg-forest text-white px-6 py-3 rounded-2xl text-sm font-bold btn-press">Reset Filter</a>
        </div>
    @endif
</section>
@endsection