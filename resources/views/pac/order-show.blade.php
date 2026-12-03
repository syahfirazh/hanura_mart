@extends('layouts.panel')
@section('title', 'Detail Transaksi')
@section('heading', 'Transaksi ' . $order->invoice_no)
@section('actions')
    <a href="{{ route('pac.orders') }}" class="btn-press bg-white border border-forest/10 px-5 py-3 rounded-2xl text-sm font-bold"><i class="fa-solid fa-arrow-left mr-2"></i>Kembali</a>
    @if ($order->isPaid())
        <a href="{{ route('pac.orders.invoice', $order) }}" target="_blank" class="btn-press bg-forest text-white px-5 py-3 rounded-2xl text-sm font-bold">Invoice</a>
        <a href="{{ route('pac.orders.invoice.pdf', $order) }}" class="btn-press bg-gold text-forest px-5 py-3 rounded-2xl text-sm font-bold"><i class="fa-solid fa-download mr-2"></i>PDF</a>
    @elseif (in_array($order->payment_status, ['pending', 'waiting_approval', 'rejected'], true))
        <a href="{{ route('pay.show', [$order->order_number, $order->access_token]) }}" class="btn-press bg-amber-500 hover:bg-amber-600 text-white px-5 py-3 rounded-2xl text-sm font-bold">
            {{ $order->payment_status === 'rejected' ? 'Kirim Ulang Bukti' : ($order->payment_status === 'waiting_approval' ? 'Lihat Status Pembayaran' : 'Lanjut Bayar') }}
        </a>
    @endif
@endsection

@section('content')
<div class="grid lg:grid-cols-3 gap-6 items-start">
    <div class="lg:col-span-2 bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm overflow-x-auto">
        <table class="w-full text-sm min-w-[420px]">
            <thead class="text-[11px] uppercase text-slate-400">
                <tr>
                    <th class="text-left py-2">Produk</th>
                    <th>Jumlah</th>
                    <th class="text-right">Subtotal</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-forest/5">
                @foreach ($order->items as $it)
                    <tr>
                        <td class="py-3 font-bold">{{ $it->product_name }}</td>
                        <td class="text-center font-num">{{ $it->qty }} {{ $it->unit }}</td>
                        <td class="text-right font-num">@rp($it->subtotal)</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="text-right font-display font-extrabold text-xl mt-4 font-num">Total @rp($order->grand_total)</p>
        @if ($order->wargaImport)
            <p class="text-xs text-slate-500 mt-2">Dokumen warga: {{ $order->wargaImport->original_name }} · {{ $order->wargaImport->valid_rows }} warga tervalidasi</p>
        @endif
    </div>

    <div class="space-y-6">
        <div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm text-sm space-y-2.5">
            <div class="flex justify-between items-center gap-2">
                <span class="text-slate-500">Pembayaran</span>
                <span class="text-[10px] font-extrabold px-2.5 py-1 rounded-full {{ $order->payment_badge }}">{{ $order->payment_label }}</span>
            </div>
            <div class="flex justify-between gap-2">
                <span class="text-slate-500">Dibuat</span>
                <b class="font-num">{{ $order->created_at->format('d/m/Y H:i') }}</b>
            </div>
            @if ($order->paid_at)
                <div class="flex justify-between gap-2">
                    <span class="text-slate-500">Disetujui / Lunas</span>
                    <b class="font-num">{{ $order->paid_at->format('d/m/Y H:i') }}</b>
                </div>
            @endif

            @if ($order->payment_status === 'waiting_approval')
                <div class="rounded-xl bg-amber-50 border border-amber-200 p-3 text-xs text-amber-900">
                    Pembayaran belum disetujui oleh admin. Buka halaman pembayaran untuk konfirmasi WhatsApp atau memantau status.
                </div>
            @elseif ($order->payment_status === 'rejected')
                <div class="rounded-xl bg-red-50 border border-red-200 p-3 text-xs text-red-800">
                    Bukti pembayaran ditolak: <b>{{ $order->payment?->rejection_reason ?: 'Silakan unggah ulang bukti yang valid.' }}</b>
                </div>
            @endif
        </div>

        @if ($order->isPaid())
            @php
                $dist = ($order->distribution && $order->distribution->status !== 'cancelled') ? $order->distribution : null;
                $st = $dist?->status ?? 'pending_confirmation';
            @endphp

            <div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-display font-extrabold text-base text-forest">Status Pengiriman</h3>
                    @include('partials.dist-badge', ['status' => $st])
                </div>

                @if ($dist && $dist->warehouse)
                    <div class="rounded-2xl bg-cream/70 px-3.5 py-2.5 text-xs text-slate-600 flex items-center justify-between gap-2">
                        <span class="truncate">Gudang: <b class="text-forest">{{ $dist->warehouse->name }}</b></span>
                        <span class="font-num text-slate-500 shrink-0">{{ \App\Support\Fmt::localPhone($dist->warehouse->phone) }}</span>
                    </div>
                @endif

                @include('partials.dist-timeline', [
                    'd' => $dist,
                    'distribution' => $dist,
                    'status' => $st,
                    'actor' => 'pac',
                ])
            </div>
        @endif
    </div>
</div>
@endsection