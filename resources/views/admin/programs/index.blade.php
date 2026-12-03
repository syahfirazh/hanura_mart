@extends('layouts.panel')
@section('title', 'Program')
@section('heading', 'Program (Event Daerah)')
@section('subheading', 'Atur event partai di daerah: tanggal, lokasi, lalu jalankan kasir khusus program.')
@section('actions')<a href="{{ route('admin.programs.create') }}" class="btn-press bg-hred text-white px-5 py-3 rounded-2xl text-sm font-bold"><i class="fa-solid fa-plus mr-2"></i>Buat Program</a>@endsection
@section('content')
<form class="bg-white rounded-[2rem] p-5 border border-forest/5 shadow-sm flex flex-wrap gap-3 mb-5">
    <input name="q" value="{{ request('q') }}" placeholder="Cari nama / tempat program…" class="fm-input flex-1 min-w-[200px]">
    <select name="status" class="fm-input md:w-52" onchange="this.form.submit()"><option value="">Semua status</option>@foreach (\App\Models\Program::STATUS as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select>
    <button class="btn-press bg-forest text-white px-6 rounded-2xl font-bold">Cari</button></form>
<div class="grid md:grid-cols-2 xl:grid-cols-3 gap-5">
@forelse ($programs as $p)@php($t = $totals[$p->id])
    <div class="bg-white rounded-[2rem] border border-forest/5 shadow-sm overflow-hidden flex flex-col">
        <div class="bg-gradient-to-r from-violet-700 to-violet-900 text-white p-5">
            <div class="flex justify-between items-start gap-2"><span class="text-[10px] font-extrabold px-2.5 py-1 rounded-full {{ $p->status_badge }}">{{ $p->status_label }}</span><i class="fa-solid fa-flag opacity-60"></i></div>
            <h3 class="font-display font-extrabold text-lg mt-2 leading-tight">{{ $p->name }}</h3>
            <p class="text-xs text-violet-200 mt-1"><i class="fa-regular fa-calendar mr-1"></i>{{ $p->date_label }}</p></div>
        <div class="p-5 flex-1 text-sm space-y-1.5">
            <p><i class="fa-solid fa-location-dot text-hred w-5"></i><b>{{ $p->venue }}</b></p><p class="text-xs text-slate-500 pl-5">{{ $p->district?->name }} · {{ $p->dapil?->name }}</p>
            <div class="grid grid-cols-3 gap-2 pt-3 text-center"><div class="bg-cream rounded-xl py-2"><p class="font-num font-extrabold text-sm">{{ $t['tx'] }}</p><p class="text-[10px] text-slate-500 uppercase font-bold">Transaksi</p></div>
                <div class="bg-cream rounded-xl py-2"><p class="font-num font-extrabold text-sm">{{ $t['qty'] }}</p><p class="text-[10px] text-slate-500 uppercase font-bold">Qty</p></div>
                <div class="bg-cream rounded-xl py-2"><p class="font-num font-extrabold text-[11px] leading-5">@rp($t['revenue'])</p><p class="text-[10px] text-slate-500 uppercase font-bold">Pendapatan</p></div></div></div>
        <div class="p-4 pt-0 flex gap-2">
            @if ($p->isOpen())<a href="{{ route('admin.programs.pos', $p) }}" class="btn-press flex-1 text-center bg-hred text-white text-sm font-bold py-2.5 rounded-xl"><i class="fa-solid fa-cash-register mr-1"></i>Buka Kasir</a>@endif
            <a href="{{ route('admin.programs.show', $p) }}" class="btn-press flex-1 text-center bg-forest text-white text-sm font-bold py-2.5 rounded-xl">Detail & Laporan</a></div>
    </div>
@empty<div class="md:col-span-2 xl:col-span-3 text-center py-20 bg-white rounded-[2rem] border border-dashed border-sage"><p class="font-bold">Belum ada program.</p><a href="{{ route('admin.programs.create') }}" class="inline-block mt-4 bg-hred text-white px-6 py-3 rounded-2xl text-sm font-bold">Buat Program Pertama</a></div>@endforelse
</div>
<div class="mt-6">{{ $programs->links() }}</div>
@endsection
