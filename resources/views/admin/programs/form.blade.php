@extends('layouts.panel')
@php($editing = $program->exists)
@section('title', $editing ? 'Edit Program' : 'Buat Program')
@section('heading', $editing ? 'Edit Program' : 'Buat Program Baru')
@section('container', 'max-w-4xl')
@section('actions')<a href="{{ $editing ? route('admin.programs.show', $program) : route('admin.programs.index') }}" class="btn-press bg-white border border-forest/10 px-5 py-3 rounded-2xl text-sm font-bold"><i class="fa-solid fa-arrow-left mr-2"></i>Kembali</a>@endsection
@section('content')
<form method="POST" action="{{ $editing ? route('admin.programs.update', $program) : route('admin.programs.store') }}" class="space-y-6">
    @csrf @if ($editing) @method('PUT') @endif
    <div class="bg-white rounded-[2rem] p-6 md:p-8 border border-forest/5 shadow-sm space-y-5">
        <h3 class="font-display font-extrabold text-lg">1. Informasi Program</h3>
        <div><label class="fm-label">Nama Program *</label><input class="fm-input" name="name" value="{{ old('name', $program->name) }}" required placeholder="mis. Bazar Pangan Murah Kecamatan Cibadak"></div>
        <div><label class="fm-label">Deskripsi</label><textarea class="fm-input" rows="2" name="description">{{ old('description', $program->description) }}</textarea></div>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div><label class="fm-label">Tanggal Mulai *</label><input type="date" class="fm-input" name="starts_on" value="{{ old('starts_on', $program->starts_on?->toDateString()) }}" required></div>
            <div><label class="fm-label">Tanggal Selesai</label><input type="date" class="fm-input" name="ends_on" value="{{ old('ends_on', $program->ends_on?->toDateString()) }}"></div>
            <div><label class="fm-label">Jam Mulai</label><input type="time" class="fm-input" name="start_time" value="{{ old('start_time', $program->start_time ? substr((string) $program->start_time, 0, 5) : '') }}"></div>
            <div><label class="fm-label">Jam Selesai</label><input type="time" class="fm-input" name="end_time" value="{{ old('end_time', $program->end_time ? substr((string) $program->end_time, 0, 5) : '') }}"></div>
        </div>
    </div>
    <div class="bg-white rounded-[2rem] p-6 md:p-8 border border-forest/5 shadow-sm space-y-5">
        <h3 class="font-display font-extrabold text-lg">2. Lokasi & Alamat</h3>
        <div><label class="fm-label">Nama Tempat *</label><input class="fm-input" name="venue" value="{{ old('venue', $program->venue) }}" required placeholder="mis. Lapangan Desa Cibadak"></div>
        @include('partials.region-fields', ['districts' => $districts, 'pre' => $program->district_id])
        <div><label class="fm-label">Alamat Lengkap *</label><textarea class="fm-input" rows="2" name="address" required>{{ old('address', $program->address) }}</textarea></div>
        @include('partials.maps-fields', ['m' => $program])
        <div class="grid sm:grid-cols-2 gap-4">
            <div><label class="fm-label">Penanggung Jawab Lapangan</label><input class="fm-input" name="pic_name" value="{{ old('pic_name', $program->pic_name) }}"></div>
            <div><label class="fm-label">Telepon Penanggung Jawab</label><input class="fm-input font-num" name="pic_phone" value="{{ old('pic_phone', \App\Support\Fmt::localPhone($program->pic_phone)) }}" placeholder="081234567890"></div>
        </div>
    </div>
    <div class="bg-white rounded-[2rem] p-6 md:p-8 border border-forest/5 shadow-sm space-y-5">
        <h3 class="font-display font-extrabold text-lg">3. Status</h3>
        <div class="grid sm:grid-cols-2 gap-4">
            <div><label class="fm-label">Status *</label><select name="status" class="fm-input">@foreach (\App\Models\Program::STATUS as $k => $l)<option value="{{ $k }}" @selected(old('status', $program->status) === $k)>{{ $l }}</option>@endforeach</select>
                <p class="text-[11px] text-slate-500 mt-1">Kasir program hanya dapat dibuka saat status <b>Aktif</b>.</p></div>
            <div><label class="fm-label">Catatan internal</label><input class="fm-input" name="notes" value="{{ old('notes', $program->notes) }}"></div>
        </div>
        <button class="btn-press bg-hred text-white px-8 py-3.5 rounded-2xl font-extrabold">{{ $editing ? 'Simpan Perubahan' : 'Simpan Program' }}</button>
    </div>
</form>
@endsection
