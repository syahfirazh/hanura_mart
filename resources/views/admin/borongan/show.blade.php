@extends('layouts.panel')
@section('title', 'Borongan ' . $order->invoice_no)
@section('heading', 'Borongan ' . $order->invoice_no)
@section('actions')
    <a href="{{ route('admin.borongan.index') }}" class="btn-press bg-white border border-forest/10 px-5 py-3 rounded-2xl text-sm font-bold"><i class="fa-solid fa-arrow-left mr-2"></i>Kembali</a>
    <a href="{{ route('admin.orders.invoice', $order) }}" target="_blank" class="btn-press bg-forest text-white px-5 py-3 rounded-2xl text-sm font-bold"><i class="fa-solid fa-file-invoice mr-2"></i>Invoice</a>
@endsection
@section('content')
@php($p = $order->user?->pacProfile)@php($d = $order->distribution)@php($active = $d && $d->status !== 'cancelled')
<div class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm">
            <h3 class="font-display font-extrabold text-lg mb-3">Data yang Diteruskan ke Stokis</h3>
            <div class="grid sm:grid-cols-2 gap-x-6 gap-y-2 text-sm">
                <p><span class="text-slate-500">PAC:</span> <b>{{ $p?->pac_name }}</b></p><p><span class="text-slate-500">Koordinator:</span> <b>{{ $p?->coordinator_name }}</b></p>
                <p><span class="text-slate-500">WhatsApp:</span> <b class="font-num">{{ \App\Support\Fmt::localPhone($p?->phone) }}</b></p><p><span class="text-slate-500">Kecamatan / Dapil:</span> <b>{{ $p?->district?->name }} · {{ $p?->dapil?->name }}</b></p>
                <p class="sm:col-span-2"><span class="text-slate-500">Alamat:</span> {{ $p?->address }}</p>
                <p class="sm:col-span-2"><span class="text-slate-500">Catatan pesanan:</span> {{ $order->notes ?: '-' }}</p></div>
            @if ($p)<a href="{{ $p->maps_link }}" target="_blank" rel="noopener" class="btn-press inline-block mt-3 bg-forest text-white px-4 py-2 rounded-xl text-xs font-bold"><i class="fa-solid fa-map-location-dot mr-1"></i>Titik Google Maps</a>@endif
            <table class="w-full text-sm mt-5"><thead class="text-[11px] uppercase text-slate-400"><tr><th class="text-left py-2">Produk</th><th>Jumlah</th><th class="text-right">Subtotal</th></tr></thead><tbody class="divide-y divide-forest/5">
                @foreach ($order->items as $it)<tr><td class="py-2.5 font-bold">{{ $it->product_name }}</td><td class="text-center font-num">{{ $it->qty }} {{ $it->unit }}</td><td class="text-right font-num">@rp($it->subtotal)</td></tr>@endforeach</tbody></table>
            <p class="text-right font-display font-extrabold text-xl mt-3 font-num">@rp($order->grand_total)</p>
        </div>

        @if ($active)
        <div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm">
            <div class="flex flex-wrap justify-between items-center gap-3 mb-4"><h3 class="font-display font-extrabold text-lg">Status Distribusi</h3>@include('partials.dist-badge', ['status' => $d->status])</div>
            <p class="text-sm text-slate-600 mb-4">Stokis: <b>{{ $d->warehouse->name }}</b> · dikirim {{ $d->sent_at?->format('d/m/Y H:i') }} oleh {{ $d->sender?->name }}</p>
            @include('partials.dist-timeline', ['d' => $d])
            @if ($d->proofs->count())
                <h4 class="font-bold mt-6 mb-2 text-sm">Bukti Pengiriman</h4>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">@foreach ($d->proofs as $pr)<a href="{{ route('admin.proof', $pr) }}" target="_blank" class="block"><img src="{{ route('admin.proof', $pr) }}" class="rounded-2xl w-full aspect-square object-cover border border-forest/10" alt="Bukti"><p class="text-[11px] text-slate-500 mt-1">{{ $pr->created_at->format('d/m/Y H:i') }} · {{ $pr->user?->name }}</p></a>@endforeach</div>
            @endif
            @if (in_array($d->status, ['pending_confirmation', 'received', 'processing']))
                <form method="POST" action="{{ route('admin.borongan.cancel', $d) }}" data-confirm="Batalkan distribusi ini? Anda dapat mengirim ulang ke stokis lain." class="mt-5">@csrf<button class="text-sm font-bold text-red-500 hover:underline">Batalkan distribusi</button></form>
            @endif
        </div>
        @endif
    </div>

    <div>
        <div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm">
            <h3 class="font-display font-extrabold text-lg mb-1">{{ $active ? 'Dikirim ke Stokis' : 'Pilih Stokis Tujuan' }}</h3>
            @if ($active)<p class="text-sm text-slate-500">Pesanan sudah diteruskan. Pantau progres pada kartu status.</p>
            @elseif ($order->fulfillment_status === 'cancelled')<p class="text-sm text-red-500">Pesanan dibatalkan.</p>
            @else
            <p class="text-xs text-slate-500 mb-4">Stokis di dapil yang sama ditampilkan lebih dulu. Ketersediaan stok gudang ditampilkan agar pengiriman tidak tertahan.</p>
            <form method="POST" action="{{ route('admin.borongan.send', $order) }}" class="space-y-3">@csrf
                @forelse ($warehouses as $w)
                    @php($st = $stocks[$w->id] ?? collect())
                    @php($short = $order->items->filter(fn ($i) => ($st[$i->product_id] ?? 0) < $i->qty))
                    <label class="block rounded-2xl border-2 border-forest/10 p-4 cursor-pointer has-[:checked]:border-deep has-[:checked]:bg-lime/20">
                        <div class="flex gap-3"><input type="radio" name="warehouse_id" value="{{ $w->id }}" class="mt-1 accent-forest" required>
                            <div class="min-w-0"><p class="font-bold text-sm">{{ $w->name }} @if ($w->dapil_id === $dapilId)<span class="text-[10px] bg-gold text-forest px-2 py-0.5 rounded-full font-extrabold ml-1">DAPIL SAMA</span>@endif</p>
                                <p class="text-xs text-slate-500">{{ $w->district?->name }} · {{ $w->dapil?->name }} · {{ $w->user->name }}</p>
                                @if ($short->isEmpty())<p class="text-[11px] font-bold text-emerald-600 mt-1"><i class="fa-solid fa-circle-check mr-1"></i>Stok mencukupi</p>
                                @else<p class="text-[11px] font-bold text-amber-600 mt-1"><i class="fa-solid fa-triangle-exclamation mr-1"></i>Stok kurang: {{ $short->pluck('product_name')->take(2)->implode(', ') }}{{ $short->count() > 2 ? ' dll.' : '' }}</p>@endif</div></div></label>
                @empty<p class="text-sm text-red-500">Belum ada stokis aktif. Verifikasi stokis di menu Stokis.</p>@endforelse
                <textarea name="note" rows="2" maxlength="300" class="fm-input" placeholder="Catatan untuk stokis (opsional)"></textarea>
                <button class="btn-press w-full bg-hred text-white py-3.5 rounded-2xl font-extrabold" @disabled($warehouses->isEmpty())><i class="fa-solid fa-paper-plane mr-2"></i>{{ $d ? 'Kirim Ulang ke Stokis' : 'Kirim Invoice ke Stokis' }}</button>
            </form>
            @endif
        </div>
    </div>
</div>
@endsection
