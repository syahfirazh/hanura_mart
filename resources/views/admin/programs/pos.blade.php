@extends('layouts.panel')
@section('title', 'Kasir Program')
@section('heading', 'Kasir Program: ' . $program->name)
@section('actions')<a href="{{ route('admin.programs.show', $program) }}" class="btn-press bg-white border border-forest/10 px-5 py-3 rounded-2xl text-sm font-bold"><i class="fa-solid fa-arrow-left mr-2"></i>Detail Program</a>@endsection
@section('container', 'max-w-[96rem]')
@section('hide-errors', '1')

@section('content')
<div class="mb-4 rounded-[1.5rem] bg-gradient-to-r from-violet-700 to-violet-900 text-white px-5 py-3.5 flex flex-wrap items-center gap-x-6 gap-y-1 text-sm">
    <span class="font-extrabold"><i class="fa-solid fa-flag mr-2"></i>{{ $program->name }}</span>
    <span><i class="fa-regular fa-calendar mr-1"></i>{{ $program->date_label }}</span>
    <span><i class="fa-solid fa-location-dot mr-1"></i>{{ $program->venue }}, {{ $program->district?->name }}</span>
    <span class="ml-auto text-[11px] font-extrabold uppercase tracking-wider bg-white/15 px-3 py-1 rounded-full">Kasir Program — terpisah dari POS toko</span>
    <button type="button" id="itemBtn" class="btn-press bg-white text-forest text-xs font-extrabold px-4 py-2 rounded-xl"><i class="fa-solid fa-boxes-stacked mr-1"></i>Kelola Barang Program</button>
    <button type="button" id="promoBtn" class="btn-press bg-gold text-forest text-xs font-extrabold px-4 py-2 rounded-xl"><i class="fa-solid fa-percent mr-1"></i>Kelola Promo Program</button>
    @if ($program->isOutsideDates())<span class="w-full text-[11px] text-amber-200"><i class="fa-solid fa-triangle-exclamation mr-1"></i>Hari ini di luar tanggal program. Penjualan tetap tercatat pada program ini.</span>@endif
</div>
<div class="grid lg:grid-cols-12 gap-5">
    {{-- ============ KOLOM KIRI: PRODUK ============ --}}
    <section class="lg:col-span-8 xl:col-span-8">
        <div class="bg-white rounded-[2rem] p-4 border border-forest/5 shadow-sm flex flex-col md:flex-row gap-3">
            <div class="relative flex-1"><i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input id="posSearch" type="search" placeholder="Cari produk / scan barcode…" autocomplete="off" class="fm-input pl-11"></div>
            <div id="posCats" class="flex gap-2 overflow-x-auto no-scrollbar pb-1 md:pb-0"></div>
        </div>
        <div id="posGrid" class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-4 mt-4 pb-28 lg:pb-0"></div>
        <div id="posEmpty" class="hidden text-center py-20 bg-white rounded-[2rem] border border-dashed border-sage mt-4"><i class="fa-solid fa-box-open text-3xl text-sage"></i><p class="font-bold mt-3">Produk tidak ditemukan</p></div>
    </section>

    {{-- ============ KOLOM KANAN: KERANJANG KASIR ============ --}}
    <aside id="cartPanel" class="hidden lg:block fixed inset-0 z-[130] bg-forest/60 backdrop-blur-sm p-3 overflow-y-auto lg:static lg:bg-transparent lg:p-0 lg:overflow-visible lg:backdrop-blur-none lg:col-span-4">
        <div class="bg-white rounded-[2rem] border border-forest/5 shadow-xl lg:shadow-sm flex flex-col lg:sticky lg:top-36 max-h-[calc(100vh-1.5rem)] lg:max-h-[calc(100vh-10rem)]">
            <div class="p-5 border-b border-forest/10 flex items-center justify-between">
                <div><h2 class="font-display font-extrabold text-lg">Keranjang Kasir</h2><p id="cartMeta" class="text-xs text-slate-500 font-semibold">0 item</p></div>
                <button id="closeCartMobile" class="lg:hidden w-10 h-10 rounded-xl bg-cream" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div id="posCart" class="flex-1 overflow-y-auto p-4 space-y-3 min-h-[160px]"></div>
            <div class="p-5 border-t border-dashed border-forest/20 space-y-2 text-sm bg-cream/50 rounded-b-[2rem]">
                <div class="flex justify-between text-slate-600"><span>Total Item</span><b id="tItems" class="font-num">0</b></div>
                <div class="flex justify-between text-slate-600"><span>Total Subtotal</span><b id="tSub" class="font-num">Rp 0</b></div>
                <div class="flex justify-between text-emerald-700"><span>Diskon</span><b id="tDisc" class="font-num">− Rp 0</b></div>
                <div class="flex justify-between items-end pt-2 border-t border-forest/10"><span class="font-bold">Total Pembayaran</span><span id="tTotal" class="font-display font-extrabold text-2xl font-num">Rp 0</span></div>
                <button id="payBtn" disabled class="btn-press w-full bg-forest text-white py-4 rounded-2xl font-extrabold mt-2 hover:bg-deep disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:transform-none"><i class="fa-solid fa-wallet mr-2"></i>Proses Pembayaran</button>
                <div class="grid grid-cols-2 gap-2">
                    <button id="clearBtn" class="btn-press bg-white border border-forest/10 py-2.5 rounded-xl text-xs font-bold hover:bg-lime/40">Kosongkan Keranjang</button>
                    <button id="cancelBtn" class="btn-press bg-red-50 text-red-600 py-2.5 rounded-xl text-xs font-bold hover:bg-red-100">Batalkan Transaksi</button>
                </div>
            </div>
        </div>
    </aside>
</div>

{{-- Bar keranjang untuk layar kecil --}}
<button id="openCartMobile" class="lg:hidden fixed bottom-4 left-4 right-4 z-[110] bg-forest text-white rounded-2xl px-5 py-4 flex items-center justify-between shadow-2xl btn-press">
    <span class="font-bold"><i class="fa-solid fa-basket-shopping mr-2"></i><span id="mItems">0</span> item</span><span id="mTotal" class="font-num font-extrabold">Rp 0</span></button>

{{-- ============ MODAL PEMBAYARAN ============ --}}
<div id="payModal" class="hidden fixed inset-0 z-[200] bg-forest/70 backdrop-blur-sm modal-bg p-3 overflow-y-auto">
    <div class="modal-card bg-white rounded-[2rem] w-full max-w-lg mx-auto my-6 shadow-2xl overflow-hidden">
        <div class="bg-forest text-white p-6 flex justify-between items-start">
            <div><p class="text-xs font-bold uppercase tracking-widest text-sage">Total Pembayaran</p><p id="mdTotal" class="font-display font-extrabold text-3xl font-num">Rp 0</p></div>
            <button id="mdClose" class="w-10 h-10 rounded-xl bg-white/10 hover:bg-white/20" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
        </div>

        {{-- Langkah 1: pilih metode --}}
        <div id="stepPay" class="p-6 space-y-5">
            <div class="grid grid-cols-2 gap-2" id="methodTabs">
                @foreach ([['cash', 'Tunai', 'fa-money-bill-wave'], ['qris', 'QRIS', 'fa-qrcode']] as [$k, $l, $ic])
                    <button type="button" data-method="{{ $k }}" class="method-tab btn-press rounded-2xl border-2 border-forest/10 py-3 font-bold text-sm"><i class="fa-solid {{ $ic }} block text-xl mb-1"></i>{{ $l }}</button>
                @endforeach
            </div>
            <div><label class="fm-label">Nama Pelanggan (opsional)</label><input id="custName" maxlength="120" class="fm-input" placeholder="Pelanggan umum"></div>

            <div id="paneCash" class="space-y-3">
                <label class="fm-label">Uang Diterima (Rp)</label>
                <input id="cashIn" type="text" inputmode="numeric" class="fm-input font-num text-lg font-bold" placeholder="0">
                <div id="quickCash" class="flex flex-wrap gap-2"></div>
                <div class="flex justify-between items-center bg-cream rounded-2xl p-4"><span class="font-bold text-sm">Kembalian</span><span id="changeOut" class="font-display font-extrabold text-2xl font-num text-deep">Rp 0</span></div>
            </div>
            <div id="paneQris" class="hidden"><div class="bg-lime/30 rounded-2xl p-4 text-sm font-medium"><i class="fa-solid fa-circle-info text-deep mr-1"></i>QRIS dibuat sesuai nominal. Pembayaran baru dianggap berhasil setelah <b>terverifikasi oleh payment gateway</b>.</div></div>

            <p id="mdError" class="hidden bg-red-50 text-red-600 text-sm font-semibold rounded-2xl p-3"></p>
            <button id="mdConfirm" class="btn-press w-full bg-forest text-white py-4 rounded-2xl font-extrabold hover:bg-deep disabled:opacity-40">Selesaikan Transaksi</button>
        </div>

        {{-- Langkah 2: QRIS menunggu --}}
        <div id="stepQris" class="hidden p-6 text-center">
            <span class="inline-flex items-center gap-2 bg-amber-100 text-amber-700 px-4 py-1.5 rounded-full text-xs font-extrabold uppercase tracking-wider"><span class="w-2 h-2 bg-amber-500 rounded-full animate-pulse"></span><span id="qStatus">Menunggu Pembayaran</span></span>
            <div class="inline-block p-4 rounded-3xl border-2 border-lime mt-4"><div id="qrBox" class="w-[220px] h-[220px] flex items-center justify-center"></div></div>
            <p class="text-sm text-slate-500 mt-3">No. <b id="qOrder" class="font-num text-forest"></b> · berlaku <b id="qCount" class="font-num text-forest">--:--</b></p>
            <div class="flex flex-wrap gap-2 justify-center mt-5">
                <button id="qCheck" class="btn-press bg-forest text-white px-5 py-3 rounded-2xl text-sm font-bold"><i class="fa-solid fa-rotate mr-1"></i>Periksa Status</button>
                <button id="qCancel" class="btn-press bg-red-50 text-red-600 px-5 py-3 rounded-2xl text-sm font-bold">Batalkan</button>
            </div>
            @if ($isSimulation)<button id="qSim" class="mt-4 text-xs font-bold text-amber-700 bg-amber-50 border border-amber-200 rounded-xl px-4 py-2"><i class="fa-solid fa-flask mr-1"></i>Simulasi: tandai sudah dibayar (lokal)</button>@endif
        </div>

        {{-- Langkah 3: sukses --}}
        <div id="stepDone" class="hidden p-8 text-center">
            <div class="w-20 h-20 mx-auto rounded-full bg-lime flex items-center justify-center"><i class="fa-solid fa-check text-4xl text-deep"></i></div>
            <h3 class="font-display font-extrabold text-2xl mt-4">Transaksi Berhasil</h3>
            <p class="text-sm text-slate-500 mt-1">No. <b id="dOrder" class="font-num"></b></p>
            <div id="dChangeBox" class="hidden bg-cream rounded-2xl p-4 mt-5"><p class="text-xs font-bold uppercase tracking-wider text-slate-500">Kembalian</p><p id="dChange" class="font-display font-extrabold text-3xl font-num text-deep"></p></div>
            <div class="grid grid-cols-2 gap-3 mt-6">
                <a id="dReceipt" target="_blank" class="btn-press bg-forest text-white py-3.5 rounded-2xl font-bold text-sm"><i class="fa-solid fa-print mr-1"></i>Cetak Struk</a>
                <button id="dNew" class="btn-press bg-lime text-forest py-3.5 rounded-2xl font-bold text-sm">Transaksi Baru</button>
            </div>
        </div>
    </div>
</div>

{{-- Modal kelola promo program (tambah / ubah / hapus) --}}
<div id="promoModal" class="hidden fixed inset-0 z-[210] bg-forest/70 backdrop-blur-sm modal-bg p-3 overflow-y-auto">
    <div class="bg-white rounded-[2rem] max-w-3xl mx-auto my-6 p-6 md:p-8 modal-card">
        <div class="flex items-center justify-between mb-1"><h3 class="font-display font-extrabold text-xl">Promo Program</h3><button id="promoClose" class="w-9 h-9 rounded-xl bg-cream" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button></div>
        <p class="text-xs text-slate-500 mb-4">Promo ini hanya untuk barang program <b>{{ $program->name }}</b> dan hanya berlaku di kasir ini. Harga di keranjang langsung menyesuaikan.</p>
        <form id="promoForm" class="grid sm:grid-cols-12 gap-3 bg-cream rounded-2xl p-4 mb-4">
            <input type="hidden" id="pfId">
            <div class="sm:col-span-5"><label class="fm-label">Barang program</label><select id="pfProduct" class="fm-input" required></select></div>
            <div class="sm:col-span-3"><label class="fm-label">Jenis</label><select id="pfType" class="fm-input"><option value="percent">Persen (%)</option><option value="nominal">Nominal (Rp)</option></select></div>
            <div class="sm:col-span-2"><label class="fm-label">Nilai</label><input id="pfValue" type="number" min="1" class="fm-input font-num" required></div>
            <div class="sm:col-span-2 flex items-end"><button class="btn-press w-full bg-forest text-white py-3 rounded-2xl font-bold text-sm" id="pfSubmit">Tambah</button></div>
            <div class="sm:col-span-12"><input id="pfNote" class="fm-input" maxlength="150" placeholder="Catatan (opsional)"></div>
            <p id="pfEditing" class="hidden sm:col-span-12 text-xs font-bold text-amber-700">Mengubah promo. <button type="button" id="pfCancel" class="underline">Batal ubah</button></p>
        </form>
        <div class="overflow-x-auto"><table class="w-full text-sm min-w-[520px]"><thead class="text-[11px] uppercase text-slate-400"><tr><th class="text-left py-2">Barang</th><th>Promo</th><th class="text-right">Harga</th><th>Aktif</th><th></th></tr></thead><tbody id="promoRows" class="divide-y divide-forest/5"></tbody></table></div>
    </div>
</div>
{{-- Modal kelola barang program (tambah / ubah / hapus) --}}
<div id="itemModal" class="hidden fixed inset-0 z-[210] bg-forest/70 backdrop-blur-sm modal-bg p-3 overflow-y-auto">
    <div class="bg-white rounded-[2rem] max-w-4xl mx-auto my-6 p-6 md:p-8 modal-card">
        <div class="flex items-center justify-between mb-1"><h3 class="font-display font-extrabold text-xl">Barang Program</h3><button id="itemClose" class="w-9 h-9 rounded-xl bg-cream" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button></div>
        <p class="text-xs text-slate-500 mb-4">Barang yang dibawa ke <b>{{ $program->name }}</b>. Terpisah dari produk online dan POS kasir toko; stoknya sendiri.</p>
        <form id="itemForm" class="grid sm:grid-cols-12 gap-3 bg-cream rounded-2xl p-4 mb-4">
            <input type="hidden" id="ifId">
            <div class="sm:col-span-4"><label class="fm-label">Nama barang</label><input id="ifName" class="fm-input" required maxlength="150"></div>
            <div class="sm:col-span-2"><label class="fm-label">Satuan</label><input id="ifUnit" class="fm-input" required value="pcs" maxlength="30"></div>
            <div class="sm:col-span-2"><label class="fm-label">Harga (Rp)</label><input id="ifPrice" type="number" min="0" class="fm-input font-num" required></div>
            <div class="sm:col-span-2"><label class="fm-label">Stok</label><input id="ifStock" type="number" min="0" class="fm-input font-num" required value="0"></div>
            <div class="sm:col-span-2 flex items-end"><button class="btn-press w-full bg-forest text-white py-3 rounded-2xl font-bold text-sm" id="ifSubmit">Tambah</button></div>
            <div class="sm:col-span-5"><input id="ifSku" class="fm-input" maxlength="40" placeholder="Kode / SKU (opsional)"></div>
            <div class="sm:col-span-5"><input id="ifBarcode" class="fm-input" maxlength="40" placeholder="Barcode (opsional)"></div>
            <label class="sm:col-span-2 flex items-center gap-2 text-sm font-semibold"><input type="checkbox" id="ifActive" checked class="accent-forest w-4 h-4">Aktif</label>
            <p id="ifEditing" class="hidden sm:col-span-12 text-xs font-bold text-amber-700">Mengubah barang. <button type="button" id="ifCancel" class="underline">Batal ubah</button></p>
        </form>
        <div class="overflow-x-auto"><table class="w-full text-sm min-w-[620px]"><thead class="text-[11px] uppercase text-slate-400"><tr><th class="text-left py-2">Barang</th><th class="text-right">Harga</th><th>Dibawa</th><th>Terjual</th><th>Sisa</th><th></th></tr></thead><tbody id="itemRows" class="divide-y divide-forest/5"></tbody></table></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
  const { rp, esc, api, toast } = HN;
  const URL_CHECKOUT = @json(route('admin.programs.pos.checkout', $program));
  let products = @json($products);
  const categories = @json($categories);
  const byId = id => products.find(p => p.id === id);
  let cart = {};            // {productId: qty}
  let activeCat = 0, method = 'cash', busy = false, pending = null, timers = [];
  const $ = id => document.getElementById(id);

  // ---------- Produk ----------
  function renderCats() {
    $('posCats').innerHTML = [{ id: 0, name: 'Semua' }, ...categories].map(c =>
      '<button data-cat="' + c.id + '" class="whitespace-nowrap px-4 py-2.5 rounded-xl text-xs font-bold btn-press ' + (c.id === activeCat ? 'bg-forest text-white' : 'bg-cream text-slate-600 hover:bg-lime/50') + '">' + esc(c.name) + '</button>').join('');
  }
  function renderGrid() {
    const q = $('posSearch').value.trim().toLowerCase();
    const list = products.filter(p => (!activeCat || p.category_id === activeCat) && (!q || p.name.toLowerCase().includes(q) || (p.sku || '').toLowerCase().includes(q) || (p.barcode || '').toLowerCase().includes(q)));
    $('posEmpty').classList.toggle('hidden', list.length > 0);
    $('posGrid').innerHTML = list.map(p => {
      const inCart = cart[p.id] || 0, out = p.stock < 1, atMax = inCart >= p.stock;
      return '<div class="bg-white rounded-[1.5rem] border border-forest/5 shadow-sm overflow-hidden card-hover flex flex-col ' + (out ? 'opacity-60' : '') + '">' +
        '<div class="relative aspect-square bg-cream"><img src="' + esc(p.image) + '" alt="" loading="lazy" class="w-full h-full object-cover ' + (out ? 'grayscale' : '') + '">' +
        (out ? '<span class="absolute inset-0 bg-forest/60 text-white font-extrabold text-sm flex items-center justify-center">HABIS</span>' : '') +
        (inCart ? '<span class="absolute top-2 left-2 bg-forest text-white text-[11px] font-extrabold rounded-full px-2.5 py-0.5 font-num">× ' + inCart + '</span>' : '') + '</div>' +
        '<div class="p-3 flex flex-col flex-1"><p class="font-bold text-[13px] leading-snug line-clamp-2 min-h-[2.4em]">' + esc(p.name) + '</p>' +
        '<div class="mt-auto pt-2 flex items-end justify-between gap-1"><div>' +
          (p.promo ? '<span class="inline-block text-[9px] font-extrabold bg-hred text-white rounded-full px-1.5 py-0.5 mb-0.5">PROMO ' + esc(p.promo) + '</span>' : '') + (p.final_price < p.price ? '<p class="text-[10px] text-slate-400 line-through font-num">' + rp(p.price) + '</p>' : '') +
          '<p class="font-num font-bold text-forest text-[15px]">' + rp(p.final_price) + '</p>' +
          '<p class="text-[10px] font-bold ' + (out ? 'text-red-500' : (p.low ? 'text-orange-500' : 'text-slate-400')) + '">Stok ' + p.stock + ' ' + esc(p.unit) + '</p></div>' +
        '<button data-add="' + p.id + '" ' + ((out || atMax) ? 'disabled' : '') + ' class="w-10 h-10 rounded-xl bg-forest text-white hover:bg-deep btn-press disabled:opacity-30 disabled:cursor-not-allowed flex-shrink-0" aria-label="Tambah"><i class="fa-solid fa-plus"></i></button></div></div></div>';
    }).join('');
  }

  // ---------- Keranjang ----------
  function totals() {
    let items = 0, sub = 0, disc = 0;
    Object.entries(cart).forEach(([id, q]) => { const p = byId(+id); if (!p) return; items += q; sub += p.price * q; disc += (p.price - p.final_price) * q; });
    return { items, sub, disc, total: sub - disc };
  }
  function renderCart() {
    const ids = Object.keys(cart);
    $('posCart').innerHTML = ids.length ? ids.map(id => {
      const p = byId(+id), q = cart[id];
      return '<div class="flex gap-3 p-3 rounded-2xl bg-cream/70">' +
        '<div class="flex-1 min-w-0"><p class="font-bold text-sm leading-snug">' + esc(p.name) + '</p><p class="text-xs text-slate-500 font-num">' + rp(p.final_price) + ' / ' + esc(p.unit) + '</p>' +
        '<div class="flex items-center gap-2 mt-2"><button data-dec="' + id + '" class="w-8 h-8 rounded-lg bg-white font-bold btn-press">−</button><span class="w-8 text-center font-bold font-num">' + q + '</span>' +
        '<button data-inc="' + id + '" ' + (q >= p.stock ? 'disabled' : '') + ' class="w-8 h-8 rounded-lg bg-white font-bold btn-press disabled:opacity-30">+</button></div></div>' +
        '<div class="text-right flex flex-col justify-between"><button data-del="' + id + '" class="text-slate-400 hover:text-red-500" aria-label="Hapus"><i class="fa-solid fa-trash-can"></i></button><b class="font-num text-sm">' + rp(p.final_price * q) + '</b></div></div>';
    }).join('') : '<div class="text-center text-slate-400 py-12"><i class="fa-solid fa-basket-shopping text-3xl text-sage"></i><p class="text-sm font-semibold mt-3">Keranjang kosong</p><p class="text-xs">Tekan (+) pada produk</p></div>';
    const t = totals();
    $('cartMeta').textContent = ids.length + ' jenis · ' + t.items + ' item';
    $('tItems').textContent = t.items; $('tSub').textContent = rp(t.sub); $('tDisc').textContent = '− ' + rp(t.disc); $('tTotal').textContent = rp(t.total);
    $('mItems').textContent = t.items; $('mTotal').textContent = rp(t.total);
    $('payBtn').disabled = t.items < 1;
  }
  function add(id, n = 1) {
    const p = byId(id); if (!p) return;
    const q = (cart[id] || 0) + n;
    if (q > p.stock) { toast('Stok ' + p.name + ' hanya ' + p.stock + ' ' + p.unit + '.', 'error'); return; }
    if (q < 1) delete cart[id]; else cart[id] = q;
    renderCart(); renderGrid();
  }
  function reset() { cart = {}; renderCart(); renderGrid(); }

  document.addEventListener('click', e => {
    const a = e.target.closest('[data-add]'), i = e.target.closest('[data-inc]'), d = e.target.closest('[data-dec]'), x = e.target.closest('[data-del]'), c = e.target.closest('[data-cat]');
    if (a) add(+a.dataset.add); else if (i) add(+i.dataset.inc); else if (d) add(+d.dataset.dec, -1);
    else if (x) { delete cart[x.dataset.del]; renderCart(); renderGrid(); }
    else if (c) { activeCat = +c.dataset.cat; renderCats(); renderGrid(); }
  });
  $('posSearch').addEventListener('input', renderGrid);
  // Scan barcode / SKU: scanner mengetik kode lalu Enter -> produk otomatis masuk keranjang
  $('posSearch').addEventListener('keydown', e => {
    if (e.key !== 'Enter') return;
    const v = e.target.value.trim().toLowerCase(); if (!v) return;
    const p = products.find(x => (x.barcode || '').toLowerCase() === v || (x.sku || '').toLowerCase() === v);
    if (p) { e.preventDefault(); add(p.id); e.target.value = ''; renderGrid(); }
  });
  $('clearBtn').addEventListener('click', () => { if (Object.keys(cart).length) reset(); });
  $('cancelBtn').addEventListener('click', () => {
    if (!Object.keys(cart).length) return;
    Swal.fire({ title: 'Batalkan transaksi?', text: 'Semua item di keranjang kasir akan dihapus.', icon: 'warning', showCancelButton: true, confirmButtonColor: '#dc2626', confirmButtonText: 'Ya, batalkan', cancelButtonText: 'Tidak' }).then(r => { if (r.isConfirmed) { reset(); toast('Transaksi dibatalkan.', 'info'); } });
  });
  $('openCartMobile').addEventListener('click', () => $('cartPanel').classList.remove('hidden'));
  $('closeCartMobile').addEventListener('click', () => $('cartPanel').classList.add('hidden'));

  // ---------- Barang program: tambah / ubah / hapus ----------
  const ITEM_BASE = @json(url('/admin/program/' . $program->id . '/barang'));
  let items = @json($items);
  function renderItems() {
    $('itemRows').innerHTML = items.length ? items.map(i =>
      '<tr class="' + (i.is_active ? '' : 'opacity-50') + '"><td class="py-2.5 font-bold">' + esc(i.name) + '<p class="text-[11px] font-normal text-slate-400">' + esc(i.unit) + (i.sku ? ' · ' + esc(i.sku) : '') + (i.is_active ? '' : ' · nonaktif') + '</p></td>' +
      '<td class="text-right font-num">' + rp(i.price) + '</td><td class="text-center font-num">' + i.brought + '</td><td class="text-center font-num">' + i.sold + '</td>' +
      '<td class="text-center font-num font-bold ' + (i.stock < 1 ? 'text-red-500' : '') + '">' + i.stock + '</td>' +
      '<td class="text-right whitespace-nowrap"><button data-iedit="' + i.id + '" class="text-xs font-bold text-deep mr-2"><i class="fa-solid fa-pen"></i></button><button data-idel="' + i.id + '" class="text-xs font-bold text-red-500"><i class="fa-solid fa-trash-can"></i></button></td></tr>'
    ).join('') : '<tr><td colspan="6" class="py-6 text-center text-slate-400">Belum ada barang. Tambahkan barang yang dibawa ke program ini.</td></tr>';
  }
  function resetItemForm() { $('ifId').value = ''; ['ifName', 'ifPrice', 'ifSku', 'ifBarcode'].forEach(k => $(k).value = ''); $('ifUnit').value = 'pcs'; $('ifStock').value = 0; $('ifActive').checked = true; $('ifSubmit').textContent = 'Tambah'; $('ifEditing').classList.add('hidden'); }
  function applyItemResponse(d) { items = d.items; products = d.products; promos = d.promos; pruneCart(); renderItems(); renderPromos(); renderCart(); renderGrid(); if (d.message) toast(d.message); }
  $('itemBtn').addEventListener('click', () => { renderItems(); $('itemModal').classList.remove('hidden'); });
  $('itemClose').addEventListener('click', () => $('itemModal').classList.add('hidden'));
  $('ifCancel').addEventListener('click', resetItemForm);
  $('itemForm').addEventListener('submit', async e => {
    e.preventDefault();
    const id = $('ifId').value;
    const body = { name: $('ifName').value, unit: $('ifUnit').value, price: +$('ifPrice').value, stock: +$('ifStock').value, sku: $('ifSku').value || null, barcode: $('ifBarcode').value || null, is_active: $('ifActive').checked ? 1 : 0 };
    try { applyItemResponse(id ? await api(ITEM_BASE + '/' + id, 'PUT', body) : await api(ITEM_BASE, 'POST', body)); resetItemForm(); }
    catch (err) { toast(err.message, 'error'); }
  });
  $('itemRows').addEventListener('click', async e => {
    const ed = e.target.closest('[data-iedit]'), dl = e.target.closest('[data-idel]');
    try {
      if (dl) { if (confirm('Hapus barang ini? Bila sudah pernah terjual, barang hanya diarsipkan.')) applyItemResponse(await api(ITEM_BASE + '/' + dl.dataset.idel, 'DELETE')); }
      else if (ed) { const i = items.find(x => x.id === +ed.dataset.iedit); if (!i) return;
        $('ifId').value = i.id; $('ifName').value = i.name; $('ifUnit').value = i.unit; $('ifPrice').value = i.price; $('ifStock').value = i.stock; $('ifSku').value = i.sku || ''; $('ifBarcode').value = i.barcode || ''; $('ifActive').checked = !!i.is_active;
        $('ifSubmit').textContent = 'Simpan'; $('ifEditing').classList.remove('hidden'); }
    } catch (err) { toast(err.message, 'error'); }
  });

  // ---------- Promo program: tambah / ubah / hapus ----------
  const PROMO_BASE = @json(url('/admin/program/' . $program->id . '/promo'));
  let promos = @json($promos);
  function renderPromos() {
    const sel = $('pfProduct'), keep = sel.value;
    sel.innerHTML = '<option value="">— pilih barang program —</option>' + products.map(p => '<option value="' + p.id + '">' + esc(p.name) + ' (' + rp(p.price) + ')</option>').join('');
    sel.value = keep;
    $('promoRows').innerHTML = promos.length ? promos.map(r =>
      '<tr><td class="py-2.5 font-bold">' + esc(r.product) + '<p class="text-[11px] font-normal text-slate-400">' + esc(r.note || '') + '</p></td>' +
      '<td class="text-center font-num font-bold">' + esc(r.label) + '</td>' +
      '<td class="text-right font-num text-xs"><s class="text-slate-400">' + rp(r.price) + '</s><br><b>' + rp(r.promo_price) + '</b></td>' +
      '<td class="text-center"><button data-ptog="' + r.id + '" class="text-[10px] font-extrabold px-2.5 py-1 rounded-full ' + (r.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-500') + '">' + (r.is_active ? 'Aktif' : 'Nonaktif') + '</button></td>' +
      '<td class="text-right whitespace-nowrap"><button data-pedit="' + r.id + '" class="text-xs font-bold text-deep mr-2"><i class="fa-solid fa-pen"></i></button><button data-pdel="' + r.id + '" class="text-xs font-bold text-red-500"><i class="fa-solid fa-trash-can"></i></button></td></tr>'
    ).join('') : '<tr><td colspan="5" class="py-6 text-center text-slate-400">Belum ada promo program.</td></tr>';
  }
  function applyPromoResponse(d) { promos = d.promos; products = d.products; if (d.items) { items = d.items; renderItems(); } renderPromos(); pruneCart(); renderCart(); renderGrid(); if (d.message) toast(d.message); }
  // buang dari keranjang barang yang sudah dihapus / nonaktif / stok berkurang
  function pruneCart() { Object.keys(cart).forEach(id => { const p = byId(+id); if (!p) { delete cart[id]; return; } if (cart[id] > p.stock) cart[id] = p.stock; if (cart[id] < 1) delete cart[id]; }); }
  function resetPromoForm() { $('pfId').value = ''; $('pfProduct').disabled = false; $('pfValue').value = ''; $('pfNote').value = ''; $('pfSubmit').textContent = 'Tambah'; $('pfEditing').classList.add('hidden'); }
  $('promoBtn').addEventListener('click', () => { renderPromos(); $('promoModal').classList.remove('hidden'); });
  $('promoClose').addEventListener('click', () => $('promoModal').classList.add('hidden'));
  $('pfCancel').addEventListener('click', resetPromoForm);
  $('promoForm').addEventListener('submit', async e => {
    e.preventDefault();
    const id = $('pfId').value;
    const body = { program_item_id: +$('pfProduct').value, type: $('pfType').value, value: +$('pfValue').value, note: $('pfNote').value || null };
    try {
      const d = id ? await api(PROMO_BASE + '/' + id, 'PUT', body) : await api(PROMO_BASE, 'POST', body);
      applyPromoResponse(d); resetPromoForm();
    } catch (err) { toast(err.message, 'error'); }
  });
  $('promoRows').addEventListener('click', async e => {
    const t = e.target.closest('[data-ptog]'), ed = e.target.closest('[data-pedit]'), dl = e.target.closest('[data-pdel]');
    try {
      if (t) applyPromoResponse(await api(PROMO_BASE + '/' + t.dataset.ptog + '/toggle', 'POST'));
      else if (dl) { if (confirm('Hapus promo ini?')) applyPromoResponse(await api(PROMO_BASE + '/' + dl.dataset.pdel, 'DELETE')); }
      else if (ed) {
        const r = promos.find(x => x.id === +ed.dataset.pedit); if (!r) return;
        $('pfId').value = r.id; $('pfProduct').value = r.program_item_id; $('pfProduct').disabled = true; $('pfType').value = r.type; $('pfValue').value = r.value; $('pfNote').value = r.note || '';
        $('pfSubmit').textContent = 'Simpan'; $('pfEditing').classList.remove('hidden');
      }
    } catch (err) { toast(err.message, 'error'); }
  });

  // ---------- Modal pembayaran ----------
  const modal = $('payModal');
  const steps = { pay: $('stepPay'), qris: $('stepQris'), done: $('stepDone') };
  function show(step) { Object.entries(steps).forEach(([k, el]) => el.classList.toggle('hidden', k !== step)); }
  function setMethod(m) {
    method = m;
    document.querySelectorAll('.method-tab').forEach(b => { const on = b.dataset.method === m; b.classList.toggle('border-deep', on); b.classList.toggle('bg-lime/40', on); b.classList.toggle('border-forest/10', !on); });
    $('paneCash').classList.toggle('hidden', m !== 'cash'); $('paneQris').classList.toggle('hidden', m !== 'qris');
    $('mdConfirm').textContent = m === 'qris' ? 'Buat QRIS' : 'Selesaikan Transaksi';
    $('mdError').classList.add('hidden');
  }
  const cashVal = () => parseInt(($('cashIn').value || '').replace(/\D/g, ''), 10) || 0;
  function updateChange() {
    const t = totals().total, v = cashVal();
    $('changeOut').textContent = rp(Math.max(0, v - t));
    $('changeOut').className = 'font-display font-extrabold text-2xl font-num ' + (v >= t ? 'text-deep' : 'text-red-500');
  }
  $('cashIn').addEventListener('input', () => { const v = cashVal(); $('cashIn').value = v ? v.toLocaleString('id-ID') : ''; updateChange(); });
  document.querySelectorAll('.method-tab').forEach(b => b.addEventListener('click', () => setMethod(b.dataset.method)));

  $('payBtn').addEventListener('click', () => {
    const t = totals().total;
    $('mdTotal').textContent = rp(t); $('cashIn').value = ''; $('custName').value = '';
    const q = [t, ...[20000, 50000, 100000, 200000, 500000].filter(v => v > t)].slice(0, 4);
    $('quickCash').innerHTML = q.map((v, i) => '<button type="button" data-quick="' + v + '" class="btn-press px-3 py-2 rounded-xl bg-cream hover:bg-lime/50 text-xs font-bold font-num">' + (i === 0 ? 'Uang pas' : rp(v)) + '</button>').join('');
    setMethod('cash'); updateChange(); show('pay'); modal.classList.remove('hidden');
  });
  $('quickCash').addEventListener('click', e => { const b = e.target.closest('[data-quick]'); if (b) { $('cashIn').value = (+b.dataset.quick).toLocaleString('id-ID'); updateChange(); } });
  function closeModal() { timers.forEach(clearInterval); timers = []; modal.classList.add('hidden'); }
  $('mdClose').addEventListener('click', () => {
    if (pending && !steps.qris.classList.contains('hidden')) { return toast('Batalkan QRIS terlebih dahulu atau tunggu pembayaran.', 'info'); }
    closeModal();
  });

  function err(msg) { const el = $('mdError'); el.textContent = msg; el.classList.remove('hidden'); }

  function done(d) {
    timers.forEach(clearInterval); timers = []; pending = null;
    // sinkronkan stok lokal dengan yang baru terjual
    Object.entries(cart).forEach(([id, q]) => { const p = byId(+id); if (p) { p.stock = Math.max(0, p.stock - q); p.low = p.stock > 0 && p.low; } });
    $('dOrder').textContent = d.order_number;
    $('dChangeBox').classList.toggle('hidden', !(method === 'cash' && d.change >= 0));
    $('dChange').textContent = rp(d.change || 0);
    $('dReceipt').href = d.receipt_url + '?auto=1';
    show('done'); toast('Transaksi ' + d.order_number + ' berhasil.');
  }
  $('dNew').addEventListener('click', () => { closeModal(); reset(); });

  $('mdConfirm').addEventListener('click', async () => {
    if (busy) return;
    const t = totals().total;
    if (method === 'cash' && cashVal() < t) return err('Uang diterima kurang dari total pembayaran.');
    busy = true; $('mdConfirm').disabled = true; $('mdError').classList.add('hidden');
    try {
      const d = await api(URL_CHECKOUT, 'POST', {
        items: Object.entries(cart).map(([id, qty]) => ({ id: +id, qty })), method,
        cash_received: method === 'cash' ? cashVal() : null, customer_name: $('custName').value || null,
      });
      if (d.status === 'paid') done(d); else startQris(d);
    } catch (e) { err(e.message); }
    busy = false; $('mdConfirm').disabled = false;
  });

  // ---------- QRIS ----------
  function loadQr(cb) {
    if (window.QRCode) return cb();
    const s = document.createElement('script'); s.src = 'https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js'; s.onload = cb; s.onerror = cb; document.head.appendChild(s);
  }
  function startQris(d) {
    pending = d; show('qris'); $('qOrder').textContent = d.order_number; $('qStatus').textContent = 'Menunggu Pembayaran';
    const box = $('qrBox'); box.innerHTML = '';
    loadQr(() => {
      if (d.qr_string && window.QRCode) new QRCode(box, { text: d.qr_string, width: 220, height: 220, correctLevel: QRCode.CorrectLevel.M });
      else if (d.qr_url) box.innerHTML = '<img src="' + esc(d.qr_url) + '" class="w-full h-full" alt="QRIS">';
    });
    const end = new Date(d.expires_at).getTime();
    timers.push(setInterval(() => { const s = Math.max(0, Math.floor((end - Date.now()) / 1000)); $('qCount').textContent = String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0'); }, 1000));
    timers.push(setInterval(() => poll(false), 4000));
  }
  async function poll(manual) {
    if (!pending) return;
    try {
      const s = await api(pending.status_url);
      if (s.status === 'paid') return done(s);
      if (s.status === 'failed' || s.status === 'expired') { toast('QRIS ' + s.label.toLowerCase() + '.', 'error'); timers.forEach(clearInterval); pending = null; show('pay'); return; }
      if (manual) toast('Belum ada pembayaran masuk.', 'info');
    } catch (e) { if (manual) toast(e.message, 'error'); }
  }
  $('qCheck').addEventListener('click', () => poll(true));
  $('qCancel').addEventListener('click', async () => {
    if (!pending) return;
    try { await api(pending.cancel_url, 'POST'); } catch (e) { /* abaikan */ }
    timers.forEach(clearInterval); pending = null; show('pay'); toast('QRIS dibatalkan.', 'info');
  });
  const sim = $('qSim');
  if (sim) sim.addEventListener('click', async () => { if (!pending || !pending.simulate_url) return; try { done(await api(pending.simulate_url, 'POST')); } catch (e) { toast(e.message, 'error'); } });

  renderCats(); renderGrid(); renderCart();
})();
</script>
@endpush
