@extends('layouts.panel')
@section('title', 'Detail Pesanan')
@section('heading', 'Pesanan ' . $d->order->invoice_no)
@section('actions')
    <a href="{{ route('stokis.orders') }}" class="btn-press bg-white border border-forest/10 px-5 py-3 rounded-2xl text-sm font-bold"><i class="fa-solid fa-arrow-left mr-2"></i>Kembali</a>
    <a href="{{ route('stokis.orders.invoice', $d->order) }}" target="_blank" class="btn-press bg-forest text-white px-5 py-3 rounded-2xl text-sm font-bold"><i class="fa-solid fa-file-invoice mr-2"></i>Invoice</a>
@endsection
@section('content')
@php($next = \App\Services\DistributionService::STOKIS_FLOW[$d->status] ?? null)
<div class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm">
            <div class="flex justify-between items-center mb-4"><h3 class="font-display font-extrabold text-lg">Data PAC</h3>@include('partials.dist-badge', ['status' => $d->status])</div>
            <div class="grid sm:grid-cols-2 gap-x-6 gap-y-2 text-sm">
                <p><span class="text-slate-500">PAC:</span> <b>{{ $pac?->pac_name }}</b></p><p><span class="text-slate-500">Koordinator:</span> <b>{{ $pac?->coordinator_name }}</b></p>
                <p><span class="text-slate-500">Telepon / WA:</span> <b class="font-num">{{ \App\Support\Fmt::localPhone($pac?->phone) }}</b></p><p><span class="text-slate-500">Kecamatan / Dapil:</span> <b>{{ $pac?->district?->name }} · {{ $pac?->dapil?->name }}</b></p>
                <p class="sm:col-span-2"><span class="text-slate-500">Alamat:</span> {{ $pac?->address }}</p><p class="sm:col-span-2"><span class="text-slate-500">Catatan admin:</span> {{ $d->admin_note ?: '-' }}</p><p class="sm:col-span-2"><span class="text-slate-500">Catatan pesanan:</span> {{ $d->order->notes ?: '-' }}</p></div>
            <div class="flex flex-wrap gap-2 mt-4">
                @if ($waLink)<a href="{{ $waLink }}" target="_blank" rel="noopener" class="btn-press bg-green-500 text-white px-4 py-2.5 rounded-xl text-sm font-bold"><i class="fa-brands fa-whatsapp mr-1"></i>Hubungi PAC via WhatsApp</a>@endif
                @if ($pac)<a href="{{ $pac->maps_link }}" target="_blank" rel="noopener" class="btn-press bg-forest text-white px-4 py-2.5 rounded-xl text-sm font-bold"><i class="fa-solid fa-location-dot mr-1"></i>Lihat Lokasi PAC</a>@endif</div>
            @if ($embed)<iframe src="{{ $embed }}" class="w-full h-64 rounded-2xl mt-4 border-0" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>@endif
        </div>
        <div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm overflow-x-auto">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-3"><h3 class="font-display font-extrabold text-lg">Barang yang Harus Disiapkan</h3>
                @if (in_array($d->status, ['received', 'processing']))<a href="{{ route('stokis.gudang', ['order' => $d->id]) }}" class="btn-press bg-deep text-white px-4 py-2.5 rounded-xl text-sm font-bold"><i class="fa-solid fa-cart-flatbed mr-1"></i>Siapkan di Kasir Gudang</a>@endif</div>
            <table class="w-full text-sm min-w-[520px]"><thead class="text-[11px] uppercase text-slate-400"><tr><th class="text-left py-2">Produk</th><th>Dibutuhkan</th><th>Sudah Disiapkan</th><th>Stok Gudang</th></tr></thead><tbody class="divide-y divide-forest/5">
            @foreach ($d->items as $it)@php($have = $stocks[$it->product_id] ?? 0)@php($r = $prep[$it->product_id] ?? ['issued' => 0, 'remaining' => $it->qty])
            <tr><td class="py-3 font-bold">{{ $it->product_name }}</td><td class="text-center font-num">{{ $it->qty }} {{ $it->unit }}</td>
                <td class="text-center font-num font-bold {{ $r['remaining'] === 0 ? 'text-emerald-600' : 'text-amber-600' }}">{{ $r['issued'] }} / {{ $it->qty }}</td>
                <td class="text-center font-num font-bold {{ $have >= $r['remaining'] ? 'text-emerald-600' : 'text-red-500' }}">{{ $have }}</td></tr>@endforeach</tbody></table>
            <p class="text-xs text-slate-500 mt-3">Siapkan barang lewat <b>Kasir Gudang</b> (tujuan PAC pemilik pesanan). Setelah lengkap, status dapat dilanjutkan ke <b>Dalam Pengiriman</b>. Total pesanan <b class="font-num">@rp($d->order->grand_total)</b>.</p>
            @if ($docs->count())<div class="mt-4 pt-4 border-t border-forest/10"><p class="text-xs font-extrabold uppercase tracking-wider text-slate-400 mb-2">Invoice Stokis untuk pesanan ini</p>
                @foreach ($docs as $doc)<div class="flex flex-wrap items-center justify-between gap-2 py-1.5 text-sm"><span class="font-num font-bold">{{ $doc->number }}</span><span class="text-xs text-slate-500">{{ $doc->created_at->format('d/m/Y H:i') }} · {{ $doc->total_qty }} item</span>
                    <span><a href="{{ route('stokis.gudang.doc', $doc) }}" target="_blank" class="text-xs font-bold text-deep hover:underline mr-3"><i class="fa-solid fa-print mr-1"></i>Cetak</a><a href="{{ route('stokis.gudang.doc.pdf', $doc) }}" class="text-xs font-bold text-amber-700 hover:underline">PDF</a></span></div>@endforeach</div>@endif
        </div>
        @if ($d->proofs->count())<div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm"><h3 class="font-display font-extrabold text-lg mb-3">Bukti Pengiriman</h3><div class="grid grid-cols-2 sm:grid-cols-3 gap-3">@foreach ($d->proofs as $pr)<a href="{{ route('stokis.proof', $pr) }}" target="_blank"><img src="{{ route('stokis.proof', $pr) }}" class="rounded-2xl aspect-square object-cover w-full border border-forest/10" alt="Bukti"></a>@endforeach</div></div>@endif
    </div>
    <div class="space-y-6">
        <div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm">
            <h3 class="font-display font-extrabold text-lg mb-3">Tindakan</h3>
            @if ($next === 'shipping' && !$d->stock_deducted_at)
                <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 text-sm text-amber-800"><i class="fa-solid fa-triangle-exclamation mr-1"></i>Barang belum lengkap disiapkan. Buat <b>Invoice Stokis</b> sesuai pesanan di Kasir Gudang terlebih dahulu.
                    <a href="{{ route('stokis.gudang', ['order' => $d->id]) }}" class="btn-press block text-center mt-3 bg-deep text-white py-2.5 rounded-xl font-bold">Buka Kasir Gudang</a></div>
            @elseif ($next)
                <form method="POST" action="{{ route('stokis.orders.advance', $d) }}" enctype="multipart/form-data" class="space-y-3">@csrf
                    @if ($next === 'delivered')
                        <div><label class="fm-label">Foto Bukti Pengiriman * (JPG/PNG, maks. 5 MB)</label><input type="file" name="proof" accept="image/*" capture="environment" required class="block w-full text-xs file:mr-3 file:rounded-xl file:border-0 file:bg-lime file:px-4 file:py-2.5 file:font-bold file:text-forest"></div>
                    @endif
                    <textarea name="note" rows="2" maxlength="250" class="fm-input" placeholder="Catatan (opsional)"></textarea>
                    <button class="btn-press w-full py-3.5 rounded-2xl font-extrabold text-white {{ ['received' => 'bg-hred', 'processing' => 'bg-deep', 'shipping' => 'bg-orange-500', 'delivered' => 'bg-emerald-600'][$next] }}">
                        <i class="fa-solid {{ ['received' => 'fa-check', 'processing' => 'fa-box-open', 'shipping' => 'fa-truck-fast', 'delivered' => 'fa-flag-checkered'][$next] }} mr-2"></i>{{ ['received' => 'Konfirmasi Pesanan', 'processing' => 'Mulai Proses', 'shipping' => 'Dalam Pengiriman', 'delivered' => 'Selesai Pengiriman'][$next] }}</button>
                </form>
            @else<p class="text-sm text-slate-500">{{ $d->status === 'delivered' ? 'Pesanan telah selesai dikirim.' : 'Tidak ada tindakan tersedia.' }}</p>@endif
        </div>
        <div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm"><h3 class="font-display font-extrabold text-lg mb-4">Riwayat Status</h3>@include('partials.dist-timeline', ['d' => $d])</div>
    </div>
</div>
@endsection
