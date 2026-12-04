@extends('layouts.shop')
@section('title', 'Pembayaran ' . $order->order_number . ' | ' . config('hanura.name'))

@section('content')
<section class="max-w-3xl mx-auto px-6 pt-6 pb-12">
@php($state = $order->payment_status)

@if ($state === 'paid')
    {{-- ===== SUDAH DISETUJUI ADMIN & INVOICE TERSEDIA ===== --}}
    <div class="bg-white rounded-[2.5rem] p-8 md:p-12 border border-forest/5 shadow-xl text-center">
        <div class="w-24 h-24 mx-auto rounded-full bg-lime flex items-center justify-center modal-card">
            <i class="fa-solid fa-check text-5xl text-deep"></i>
        </div>
        <span class="inline-flex items-center gap-2 bg-emerald-100 text-emerald-800 px-4 py-1.5 rounded-full text-xs font-extrabold uppercase tracking-wider mt-6">
            <i class="fa-solid fa-circle-check"></i> Pembayaran Sudah Disetujui oleh Admin
        </span>
        <h1 class="text-3xl font-extrabold mt-4">Invoice Tersedia</h1>
        <p class="text-slate-500 mt-2">
            Terima kasih, <b>{{ $order->customer_name ?: 'Pelanggan' }}</b>. Pembayaran Anda telah disetujui oleh admin dan invoice resmi sudah dapat dilihat atau diunduh.
        </p>
        <div class="bg-cream rounded-2xl p-5 mt-8 text-left space-y-2 text-sm">
            <div class="flex justify-between"><span class="text-slate-500">Status</span><b class="text-emerald-700">Pembayaran Sudah Disetujui oleh Admin</b></div>
            <div class="flex justify-between"><span class="text-slate-500">No. Invoice</span><b class="font-num">{{ $order->invoice_no }}</b></div>
            <div class="flex justify-between"><span class="text-slate-500">No. Pesanan</span><b class="font-num">{{ $order->order_number }}</b></div>
            <div class="flex justify-between"><span class="text-slate-500">Disetujui Pada</span><b class="font-num">{{ ($order->payment?->verified_at ?? $order->paid_at)?->format('d/m/Y H:i') }}</b></div>
            <div class="flex justify-between"><span class="text-slate-500">Total Pembayaran</span><b class="font-num text-lg">@rp($order->grand_total)</b></div>
        </div>
        <div class="flex flex-wrap justify-center gap-3 mt-8">
            <a href="{{ route('invoice.public', [$order->order_number, $order->access_token]) }}" target="_blank" class="btn-press bg-forest text-white px-6 py-3.5 rounded-2xl font-bold">
                <i class="fa-solid fa-file-invoice mr-2"></i>Lihat Invoice
            </a>
            <a href="{{ route('invoice.public.pdf', [$order->order_number, $order->access_token]) }}" class="btn-press bg-clay text-forest px-6 py-3.5 rounded-2xl font-bold">
                <i class="fa-solid fa-download mr-2"></i>Unduh Invoice PDF
            </a>
            @if ($order->channel === 'pac')
                <a href="{{ route('pac.orders.show', $order) }}" class="btn-press bg-lime text-forest px-6 py-3.5 rounded-2xl font-bold">Status Pesanan</a>
            @else
                <a href="{{ route('shop.index') }}" class="btn-press bg-lime text-forest px-6 py-3.5 rounded-2xl font-bold">Belanja Lagi</a>
            @endif
        </div>
    </div>

@elseif (in_array($state, ['failed', 'expired', 'cancelled', 'refunded']))
    {{-- ===== GAGAL / KEDALUWARSA / DIBATALKAN ===== --}}
    <div class="bg-white rounded-[2.5rem] p-8 md:p-12 border border-forest/5 shadow-xl text-center">
        <div class="w-24 h-24 mx-auto rounded-full bg-red-100 flex items-center justify-center">
            <i class="fa-solid fa-xmark text-5xl text-red-500"></i>
        </div>
        <h1 class="text-3xl font-extrabold mt-6">{{ $state === 'expired' ? 'Pembayaran Kedaluwarsa' : 'Pembayaran Tidak Aktif' }}</h1>
        <p class="text-slate-500 mt-2">Pesanan <b class="font-num">{{ $order->order_number }}</b> berstatus <b>{{ $order->payment_label }}</b>.</p>
        <div class="flex flex-wrap justify-center gap-3 mt-8">
            <a href="{{ route('shop.index') }}" class="btn-press bg-forest text-white px-6 py-3.5 rounded-2xl font-bold">Buat Pesanan Baru</a>
        </div>
    </div>

@else
    {{-- ===== QRIS, KIRIM BUKTI, & MENUNGGU PERSETUJUAN ADMIN ===== --}}
    <div class="bg-white rounded-[2.5rem] border border-forest/5 shadow-xl overflow-hidden">
        <div class="bg-forest text-white p-8 text-center relative overflow-hidden">
            <div class="absolute -right-8 -top-8 w-40 h-40 bg-lime/20 rounded-full blur-2xl"></div>
            <span class="inline-flex items-center gap-2 {{ $state === 'waiting_approval' ? 'bg-amber-100 text-amber-800' : ($state === 'rejected' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700') }} px-4 py-1.5 rounded-full text-xs font-extrabold uppercase tracking-wider">
                <span class="w-2 h-2 bg-amber-500 rounded-full animate-pulse"></span>
                <span>{{ $state === 'waiting_approval' ? 'Pembayaran Belum Disetujui oleh Admin' : $order->payment_label }}</span>
            </span>
            <p class="text-sage text-sm mt-5">Total Pembayaran QRIS</p>
            <p class="font-display font-extrabold text-4xl font-num">@rp($order->grand_total)</p>
            <p class="text-xs text-sage mt-2">
                Konsumen: <b class="text-white">{{ $order->customer_name ?: 'Pembeli' }}</b> · No. Pesanan: <b class="font-num text-white">{{ $order->order_number }}</b>
            </p>
        </div>

        <div class="p-6 md:p-8 space-y-6">
            {{-- Status Belum Disetujui + Tombol Konfirmasi WhatsApp Otomatis --}}
            @if ($state === 'waiting_approval')
                <div class="rounded-2xl border border-amber-300 bg-amber-50 p-5 space-y-4">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div>
                            <p class="text-sm font-extrabold text-amber-900">
                                <i class="fa-solid fa-hourglass-half mr-1.5"></i>Pembayaran belum disetujui oleh admin
                            </p>
                            <p class="text-xs text-amber-800 mt-1">
                                Bukti transaksi Anda sudah masuk dan sedang menunggu persetujuan admin. Klik tombol WhatsApp di samping untuk mengirim pesan konfirmasi otomatis kepada admin.
                            </p>
                        </div>
                        <a href="{{ $waConfirmUrl }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="btn-press inline-flex items-center justify-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-3 rounded-2xl text-sm font-bold shrink-0">
                            <i class="fa-brands fa-whatsapp text-lg"></i>Konfirmasi via WhatsApp
                        </a>
                    </div>

                    @if ($payment?->proof_note)
                        <p class="text-xs text-amber-900 bg-white/80 rounded-xl px-3.5 py-2 border border-amber-200">
                            <b>Catatan Anda:</b> {{ $payment->proof_note }}
                        </p>
                    @endif
                </div>
            @elseif ($state === 'rejected')
                <div class="rounded-2xl border border-red-200 bg-red-50 p-5 space-y-3">
                    <p class="text-sm font-extrabold text-red-800">
                        <i class="fa-solid fa-triangle-exclamation mr-1.5"></i>Bukti Pembayaran Ditolak Admin
                    </p>
                    <p class="text-xs text-red-700">
                        Alasan: <b>{{ $payment?->rejection_reason ?: 'Bukti pembayaran belum sesuai.' }}</b>
                    </p>
                    <a href="{{ $waConfirmUrl }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="btn-press inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2.5 rounded-xl text-xs font-bold">
                        <i class="fa-brands fa-whatsapp"></i>Hubungi Admin via WhatsApp
                    </a>
                </div>
            @endif

            {{-- Tombol Lihat QRIS & Download QRIS --}}
            <div class="rounded-2xl border border-forest/10 bg-cream/60 p-5 text-center space-y-4">
                <p class="text-sm font-bold text-forest">Pembayaran QRIS — Lumbung Pangan Hemat (NMID: ID1025421407186)</p>
                <div class="flex flex-wrap justify-center gap-3">
                    <button type="button"
                            onclick="document.getElementById('qrisPreviewModal').classList.remove('hidden')"
                            class="btn-press bg-forest hover:bg-deep text-white px-5 py-3 rounded-2xl text-sm font-bold">
                        <i class="fa-solid fa-qrcode mr-2"></i>Lihat QRIS
                    </button>
                    <a href="{{ asset('img/qris.JPEG') }}"
                       download="QRIS-Gerai-Pangan-Nurani.jpeg"
                       class="btn-press bg-gold hover:bg-amber-400 text-forest px-5 py-3 rounded-2xl text-sm font-bold">
                        <i class="fa-solid fa-download mr-2"></i>Download QRIS
                    </a>
                </div>
            </div>

            {{-- Form Kirim Bukti Transaksi --}}
            <form method="POST"
                  action="{{ route('pay.proof', [$order->order_number, $order->access_token]) }}"
                  enctype="multipart/form-data"
                  class="rounded-2xl border border-forest/10 bg-white p-5 space-y-4">
                @csrf
                <div>
                    <h2 class="font-display font-extrabold text-base text-forest">Kirim Bukti Transaksi QRIS</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Unggah tangkapan layar / foto bukti pembayaran QRIS (JPG, JPEG, PNG, WEBP, maks. 4 MB).</p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">File Bukti Transaksi <span class="text-red-500">*</span></label>
                    <input type="file"
                           name="proof"
                           accept="image/jpeg,image/png,image/webp"
                           required
                           class="block w-full text-sm text-slate-600 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-lime file:text-forest hover:file:bg-lime/80">
                    @error('proof')
                        <p class="text-xs text-red-600 font-semibold mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Catatan Tambahan (Opsional)</label>
                    <input type="text"
                           name="note"
                           value="{{ old('note', $payment?->proof_note) }}"
                           placeholder="Contoh: Bayar jam 11.40 a.n. {{ $order->customer_name ?: 'Pembeli' }}"
                           class="fm-input">
                    @error('note')
                        <p class="text-xs text-red-600 font-semibold mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                    <button type="submit" class="btn-press bg-forest hover:bg-deep text-white px-6 py-3 rounded-2xl text-sm font-bold">
                        <i class="fa-solid fa-paper-plane mr-2"></i>{{ $payment?->proof_path ? 'Kirim Ulang Bukti Transaksi' : 'Kirim Bukti Transaksi' }}
                    </button>

                    @if ($state === 'pending')
                        <a href="{{ $waConfirmUrl }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="text-xs font-bold text-emerald-700 hover:underline">
                            <i class="fa-brands fa-whatsapp mr-1"></i>Konfirmasi via WhatsApp
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- Rincian Pesanan --}}
        <div class="border-t border-dashed border-forest/15 p-6 bg-cream/60">
            <p class="text-xs font-extrabold uppercase tracking-widest text-deep mb-3">Rincian Pesanan</p>
            @foreach ($order->items as $it)
                <div class="flex justify-between text-sm py-1">
                    <span class="text-slate-600">{{ $it->product_name }} <span class="font-num text-slate-400">× {{ $it->qty }}</span></span>
                    <span class="font-num font-semibold">@rp($it->subtotal)</span>
                </div>
            @endforeach
            <div class="flex justify-between text-sm font-extrabold pt-3 mt-2 border-t border-forest/10">
                <span>Total</span>
                <span class="font-num">@rp($order->grand_total)</span>
            </div>
        </div>
    </div>
@endif
</section>

{{-- Modal Lihat Gambar QRIS --}}
<div id="qrisPreviewModal" class="fixed inset-0 z-50 hidden bg-slate-900/70 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div>
                <h3 class="font-display font-extrabold text-base text-forest">QRIS Lumbung Pangan Hemat</h3>
                <p class="text-xs text-slate-500">Total: <b class="font-num text-forest">@rp($order->grand_total)</b></p>
            </div>
            <button type="button"
                    onclick="document.getElementById('qrisPreviewModal').classList.add('hidden')"
                    class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold">
                ✕
            </button>
        </div>
        <div class="bg-cream rounded-2xl p-3 flex justify-center">
            <img src="{{ asset('img/qris.JPEG') }}" alt="QRIS Pembayaran" class="max-h-[420px] w-auto rounded-xl object-contain">
        </div>
        <div class="flex justify-end gap-2">
            <a href="{{ asset('img/qris.JPEG') }}"
               download="QRIS-Gerai-Pangan-Nurani.jpeg"
               class="btn-press bg-gold text-forest px-4 py-2.5 rounded-xl text-xs font-bold">
                <i class="fa-solid fa-download mr-1.5"></i>Download QRIS
            </a>
            <button type="button"
                    onclick="document.getElementById('qrisPreviewModal').classList.add('hidden')"
                    class="btn-press bg-forest text-white px-4 py-2.5 rounded-xl text-xs font-bold">
                Tutup
            </button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
  @if ($state === 'waiting_approval')
    const statusUrl = @json(route('pay.status', [$order->order_number, $order->access_token]));
    setInterval(async () => {
      try {
        const d = await HN.api(statusUrl);
        if (d.status && d.status !== @json($state)) {
          location.reload();
        }
      } catch (e) {}
    }, 8000);
  @endif
})();
</script>
@endpush