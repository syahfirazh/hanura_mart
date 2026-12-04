<footer class="bg-forest text-sage mt-24 relative overflow-hidden">
    <div class="absolute -top-24 -right-24 w-80 h-80 bg-gold/10 rounded-full blur-3xl"></div>
    <div class="max-w-7xl mx-auto px-6 pt-16 pb-8 relative">
        <div class="grid md:grid-cols-4 gap-10">
            <div class="md:col-span-2 space-y-4">
                @include('partials.brand', ['size' => 'lg', 'dark' => true])
                <p class="text-sm leading-relaxed max-w-md">Gerai Pangan Nurani &amp; Gerai Pangan Hemat menyediakan kebutuhan pokok berkualitas dengan harga bersahabat dan hemat untuk rakyat. Yang Berpihak Kepada Daerah dan Rakyat.</p>
                <div class="flex items-center gap-3">
                    <img src="{{ asset('img/brand/gph.png') }}" alt="Gerai Pangan Hemat" class="h-14 w-14 rounded-full">
                    <img src="{{ asset('img/brand/gpn.png') }}" alt="Gerai Pangan Nurani" class="h-14 w-14 rounded-full">
                </div>
            </div>
            <div>
                <h4 class="text-white font-display font-extrabold mb-4">Belanja</h4>
                <ul class="space-y-2 text-sm">
                    <li><a class="hover:text-white" href="{{ route('shop.index') }}">Katalog</a></li>
                    <li><a class="hover:text-white" href="{{ route('shop.index', ['promo' => 1]) }}">Promo</a></li>
                    <li><a class="hover:text-white" href="{{ route('bulk') }}">Pembelian Borongan (PAC)</a></li>
                    <li><a class="hover:text-white" href="{{ route('history.form') }}">Riwayat Pembelian</a></li>
                    @foreach (($navCategories ?? collect())->take(4) as $c)<li><a class="hover:text-white" href="{{ route('shop.index', ['category' => $c->slug]) }}">{{ $c->name }}</a></li>@endforeach
                </ul>
            </div>
            <div>
                <h4 class="text-white font-display font-extrabold mb-4">Kontak</h4>
                <ul class="space-y-3 text-sm">
                    <li><i class="fa-solid fa-location-dot w-5 text-gold"></i>{{ config('hanura.address') }}</li>
                    <li>
                        <a href="https://wa.me/{{ config('hanura.whatsapp') }}?text={{ rawurlencode('Halo Admin ' . config('hanura.name') . ', saya ingin terhubung dengan kontak person terkait layanan, informasi stok, maupun pemesanan produk. Mohon informasinya ya, terima kasih.') }}"
   target="_blank" rel="noopener" class="hover:text-white inline-flex items-center">
                            <i class="fa-brands fa-whatsapp w-5 text-gold"></i>{{ config('hanura.phone') }}
                        </a>
                    </li>
                    <li>
                        <a href="mailto:{{ config('hanura.email') }}" class="hover:text-white inline-flex items-center">
                            <i class="fa-solid fa-envelope w-5 text-gold"></i>{{ config('hanura.email') }}
                        </a>
                    </li>
                </ul>
            </div>
        </div>
        <div class="border-t border-white/10 mt-12 pt-6 flex flex-col md:flex-row justify-between items-center gap-4 text-xs">
            <p>© {{ date('Y') }} {{ config('hanura.name') }}. Hak cipta dilindungi.</p>
            {{-- Akses internal: TIDAK terlihat. Muncul hanya saat kursor diarahkan ke area ini (atau fokus keyboard / ketuk di layar sentuh). --}}
            <div id="internalZone" class="group flex items-center gap-4 pl-10 py-3 -my-3 opacity-0 hover:opacity-100 focus-within:opacity-100 transition-opacity duration-300" aria-label="Akses internal">
                <i class="fa-solid fa-lock text-[10px]"></i>
                <a href="{{ route('admin.login') }}" class="hover:text-white" tabindex="0">Admin</a>
                <a href="{{ route('stokis.login') }}" class="hover:text-white" tabindex="0">Stokis</a>
                <a href="{{ route('owner.login') }}" class="hover:text-white" tabindex="0">Owner</a>
            </div>
            <script>
            (function(){var z=document.getElementById('internalZone');if(!z)return;
              if(window.matchMedia('(hover: none)').matches){
                z.addEventListener('click',function(e){if(!z.classList.contains('opacity-100')){e.preventDefault();z.classList.remove('opacity-0');z.classList.add('opacity-100');}},true);}
            })();
            </script>
        </div>
    </div>
</footer>