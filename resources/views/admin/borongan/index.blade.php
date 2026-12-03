@extends('layouts.panel')
@section('title', 'Pesanan Borongan')
@section('heading', 'Pesanan Borongan PAC')
@section('subheading', 'Invoice PAC yang sudah dibayar → pilih stokis berdasarkan dapil → pantau pengiriman.')
@section('content')
<form class="bg-white rounded-[2rem] p-5 border border-forest/5 shadow-sm grid md:grid-cols-12 gap-3 mb-5">
    <input name="q" value="{{ request('q') }}" placeholder="No. invoice / nama PAC…" class="fm-input md:col-span-3">
    <select name="dapil_id" class="fm-input md:col-span-2"><option value="">Semua dapil</option>@foreach ($dapils as $d)<option value="{{ $d->id }}" @selected(request('dapil_id') == $d->id)>{{ $d->name }}</option>@endforeach</select>
    <select name="district_id" class="fm-input md:col-span-3"><option value="">Semua kecamatan</option>@foreach ($districts as $d)<option value="{{ $d->id }}" @selected(request('district_id') == $d->id)>{{ $d->name }}</option>@endforeach</select>
    <select name="status" class="fm-input md:col-span-3"><option value="">Semua status</option>@foreach (\App\Models\DistributionOrder::LABELS as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select>
    <button class="btn-press md:col-span-1 bg-forest text-white rounded-2xl font-bold">Cari</button></form>

<div class="flex items-center justify-end mb-3">
    @include('partials.per-page', ['id' => 'admin_borongan'])
</div>

<div class="bg-white rounded-[2rem] border border-forest/5 shadow-sm overflow-x-auto">
<table class="w-full text-sm min-w-[900px]"><thead class="bg-cream text-[11px] uppercase tracking-wider text-slate-500"><tr><th class="text-left p-4">Invoice</th><th class="text-left">PAC</th><th class="text-left">Wilayah</th><th>Item</th><th class="text-right">Total</th><th class="text-left">Stokis</th><th>Status Distribusi</th><th></th></tr></thead><tbody class="divide-y divide-forest/5">
@forelse ($orders as $o)@php($p = $o->user?->pacProfile)@php($d = $o->distribution)
<tr class="hover:bg-cream/50"><td class="p-4"><b class="font-num">{{ $o->invoice_no }}</b><p class="text-xs text-slate-400">{{ $o->paid_at?->format('d/m/Y H:i') }}</p></td>
    <td><b>{{ $p?->pac_name }}</b><p class="text-xs text-slate-400">{{ $p?->coordinator_name }}</p></td><td>{{ $p?->district?->name }}<p class="text-xs text-slate-400">{{ $p?->dapil?->name }}</p></td>
    <td class="text-center font-num">{{ $o->items_qty }}</td><td class="text-right font-num font-bold">@rp($o->grand_total)</td><td>{{ $d && $d->status !== 'cancelled' ? $d->warehouse?->name : '—' }}</td>
    <td class="text-center">@include('partials.dist-badge', ['status' => $d?->status])</td>
    <td class="p-4 text-right"><a href="{{ route('admin.borongan.show', $o) }}" class="btn-press inline-block {{ !$d || $d->status === 'cancelled' ? 'bg-hred' : 'bg-forest' }} text-white text-xs font-bold px-4 py-2 rounded-xl">{{ !$d || $d->status === 'cancelled' ? 'Kirim ke Stokis' : 'Pantau' }}</a></td></tr>
@empty<tr><td colspan="8" class="p-10 text-center text-slate-400">Belum ada invoice PAC yang dibayar.</td></tr>@endforelse</tbody></table></div>
<div class="mt-5">{{ $orders->links() }}</div>
@endsection