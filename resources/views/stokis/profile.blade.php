@extends('layouts.panel')
@section('title', 'Profil Gudang')
@section('heading', 'Profil Gudang')
@section('container', 'max-w-3xl')
@section('content')
<form method="POST" action="{{ route('stokis.profile.update') }}" class="bg-white rounded-[2rem] p-6 md:p-8 border border-forest/5 shadow-sm space-y-5">@csrf @method('PUT')
    <div class="grid sm:grid-cols-2 gap-4">
        <div><label class="fm-label">Nama Stokis</label><input class="fm-input bg-slate-50" value="{{ $sp?->stokis_name }}" readonly></div>
        <div><label class="fm-label">Nama Gudang *</label><input class="fm-input" name="name" value="{{ old('name', $w->name) }}" required></div>
        <div><label class="fm-label">Kecamatan</label><input class="fm-input bg-slate-50" value="{{ $w->district?->name }}" readonly></div><div><label class="fm-label">Dapil</label><input class="fm-input bg-slate-50" value="{{ $w->dapil?->name }}" readonly></div>
        <div class="sm:col-span-2"><label class="fm-label">Telepon / WhatsApp *</label><input class="fm-input font-num" name="phone" value="{{ old('phone', \App\Support\Fmt::localPhone($w->phone)) }}" required></div></div>
    <div><label class="fm-label">Alamat Lengkap *</label><textarea class="fm-input" rows="2" name="address" required>{{ old('address', $w->address) }}</textarea></div>
    @include('partials.maps-fields', ['m' => $w])
    <button class="btn-press bg-deep text-white px-8 py-3.5 rounded-2xl font-extrabold">Simpan Perubahan</button>
</form>
@endsection
