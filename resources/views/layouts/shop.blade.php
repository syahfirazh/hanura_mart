<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
</head>
<body class="overflow-x-clip">
    @include('partials.shop-nav')

    <main class="relative z-0 isolate pt-28 min-h-[70vh]">
        @if (auth()->user()?->isPac())
            <div class="max-w-7xl mx-auto px-6 mb-4">
                <div class="bg-gold/15 border border-gold/40 text-forest rounded-2xl px-5 py-3 text-sm flex flex-wrap items-center gap-3">
                    <i class="fa-solid fa-people-group text-gold"></i>
                    <span><b>Mode Borongan PAC.</b> Pesanan Anda memerlukan dokumen daftar warga sebelum pembayaran.</span>
                    <a href="{{ route('pac.dashboard') }}" class="ml-auto font-bold text-deep hover:underline">Ke Dashboard PAC →</a>
                </div>
            </div>
        @endif
        @yield('content')
    </main>

    @include('partials.footer')
    @include('partials.cart-drawer')

    <a href="https://wa.me/{{ config('hanura.whatsapp') }}?text={{ rawurlencode('Halo Admin ' . config('hanura.name', 'Gerai Pangan Nurani') . ', permisi. Saya ingin bertanya mengenai ketersediaan dan detail produk di katalog. Terima kasih.') }}" target="_blank" rel="noopener"
   class="fixed bottom-6 right-6 z-[100] group" aria-label="Chat WhatsApp">
        <span class="absolute inset-0 bg-green-500 rounded-full blur-xl opacity-40 group-hover:opacity-70 group-hover:scale-125 transition-all duration-500"></span>
        <span class="relative bg-green-500 text-white w-14 h-14 rounded-full flex items-center justify-center shadow-2xl transition-transform group-hover:scale-110 active:scale-95">
            <i class="fa-brands fa-whatsapp text-3xl"></i>
        </span>
    </a>

    <script>
        window.HN_CART = {
            cart: @json(route('cart.show')),
            add: @json(route('cart.add')),
            items: @json(url('/cart/items')),
            shop: @json(route('shop.index')),
            product: @json(url('/produk'))
        };
    </script>
    <script src="{{ asset('js/shop.js') }}"></script>
    @include('partials.flash')
    @stack('scripts')
</body>
</html>