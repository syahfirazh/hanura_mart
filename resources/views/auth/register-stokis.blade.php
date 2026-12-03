@extends('layouts.auth')
@php($role = 'stokis')
@section('title', 'Registrasi Stokis')
@section('width', 'max-w-2xl')
@section('card')
<h1 class="font-display font-extrabold text-2xl">Registrasi Stokis / Gudang</h1>
<p class="text-sm text-slate-500 mt-1 mb-6">Satu akun mewakili satu gudang. Akun aktif setelah diverifikasi admin DPC. <a href="{{ route('stokis.login') }}" class="font-bold text-deep hover:underline">Login</a></p>

@if (session('error'))
    <div class="mb-5 rounded-2xl bg-red-50 border border-red-200 text-red-700 px-4 py-3 text-sm font-semibold">
        {{ session('error') }}
    </div>
@endif

@if ($errors->any())
    <div class="mb-5 rounded-2xl bg-red-50 border border-red-200 text-red-700 px-4 py-3 text-sm">
        <p class="font-extrabold mb-1">Periksa kembali data pendaftaran Anda:</p>
        <ul class="list-disc list-inside space-y-0.5 font-medium">
            @foreach ($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ route('stokis.register.post') }}" class="space-y-5" novalidate>
    @csrf
    <div class="grid sm:grid-cols-2 gap-4">
        <div>
            <label class="fm-label">Nama Stokis *</label>
            <input class="fm-input @error('stokis_name') border-red-400 @enderror" name="stokis_name" value="{{ old('stokis_name') }}" required>
            @error('stokis_name')<p class="text-xs text-red-600 font-semibold mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="fm-label">Nama Gudang *</label>
            <input class="fm-input @error('warehouse_name') border-red-400 @enderror" name="warehouse_name" value="{{ old('warehouse_name') }}" required>
            @error('warehouse_name')<p class="text-xs text-red-600 font-semibold mt-1">{{ $message }}</p>@enderror
        </div>
        <div class="sm:col-span-2">
            <label class="fm-label">Nomor Telepon / WhatsApp *</label>
            <input class="fm-input font-num @error('phone') border-red-400 @enderror" type="tel" name="phone" value="{{ old('phone') }}" required placeholder="081234567890">
            @error('phone')<p class="text-xs text-red-600 font-semibold mt-1">{{ $message }}</p>@enderror
        </div>
    </div>
    @include('partials.region-fields', ['districts' => $districts])
    @error('district_id')<p class="text-xs text-red-600 font-semibold -mt-3">{{ $message }}</p>@enderror
    <div>
        <label class="fm-label">Alamat Lengkap Gudang *</label>
        <textarea class="fm-input @error('address') border-red-400 @enderror" name="address" rows="2" required>{{ old('address') }}</textarea>
        @error('address')<p class="text-xs text-red-600 font-semibold mt-1">{{ $message }}</p>@enderror
    </div>
    @include('partials.maps-fields', ['m' => null])
    <div class="grid sm:grid-cols-2 gap-4">
        <div>
            <label class="fm-label">Email *</label>
            <input class="fm-input @error('email') border-red-400 @enderror" type="email" name="email" value="{{ old('email') }}" required>
            @error('email')<p class="text-xs text-red-600 font-semibold mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="fm-label">Username (opsional)</label>
            <input class="fm-input @error('username') border-red-400 @enderror" name="username" value="{{ old('username') }}">
            @error('username')<p class="text-xs text-red-600 font-semibold mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="fm-label">Password * (min. 8 karakter)</label>
            <input class="fm-input @error('password') border-red-400 @enderror" type="password" name="password" required autocomplete="new-password">
            @error('password')<p class="text-xs text-red-600 font-semibold mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="fm-label">Konfirmasi Password *</label>
            <input class="fm-input" type="password" name="password_confirmation" required autocomplete="new-password">
        </div>
    </div>
    <div>
        <label class="flex gap-3 items-start text-sm cursor-pointer">
            <input type="checkbox" name="terms" value="1" @checked(old('terms')) class="mt-1 accent-forest w-4 h-4" required>
            <span>Saya bertanggung jawab atas stok gudang dan menyetujui ketentuan pengelolaan pesanan borongan.</span>
        </label>
        @error('terms')<p class="text-xs text-red-600 font-semibold mt-1">{{ $message }}</p>@enderror
    </div>
    <button type="submit" class="btn-press w-full py-3.5 rounded-2xl font-extrabold bg-deep text-white hover:bg-forest">Kirim Pendaftaran</button>
</form>
@endsection