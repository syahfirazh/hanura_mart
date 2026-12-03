@extends('layouts.auth')
@php($role = 'pac')
@section('title', 'Registrasi PAC')
@section('width', 'max-w-2xl')
@section('card')
<h1 class="font-display font-extrabold text-2xl">Registrasi Akun PAC</h1>
<p class="text-sm text-slate-500 mt-1 mb-6">Akun PAC diperlukan untuk pembelian borongan. Sudah punya akun? <a href="{{ route('pac.login') }}" class="font-bold text-deep hover:underline">Login</a></p>
<form method="POST" action="{{ route('pac.register.post') }}" class="space-y-5" novalidate>
    @csrf
    <div class="grid sm:grid-cols-2 gap-4">
        <div><label class="fm-label">Nama PAC *</label><input class="fm-input" name="pac_name" value="{{ old('pac_name') }}" required placeholder="mis. PAC Cibadak"></div>
        <div><label class="fm-label">Nama Koordinator *</label><input class="fm-input" name="coordinator_name" value="{{ old('coordinator_name') }}" required></div>
        <div class="sm:col-span-2"><label class="fm-label">Nomor WhatsApp *</label><input class="fm-input font-num" name="phone" type="tel" value="{{ old('phone') }}" required placeholder="081234567890"></div>
    </div>
    @include('partials.region-fields', ['districts' => $districts])
    <div><label class="fm-label">Alamat Koordinator *</label><textarea class="fm-input" name="address" rows="2" required>{{ old('address') }}</textarea></div>
    @include('partials.maps-fields', ['m' => null])
    <div class="grid sm:grid-cols-2 gap-4">
        <div><label class="fm-label">Email *</label><input class="fm-input" type="email" name="email" value="{{ old('email') }}" required></div>
        <div><label class="fm-label">Username (opsional)</label><input class="fm-input" name="username" value="{{ old('username') }}"></div>
        <div><label class="fm-label">Password * (min. 8 karakter)</label><input class="fm-input" type="password" name="password" required autocomplete="new-password"></div>
        <div><label class="fm-label">Konfirmasi Password *</label><input class="fm-input" type="password" name="password_confirmation" required autocomplete="new-password"></div>
    </div>
    <label class="flex gap-3 items-start text-sm"><input type="checkbox" name="terms" value="1" class="mt-1 accent-forest w-4 h-4" required>
        <span>Saya menyetujui <b>ketentuan penggunaan akun PAC</b>: data warga yang diunggah dijamin benar, digunakan hanya untuk keperluan distribusi, dan dilindungi sesuai kebijakan privasi.</span></label>
    <label class="flex gap-3 items-start text-xs text-slate-600 bg-cream rounded-2xl p-3"><input type="checkbox" name="wa_consent" value="1" class="mt-0.5 accent-forest w-4 h-4" @checked(old('wa_consent'))><span><b>Opsional.</b> {{ config('hanura.consent_text') }}</span></label>
    <button class="btn-press w-full py-3.5 rounded-2xl font-extrabold bg-forest text-white hover:bg-deep">Daftar Akun PAC</button>
</form>
@endsection
