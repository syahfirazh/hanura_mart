@extends('layouts.auth')
@section('title', 'Login ' . ucfirst($role))
@section('card')
@php
    $btn = ['admin' => 'bg-hred hover:bg-red-700 text-white', 'owner' => 'bg-gold hover:bg-amber-400 text-[#1c170c]', 'stokis' => 'bg-deep hover:bg-forest text-white', 'pac' => 'bg-forest hover:bg-deep text-white'][$role];
    $titles = ['admin' => 'Login Admin DPC', 'owner' => 'Login Owner', 'stokis' => 'Login Stokis', 'pac' => 'Login PAC'];
@endphp
<h1 class="font-display font-extrabold text-2xl">{{ $titles[$role] }}</h1>
<p class="text-sm text-slate-500 mt-1 mb-6">Masukkan email / username dan password akun {{ $role === 'pac' ? 'PAC' : ($role === 'owner' ? 'owner' : ($role === 'stokis' ? 'stokis' : 'admin')) }} Anda.</p>
<form method="POST" action="{{ route($role . '.login') }}" class="space-y-4" novalidate>
    @csrf
    <div><label class="fm-label">Email / Username</label>
        <input class="fm-input" name="login" value="{{ old('login') }}" required autofocus autocomplete="username"></div>
    <div><label class="fm-label">Password</label>
        <div class="relative"><input id="pw" class="fm-input pr-12" type="password" name="password" required autocomplete="current-password">
            <button type="button" onclick="var i=document.getElementById('pw');i.type=i.type==='password'?'text':'password'" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400" aria-label="Tampilkan password"><i class="fa-regular fa-eye"></i></button></div></div>
    <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remember" value="1" class="accent-forest w-4 h-4" checked> Tetap masuk di perangkat ini</label>
    <button class="btn-press w-full py-3.5 rounded-2xl font-extrabold {{ $btn }}">Masuk</button>
</form>
@if ($role === 'pac')
    <p class="text-sm text-center text-slate-500 mt-6">Belum punya akun PAC? <a href="{{ route('pac.register') }}" class="font-bold text-deep hover:underline">Daftar di sini</a></p>
@elseif ($role === 'stokis')
    <p class="text-sm text-center text-slate-500 mt-6">Belum punya akun? <a href="{{ route('stokis.register') }}" class="font-bold text-deep hover:underline">Registrasi gudang</a></p>
@endif
@endsection
