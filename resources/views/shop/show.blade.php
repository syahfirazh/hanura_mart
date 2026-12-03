@extends('layouts.shop')
@section('title', $product->name . ' | ' . config('hanura.name', 'Gerai Pangan Nurani'))
@section('description', \Illuminate\Support\Str::limit(strip_tags($product->description ?: ($product->name . ' — tersedia di ' . config('hanura.name', 'Gerai Pangan Nurani') . ' dengan harga bersahabat.')), 155))
@if (!empty($product->image_url))
    @section('og_image', $product->image_url)
@endif

@push('head')
@php
    $bulkSchema = \App\Support\Fmt::bulk();
    $outSchema = !$bulkSchema && ($product->stock ?? 0) < 1;
    $productDescClean = trim(strip_tags($product->description ?: ($product->name . ' di ' . config('hanura.name', 'Gerai Pangan Nurani'))));
    $productImage = !empty($product->image_url) ? [$product->image_url] : [asset(config('hanura.logo', 'img/brand/gpn.png'))];

    $productSchema = json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $product->name,
        'description' => $productDescClean,
        'image' => $productImage,
        'sku' => $product->sku ?: (string) $product->id,
        'brand' => [
            '@type' => 'Brand',
            'name' => config('hanura.name', 'Gerai Pangan Nurani'),
        ],
        'offers' => [
            '@type' => 'Offer',
            'url' => route('shop.show', $product->slug),
            'priceCurrency' => 'IDR',
            'price' => (int) ($product->final_price ?? $product->price ?? 0),
            'availability' => $outSchema
                ? 'https://schema.org/OutOfStock'
                : 'https://schema.org/InStock',
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
@endphp
<script type="application/ld+json">{!! $productSchema !!}</script>
@endpush

@section('content')
@php($bulk = \App\Support\Fmt::bulk())
@php($out = !$bulk && $product->stock < 1)
@php($maxQty = $bulk ? 1000000 : $product->stock)
<section class="max-w-7xl mx-auto px-6 pt-6">
    <nav class="text-xs font-semibold text-slate-500 mb-6">
        <a href="{{ route('home') }}" class="hover:text-deep">Beranda</a> /
        <a href="{{ route('shop.index') }}" class="hover:text-deep">Katalog</a> /
        <a href="{{ route('shop.index', ['category' => $product->category->slug]) }}" class="hover:text-deep">{{ $product->category->name }}</a>
    </nav>

    <div class="grid lg:grid-cols-2 gap-10 lg:gap-16">
        <div class="reveal relative bg-white rounded-[2.5rem] p-6 border border-forest/5 shadow-sm">
            <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-full rounded-[2rem] bg-cream aspect-square object-cover {{ $out ? 'grayscale opacity-60' : '' }}">
            @if ($product->has_discount)
                <span class="absolute top-10 left-10 bg-clay text-forest text-xs font-extrabold px-4 py-1.5 rounded-full shadow">PROMO -{{ $product->discount_percent }}%</span>
            @endif
        </div>

        <div class="reveal space-y-6" data-delay="2">
            <span class="inline-block bg-lime text-forest text-[10px] font-extrabold uppercase tracking-widest px-3 py-1 rounded-full">{{ $product->category->name }}</span>
            <h1 class="text-3xl md:text-4xl font-extrabold leading-tight">{{ $product->name }}</h1>

            <div>
                @if ($product->has_discount)<p class="text-slate-400 line-through font-num">@rp($product->price)</p>@endif
                <p class="font-num font-bold text-4xl text-forest">@rp($product->final_price) <span class="text-base font-medium text-slate-500">/ {{ $product->unit }}</span></p>
            </div>

            <p class="text-slate-600 leading-relaxed">{{ $product->description ?: 'Belum ada deskripsi untuk produk ini.' }}</p>

            <div class="grid grid-cols-3 gap-3 text-center">
                <div class="bg-white rounded-2xl p-4 border border-forest/5"><p class="text-[10px] font-extrabold uppercase tracking-widest text-slate-400">Stok</p>
                    <p class="font-num font-bold text-lg mt-1 {{ $out ? 'text-red-500' : '' }}">{{ $out ? 'Habis' : ($bulk ? 'Borongan' : $product->stock) }}</p></div>
                <div class="bg-white rounded-2xl p-4 border border-forest/5"><p class="text-[10px] font-extrabold uppercase tracking-widest text-slate-400">Satuan</p>
                    <p class="font-bold text-lg mt-1 capitalize">{{ $product->unit }}</p></div>
                <div class="bg-white rounded-2xl p-4 border border-forest/5"><p class="text-[10px] font-extrabold uppercase tracking-widest text-slate-400">SKU</p>
                    <p class="font-bold text-sm mt-2 font-num">{{ $product->sku ?: '-' }}</p></div>
            </div>

            @if (!$out)
                <div class="flex flex-wrap items-center gap-4 pt-2">
                    <div class="flex items-center bg-white border border-forest/10 rounded-2xl">
                        <button type="button" class="w-12 h-12 text-lg font-bold btn-press" onclick="var i=document.getElementById('qty');i.value=Math.max(1,(parseInt(i.value,10)||1)-1)">−</button>
                        <input id="qty" type="number" value="1" min="1" max="{{ $maxQty }}" inputmode="numeric" pattern="[0-9]*"
                            class="w-20 text-center font-bold font-num bg-transparent focus:outline-none"
                            onblur="var v=parseInt(this.value,10);if(!v||v<1)this.value=1;else if(v>{{ $maxQty }})this.value={{ $maxQty }};"
                            onkeydown="if(event.key==='Enter'){event.preventDefault();this.blur();}">
                        <button type="button" class="w-12 h-12 text-lg font-bold btn-press" onclick="var i=document.getElementById('qty');i.value=Math.min({{ $maxQty }},(parseInt(i.value,10)||1)+1)">+</button>
                    </div>
                    <button type="button" data-add-to-cart data-open="1" data-id="{{ $product->id }}" data-qty-input="#qty"
                        class="btn-press flex-1 min-w-[200px] bg-forest text-white py-4 rounded-2xl font-bold hover:bg-deep"><i class="fa-solid fa-cart-plus mr-2"></i>Tambah ke Keranjang</button>
                </div>
            @else
                <div class="bg-red-50 text-red-600 rounded-2xl p-4 font-bold text-sm"><i class="fa-solid fa-circle-exclamation mr-2"></i>Stok produk ini sedang habis.</div>
            @endif
        </div>
    </div>

    @if ($related->count())
    <div class="pt-20">
        <h2 class="reveal text-2xl md:text-3xl font-extrabold mb-8">Produk Serupa</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            @foreach ($related as $i => $product)<div class="reveal" data-delay="{{ $i + 1 }}">@include('partials.product-card', ['product' => $product])</div>@endforeach
        </div>
    </div>
    @endif
</section>
@endsection