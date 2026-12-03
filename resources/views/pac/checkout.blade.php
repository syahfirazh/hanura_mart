@extends('layouts.panel')
@section('title', 'Checkout Borongan')
@section('heading', 'Checkout Borongan')
@section('subheading', 'Tahap akhir: pilih dokumen daftar warga yang sudah dikonfirmasi, lalu bayar dengan QRIS.')
@section('actions')<a href="{{ route('shop.index') }}" class="btn-press bg-white border border-forest/10 px-5 py-3 rounded-2xl text-sm font-bold">Tambah Produk</a>@endsection
@section('content')
<div class="flex items-center gap-2 text-xs font-extrabold uppercase tracking-wider mb-5 flex-wrap">
    <span class="px-3 py-1.5 rounded-full bg-forest text-white">1 Keranjang ✓</span><span class="text-slate-300">→</span>
    <span class="px-3 py-1.5 rounded-full {{ $imports->count() ? 'bg-forest text-white' : 'bg-gold text-forest' }}">2 Dokumen Warga</span><span class="text-slate-300">→</span>
    <span class="px-3 py-1.5 rounded-full bg-slate-200 text-slate-500">3 Bayar QRIS</span><span class="text-slate-300">→</span><span class="px-3 py-1.5 rounded-full bg-slate-200 text-slate-500">4 Invoice</span></div>
<form method="POST" action="{{ route('pac.checkout.store') }}" class="grid lg:grid-cols-5 gap-6">@csrf
    <div class="lg:col-span-3 space-y-6">
        <div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm">
            <h3 class="font-display font-extrabold text-lg">Dokumen Daftar Warga *</h3>
            @if ($imports->isEmpty())
                <div class="mt-4 bg-gold/15 border border-gold/40 rounded-2xl p-5 text-sm"><p class="font-bold">Belum ada dokumen yang dikonfirmasi.</p><p class="text-slate-600 mt-1">Unggah Excel/Word berisi Nama, NIK, dan Nomor Telepon warga. Sistem akan membaca & memvalidasinya, lalu Anda konfirmasi.</p>
                    <a href="{{ route('pac.warga') }}" class="btn-press inline-block mt-3 bg-forest text-white px-5 py-2.5 rounded-xl font-bold text-sm"><i class="fa-solid fa-upload mr-2"></i>Unggah Dokumen Warga</a></div>
            @else
                <div class="mt-4 space-y-2">@foreach ($imports as $im)<label class="flex items-center gap-3 rounded-2xl border-2 border-forest/10 p-4 cursor-pointer has-[:checked]:border-deep has-[:checked]:bg-lime/20"><input type="radio" name="warga_import_id" value="{{ $im->id }}" class="accent-forest" required @checked($loop->first)>
                    <div class="min-w-0"><p class="font-bold text-sm truncate">{{ $im->original_name }}</p><p class="text-xs text-slate-500">{{ $im->valid_rows }} warga tervalidasi · {{ $im->confirmed_at?->format('d/m/Y H:i') }}</p></div></label>@endforeach</div>
                <a href="{{ route('pac.warga') }}" class="text-xs font-bold text-deep hover:underline mt-3 inline-block">+ Unggah dokumen lain</a>
            @endif
        </div>
        <div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm space-y-3"><h3 class="font-display font-extrabold text-lg">Tujuan & Catatan</h3>
            <p class="text-sm text-slate-600"><b>{{ $pac->pac_name }}</b> · {{ $pac->address }}</p>
            <textarea name="notes" rows="2" maxlength="300" class="fm-input" placeholder="Catatan pesanan untuk stokis (opsional)">{{ old('notes') }}</textarea>
            <div class="flex items-center gap-3 p-4 rounded-2xl border-2 border-deep bg-lime/20"><div class="w-11 h-11 rounded-xl bg-forest text-lime flex items-center justify-center text-xl"><i class="fa-solid fa-qrcode"></i></div><div><p class="font-bold">Pembayaran QRIS</p><p class="text-xs text-slate-500">Dikonfirmasi otomatis lewat webhook payment gateway.</p></div></div></div>
    </div>
    <aside class="lg:col-span-2"><div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm lg:sticky lg:top-24">
        <h3 class="font-display font-extrabold text-lg mb-4">Ringkasan Pesanan</h3>
        <div class="space-y-3 max-h-72 overflow-y-auto no-scrollbar">@foreach ($cart['items'] as $it)<div class="flex gap-3"><img src="{{ $it['image'] }}" class="w-14 h-14 rounded-xl object-cover bg-cream" alt=""><div class="flex-1 min-w-0"><p class="font-bold text-sm line-clamp-2">{{ $it['name'] }}</p><p class="text-xs text-slate-500 font-num">{{ $it['qty'] }} × @rp($it['unit_price'])</p></div><p class="font-bold text-sm font-num">@rp($it['subtotal'])</p></div>@endforeach</div>
        <div class="border-t border-dashed border-forest/20 mt-4 pt-3 space-y-1.5 text-sm"><div class="flex justify-between text-slate-600"><span>Subtotal ({{ $cart['count'] }} item)</span><span class="font-num">@rp($cart['subtotal'])</span></div>
            @if ($cart['discount'] > 0)<div class="flex justify-between text-emerald-700"><span>Diskon</span><span class="font-num">− @rp($cart['discount'])</span></div>@endif
            <div class="flex justify-between items-end pt-2"><span class="font-bold">Total</span><span class="font-display font-extrabold text-2xl font-num">@rp($cart['total'])</span></div></div>
        <button class="btn-press mt-5 w-full bg-forest text-white py-4 rounded-2xl font-bold hover:bg-deep disabled:opacity-40" @disabled($imports->isEmpty())><i class="fa-solid fa-qrcode mr-2"></i>Bayar dengan QRIS</button>
        <button type="button" data-open-cart class="hidden"></button>
    </div></aside>
</form>
@endsection
