@extends('layouts.panel')
@section('title', 'Profil Koordinator')
@section('heading', 'Profil Koordinator')
@section('container', 'max-w-3xl')
@section('content')
<form method="POST" action="{{ route('pac.profile.update') }}" class="bg-white rounded-[2rem] p-6 md:p-8 border border-forest/5 shadow-sm space-y-5">@csrf @method('PUT')
    <div class="grid sm:grid-cols-2 gap-4">
        <div><label class="fm-label">Nama PAC</label><input class="fm-input bg-slate-50" value="{{ $pac->pac_name }}" readonly></div>
        <div><label class="fm-label">Nama Koordinator *</label><input class="fm-input" name="coordinator_name" value="{{ old('coordinator_name', $pac->coordinator_name) }}" required></div>
        <div><label class="fm-label">Kecamatan</label><input class="fm-input bg-slate-50" value="{{ $pac->district?->name }}" readonly></div>
        <div><label class="fm-label">Dapil</label><input class="fm-input bg-slate-50" value="{{ $pac->dapil?->name }}" readonly></div>
        <div class="sm:col-span-2"><label class="fm-label">Nomor WhatsApp *</label><input class="fm-input font-num" name="phone" value="{{ old('phone', \App\Support\Fmt::localPhone($pac->phone)) }}" required></div>
    </div>
    <div><label class="fm-label">Alamat Koordinator *</label><textarea class="fm-input" rows="2" name="address" required>{{ old('address', $pac->address) }}</textarea></div>
    @include('partials.maps-fields', ['m' => $pac])
    <label class="flex gap-3 items-start text-xs text-slate-600 bg-cream rounded-2xl p-3"><input type="checkbox" name="wa_consent" value="1" class="mt-0.5 accent-forest w-4 h-4" @checked(old('wa_consent', $pac->wa_consent))><span>{{ config('hanura.consent_text') }}</span></label>
    <button class="btn-press bg-forest text-white px-8 py-3.5 rounded-2xl font-extrabold">Simpan Perubahan</button>
</form>
@endsection
