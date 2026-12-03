@extends('layouts.panel')
@section('title', 'Detail Transaksi')
@section('heading', 'Transaksi ' . $order->invoice_no)
@section('actions')
    <a href="{{ route('admin.orders.index') }}" class="btn-press bg-white border border-forest/10 px-5 py-3 rounded-2xl text-sm font-bold"><i class="fa-solid fa-arrow-left mr-2"></i>Kembali</a>
    @if ($order->isPaid())
        <a href="{{ route('admin.orders.invoice', $order) }}" target="_blank" class="btn-press bg-forest text-white px-5 py-3 rounded-2xl text-sm font-bold"><i class="fa-solid fa-print mr-2"></i>Lihat / Cetak</a>
        <a href="{{ route('admin.orders.invoice.pdf', $order) }}" class="btn-press bg-gold text-forest px-5 py-3 rounded-2xl text-sm font-bold"><i class="fa-solid fa-download mr-2"></i>PDF</a>
        @if ($order->channel === 'pac')
            <a href="{{ route('admin.borongan.show', $order) }}" class="btn-press bg-lime text-forest px-5 py-3 rounded-2xl text-sm font-bold"><i class="fa-solid fa-truck-ramp-box mr-2"></i>Kelola Borongan</a>
        @endif
    @endif
@endsection
@section('content')
<div class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm overflow-x-auto">
            <h3 class="font-display font-extrabold text-lg mb-3">Produk</h3>
            <table class="w-full text-sm min-w-[460px]"><thead class="text-[11px] uppercase text-slate-400"><tr><th class="text-left py-2">Produk</th><th>Qty</th><th class="text-right">Harga</th><th class="text-right">Subtotal</th></tr></thead><tbody class="divide-y divide-forest/5">
                @foreach ($order->items as $it)<tr><td class="py-3 font-bold">{{ $it->product_name }}</td><td class="text-center font-num">{{ $it->qty }} {{ $it->unit }}</td><td class="text-right font-num">@rp($it->unit_price)</td><td class="text-right font-num font-bold">@rp($it->subtotal)</td></tr>@endforeach</tbody></table>
            <div class="mt-4 pt-4 border-t border-dashed border-forest/20 space-y-1 text-sm ml-auto max-w-xs">
                <div class="flex justify-between"><span class="text-slate-500">Subtotal</span><span class="font-num">@rp($order->subtotal)</span></div>
                <div class="flex justify-between text-emerald-700"><span>Diskon</span><span class="font-num">− @rp($order->discount_total)</span></div>
                <div class="flex justify-between text-lg font-extrabold pt-2"><span>Total</span><span class="font-num">@rp($order->grand_total)</span></div></div>
        </div>

        {{-- Bukti Pembayaran QRIS --}}
        @if ($order->payment?->proof_path)
        <div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="font-display font-extrabold text-lg">Bukti Pembayaran QRIS</h3>
                <span class="text-xs text-slate-400">Diupload: {{ $order->payment->proof_submitted_at?->format('d/m/Y H:i') ?? '-' }}</span>
            </div>
            <div class="grid md:grid-cols-2 gap-4 items-start">
                <a href="{{ route('admin.payment.proof', $order->payment) }}" target="_blank" class="block rounded-2xl overflow-hidden border border-forest/10 bg-cream/50">
                    <img src="{{ route('admin.payment.proof', $order->payment) }}" alt="Bukti Pembayaran" class="w-full max-h-80 object-contain">
                </a>
                <div class="space-y-2 text-sm">
                    <p><span class="text-slate-500">Status:</span> <b class="px-2.5 py-1 rounded-full text-xs {{ $order->payment_badge }}">{{ $order->payment_label }}</b></p>
                    <p><span class="text-slate-500">Catatan Pembeli:</span> <b>{{ $order->payment->proof_note ?: '-' }}</b></p>
                    @if ($order->payment->rejection_reason)
                        <p class="text-red-600"><span class="text-slate-500">Alasan Tolak:</span> <b>{{ $order->payment->rejection_reason }}</b></p>
                    @endif
                    @if ($order->payment->verified_at)
                        <p class="text-xs text-slate-500">Disetujui oleh <b>{{ $order->payment->verifier?->name ?? 'Admin' }}</b> pada {{ $order->payment->verified_at->format('d/m/Y H:i') }}</p>
                    @endif
                </div>
            </div>
        </div>
        @endif

        @if ($order->payments->count())
        <div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm"><h3 class="font-display font-extrabold text-lg mb-3">Riwayat Pembayaran</h3>
            @foreach ($order->payments as $p)<div class="flex flex-wrap justify-between gap-2 text-sm py-2 border-b border-forest/5 last:border-0"><span class="font-bold uppercase">{{ $p->provider }}</span><span class="font-num">@rp($p->amount)</span><span class="text-xs font-extrabold">{{ $p->status }}</span><span class="text-xs text-slate-400">{{ ($p->paid_at ?? $p->created_at)->format('d/m/Y H:i') }}</span></div>@endforeach</div>
        @endif
        @if ($order->channel === 'pac' && $order->distribution)
        <div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm"><div class="flex justify-between items-center mb-3"><h3 class="font-display font-extrabold text-lg">Distribusi ke Stokis</h3>@include('partials.dist-badge', ['status' => $order->distribution->status])</div>
            <p class="text-sm text-slate-600 mb-3">Gudang: <b>{{ $order->distribution->warehouse->name }}</b></p>@include('partials.dist-timeline', ['d' => $order->distribution])
            <a href="{{ route('admin.borongan.show', $order) }}" class="inline-block mt-4 text-sm font-bold text-deep hover:underline">Kelola di menu Borongan →</a></div>
        @endif
    </div>
    <div class="space-y-6">
        <div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm space-y-3 text-sm">
            <div class="flex justify-between"><span class="text-slate-500">Jenis</span><span class="text-[10px] font-extrabold px-2.5 py-1 rounded-full {{ $order->channel_badge }}">{{ $order->channel_label }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Pembayaran</span><span class="text-[10px] font-extrabold px-2.5 py-1 rounded-full {{ $order->payment_badge }}">{{ $order->payment_label }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Pemenuhan</span><b>{{ $order->fulfillment_label }}</b></div>
            <div class="flex justify-between"><span class="text-slate-500">Metode</span><b class="uppercase">{{ $order->paymentMethod?->code ?? '-' }}</b></div>
            <div class="flex justify-between"><span class="text-slate-500">No. Pesanan</span><b class="font-num">{{ $order->order_number }}</b></div>
            <div class="flex justify-between"><span class="text-slate-500">Dibuat</span><b class="font-num">{{ $order->created_at->format('d/m/Y H:i') }}</b></div>
            @if ($order->paid_at)<div class="flex justify-between"><span class="text-slate-500">Disetujui / Lunas</span><b class="font-num">{{ $order->paid_at->format('d/m/Y H:i') }}</b></div>@endif
            @if ($order->program)<div class="flex justify-between gap-3"><span class="text-slate-500">Program</span><a href="{{ route('admin.programs.show', $order->program) }}" class="font-bold text-right text-violet-700 hover:underline">{{ $order->program->name }}</a></div>@endif
            @if ($order->cashier)<div class="flex justify-between"><span class="text-slate-500">Kasir</span><b>{{ $order->cashier->name }}</b></div>@endif
        </div>
        <div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm text-sm space-y-1">
            <h3 class="font-display font-extrabold text-lg mb-2">Pembeli</h3>
            @if ($order->channel === 'pac' && $order->user?->pacProfile)
                @php($p = $order->user->pacProfile)
                <p class="font-bold">{{ $p->pac_name }}</p><p>{{ $p->coordinator_name }}</p><p class="font-num">{{ \App\Support\Fmt::localPhone($p->phone) }}</p><p class="text-slate-500">Kec. {{ $p->district?->name }} · {{ $p->dapil?->name }}</p>
                <a href="{{ route('admin.pacs.show', $order->user) }}" class="text-xs font-bold text-deep hover:underline">Profil PAC →</a>
                @if ($order->wargaImport)<p class="text-xs text-slate-500 pt-2">Dokumen warga: {{ $order->wargaImport->original_name }} ({{ $order->wargaImport->valid_rows }} warga)</p>@endif
            @elseif ($order->customer)
                <p class="font-bold">{{ $order->customer->name }}</p><p class="font-num text-slate-500">NIK {{ $order->customer->nik_masked }}</p><p class="font-num">{{ $order->customer->phone }}</p>
            @else<p class="text-slate-500">{{ $order->customer_name ?: 'Pelanggan walk-in' }}</p>@endif
        </div>
        @if ($order->notes)<div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 text-xs whitespace-pre-line">{{ $order->notes }}</div>@endif
        <div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm space-y-3">
            <h3 class="font-display font-extrabold text-lg">Aksi</h3>

            @if (!$order->isPaid() && !in_array($order->payment_status, ['cancelled', 'refunded'], true))
                <form method="POST" action="{{ route('admin.orders.approve_payment', $order) }}">
                    @csrf
                    <button class="btn-press w-full bg-emerald-600 hover:bg-emerald-700 text-white py-3 rounded-2xl text-sm font-bold">
                        <i class="fa-solid fa-check mr-2"></i>Setujui Pembayaran & Terbitkan Invoice
                    </button>
                </form>

                <form method="POST" action="{{ route('admin.orders.reject_payment', $order) }}" class="space-y-2 pt-2 border-t border-forest/10">
                    @csrf
                    <input name="reason" placeholder="Alasan penolakan bukti (opsional)" class="fm-input">
                    <button class="btn-press w-full bg-amber-100 hover:bg-amber-200 text-amber-900 py-2.5 rounded-2xl text-xs font-bold">
                        Tolak Bukti Pembayaran
                    </button>
                </form>
            @endif

            @if ($order->isPaid() && $order->channel !== 'pac' && $order->fulfillment_status !== 'cancelled')
                <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="flex gap-2">@csrf
                    <select name="status" class="fm-input flex-1">@foreach (['processing' => 'Diproses', 'ready' => 'Siap', 'completed' => 'Selesai'] as $k => $l)<option value="{{ $k }}" @selected($order->fulfillment_status === $k)>{{ $l }}</option>@endforeach</select>
                    <button class="btn-press bg-forest text-white px-4 rounded-xl text-sm font-bold">Simpan</button></form>
            @endif
            @if (!in_array($order->payment_status, ['cancelled', 'expired', 'failed', 'refunded']))
                <form method="POST" action="{{ route('admin.orders.cancel', $order) }}" data-confirm="Batalkan pesanan ini?{{ $order->isPaid() ? ' Stok akan dikembalikan dan transaksi ditandai refund.' : '' }}" class="space-y-2">@csrf
                    <input name="reason" placeholder="Alasan (opsional)" class="fm-input"><button class="btn-press w-full bg-red-50 text-red-600 py-3 rounded-2xl text-sm font-bold">Batalkan Pesanan</button></form>
            @endif
        </div>
    </div>
</div>
@endsection