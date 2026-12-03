@extends('layouts.panel')
@section('title', 'Transaksi')
@section('heading', 'Manajemen Transaksi')
@section('subheading', 'Seluruh transaksi: online (umum), POS kasir, dan borongan PAC.')
@section('content')
<form class="bg-white rounded-[2rem] p-5 border border-forest/5 shadow-sm grid md:grid-cols-12 gap-3 mb-5">
    <input name="q" value="{{ request('q') }}" placeholder="No. invoice / nama pembeli…" class="fm-input md:col-span-3">
    <select name="channel" class="fm-input md:col-span-2"><option value="">Semua jenis</option>@foreach (\App\Models\Order::CHANNELS as $k => $l)<option value="{{ $k }}" @selected(request('channel') === $k)>{{ $l }}</option>@endforeach</select>
    <select name="payment" class="fm-input md:col-span-2"><option value="">Semua status</option>@foreach (\App\Models\Order::PAYMENT_LABELS as $k => $l)<option value="{{ $k }}" @selected(request('payment') === $k)>{{ $l }}</option>@endforeach</select>
    <input type="date" name="from" value="{{ request('from') }}" class="fm-input md:col-span-2"><input type="date" name="to" value="{{ request('to') }}" class="fm-input md:col-span-2">
    <button class="btn-press md:col-span-1 bg-forest text-white rounded-2xl font-bold">Cari</button>
</form>

<div class="flex items-center justify-end mb-3">
    @include('partials.per-page', ['id' => 'admin_orders'])
</div>

<div class="bg-white rounded-[2rem] border border-forest/5 shadow-sm overflow-x-auto">
<table class="w-full text-sm min-w-[860px]"><thead class="bg-cream text-[11px] uppercase tracking-wider text-slate-500"><tr>
    <th class="text-left p-4">Invoice</th><th class="text-left">Pembeli</th><th>Jenis</th><th>Item</th><th>Metode</th><th class="text-right">Total</th><th>Status</th><th></th></tr></thead>
<tbody class="divide-y divide-forest/5">
@forelse ($orders as $o)
    <tr class="hover:bg-cream/50"><td class="p-4"><p class="font-bold font-num">{{ $o->invoice_no }}</p><p class="text-xs text-slate-400">{{ $o->created_at->format('d/m/Y H:i') }}</p></td>
        <td>@if ($o->channel === 'pac')<b>{{ $o->user?->pacProfile?->pac_name ?? $o->customer_name }}</b><p class="text-xs text-slate-400">{{ $o->user?->pacProfile?->coordinator_name }}</p>
            @else<b>{{ $o->customer_name ?: 'Walk-in' }}</b>@if ($o->customer)<p class="text-xs text-slate-400 font-num">NIK {{ $o->customer->nik_masked }} · {{ $o->customer->phone }}</p>@endif @endif</td>
        <td class="text-center"><span class="text-[10px] font-extrabold px-2.5 py-1 rounded-full {{ $o->channel_badge }}">{{ $o->channel_label }}</span>@if ($o->program)<p class="text-[10px] text-slate-400 mt-1 max-w-[110px] mx-auto truncate">{{ $o->program->name }}</p>@endif</td>
        <td class="text-center font-num">{{ $o->items_qty }}</td><td class="text-center uppercase text-xs font-bold">{{ $o->paymentMethod?->code ?? '-' }}</td>
        <td class="text-right font-num font-bold">@rp($o->grand_total)</td>
        <td class="text-center"><span class="text-[10px] font-extrabold px-2.5 py-1 rounded-full {{ $o->payment_badge }}">{{ $o->payment_label }}</span></td>
        <td class="p-4 text-right"><a href="{{ route('admin.orders.show', $o) }}" class="btn-press inline-block bg-forest text-white text-xs font-bold px-4 py-2 rounded-xl">Detail</a></td></tr>
@empty<tr><td colspan="8" class="p-10 text-center text-slate-400">Tidak ada transaksi.</td></tr>@endforelse
</tbody></table></div>
<div class="mt-5">{{ $orders->links() }}</div>
@endsection