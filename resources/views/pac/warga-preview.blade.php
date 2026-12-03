@extends('layouts.panel')
@section('title', 'Periksa Dokumen')
@section('heading', 'Periksa Hasil Pembacaan')
@section('subheading', $import->original_name)
@section('actions')<a href="{{ route('pac.warga') }}" class="btn-press bg-white border border-forest/10 px-5 py-3 rounded-2xl text-sm font-bold"><i class="fa-solid fa-arrow-left mr-2"></i>Kembali</a>@endsection
@section('content')
@php($draft = $import->status === 'draft')
<div class="grid grid-cols-3 gap-4 mb-5">
    @foreach ([['Total baris', $import->total_rows, 'bg-white'], ['Valid', $import->valid_rows, 'bg-emerald-50 text-emerald-700'], ['Bermasalah', $import->invalid_rows, $import->invalid_rows ? 'bg-red-50 text-red-600' : 'bg-white']] as [$l, $v, $c])<div class="rounded-2xl p-4 border border-forest/5 {{ $c }}"><p class="text-[11px] font-extrabold uppercase tracking-wider opacity-70">{{ $l }}</p><p class="font-display font-extrabold text-2xl font-num">{{ $v }}</p></div>@endforeach</div>
@if ($draft)
<div class="mb-5 bg-gold/15 border border-gold/40 rounded-2xl p-4 text-sm flex flex-wrap items-center gap-3"><span class="flex-1 min-w-[240px]">Perbaiki atau hapus baris merah. Baris bermasalah <b>tidak akan disimpan</b>. NIK ditampilkan penuh hanya pada halaman ini agar Anda dapat memeriksanya.</span>
    <form method="POST" action="{{ route('pac.warga.confirm', $import) }}" data-confirm="Simpan {{ $import->valid_rows }} data valid? Baris bermasalah dilewati.">@csrf<button class="btn-press bg-forest text-white px-6 py-3 rounded-2xl font-bold" @disabled($import->valid_rows < 1)><i class="fa-solid fa-check mr-2"></i>Konfirmasi & Simpan</button></form>
    <form method="POST" action="{{ route('pac.warga.destroy', $import) }}" data-confirm="Hapus draft dokumen ini?">@csrf @method('DELETE')<button class="text-sm font-bold text-red-500 hover:underline">Hapus draft</button></form></div>
@endif
<div class="bg-white rounded-[2rem] border border-forest/5 shadow-sm overflow-x-auto"><table class="w-full text-sm min-w-[820px]"><thead class="bg-cream text-[11px] uppercase tracking-wider text-slate-500"><tr><th class="p-3 text-left">#</th><th class="text-left">Nama</th><th class="text-left">NIK</th><th class="text-left">Telepon</th><th>Status</th><th></th></tr></thead><tbody class="divide-y divide-forest/5">
@foreach ($rows as $r)
    <tr class="{{ $r->status === 'valid' ? '' : ($r->status === 'duplicate' ? 'bg-amber-50' : 'bg-red-50') }}">
    @if ($draft)
        <form id="rf{{ $r->id }}" method="POST" action="{{ route('pac.warga.row.update', [$import, $r]) }}">@csrf @method('PUT')</form>
        <td class="p-3 font-num text-slate-400">{{ $r->row_no }}</td>
        <td><input form="rf{{ $r->id }}" name="name" value="{{ $r->name }}" class="fm-input !py-2 text-xs"></td>
        <td><input form="rf{{ $r->id }}" name="nik" value="{{ $r->nik }}" inputmode="numeric" maxlength="16" class="fm-input !py-2 text-xs font-num"></td>
        <td><input form="rf{{ $r->id }}" name="phone" value="{{ $r->phone }}" class="fm-input !py-2 text-xs font-num"></td>
        <td class="text-center px-2"><span class="text-[10px] font-extrabold px-2 py-1 rounded-full {{ $r->status === 'valid' ? 'bg-emerald-100 text-emerald-700' : ($r->status === 'duplicate' ? 'bg-amber-100 text-amber-700' : 'bg-red-100 text-red-600') }}">{{ ['valid' => 'Valid', 'invalid' => 'Tidak valid', 'duplicate' => 'Duplikat'][$r->status] }}</span>@if ($r->error)<p class="text-[10px] text-red-500 mt-1 max-w-[160px]">{{ $r->error }}</p>@endif</td>
        <td class="p-3 text-right whitespace-nowrap"><button form="rf{{ $r->id }}" class="btn-press bg-forest text-white text-[11px] font-bold px-3 py-2 rounded-lg">Simpan</button>
            <form method="POST" action="{{ route('pac.warga.row.delete', [$import, $r]) }}" class="inline">@csrf @method('DELETE')<button class="text-red-500 px-2" aria-label="Hapus"><i class="fa-solid fa-trash-can"></i></button></form></td>
    @else
        <td class="p-3 font-num text-slate-400">{{ $r->row_no }}</td><td class="font-bold">{{ $r->name }}</td><td class="font-num text-slate-500">{{ $r->nik_masked }}</td><td class="font-num">{{ $r->phone }}</td><td class="text-center text-xs">{{ $r->status }}</td><td></td>
    @endif
    </tr>
@endforeach</tbody></table></div>
@if ($draft)
<form method="POST" action="{{ route('pac.warga.row.add', $import) }}" class="mt-5 bg-white rounded-[2rem] p-5 border border-forest/5 shadow-sm grid md:grid-cols-4 gap-3 items-end">@csrf
    <div><label class="fm-label">Nama</label><input name="name" class="fm-input" required></div><div><label class="fm-label">NIK</label><input name="nik" class="fm-input font-num" maxlength="16" inputmode="numeric" required></div><div><label class="fm-label">Telepon</label><input name="phone" class="fm-input font-num" required></div>
    <button class="btn-press bg-gold text-forest py-3 rounded-2xl font-bold">+ Tambah Baris</button></form>
@endif
@endsection
