@extends('layouts.panel')
@section('title', 'Riwayat Transaksi')
@section('heading', 'Riwayat Transaksi Borongan')
@section('content')
<form class="mb-5 flex gap-2"><select name="status" class="fm-input max-w-xs" onchange="this.form.submit()"><option value="">Semua status</option>@foreach (\App\Models\Order::PAYMENT_LABELS as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select></form>

<div class="flex items-center justify-end mb-3">
    @include('partials.per-page', ['id' => 'pac_orders'])
</div>

<div class="bg-white rounded-[2rem] border border-forest/5 shadow-sm overflow-x-auto"><table class="w-full text-sm min-w-[720px]"><thead class="bg-cream text-[11px] uppercase tracking-wider text-slate-500"><tr><th class="text-left p-4">Invoice</th><th>Item</th><th class="text-right">Total</th><th>Pembayaran</th><th>Pengiriman</th><th></th></tr></thead><tbody class="divide-y divide-forest/5">
@forelse ($orders as $o)<tr class="hover:bg-cream/50"><td class="p-4"><b class="font-num">{{ $o->invoice_no }}</b><p class="text-xs text-slate-400">{{ $o->created_at->format('d/m/Y H:i') }}</p></td><td class="text-center font-num">{{ $o->items_qty }}</td><td class="text-right font-num font-bold">@rp($o->grand_total)</td>
    <td class="text-center"><span class="text-[10px] font-extrabold px-2.5 py-1 rounded-full {{ $o->payment_badge }}">{{ $o->payment_label }}</span></td>
    <td class="text-center">@if ($o->isPaid())@include('partials.dist-badge', ['status' => $o->distribution?->status === 'cancelled' ? null : $o->distribution?->status])@else—@endif</td>
    <td class="p-4 text-right whitespace-nowrap">@if ($o->payment_status === 'pending')<a href="{{ route('pay.show', [$o->order_number, $o->access_token]) }}" class="btn-press inline-block bg-amber-500 text-white text-xs font-bold px-3.5 py-2 rounded-xl">Bayar</a>@endif
        <a href="{{ route('pac.orders.show', $o) }}" class="btn-press inline-block bg-forest text-white text-xs font-bold px-3.5 py-2 rounded-xl">Detail</a></td></tr>
@empty<tr><td colspan="6" class="p-10 text-center text-slate-400">Belum ada transaksi.</td></tr>@endforelse</tbody></table></div>
<div class="mt-5">{{ $orders->links() }}</div>
@endsection