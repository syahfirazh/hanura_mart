@extends('layouts.panel')
@section('title', 'Transaksi')
@section('heading', 'Daftar Transaksi (hanya-lihat)')
@section('content')
<form class="bg-white rounded-[2rem] p-5 border border-gold/20 shadow-sm grid md:grid-cols-12 gap-3 mb-5"><input name="q" value="{{ request('q') }}" placeholder="No. pesanan / pembeli…" class="fm-input md:col-span-5">
    <select name="channel" class="fm-input md:col-span-3"><option value="">Semua jenis</option>@foreach (\App\Models\Order::CHANNELS as $k => $l)<option value="{{ $k }}" @selected(request('channel') === $k)>{{ $l }}</option>@endforeach</select>
    <select name="payment" class="fm-input md:col-span-3"><option value="">Semua status</option>@foreach (\App\Models\Order::PAYMENT_LABELS as $k => $l)<option value="{{ $k }}" @selected(request('payment') === $k)>{{ $l }}</option>@endforeach</select><button class="btn-press md:col-span-1 bg-[#1c170c] text-gold rounded-2xl font-bold">Cari</button></form>

<div class="flex items-center justify-end mb-3">
    @include('partials.per-page', ['id' => 'owner_transactions'])
</div>

<div class="bg-white rounded-[2rem] border border-gold/20 shadow-sm overflow-x-auto"><table class="w-full text-sm min-w-[720px]"><thead class="bg-cream text-[11px] uppercase tracking-wider text-slate-500"><tr><th class="text-left p-4">Invoice</th><th class="text-left">Pembeli</th><th>Jenis</th><th>Item</th><th class="text-right">Total</th><th>Status</th><th></th></tr></thead><tbody class="divide-y divide-forest/5">
@forelse ($orders as $o)<tr class="hover:bg-cream/50"><td class="p-4"><b class="font-num">{{ $o->invoice_no }}</b><p class="text-xs text-slate-400">{{ $o->created_at->format('d/m/Y H:i') }}</p></td><td>{{ $o->channel === 'pac' ? $o->user?->pacProfile?->pac_name : ($o->customer_name ?: 'Walk-in') }}</td>
    <td class="text-center"><span class="text-[10px] font-extrabold px-2.5 py-1 rounded-full {{ $o->channel_badge }}">{{ $o->channel_label }}</span></td><td class="text-center font-num">{{ $o->items_qty }}</td><td class="text-right font-num font-bold">@rp($o->grand_total)</td>
    <td class="text-center"><span class="text-[10px] font-extrabold px-2.5 py-1 rounded-full {{ $o->payment_badge }}">{{ $o->payment_label }}</span></td><td class="p-4 text-right">@if ($o->isPaid())<a href="{{ route('owner.orders.invoice', $o) }}" target="_blank" class="text-xs font-bold text-amber-700 hover:underline">Invoice</a>@endif</td></tr>
@empty<tr><td colspan="7" class="p-10 text-center text-slate-400">Tidak ada transaksi.</td></tr>@endforelse</tbody></table></div>
<div class="mt-5">{{ $orders->links() }}</div>
@endsection