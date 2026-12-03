@extends('layouts.panel')
@section('title', 'Program')
@section('heading', 'Laporan Program')
@section('subheading', 'Hasil penjualan setiap program (event) yang dibuat admin. Hanya-lihat.')
@section('content')
<form class="bg-white rounded-[2rem] p-5 border border-gold/20 shadow-sm grid md:grid-cols-12 gap-3 mb-5">
    <input name="q" value="{{ request('q') }}" placeholder="Cari nama / tempat…" class="fm-input md:col-span-4">
    <select name="status" class="fm-input md:col-span-2"><option value="">Semua status</option>@foreach (\App\Models\Program::STATUS as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select>
    <input type="date" name="from" value="{{ request('from') }}" class="fm-input md:col-span-2" title="Program mulai sejak"><input type="date" name="to" value="{{ request('to') }}" class="fm-input md:col-span-2" title="Program mulai sampai">
    <button class="btn-press md:col-span-2 bg-[#1c170c] text-gold rounded-2xl font-extrabold">Terapkan</button></form>
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
    @foreach ([['Jumlah Program', $grand['count'], 'bg-white'], ['Total Pendapatan', \App\Support\Fmt::rp($grand['revenue']), 'bg-gradient-to-br from-[#1c170c] to-[#3a2f12] text-amber-50'], ['Total Transaksi', \App\Support\Fmt::num($grand['tx']), 'bg-white'], ['Total Produk Terjual', \App\Support\Fmt::num($grand['qty']), 'bg-white']] as [$t, $v, $c])<div class="rounded-[1.75rem] p-5 border border-gold/20 shadow-sm {{ $c }}"><p class="text-[11px] font-extrabold uppercase tracking-wider opacity-70">{{ $t }}</p><p class="font-display font-extrabold text-2xl mt-2 font-num">{{ $v }}</p></div>@endforeach</div>

<div class="flex items-center justify-end mb-3">
    @include('partials.per-page', ['id' => 'owner_programs'])
</div>

<div class="bg-white rounded-[2rem] border border-gold/20 shadow-sm overflow-x-auto"><table class="w-full text-sm min-w-[860px]"><thead class="bg-cream text-[11px] uppercase tracking-wider text-slate-500"><tr><th class="text-left p-4">Program</th><th class="text-left">Tanggal</th><th class="text-left">Lokasi</th><th>Status</th><th>Transaksi</th><th>Qty</th><th class="text-right">Pendapatan</th><th></th></tr></thead><tbody class="divide-y divide-forest/5">
@forelse ($programs as $p)@php($t = $totals[$p->id])
<tr class="hover:bg-cream/50"><td class="p-4 font-bold">{{ $p->name }}</td><td class="text-xs">{{ $p->date_label }}</td><td class="text-xs">{{ $p->venue }}<p class="text-slate-400">{{ $p->district?->name }} · {{ $p->dapil?->name }}</p></td>
    <td class="text-center"><span class="text-[10px] font-extrabold px-2.5 py-1 rounded-full {{ $p->status_badge }}">{{ $p->status_label }}</span></td><td class="text-center font-num">{{ $t['tx'] }}</td><td class="text-center font-num">{{ $t['qty'] }}</td><td class="text-right font-num font-bold">@rp($t['revenue'])</td>
    <td class="p-4 text-right"><a href="{{ route('owner.programs.show', $p) }}" class="btn-press inline-block bg-[#1c170c] text-gold text-xs font-bold px-4 py-2 rounded-xl">Lihat Laporan</a></td></tr>
@empty<tr><td colspan="8" class="p-10 text-center text-slate-400">Belum ada program.</td></tr>@endforelse</tbody></table></div>
<div class="mt-5">{{ $programs->links() }}</div>
@endsection