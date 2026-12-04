<!DOCTYPE html>
<html lang="id"><head>@include('partials.head')<title>403 | Gerai Pangan Nurani</title></head>
<body class="min-h-screen flex items-center justify-center p-6 hero-bg">
  <div class="text-center bg-white rounded-[2.5rem] p-10 md:p-14 max-w-md shadow-2xl modal-card">
    <img src="{{ asset('img/brand/hanura.png') }}" class="h-20 w-auto mx-auto" alt="Logo Gerai Pangan Nurani">
    <p class="font-display font-extrabold text-7xl text-forest mt-4 font-num">403</p>
    <h1 class="text-xl font-extrabold mt-2">Akses Ditolak</h1>
    <p class="text-slate-500 mt-2 text-sm">Anda tidak memiliki hak akses ke halaman ini.</p>
    @php($me = auth()->user())
    <a href="{{ $me ? $me->homeRoute() : url('/') }}" class="btn-press inline-block mt-7 bg-forest text-white px-7 py-3.5 rounded-2xl font-bold">{{ $me ? 'Kembali ke Dashboard Saya' : 'Kembali ke Beranda' }}</a>
  </div></body></html>