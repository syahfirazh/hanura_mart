@php
    $u = auth()->user();
    $links = [
        ['Beranda', route('home'), request()->routeIs('home')],
        ['Katalog', route('shop.index'), request()->routeIs('shop.index', 'shop.show') && !request()->boolean('promo')],
        ['Promo', route('shop.index', ['promo' => 1]), request()->routeIs('shop.index') && request()->boolean('promo')],
        ['Borongan', route('bulk'), request()->routeIs('bulk', 'pac.*')],
        ['Riwayat Pembelian', route('history.form'), request()->routeIs('history.*')],
    ];
@endphp
<nav style="position: fixed; top: 0; left: 0; right: 0; z-index: 9990;" class="px-3 md:px-6 py-3 pointer-events-none">
    <div class="pointer-events-auto max-w-7xl mx-auto bg-white backdrop-blur-md rounded-2xl px-4 md:px-6 py-2.5 flex justify-between items-center shadow-lg shadow-forest/15 border border-lime">
        <a href="{{ route('home') }}" class="shrink-0" aria-label="Beranda Gerai Pangan HANURA">@include('partials.brand')</a>

        <div class="hidden lg:flex gap-7 text-[11px] font-bold uppercase tracking-[0.14em] text-slate-600 items-center">
            @foreach ($links as [$label, $url, $active])
                <a href="{{ $url }}" class="relative group py-1 whitespace-nowrap {{ $active ? 'text-forest' : 'hover:text-forest' }}">{{ $label }}
                    <span class="absolute -bottom-0.5 left-0 h-0.5 bg-gradient-to-r from-hred to-gold rounded-full transition-all duration-500 {{ $active ? 'w-full' : 'w-0 group-hover:w-full' }}"></span></a>
            @endforeach
        </div>

        <div class="flex items-center gap-2 shrink-0">
            @if ($u && $u->isPac())
                <a href="{{ route('pac.dashboard') }}" class="hidden sm:inline-flex btn-press items-center gap-2 bg-gold/20 text-forest px-3.5 py-2.5 rounded-xl text-[11px] font-extrabold tracking-wider"><i class="fa-solid fa-people-group"></i>{{ \Illuminate\Support\Str::limit($u->pacProfile?->pac_name ?? 'PAC', 16) }}</a>
            @endif
            <button type="button" data-open-cart aria-label="Buka keranjang" class="relative btn-press w-11 h-11 rounded-xl bg-forest text-white flex items-center justify-center hover:bg-deep">
                <i class="fa-solid fa-basket-shopping"></i>
                <span class="cart-count hidden absolute -top-1.5 -right-1.5 min-w-[20px] h-5 px-1 rounded-full bg-hred text-white text-[11px] font-extrabold flex items-center justify-center font-num">0</span>
            </button>
            <button type="button" id="menuBtn" class="lg:hidden w-11 h-11 text-forest text-xl active:scale-90 transition" aria-label="Menu"><i class="fa-solid fa-bars-staggered"></i></button>
        </div>
    </div>

    <div id="mobileMenu" style="z-index: 9995;" class="pointer-events-auto hidden fixed top-[5.2rem] left-3 right-3 bg-white p-6 rounded-[2rem] shadow-2xl lg:hidden border border-lime modal-card">
        <div class="flex flex-col gap-4 text-center font-extrabold text-sm uppercase tracking-widest text-forest">
            @foreach ($links as [$label, $url, $active])
                <a href="{{ $url }}" class="{{ $active ? 'text-hred' : '' }}">{{ $label }}</a>
            @endforeach
            @if ($u)
                <hr class="border-lime"><a href="{{ $u->homeRoute() }}" class="text-deep"><i class="fa-solid fa-gauge mr-1"></i>Dashboard PAC</a>
            @endif
        </div>
    </div>
</nav>