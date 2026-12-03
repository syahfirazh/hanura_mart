@php($bulk = \App\Support\Fmt::bulk())
@php($out = !$bulk && $product->stock < 1)
<article class="card-hover bg-white rounded-[2rem] overflow-hidden border border-forest/5 shadow-sm flex flex-col h-full">
    <a href="{{ route('shop.show', $product->slug) }}" class="relative block aspect-square overflow-hidden bg-cream">
        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy" class="card-img w-full h-full object-cover {{ $out ? 'grayscale opacity-60' : '' }}">
        @if ($product->has_discount)
            <span class="absolute top-3 left-3 bg-clay text-forest text-[11px] font-extrabold px-3 py-1 rounded-full shadow">PROMO -{{ $product->discount_percent }}%</span>
        @endif
        @if ($out)
            <span class="absolute inset-0 flex items-center justify-center bg-forest/50 text-white font-display font-extrabold tracking-wide">STOK HABIS</span>
        @elseif (!$bulk && $product->is_low_stock)
            <span class="absolute top-3 right-3 bg-white/90 text-orange-600 text-[10px] font-extrabold px-2.5 py-1 rounded-full">Sisa {{ $product->stock }}</span>
        @endif
    </a>
    <div class="p-5 flex flex-col flex-1">
        <span class="text-[10px] font-extrabold uppercase tracking-widest text-deep/70">{{ $product->category->name }}</span>
        <a href="{{ route('shop.show', $product->slug) }}" class="font-display font-extrabold text-base leading-snug mt-1 hover:text-deep line-clamp-2">{{ $product->name }}</a>
        <p class="text-xs text-slate-500 mt-1.5 line-clamp-2">{{ $product->description }}</p>
        <div class="mt-auto pt-4">
            <div class="flex items-end justify-between gap-2">
                <div>
                    @if ($product->has_discount)<p class="text-xs text-slate-400 line-through font-num">@rp($product->price)</p>@endif
                    <p class="font-num font-bold text-xl text-forest">@rp($product->final_price)<span class="text-xs font-medium text-slate-500"> /{{ $product->unit }}</span></p>
                </div>
                <p class="text-[11px] font-semibold {{ $out ? 'text-red-500' : 'text-slate-500' }}">{{ $bulk ? 'Borongan' : 'Stok: ' . $product->stock }}</p>
            </div>
            <button type="button" data-add-to-cart data-id="{{ $product->id }}" @disabled($out)
                class="btn-press mt-3 w-full bg-forest text-white py-3 rounded-2xl text-sm font-bold hover:bg-deep disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:transform-none flex items-center justify-center gap-2">
                <i class="fa-solid fa-cart-plus"></i> {{ $out ? 'Stok Habis' : 'Tambah ke Keranjang' }}
            </button>
        </div>
    </div>
</article>
