@extends('layouts.panel')
@section('title', 'Ranking PAC')
@section('heading', 'Ranking PAC Paling Aktif')
@section('subheading', 'Berdasarkan transaksi lunas ' . $f['from']->format('d/m/Y') . ' – ' . $f['to']->format('d/m/Y') . '.')
@section('content')
<form class="bg-white rounded-[2rem] p-5 border border-gold/20 shadow-sm grid md:grid-cols-12 gap-3 mb-5">
    <select name="preset" class="fm-input md:col-span-3">@foreach (['today' => 'Hari ini', 'week' => 'Minggu ini', 'month' => 'Bulan ini', 'year' => 'Tahun ini', 'custom' => 'Rentang tanggal'] as $k => $l)<option value="{{ $k }}" @selected($f['preset'] === $k)>{{ $l }}</option>@endforeach</select>
    <input type="date" name="from" value="{{ $f['from']->toDateString() }}" class="fm-input md:col-span-2"><input type="date" name="to" value="{{ $f['to']->toDateString() }}" class="fm-input md:col-span-2">
    <select name="by" class="fm-input md:col-span-3"><option value="total" @selected($by === 'total')>Urut: Total pembelian</option><option value="tx" @selected($by === 'tx')>Urut: Frekuensi transaksi</option><option value="qty" @selected($by === 'qty')>Urut: Jumlah barang</option></select>
    <button class="btn-press md:col-span-2 bg-[#1c170c] text-gold rounded-2xl font-extrabold">Terapkan</button></form>
@if ($ranking->count() >= 1)
<div class="grid sm:grid-cols-3 gap-4 mb-6">@foreach ($ranking->take(3) as $r)
    <div class="rounded-[2rem] p-6 text-center border border-gold/30 {{ $r->rank === 1 ? 'bg-gradient-to-b from-yellow-100 to-white sm:-translate-y-2' : 'bg-white' }} shadow-sm"><div class="text-4xl">@include('partials.crown', ['rank' => $r->rank])</div>
        <p class="font-display font-extrabold text-lg mt-2">{{ $r->pac_name }}</p><p class="text-xs text-slate-500">{{ $r->coordinator }} · {{ $r->district }}</p><p class="font-num font-extrabold text-xl mt-3">@rp($r->total)</p><p class="text-xs text-slate-500">{{ $r->tx }} transaksi · {{ $r->qty }} barang</p></div>@endforeach</div>
@endif
<div class="bg-white rounded-[2rem] border border-gold/20 shadow-sm overflow-x-auto"><table class="w-full text-sm min-w-[760px]"><thead class="bg-cream text-[11px] uppercase tracking-wider text-slate-500"><tr><th class="p-4">Peringkat</th><th class="text-left">PAC</th><th class="text-left">Koordinator</th><th class="text-left">Dapil</th><th class="text-left">Kecamatan</th><th>Transaksi</th><th>Barang</th><th class="text-right p-4">Total Pembelian</th></tr></thead><tbody class="divide-y divide-forest/5">
@forelse ($ranking as $r)<tr class="hover:bg-cream/50"><td class="p-4 text-center text-lg">@include('partials.crown', ['rank' => $r->rank])</td><td class="font-bold">{{ $r->pac_name }}</td><td>{{ $r->coordinator }}</td><td>{{ $r->dapil }}</td><td>{{ $r->district }}</td><td class="text-center font-num">{{ $r->tx }}</td><td class="text-center font-num">{{ $r->qty }}</td><td class="p-4 text-right font-num font-bold">@rp($r->total)</td></tr>
@empty<tr><td colspan="8" class="p-10 text-center text-slate-400">Belum ada pembelian borongan pada periode ini.</td></tr>@endforelse</tbody></table></div>
@endsection
