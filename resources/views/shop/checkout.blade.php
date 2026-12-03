@extends('layouts.shop')
@section('title', 'Checkout | ' . config('hanura.name'))

@section('content')
<section class="max-w-6xl mx-auto px-6 pt-6">
    <h1 class="text-3xl md:text-4xl font-extrabold">Checkout</h1>
    <p class="text-slate-500 mt-1 text-sm">Lengkapi identitas Anda. Tanpa perlu membuat akun.</p>

    <form id="checkoutForm" method="POST" action="{{ route('checkout.store') }}" novalidate class="grid lg:grid-cols-5 gap-8 mt-8">
        @csrf
        <div class="lg:col-span-3 space-y-6">
            <div class="bg-white rounded-[2rem] p-6 md:p-8 border border-forest/5 shadow-sm space-y-5">
                <div class="flex items-center gap-3"><span class="w-9 h-9 rounded-xl bg-forest text-lime flex items-center justify-center font-extrabold">1</span>
                    <h2 class="font-display font-extrabold text-xl">Identitas Pelanggan</h2></div>

                <div>
                    <label class="fm-label" for="customer_name">Nama Lengkap</label>
                    <input class="fm-input" id="customer_name" name="customer_name" type="text" autocomplete="name" value="{{ old('customer_name') }}" placeholder="Sesuai KTP" maxlength="120">
                    <p class="field-error" data-err="customer_name">{{ $errors->first('customer_name') }}</p>
                </div>
                <div>
                    <label class="fm-label" for="nik">NIK (16 digit)</label>
                    <input class="fm-input font-num tracking-wider" id="nik" name="nik" type="text" inputmode="numeric" autocomplete="off" maxlength="16" value="{{ old('nik') }}" placeholder="3201xxxxxxxxxxxx">
                    <div class="flex justify-between"><p class="field-error" data-err="nik">{{ $errors->first('nik') }}</p><p id="nikCount" class="text-xs text-slate-400 font-num mt-1">0/16</p></div>
                    <p class="text-[11px] text-slate-500 mt-1"><i class="fa-solid fa-lock text-deep mr-1"></i>NIK disimpan terenkripsi dan tidak pernah ditampilkan utuh.</p>
                </div>
                <div>
                    <label class="fm-label" for="phone">Nomor WhatsApp / Telepon</label>
                    <input class="fm-input font-num" id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" value="{{ old('phone') }}" placeholder="081234567890">
                    <p class="field-error" data-err="phone">{{ $errors->first('phone') }}</p>
                </div>

                <label class="flex gap-3 items-start bg-cream rounded-2xl p-4 cursor-pointer border border-lime">
                    <input type="checkbox" name="wa_consent" value="1" @checked(old('wa_consent')) class="mt-1 w-5 h-5 rounded accent-forest flex-shrink-0">
                    <span class="text-xs leading-relaxed text-slate-600"><b class="text-forest">Opsional.</b> {{ $consentText }}</span>
                </label>
            </div>

            <div class="bg-white rounded-[2rem] p-6 md:p-8 border border-forest/5 shadow-sm">
                <div class="flex items-center gap-3"><span class="w-9 h-9 rounded-xl bg-forest text-lime flex items-center justify-center font-extrabold">2</span>
                    <h2 class="font-display font-extrabold text-xl">Metode Pembayaran</h2></div>
                <div class="mt-5 flex items-center gap-4 p-4 rounded-2xl border-2 border-deep bg-lime/20">
                    <div class="w-12 h-12 rounded-xl bg-forest text-lime flex items-center justify-center text-xl"><i class="fa-solid fa-qrcode"></i></div>
                    <div><p class="font-bold">QRIS</p><p class="text-xs text-slate-500">Scan dengan GoPay, OVO, DANA, ShopeePay, m-banking, dll.</p></div>
                    <i class="fa-solid fa-circle-check text-deep text-xl ml-auto"></i>
                </div>
            </div>
        </div>

        <aside class="lg:col-span-2">
            <div class="bg-white rounded-[2rem] p-6 md:p-8 border border-forest/5 shadow-sm lg:sticky lg:top-28">
                <h2 class="font-display font-extrabold text-xl mb-5">Ringkasan Pesanan</h2>
                <div class="space-y-4 max-h-72 overflow-y-auto pr-1 no-scrollbar">
                    @foreach ($cart['items'] as $it)
                        <div class="flex gap-3">
                            <img src="{{ $it['image'] }}" class="w-16 h-16 rounded-xl object-cover bg-cream" alt="">
                            <div class="flex-1 min-w-0"><p class="font-bold text-sm leading-snug line-clamp-2">{{ $it['name'] }}</p>
                                <p class="text-xs text-slate-500 font-num">{{ $it['qty'] }} × @rp($it['unit_price'])</p></div>
                            <p class="font-bold text-sm font-num">@rp($it['subtotal'])</p>
                        </div>
                    @endforeach
                </div>
                <div class="border-t border-dashed border-forest/20 mt-5 pt-4 space-y-2 text-sm">
                    <div class="flex justify-between text-slate-600"><span>Total Keseluruhan ({{ $cart['count'] }} item)</span><span class="font-num font-semibold">@rp($cart['subtotal'])</span></div>
                    @if ($cart['discount'] > 0)<div class="flex justify-between text-emerald-700"><span>Diskon</span><span class="font-num font-semibold">− @rp($cart['discount'])</span></div>@endif
                    @if ($cart['extra_fee'] > 0)<div class="flex justify-between text-slate-600"><span>Biaya Tambahan</span><span class="font-num font-semibold">@rp($cart['extra_fee'])</span></div>@endif
                    <div class="flex justify-between items-end pt-3"><span class="font-bold">Total Pembayaran</span><span class="font-display font-extrabold text-2xl font-num">@rp($cart['total'])</span></div>
                </div>
                <button id="payBtn" type="submit" disabled class="btn-press mt-6 w-full bg-forest text-white py-4 rounded-2xl font-bold hover:bg-deep disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:transform-none">
                    <i class="fa-solid fa-qrcode mr-2"></i><span id="payBtnText">Lengkapi Identitas</span></button>
                <button type="button" data-open-cart class="w-full text-center text-xs font-bold text-deep mt-3 hover:underline">Ubah isi keranjang</button>
            </div>
        </aside>
    </form>
</section>
@endsection

@push('scripts')
<script>
(function () {
  const f = document.getElementById('checkoutForm'), btn = document.getElementById('payBtn'), btnText = document.getElementById('payBtnText');
  const name = f.customer_name, nik = f.nik, phone = f.phone, touched = {};
  const rules = {
    customer_name: v => v.trim().length < 3 ? 'Nama lengkap wajib diisi (minimal 3 karakter).' : '',
    nik: v => !v ? 'NIK wajib diisi.' : (!/^[0-9]{16}$/.test(v) ? 'NIK harus terdiri dari 16 digit angka.' : ''),
    phone: v => { v = v.replace(/[\s-]/g, ''); return !v ? 'Nomor WhatsApp wajib diisi.' : (!/^(\+62|62|0)8[1-9][0-9]{7,11}$/.test(v) ? 'Format nomor tidak valid (contoh: 081234567890).' : ''); },
  };
  function check(field, show) {
    const el = f[field], msg = rules[field](el.value);
    if (show) { el.classList.toggle('invalid', !!msg); const p = f.querySelector('[data-err="' + field + '"]'); if (p) p.textContent = msg; }
    return !msg;
  }
  function refresh() {
    const ok = ['customer_name', 'nik', 'phone'].map(k => check(k, touched[k])).every(Boolean);
    btn.disabled = !ok;
    btnText.textContent = ok ? 'Bayar dengan QRIS' : 'Lengkapi Identitas';
  }
  nik.addEventListener('input', () => { nik.value = nik.value.replace(/\D/g, '').slice(0, 16); document.getElementById('nikCount').textContent = nik.value.length + '/16'; });
  ['customer_name', 'nik', 'phone'].forEach(k => {
    f[k].addEventListener('input', () => { if (k !== 'nik' || true) touched[k] = touched[k] || f[k].value.length > 0; refresh(); });
    f[k].addEventListener('blur', () => { touched[k] = true; refresh(); });
  });
  f.addEventListener('submit', e => {
    ['customer_name', 'nik', 'phone'].forEach(k => touched[k] = true);
    if (!['customer_name', 'nik', 'phone'].every(k => check(k, true))) { e.preventDefault(); return; }
    btn.disabled = true; btnText.textContent = 'Membuat QRIS…';
  });
  document.getElementById('nikCount').textContent = nik.value.length + '/16';
  refresh();
})();
</script>
@endpush
