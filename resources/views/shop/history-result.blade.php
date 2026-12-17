@extends('layouts.shop')
@section('title', 'Riwayat Pembelian | ' . config('hanura.name'))
@section('content')
@php
    $fullNik = $customer->nik ?? '';
    $fullPhone = $customer->phone ? \App\Support\Fmt::localPhone($customer->phone) : '-';
@endphp
<section class="max-w-4xl mx-auto px-6 pt-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-3xl font-extrabold">Riwayat Pembelian</h1>
            <p class="text-sm text-slate-500 mt-1">
                {{ $customer->name }}
                @if ($fullNik !== '')
                    · NIK <span class="font-num font-semibold text-forest">{{ $fullNik }}</span>
                @endif
                · Telp <span class="font-num font-semibold text-forest">{{ $fullPhone }}</span>
            </p>
        </div>
        <form method="POST" action="{{ route('history.logout') }}">@csrf<button class="btn-press border border-forest/20 px-5 py-2.5 rounded-xl text-sm font-bold"><i class="fa-solid fa-lock mr-1"></i>Tutup Riwayat</button></form>
    </div>
    <div class="mt-8 space-y-4">
        @forelse ($orders as $o)
            <div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm">
                <div class="flex flex-wrap justify-between gap-3">
                    <div><p class="font-num font-bold">{{ $o->invoice?->invoice_number ?? $o->order_number }}</p><p class="text-xs text-slate-500">{{ $o->created_at->format('d/m/Y H:i') }}</p></div>
                    <span class="self-start text-[11px] font-extrabold px-3 py-1 rounded-full {{ $o->payment_badge }}">{{ $o->payment_label }}</span>
                </div>
                <div class="mt-3 text-sm text-slate-600 space-y-1">@foreach ($o->items as $it)<div class="flex justify-between"><span>{{ $it->product_name }} <span class="font-num text-slate-400">× {{ $it->qty }}</span></span><span class="font-num">@rp($it->subtotal)</span></div>@endforeach</div>
                <div class="flex flex-wrap items-center justify-between gap-3 mt-4 pt-4 border-t border-dashed border-forest/15">
                    <p class="font-num font-extrabold text-xl">@rp($o->grand_total)</p>
                    <div class="flex gap-2">
                        @if ($o->isPaid())
                            <a href="{{ route('invoice.public', [$o->order_number, $o->access_token]) }}" target="_blank" class="btn-press bg-forest text-white px-4 py-2 rounded-xl text-xs font-bold">Lihat Invoice</a>
                            <a href="{{ route('invoice.public.pdf', [$o->order_number, $o->access_token]) }}" class="btn-press bg-gold text-forest px-4 py-2 rounded-xl text-xs font-bold"><i class="fa-solid fa-download mr-1"></i>PDF</a>
                        @elseif ($o->payment_status === 'pending')
                            <a href="{{ route('pay.show', [$o->order_number, $o->access_token]) }}" class="btn-press bg-amber-500 text-white px-4 py-2 rounded-xl text-xs font-bold">Lanjut Bayar</a>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="text-center py-20 bg-white rounded-[2rem] border border-dashed border-sage"><p class="font-bold">Belum ada pembelian.</p><a href="{{ route('shop.index') }}" class="inline-block mt-4 bg-forest text-white px-6 py-3 rounded-2xl text-sm font-bold">Mulai Belanja</a></div>
        @endforelse
    </div>
</section>
@endsection