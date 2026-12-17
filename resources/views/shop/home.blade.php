@extends('layouts.shop')
@section('title', config('hanura.name') . ' | ' . config('hanura.tagline'))

@section('content')
{{-- HERO --}}
<section class="relative hero-bg overflow-hidden -mt-28 pt-40 pb-24 lg:pb-32">
    <div class="absolute top-[-10%] right-[-5%] w-[560px] h-[560px] bg-gold/25 rounded-full blur-[120px] drift"></div>
    <div class="absolute bottom-[-15%] left-[-8%] w-[460px] h-[460px] bg-hred/20 rounded-full blur-[110px]"></div>
    <div class="absolute inset-0 opacity-[0.06]" style="background-image: radial-gradient(#fff 1px, transparent 1px); background-size: 38px 38px;"></div>

    <div class="max-w-7xl mx-auto px-6 relative z-10 grid lg:grid-cols-2 gap-12 items-center">
        <div class="space-y-8 order-2 lg:order-1">
            <span class="reveal inline-flex items-center gap-2 bg-white/10 border border-white/15 text-lime px-4 py-2 rounded-full text-xs font-bold tracking-wide">
    <span class="w-2 h-2 rounded-full bg-gold animate-ping"></span> {{ config('hanura.tagline', 'Gerai Pangan Nurani') }}</span>
<h1 class="reveal text-5xl lg:text-7xl font-extrabold text-white leading-[1.05] tracking-tight" data-delay="1">
    Pangan <span class="text-transparent bg-clip-text bg-gradient-to-r from-gold to-lime italic">Hemat</span>,<br>Rakyat <span class="text-transparent bg-clip-text bg-gradient-to-r from-hred to-gold italic">Kuat</span>.</h1>
<p class="reveal text-sage text-lg max-w-xl leading-relaxed" data-delay="2">
    <b class="text-white">{{ config('hanura.name', 'Gerai Pangan Nurani') }}</b> menghadirkan beras, minyak, gula, telur, dan kebutuhan pokok pilihan dengan harga bersahabat baik eceran maupun borongan, dengan pembayaran QRIS yang cepat dan mudah.</p>
            <div class="reveal flex flex-wrap gap-4" data-delay="3">
                <a href="{{ route('shop.index') }}" class="btn-press bg-gold text-forest px-8 py-4 rounded-2xl font-extrabold shadow-xl shadow-gold/20 hover:bg-lime">Belanja Sekarang <i class="fa-solid fa-arrow-right ml-2"></i></a>
                <a href="{{ route('bulk') }}" class="btn-press border border-white/25 text-white px-8 py-4 rounded-2xl font-bold hover:bg-white/10"><i class="fa-solid fa-people-group mr-2"></i>Borongan</a>
            </div>
            <div class="reveal grid grid-cols-3 gap-4 pt-6 border-t border-white/10 max-w-lg" data-delay="4">
                <div><p class="font-num font-bold text-3xl text-white" data-count="{{ $stats['products'] }}">0</p><p class="text-xs text-sage font-semibold">Produk tersedia</p></div>
                <div><p class="font-num font-bold text-3xl text-white" data-count="{{ $stats['categories'] }}">0</p><p class="text-xs text-sage font-semibold">Kategori</p></div>
                <div><p class="font-num font-bold text-3xl text-white">QRIS</p><p class="text-xs text-sage font-semibold">Bayar instan</p></div>
            </div>
        </div>

        {{-- EMBLEM GPH & GPN GARIS KETEMU GARIS (TANPA SALING MENUTUPI & TANPA SINGA) --}}
        <div class="order-1 lg:order-2 relative reveal flex items-center justify-center py-4 lg:py-0">
            <div class="absolute w-80 h-80 sm:w-96 sm:h-96 bg-gold/25 rounded-full blur-[110px] pointer-events-none"></div>
            <div class="absolute w-72 h-72 bg-lime/15 rounded-full blur-[90px] translate-x-12 translate-y-12 pointer-events-none"></div>

            <div class="relative w-full max-w-lg min-h-[340px] sm:min-h-[390px] flex items-center justify-center">
                <div class="absolute w-72 h-72 sm:w-84 sm:h-84 rounded-full border border-white/10 pointer-events-none"></div>
                <div class="absolute w-96 h-96 rounded-full border border-dashed border-gold/20 hidden sm:block pointer-events-none"></div>

                {{-- Dua Lingkaran Berdampingan Rapat: Garis Ketemu Garis, Tidak Menutupi --}}
                <div class="relative flex flex-col sm:flex-row items-center justify-center gap-3 sm:gap-2">
                    {{-- GPH (Sedikit Lebih Tinggi) --}}
                    <div class="relative z-10 sm:-translate-y-7 flex flex-col items-center float-y" style="animation-delay:-1s">
                        <div class="w-36 h-36 sm:w-44 sm:h-44 rounded-full bg-white p-1.5 ring-4 ring-white/40 shadow-2xl">
                            <img src="{{ asset('img/brand/gph.png') }}" class="w-full h-full rounded-full object-cover" alt="GPH">
                        </div>
                    </div>

                    {{-- GPN (Sedikit Lebih Rendah, Tepi Ring Bertemu Ring GPH) --}}
                    <div class="relative z-10 sm:translate-y-7 flex flex-col items-center float-y" style="animation-delay:-3s">
                        <div class="w-36 h-36 sm:w-44 sm:h-44 rounded-full bg-white p-1.5 ring-4 ring-gold/60 shadow-2xl">
                            <img src="{{ asset('img/brand/gpn.png') }}" class="w-full h-full rounded-full object-cover" alt="GPN">
                        </div>
                    </div>
                </div>

                {{-- Floating Pill Kanan Atas: GPN --}}
                <div class="absolute right-0 sm:right-2 top-2 sm:top-4 z-30 bg-white/95 backdrop-blur rounded-2xl px-3.5 py-2.5 shadow-2xl flex items-center gap-2.5 float-y" style="animation-delay:-2s">
                    <span class="w-8 h-8 rounded-xl bg-amber-500/15 text-amber-700 flex items-center justify-center text-sm">
                        <i class="fa-solid fa-wheat-awn"></i>
                    </span>
                    <div class="leading-tight">
                        <p class="text-[11px] font-extrabold text-forest">GPN</p>
                        <p class="text-[10px] font-semibold text-slate-500">Gerai Pangan Nurani</p>
                    </div>
                </div>

                {{-- Floating Pill Kiri Bawah: GPH --}}
                <div class="absolute left-0 sm:left-2 bottom-2 sm:bottom-4 z-30 bg-white/95 backdrop-blur rounded-2xl px-3.5 py-2.5 shadow-2xl flex items-center gap-2.5 float-y" style="animation-delay:-4s">
                    <span class="w-8 h-8 rounded-xl bg-emerald-900/10 text-forest flex items-center justify-center text-sm">
                        <i class="fa-solid fa-basket-shopping"></i>
                    </span>
                    <div class="leading-tight">
                        <p class="text-[11px] font-extrabold text-forest">GPH</p>
                        <p class="text-[10px] font-semibold text-slate-500">Gerai Pangan Hemat</p>
                    </div>
                </div>

                {{-- Floating Pill Kiri Atas: Harga Bersahabat --}}
                <div class="hidden sm:flex absolute left-4 top-8 z-30 bg-forest/85 border border-white/15 backdrop-blur text-white rounded-2xl px-3.5 py-2 shadow-xl items-center gap-2 float-y" style="animation-delay:-1.5s">
                    <i class="fa-solid fa-tags text-gold text-xs"></i>
                    <span class="text-[11px] font-bold tracking-wide">Harga Bersahabat</span>
                </div>

                {{-- Floating Pill Kanan Bawah: Eceran & Borongan --}}
                <div class="hidden sm:flex absolute right-4 bottom-8 z-30 bg-forest/85 border border-white/15 backdrop-blur text-white rounded-2xl px-3.5 py-2 shadow-xl items-center gap-2 float-y" style="animation-delay:-3.5s">
                    <i class="fa-solid fa-qrcode text-lime text-xs"></i>
                    <span class="text-[11px] font-bold tracking-wide">Eceran &amp; Borongan</span>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- BANNER PROMO --}}
@if ($promos->count())
<section class="max-w-7xl mx-auto px-6 -mt-10 relative z-20">
    <div class="grid md:grid-cols-{{ min(3, max(1, $promos->count())) }} gap-5">
        @foreach ($promos as $i => $promo)
            <a href="{{ route('shop.index', ['promo' => 1]) }}" class="reveal card-hover group relative overflow-hidden rounded-[2rem] p-7 {{ ['bg-gold text-forest', 'bg-hred text-white', 'bg-lime text-forest'][$i % 3] }}" data-delay="{{ $i + 1 }}">
                <i class="fa-solid fa-tags absolute -bottom-6 -right-4 text-[7rem] text-white/25 -rotate-12 transition group-hover:scale-110"></i>
                <span class="text-[10px] font-extrabold uppercase tracking-widest bg-forest text-lime px-3 py-1 rounded-full">Promo</span>
                <h3 class="font-display font-extrabold text-2xl mt-4 leading-tight">{{ $promo->name }}</h3>
                <p class="text-sm font-medium mt-1 opacity-90 max-w-[85%]">{{ $promo->description ?: 'Hemat untuk ' . $promo->products_count . ' produk pilihan.' }}</p>
                <p class="mt-4 font-num font-bold text-3xl">Diskon {{ $promo->value_label }}</p>
                @if ($promo->ends_at)<p class="text-xs font-semibold mt-1 opacity-80">Sampai {{ $promo->ends_at->translatedFormat('d F Y') }}</p>@endif
            </a>
        @endforeach
    </div>
</section>
@endif

{{-- KATEGORI --}}
<section id="kategori" class="max-w-7xl mx-auto px-6 pt-24 scroll-mt-24">
    <div class="reveal flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
        <div><p class="text-xs font-extrabold tracking-[0.25em] text-hred uppercase">Kategori</p>
            <h2 class="text-3xl md:text-4xl font-extrabold mt-2">Kebutuhan Pokok Sehari-hari</h2></div>
        <a href="{{ route('shop.index') }}" class="text-sm font-bold text-deep hover:underline">Semua produk →</a>
    </div>
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
        @foreach ($categories as $i => $c)
            <a href="{{ route('shop.index', ['category' => $c->slug]) }}" class="reveal card-hover bg-white rounded-[2rem] p-6 text-center border border-forest/5" data-delay="{{ ($i % 4) + 1 }}">
                <div class="w-14 h-14 mx-auto rounded-2xl bg-gradient-to-br from-lime to-gold/60 text-forest flex items-center justify-center text-2xl"><i class="fa-solid {{ $c->icon }}"></i></div>
                <p class="font-display font-extrabold text-sm mt-4 leading-tight">{{ $c->name }}</p>
                <p class="text-[11px] text-slate-400 font-semibold mt-1">{{ $c->active_products_count }} produk</p>
            </a>
        @endforeach
    </div>
</section>

{{-- PRODUK UNGGULAN --}}
<section class="max-w-7xl mx-auto px-6 pt-24">
    <div class="reveal mb-10"><p class="text-xs font-extrabold tracking-[0.25em] text-hred uppercase">Unggulan</p>
        <h2 class="text-3xl md:text-4xl font-extrabold mt-2">Paling Banyak Dibeli</h2></div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        @foreach ($bestSellers as $i => $product)<div class="reveal" data-delay="{{ $i + 1 }}">@include('partials.product-card', ['product' => $product])</div>@endforeach
    </div>
</section>

{{-- PRODUK PROMO --}}
@if ($promoProducts->count())
<section class="max-w-7xl mx-auto px-6 pt-24">
    <div class="reveal mb-10 flex items-end justify-between"><div><p class="text-xs font-extrabold tracking-[0.25em] text-hred uppercase">Promo</p>
        <h2 class="text-3xl md:text-4xl font-extrabold mt-2">Harga Spesial Minggu Ini</h2></div>
        <a href="{{ route('shop.index', ['promo' => 1]) }}" class="text-sm font-bold text-deep hover:underline hidden sm:block">Lihat semua promo →</a></div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        @foreach ($promoProducts as $i => $product)<div class="reveal" data-delay="{{ $i + 1 }}">@include('partials.product-card', ['product' => $product])</div>@endforeach
    </div>
</section>
@endif

{{-- BORONGAN --}}
<section class="max-w-7xl mx-auto px-6 pt-24">
    <div class="reveal relative overflow-hidden rounded-[2.5rem] bg-gradient-to-br from-forest via-deep to-forest p-8 md:p-14 grid md:grid-cols-2 gap-8 items-center">
        <div class="absolute -right-16 -bottom-16 w-72 h-72 bg-gold/25 rounded-full blur-3xl"></div>
        <div class="relative">
            <span class="text-[10px] font-extrabold uppercase tracking-widest bg-gold text-forest px-3 py-1 rounded-full">Layanan Borongan</span>
            <h2 class="text-3xl md:text-4xl font-extrabold text-white mt-4">Pembelian Borongan untuk Warga</h2>
            <p class="text-sage mt-3 leading-relaxed">Koordinator dapat membeli dalam jumlah besar, unggah daftar warga (Excel/Word), bayar QRIS, dan pesanan diantar stokis di wilayah Anda.</p>
            <div class="flex flex-wrap gap-3 mt-7">
                <a href="{{ route('bulk') }}" class="btn-press bg-gold text-forest px-7 py-3.5 rounded-2xl font-extrabold">Masuk / Menu Borongan</a>
            </div>
        </div>
        <ol class="relative space-y-3 text-white text-sm">
            @foreach (['Daftar & login akun borongan', 'Pilih produk & checkout', 'Unggah dokumen daftar warga, periksa hasil baca', 'Bayar QRIS — invoice otomatis', 'Admin meneruskan ke stokis, barang dikirim + foto bukti'] as $n => $t)
                <li class="flex gap-3 items-start bg-white/10 rounded-2xl px-4 py-3"><span class="w-7 h-7 rounded-lg bg-gold text-forest font-extrabold flex items-center justify-center flex-shrink-0">{{ $n + 1 }}</span>{{ $t }}</li>
            @endforeach
        </ol>
    </div>
</section>

{{-- TERBARU --}}
<section class="max-w-7xl mx-auto px-6 pt-24">
    <div class="reveal mb-10"><p class="text-xs font-extrabold tracking-[0.25em] text-hred uppercase">Terbaru</p>
        <h2 class="text-3xl md:text-4xl font-extrabold mt-2">Produk Terbaru</h2></div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        @foreach ($newest as $i => $product)<div class="reveal" data-delay="{{ ($i % 4) + 1 }}">@include('partials.product-card', ['product' => $product])</div>@endforeach
    </div>
</section>

{{-- INFORMASI PEMBELIAN --}}
<section class="max-w-7xl mx-auto px-6 pt-24">
    <div class="bg-white rounded-[2.5rem] border border-forest/5 p-8 md:p-12">
        <div class="reveal text-center max-w-2xl mx-auto"><p class="text-xs font-extrabold tracking-[0.25em] text-hred uppercase">Informasi Pembelian</p>
            <h2 class="text-3xl font-extrabold mt-2">Belanja Mudah, Aman, Tanpa Akun</h2></div>
        <div class="grid md:grid-cols-4 gap-5 mt-10">
            @foreach ([['fa-basket-shopping', 'Pilih Produk', 'Masukkan ke keranjang, atur jumlahnya.'], ['fa-id-card', 'Isi Data', 'Nama, NIK 16 digit & nomor telepon.'], ['fa-qrcode', 'Bayar QRIS', 'Scan dengan e-wallet / m-banking.'], ['fa-file-invoice', 'Invoice Otomatis', 'Unduh PDF; cek riwayat via OTP.']] as $i => [$ic, $t, $d])
                <div class="reveal text-center" data-delay="{{ $i + 1 }}"><div class="w-16 h-16 mx-auto rounded-2xl bg-lime text-forest flex items-center justify-center text-2xl"><i class="fa-solid {{ $ic }}"></i></div>
                    <h3 class="font-display font-extrabold mt-4">{{ $t }}</h3><p class="text-sm text-slate-500 mt-1">{{ $d }}</p></div>
            @endforeach
        </div>
    </div>
</section>

{{-- KONTAK --}}
<section class="max-w-7xl mx-auto px-6 pt-24">
    <div class="reveal rounded-[2.5rem] bg-gold p-8 md:p-12 flex flex-col md:flex-row md:items-center justify-between gap-6 relative overflow-hidden">
        <div class="hidden sm:flex items-center gap-3 opacity-25 pointer-events-none select-none">
            <img src="{{ asset('img/brand/gph.png') }}" alt="" class="w-24 h-24 rounded-full object-cover">
            <img src="{{ asset('img/brand/gpn.png') }}" alt="" class="w-24 h-24 rounded-full object-cover">
        </div>
        <div class="relative"><h2 class="text-3xl font-extrabold text-forest">Ada pertanyaan? Hubungi kami.</h2>
            <p class="text-forest/80 mt-2 font-medium">{{ config('hanura.address') ?: 'Sukabumi, Jawa Barat' }} · {{ config('hanura.phone') }}</p></div>
        <a href="https://wa.me/{{ config('hanura.whatsapp') }}?text={{ rawurlencode('Halo Admin ' . config('hanura.name', 'Gerai Pangan Nurani') . ', permisi. Saya ingin bertanya mengenai informasi produk, harga, maupun layanan pemesanan di Gerai Pangan Nurani. Mohon bantuannya ya, terima kasih.') }}" target="_blank" rel="noopener" class="relative btn-press bg-forest text-white px-8 py-4 rounded-2xl font-extrabold"><i class="fa-brands fa-whatsapp mr-2"></i>Chat WhatsApp</a>
    </div>
</section>
@endsection