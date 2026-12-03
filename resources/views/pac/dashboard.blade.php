@extends('layouts.panel')
@section('title', 'Dashboard PAC')
@section('heading', 'Dashboard PAC')
@section('subheading', 'Selamat datang, ' . auth()->user()->name . '. Kelola pembelian borongan untuk warga Anda.')
@section('actions')<a href="{{ route('shop.index') }}" class="btn-press bg-forest text-white px-5 py-3 rounded-2xl text-sm font-bold"><i class="fa-solid fa-basket-shopping mr-2"></i>Belanja Borongan</a>@endsection
@section('content')
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    @foreach ([['Transaksi Lunas', $stats['tx'], 'fa-receipt', 'bg-forest text-white'], ['Total Pembelian', \App\Support\Fmt::rp($stats['total']), 'fa-sack-dollar', 'bg-gold text-forest'], ['Menunggu Bayar', $stats['pending'], 'fa-hourglass-half', 'bg-white'], ['Warga Terdata', $stats['warga'], 'fa-address-book', 'bg-white']] as [$t, $v, $ic, $c])
        <div class="rounded-[1.75rem] p-5 border border-forest/5 shadow-sm {{ $c }}"><div class="flex justify-between"><p class="text-[11px] font-extrabold uppercase tracking-wider opacity-70">{{ $t }}</p><i class="fa-solid {{ $ic }} opacity-60"></i></div><p class="font-display font-extrabold text-2xl mt-3 font-num">{{ $v }}</p></div>
    @endforeach
</div>
<div class="grid lg:grid-cols-3 gap-6 mt-6">
    <div class="bg-white rounded-[2rem] p-6 border border-gold/30 shadow-sm text-sm space-y-2">
        <h3 class="font-display font-extrabold text-lg mb-2">Informasi Koordinator</h3>
        <p><span class="text-slate-500">PAC:</span> <b>{{ $pac->pac_name }}</b></p><p><span class="text-slate-500">Koordinator:</span> <b>{{ $pac->coordinator_name }}</b></p>
        <p><span class="text-slate-500">WhatsApp:</span> <b class="font-num">{{ \App\Support\Fmt::localPhone($pac->phone) }}</b></p><p><span class="text-slate-500">Kecamatan:</span> <b>{{ $pac->district?->name }}</b></p><p><span class="text-slate-500">Dapil:</span> <b>{{ $pac->dapil?->name }}</b></p>
        <p><span class="text-slate-500">Alamat:</span> {{ $pac->address }}</p>
        <a href="{{ $pac->maps_link }}" target="_blank" rel="noopener" class="btn-press inline-block bg-forest text-white px-4 py-2 rounded-xl text-xs font-bold"><i class="fa-solid fa-map-location-dot mr-1"></i>Lokasi di Google Maps</a>
        <a href="{{ route('pac.profile') }}" class="block text-xs font-bold text-deep hover:underline pt-1">Ubah profil →</a>
    </div>
    <div class="lg:col-span-2 bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm">
        <div class="bg-lime/40 rounded-2xl p-4 mb-5 text-sm"><b class="text-forest">Alur borongan:</b> Pilih produk → Keranjang → <a class="font-bold text-deep underline" href="{{ route('pac.warga') }}">Unggah dokumen warga</a> → Checkout & bayar QRIS → Invoice → Admin kirim ke stokis → Barang diantar.</div>
        <div class="flex justify-between mb-3"><h3 class="font-display font-extrabold text-lg">Transaksi Terbaru</h3><a href="{{ route('pac.orders') }}" class="text-xs font-bold text-deep hover:underline">Semua →</a></div>
        @forelse ($recent as $o)
            <a href="{{ route('pac.orders.show', $o) }}" class="flex flex-wrap items-center justify-between gap-2 py-3 border-b border-forest/5 last:border-0 hover:bg-cream/50 rounded-xl px-2">
                <div><p class="font-bold font-num text-sm">{{ $o->invoice_no }}</p><p class="text-xs text-slate-400">{{ $o->created_at->format('d/m/Y H:i') }}</p></div>
                <p class="font-num font-bold">@rp($o->grand_total)</p>
                <div class="text-right space-y-1"><span class="block text-[10px] font-extrabold px-2.5 py-1 rounded-full {{ $o->payment_badge }}">{{ $o->payment_label }}</span>@if ($o->isPaid())@include('partials.dist-badge', ['status' => $o->distribution?->status === 'cancelled' ? null : $o->distribution?->status])@endif</div></a>
        @empty<p class="text-sm text-slate-400 py-6 text-center">Belum ada transaksi. <a href="{{ route('shop.index') }}" class="font-bold text-deep underline">Mulai belanja</a></p>@endforelse
    </div>
</div>
@endsection
