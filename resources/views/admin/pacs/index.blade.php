@extends('layouts.panel')
@section('title', 'PAC')
@section('heading', 'Manajemen PAC')
@section('subheading', 'Koordinator pembelian borongan per kecamatan & dapil.')
@section('content')
<form class="bg-white rounded-[2rem] p-5 border border-forest/5 shadow-sm grid md:grid-cols-12 gap-3 mb-5">
    <input name="q" value="{{ request('q') }}" placeholder="Nama PAC / koordinator / email…" class="fm-input md:col-span-4">
    <select name="dapil_id" class="fm-input md:col-span-3"><option value="">Semua dapil</option>@foreach ($dapils as $d)<option value="{{ $d->id }}" @selected(request('dapil_id') == $d->id)>{{ $d->name }}</option>@endforeach</select>
    <select name="district_id" class="fm-input md:col-span-3"><option value="">Semua kecamatan</option>@foreach ($districts as $d)<option value="{{ $d->id }}" @selected(request('district_id') == $d->id)>{{ $d->name }}</option>@endforeach</select>
    <button class="btn-press md:col-span-2 bg-forest text-white rounded-2xl font-bold">Filter</button></form>

<div class="flex items-center justify-end mb-3">
    @include('partials.per-page', ['id' => 'admin_pacs'])
</div>

<div class="bg-white rounded-[2rem] border border-forest/5 shadow-sm overflow-x-auto">
<table class="w-full text-sm min-w-[820px]"><thead class="bg-cream text-[11px] uppercase tracking-wider text-slate-500"><tr><th class="text-left p-4">PAC</th><th class="text-left">Wilayah</th><th class="text-left">WhatsApp</th><th>Transaksi</th><th class="text-right">Total Beli</th><th>Warga</th><th>Akun</th><th></th></tr></thead><tbody class="divide-y divide-forest/5">
@forelse ($pacs as $u)@php($p = $u->pacProfile)
<tr class="hover:bg-cream/50"><td class="p-4"><b>{{ $p?->pac_name }}</b><p class="text-xs text-slate-400">{{ $p?->coordinator_name }} · {{ $u->email }}</p></td>
    <td>{{ $p?->district?->name }}<p class="text-xs text-slate-400">{{ $p?->dapil?->name }}</p></td><td class="font-num">{{ \App\Support\Fmt::localPhone($p?->phone) }}</td>
    <td class="text-center font-num">{{ $u->paid_orders }}</td><td class="text-right font-num font-bold">@rp($u->paid_total)</td><td class="text-center font-num">{{ $wargaCounts[$u->id] ?? 0 }}</td>
    <td class="text-center"><span class="text-[10px] font-extrabold px-2.5 py-1 rounded-full {{ $u->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-500' }}">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
    <td class="p-4 text-right whitespace-nowrap"><a href="{{ route('admin.pacs.show', $u) }}" class="btn-press inline-block bg-forest text-white text-xs font-bold px-3.5 py-2 rounded-xl">Detail</a>
        <form method="POST" action="{{ route('admin.pacs.toggle', $u) }}" class="inline" data-confirm="{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun PAC ini?">@csrf<button class="text-xs font-bold text-slate-500 hover:text-hred ml-2">{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form></td></tr>
@empty<tr><td colspan="8" class="p-10 text-center text-slate-400">Belum ada PAC terdaftar.</td></tr>@endforelse</tbody></table></div>
<div class="mt-5">{{ $pacs->links() }}</div>
@endsection