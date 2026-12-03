<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
    <title>@yield('title') | {{ config('hanura.name') }}</title>
</head>
<body class="min-h-screen overflow-x-hidden">
@php
    $themes = [
        'admin'  => ['from-[#4a0e14] via-[#2a070b] to-[#120305]', 'bg-hred hover:bg-red-700 text-white', 'text-red-200', 'Admin DPC', 'fa-user-shield', 'Pengelola penjualan, stok, POS & distribusi'],
        'owner'  => ['from-[#1c170c] via-[#0f0c05] to-black', 'bg-gold hover:bg-amber-400 text-[#1c170c]', 'text-amber-200', 'Owner', 'fa-crown', 'Monitoring penjualan & performa'],
        'stokis' => ['from-[#0f4a2b] via-[#093019] to-[#04160a]', 'bg-[#9be37a] hover:bg-[#b6f09b] text-[#06210f]', 'text-emerald-200', 'Stokis / Gudang', 'fa-warehouse', 'Pengelola gudang & pengiriman borongan'],
        'pac'    => ['from-forest via-deep to-forest', 'bg-gold hover:bg-amber-400 text-forest', 'text-lime', 'PAC Borongan', 'fa-people-group', 'Koordinator pembelian borongan'],
    ];
    [$bg, $btn, $soft, $label, $icon, $desc] = $themes[$role ?? 'pac'] ?? $themes['pac'];
@endphp
<div class="min-h-screen bg-gradient-to-br {{ $bg }} relative flex items-center justify-center p-4 py-10">
    <div class="absolute -top-20 -right-20 w-96 h-96 bg-gold/15 rounded-full blur-3xl"></div>
    <div class="absolute -bottom-24 -left-24 w-96 h-96 bg-hred/15 rounded-full blur-3xl"></div>
    <div class="w-full @yield('width', 'max-w-md') relative modal-card">
        <div class="text-center mb-6">
            <a href="{{ route('home') }}" class="inline-block">@include('partials.brand', ['size' => 'lg', 'dark' => true])</a>
            <p class="mt-4 inline-flex items-center gap-2 text-[11px] font-extrabold uppercase tracking-[0.2em] {{ $soft }}"><i class="fa-solid {{ $icon }}"></i>{{ $label }}</p>
            <p class="text-xs text-white/60 mt-1">{{ $desc }}</p>
        </div>
        <div class="bg-white rounded-[2rem] shadow-2xl p-7 md:p-9">
            @yield('card')
        </div>
        <p class="text-center text-xs text-white/50 mt-5"><a href="{{ route('home') }}" class="hover:text-white"><i class="fa-solid fa-arrow-left mr-1"></i>Kembali ke beranda</a></p>
    </div>
</div>
@include('partials.flash')
@stack('scripts')
</body>
</html>
