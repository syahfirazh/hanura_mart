@extends('layouts.shop')
@section('title', 'Tentang Kami | ' . config('hanura.name'))

@section('content')
<section class="max-w-5xl mx-auto px-6 pt-6">
    <div class="bg-forest rounded-[2.5rem] p-10 md:p-14 relative overflow-hidden">
        <div class="absolute -right-10 -top-10 w-72 h-72 bg-lime/20 rounded-full blur-3xl"></div>
        <p class="text-xs font-extrabold tracking-[0.25em] text-gold uppercase">Tentang Kami</p>
        <h1 class="text-4xl font-extrabold text-white mt-2 leading-tight">Pangan hemat,<br>untuk rakyat.</h1>
    </div>

    <div class="grid md:grid-cols-2 gap-8 mt-10">
        <div class="reveal bg-white rounded-[2rem] p-8 border border-forest/5">
            <h2 class="font-display font-extrabold text-2xl">Siapa Kami</h2>
            <p class="text-slate-600 mt-3 leading-relaxed">{{ config('hanura.name') }} adalah gerai pangan kolaborasi Partai Hanura, GPH (Gerai Pangan Hemat — Perempuan Tani HKTI Jawa Barat) dan GPN (Gerai Pangan Nurani: ketulusan &amp; kualitas pangan kita). Kami menyediakan kebutuhan pokok untuk pembeli umum maupun pembelian borongan oleh PAC.</p>
        </div>
        <div class="reveal bg-lime rounded-[2rem] p-8" data-delay="2">
            <h2 class="font-display font-extrabold text-2xl">Komitmen Kami</h2>
            <ul class="mt-3 space-y-3 font-medium">
                <li><i class="fa-solid fa-circle-check text-deep mr-2"></i>Produk sesuai deskripsi dan takaran.</li>
                <li><i class="fa-solid fa-circle-check text-deep mr-2"></i>Stok online, kasir (POS), dan gudang stokis tercatat rapi.</li>
                <li><i class="fa-solid fa-circle-check text-deep mr-2"></i>Pembayaran aman via QRIS.</li>
                <li><i class="fa-solid fa-circle-check text-deep mr-2"></i>Data pribadi pelanggan dilindungi.</li>
            </ul>
        </div>
    </div>

    <div class="reveal bg-white rounded-[2rem] p-8 mt-8 border border-forest/5">
        <h2 class="font-display font-extrabold text-2xl">Perlindungan Data Pribadi</h2>
        <p class="text-slate-600 mt-3 leading-relaxed">Saat checkout kami meminta nama, NIK, dan nomor WhatsApp. NIK disimpan terenkripsi, hanya 4 digit terakhir yang dapat terlihat oleh petugas, dan tidak dipakai untuk keperluan lain. Nomor WhatsApp hanya dipakai untuk mengirim promo bila Anda memberi persetujuan secara eksplisit, dan persetujuan itu dapat dicabut kapan saja.</p>
    </div>
</section>
@endsection
