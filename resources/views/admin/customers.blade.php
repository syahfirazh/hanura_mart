@extends('layouts.panel')
@section('title', 'Pelanggan')
@section('heading', 'Pelanggan Umum')
@section('subheading', 'Data pembeli dari checkout online. NIK tersamar; promosi WhatsApp hanya untuk yang memberi persetujuan.')
@section('content')
<form class="bg-white rounded-[2rem] p-5 border border-forest/5 shadow-sm flex flex-wrap gap-3 mb-5">
    <input name="q" value="{{ request('q') }}" placeholder="Cari nama / telepon…" class="fm-input flex-1 min-w-[200px]">
    <label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="consent" value="1" @checked(request('consent')) onchange="this.form.submit()" class="accent-forest w-4 h-4">Setuju promosi saja</label>
    <button class="btn-press bg-forest text-white px-6 rounded-2xl font-bold">Cari</button></form>

<div class="flex items-center justify-end mb-3">
    @include('partials.per-page', ['id' => 'admin_customers'])
</div>

<div class="bg-white rounded-[2rem] border border-forest/5 shadow-sm overflow-x-auto">
<table class="w-full text-sm min-w-[760px]"><thead class="bg-cream text-[11px] uppercase tracking-wider text-slate-500"><tr><th class="text-left p-4">Nama</th><th class="text-left">NIK</th><th class="text-left">Telepon</th><th>Pembelian</th><th class="text-right">Total</th><th>Promosi WA</th><th></th></tr></thead><tbody class="divide-y divide-forest/5">
@forelse ($customers as $c)
<tr class="hover:bg-cream/50"><td class="p-4 font-bold">{{ $c->name }}<p class="text-xs text-slate-400 font-normal">sejak {{ $c->created_at->format('d/m/Y') }}</p></td><td class="font-num text-slate-500">{{ $c->nik_masked }}</td><td class="font-num">{{ $c->phone }}</td>
    <td class="text-center font-num">{{ $c->paid_orders }}</td><td class="text-right font-num font-bold">@rp($c->paid_total)</td>
    <td class="text-center">@if ($c->wa_consent)<span class="text-[10px] font-extrabold bg-emerald-100 text-emerald-700 px-2.5 py-1 rounded-full">Setuju</span>@else<span class="text-[10px] font-extrabold bg-slate-200 text-slate-500 px-2.5 py-1 rounded-full">Tidak</span>@endif</td>
    <td class="p-4 text-right">@if ($c->wa_consent)<form method="POST" action="{{ route('admin.customers.revoke', $c) }}" data-confirm="Cabut persetujuan promosi {{ $c->name }}?">@csrf<button class="text-xs font-bold text-red-500 hover:underline">Opt-out</button></form>@endif</td></tr>
@empty<tr><td colspan="7" class="p-10 text-center text-slate-400">Belum ada pelanggan.</td></tr>@endforelse</tbody></table></div>
<div class="mt-5">{{ $customers->links() }}</div>
@endsection