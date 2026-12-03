@extends('layouts.panel')
@section('title', 'Kasir Gudang')
@section('heading', 'Kasir Gudang')
@section('subheading', $w->name . ' — kelola barang masuk/keluar seperti kasir, tarik kiriman DPC ke stok gudang atau kirim ke PAC, lalu cetak Invoice Stokis.')
@section('container', 'max-w-[1500px]')
@section('actions')
    <a href="{{ route('stokis.orders') }}" class="btn-press bg-white border border-forest/10 px-5 py-3 rounded-2xl text-sm font-bold">
        <i class="fa-solid fa-box-open mr-2"></i>Pesanan Stokis
    </a>
    <a href="{{ route('stokis.gudang.history') }}" class="btn-press bg-white border border-forest/10 px-5 py-3 rounded-2xl text-sm font-bold">
        <i class="fa-solid fa-file-invoice mr-2"></i>Riwayat Gudang
    </a>
@endsection

@section('content')
@if (!empty($dpcShipments) && $dpcShipments->count() > 0)
<div class="mb-5 rounded-[2rem] bg-emerald-50 border border-emerald-200 p-4 md:p-5 shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
        <div class="flex items-center gap-2.5">
            <span class="inline-flex items-center justify-center w-9 h-9 rounded-2xl bg-forest text-white text-sm">
                <i class="fa-solid fa-truck-ramp-box"></i>
            </span>
            <div>
                <h3 class="font-display font-extrabold text-sm md:text-base text-forest">
                    Pemberitahuan Kiriman Barang dari DPC ({{ $dpcShipments->count() }} invoice terbaru)
                </h3>
                <p class="text-xs text-emerald-900/75">Pilih tab <b>Barang Masuk</b> di sebelah kanan untuk menarik kiriman DPC dan menambah stok gudang otomatis.</p>
            </div>
        </div>
        <a href="{{ route('stokis.gudang.history', ['from_dpc' => 1]) }}" class="text-xs font-extrabold text-forest hover:underline">
            Lihat riwayat kiriman DPC →
        </a>
    </div>
    <div class="grid md:grid-cols-2 xl:grid-cols-3 gap-2.5">
        @foreach ($dpcShipments as $ship)
            <div class="bg-white rounded-2xl border border-emerald-200/80 p-3 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-extrabold font-num text-forest truncate">{{ $ship->number }}</p>
                    <p class="text-[11px] text-slate-500 font-num">{{ $ship->created_at?->format('d/m/Y H:i') }} · Total <b class="text-slate-800">{{ \App\Support\Fmt::num($ship->total_qty) }}</b> qty</p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <a href="{{ route('stokis.gudang.doc', $ship) }}" target="_blank" class="btn-press bg-forest text-white text-[11px] font-bold px-3 py-1.5 rounded-xl">
                        Invoice
                    </a>
                    <a href="{{ route('stokis.gudang.doc.pdf', $ship) }}" class="btn-press bg-gold text-forest text-[11px] font-bold px-2.5 py-1.5 rounded-xl">
                        PDF
                    </a>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endif

<div class="grid lg:grid-cols-12 gap-6 items-start">
    {{-- KIRI: daftar barang --}}
    <div class="lg:col-span-7 xl:col-span-8">
        <div class="bg-white rounded-[2rem] border border-forest/5 shadow-sm p-4 md:p-5">
            <div class="relative">
                <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input id="gSearch" type="search" placeholder="Cari barang / scan barcode…" autocomplete="off" class="fm-input pl-11">
            </div>
            <div id="gCats" class="flex gap-2 overflow-x-auto no-scrollbar mt-3 pb-1"></div>
        </div>
        <div id="gGrid" class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-3 mt-4"></div>
    </div>

    {{-- KANAN: pratinjau barang & tujuan --}}
    <aside class="lg:col-span-5 xl:col-span-4 lg:sticky lg:top-24">
        <div class="bg-white rounded-[2rem] border border-forest/5 shadow-lg p-5 space-y-4">
            <div class="grid grid-cols-2 gap-2 bg-cream rounded-2xl p-1.5" id="gMode">
                <button type="button" data-mode="out" class="py-2.5 rounded-xl text-sm font-extrabold bg-deep text-white"><i class="fa-solid fa-arrow-up-from-bracket mr-1"></i>Barang Keluar</button>
                <button type="button" data-mode="in" class="py-2.5 rounded-xl text-sm font-extrabold text-slate-500"><i class="fa-solid fa-arrow-down-to-bracket mr-1"></i>Barang Masuk</button>
            </div>

            <div id="boxOut" class="space-y-3">
                <div class="rounded-2xl border-2 border-deep bg-lime/30 p-3 text-xs font-extrabold text-forest flex items-center gap-2">
                    <i class="fa-solid fa-people-group"></i>
                    <span>Tujuan Pengiriman: PAC (Pengiriman Stokis ke DPC ditiadakan)</span>
                </div>
                <div id="pacBox">
                    <label class="fm-label">PAC tujuan <span class="text-hred">*</span></label>
                    <select id="gPac" class="fm-input"></select>
                </div>
                <div>
                    <label class="fm-label">Muat dari pesanan borongan</label>
                    <select id="gOrder" class="fm-input"></select>
                    <p class="text-[11px] text-slate-500 mt-1">Pilih pesanan agar barang & tujuan PAC terisi otomatis sesuai pesanan.</p>
                </div>
            </div>

            <div id="boxIn" class="hidden space-y-3">
                <div>
                    <label class="fm-label">Tarik barang dari kiriman DPC</label>
                    <select id="gDpcShipment" class="fm-input"></select>
                    <p class="text-[11px] text-slate-500 mt-1">Kiriman yang sudah masuk ke stok gudang otomatis disembunyikan dan tersimpan di Riwayat Gudang.</p>
                </div>
                <div>
                    <label class="fm-label">Asal barang (opsional)</label>
                    <input id="gSource" class="fm-input" maxlength="150" placeholder="mis. Kiriman DPC / supplier">
                </div>
            </div>

            <div>
                <div class="flex items-center justify-between mb-2">
                    <h3 class="font-display font-extrabold">Pratinjau Barang</h3>
                    <button type="button" id="gClear" class="text-xs font-bold text-red-500 hover:underline">Kosongkan</button>
                </div>
                <div id="gCart" class="space-y-2.5 max-h-[320px] overflow-y-auto no-scrollbar"></div>
            </div>

            <textarea id="gNote" rows="2" maxlength="500" class="fm-input" placeholder="Catatan (opsional)"></textarea>

            <div class="bg-cream rounded-2xl p-4 space-y-1.5 text-sm">
                <div class="flex justify-between"><span class="text-slate-500">Jenis barang</span><b class="font-num" id="sKinds">0</b></div>
                <div class="flex justify-between text-lg"><span class="font-bold">Total qty</span><b class="font-num font-extrabold" id="sQty">0</b></div>
            </div>

            <p id="gError" class="hidden bg-red-50 text-red-600 text-sm font-semibold rounded-2xl p-3"></p>
            <button id="gSubmit" class="btn-press w-full bg-deep text-white py-4 rounded-2xl font-extrabold hover:bg-forest disabled:opacity-40">
                <i class="fa-solid fa-boxes-stacked mr-2"></i><span id="gSubmitText">Simpan & Ke Pesanan Stokis</span>
            </button>
        </div>
    </aside>
</div>
@endsection

@push('scripts')
<script>
(function () {
  const { esc, api, toast } = HN;
  const $ = id => document.getElementById(id);
  const products = @json($products), cats = @json($categories), orders = @json($orders), pacs = @json($pacs);
  const dpcShipmentsPull = @json($dpcShipmentsForPull ?? []);
  const STORE = @json(route('stokis.gudang.store'));
  const ORDERS_URL = @json(route('stokis.orders'));
  const byId = id => products.find(p => p.id === id);
  let mode = 'out', dest = 'pac', orderId = null, dpcShipmentId = null, activeCat = 0, cart = {};

  function renderCats() {
    $('gCats').innerHTML = [{ id: 0, name: 'Semua' }, ...cats].map(c => '<button data-c="' + c.id + '" class="whitespace-nowrap px-4 py-2 rounded-full text-xs font-extrabold border ' + (c.id === activeCat ? 'bg-forest text-white border-forest' : 'bg-white border-forest/10') + '">' + esc(c.name) + '</button>').join('');
  }
  function renderGrid() {
    const q = $('gSearch').value.trim().toLowerCase();
    const list = products.filter(p => (!activeCat || p.category_id === activeCat) && (!q || p.name.toLowerCase().includes(q) || (p.sku || '').toLowerCase().includes(q) || (p.barcode || '').toLowerCase().includes(q)));
    $('gGrid').innerHTML = list.length ? list.map(p => {
      const out = mode === 'out' && p.stock < 1;
      return '<div class="bg-white rounded-2xl border border-forest/5 shadow-sm p-3 flex flex-col ' + (out ? 'opacity-50' : '') + '">' +
        '<img src="' + esc(p.image) + '" class="w-full aspect-square object-cover rounded-xl bg-cream" alt="">' +
        '<p class="font-bold text-sm leading-tight mt-2 line-clamp-2 min-h-[2.5rem]">' + esc(p.name) + '</p>' +
        '<p class="text-[11px] font-semibold mt-1 ' + (p.stock < 1 ? 'text-red-500' : 'text-slate-500') + '">Stok gudang: <b class="font-num">' + p.stock + '</b> ' + esc(p.unit) + '</p>' +
        '<button data-add="' + p.id + '" ' + (out ? 'disabled' : '') + ' class="btn-press mt-2 w-full bg-forest text-white rounded-xl py-2 text-sm font-extrabold disabled:bg-slate-300" aria-label="Tambah ' + esc(p.name) + '"><i class="fa-solid fa-plus"></i></button></div>';
    }).join('') : '<p class="col-span-full text-center text-slate-400 py-10">Barang tidak ditemukan.</p>';
  }

  function add(id, n = 1) {
    const p = byId(id); if (!p) return;
    const next = (cart[id] || 0) + n;
    if (mode === 'out' && next > p.stock) { toast('Stok gudang ' + p.name + ' hanya ' + p.stock + ' ' + p.unit + '.', 'error'); return; }
    if (next < 1) { delete cart[id]; } else { cart[id] = next; }
    renderCart();
  }
  function setQty(id, v) {
    const p = byId(id); v = Math.max(0, parseInt(v) || 0);
    if (mode === 'out' && v > p.stock) { toast('Stok gudang ' + p.name + ' hanya ' + p.stock + ' ' + p.unit + '.', 'error'); v = p.stock; }
    if (v < 1) delete cart[id]; else cart[id] = v;
    renderCart();
  }
  function renderCart() {
    const ids = Object.keys(cart).map(Number);
    $('gCart').innerHTML = ids.length ? ids.map(id => { const p = byId(id); if (!p) return '';
      return '<div class="flex items-center gap-2.5 bg-cream rounded-2xl p-2.5"><img src="' + esc(p.image) + '" class="w-11 h-11 rounded-xl object-cover" alt="">' +
        '<div class="flex-1 min-w-0"><p class="text-xs font-bold leading-tight line-clamp-2">' + esc(p.name) + '</p><p class="text-[10px] text-slate-500">' + esc(p.unit) + (mode === 'out' ? ' · stok ' + p.stock : ' · +' + cart[id] + ' stok') + '</p></div>' +
        '<div class="flex items-center gap-1"><button data-dec="' + id + '" class="w-7 h-7 rounded-lg bg-white font-extrabold">−</button>' +
        '<input data-qty="' + id + '" value="' + cart[id] + '" inputmode="numeric" class="w-12 text-center font-num font-bold text-sm rounded-lg border border-forest/10 py-1">' +
        '<button data-inc="' + id + '" class="w-7 h-7 rounded-lg bg-white font-extrabold">+</button></div>' +
        '<button data-del="' + id + '" class="text-red-500 px-1" aria-label="Hapus"><i class="fa-solid fa-trash-can"></i></button></div>'; }).join('')
      : '<p class="text-center text-slate-400 text-sm py-6">Belum ada barang. Tekan <b>+</b> pada barang di sebelah kiri.</p>';
    $('sKinds').textContent = ids.length;
    $('sQty').textContent = ids.reduce((a, id) => a + (cart[id] || 0), 0);
  }

  function setMode(m) {
    mode = m; dest = m === 'out' ? 'pac' : null; cart = {}; orderId = null; dpcShipmentId = null;
    if ($('gOrder')) $('gOrder').value = '';
    if ($('gDpcShipment')) $('gDpcShipment').value = '';
    document.querySelectorAll('#gMode button').forEach(b => b.className = 'py-2.5 rounded-xl text-sm font-extrabold ' + (b.dataset.mode === m ? 'bg-deep text-white' : 'text-slate-500'));
    $('boxOut').classList.toggle('hidden', m !== 'out'); $('boxIn').classList.toggle('hidden', m !== 'in');
    $('gSubmitText').textContent = m === 'out' ? 'Simpan & Ke Pesanan Stokis' : 'Masukkan ke Stok & Ke Pesanan';
    unlockPac(); renderGrid(); renderCart();
  }
  function unlockPac() { $('gPac').disabled = false; }
  function fillPacs() {
    $('gPac').innerHTML = '<option value="">— pilih PAC —</option>' + pacs.map(p => '<option value="' + p.id + '">' + (p.same ? '★ ' : '') + esc(p.name) + ' · ' + esc(p.district || '') + ' (' + esc(p.dapil || '') + ')</option>').join('');
  }
  function fillOrders() {
    $('gOrder').innerHTML = '<option value="">— tanpa pesanan (pengiriman langsung ke PAC) —</option>' + orders.map(o => '<option value="' + o.id + '">' + esc(o.invoice) + ' · ' + esc(o.pac_name || '') + (o.done ? ' (sudah lengkap)' : '') + '</option>').join('');
  }
  function fillDpcShipments() {
    if (!$('gDpcShipment')) return;
    const available = dpcShipmentsPull.filter(s => !s.already_pulled);
    $('gDpcShipment').innerHTML = '<option value="">— pilih kiriman DPC untuk ditarik —</option>' + available.map(s =>
      '<option value="' + s.id + '">' + esc(s.number) + ' · ' + esc(s.created_at || '') + ' (' + s.total_qty + ' qty)</option>'
    ).join('');
  }
  function pullDpcShipment(id) {
    const s = dpcShipmentsPull.find(x => +x.id === +id && !x.already_pulled);
    if (!s) {
      dpcShipmentId = null;
      if ($('gDpcShipment')) $('gDpcShipment').value = '';
      return;
    }
    dpcShipmentId = s.id;
    cart = {};
    let loaded = 0;
    (s.items || []).forEach(it => {
      const pid = +it.id;
      const q = +it.qty;
      if (byId(pid) && q > 0) {
        cart[pid] = (cart[pid] || 0) + q;
        loaded++;
      }
    });
    if ($('gSource')) $('gSource').value = s.source_note || ('Kiriman DPC (' + s.number + ')');
    if (s.note && $('gNote')) $('gNote').value = s.note;
    renderCart();
    if (loaded > 0) {
      toast('Barang dari ' + s.number + ' ditarik ke pratinjau (' + loaded + ' jenis barang).', 'success');
    } else {
      toast('Tidak ada barang aktif yang cocok pada kiriman ' + s.number + '.', 'info');
    }
  }
  function loadOrder(id) {
    const o = orders.find(x => x.id === +id);
    if (!o) { orderId = null; unlockPac(); return; }
    orderId = o.id; dest = 'pac'; cart = {}; $('gPac').value = o.pac_user_id; $('gPac').disabled = true;
    let short = [];
    o.items.forEach(it => { if (it.remaining < 1) return; const p = byId(it.id); const q = Math.min(it.remaining, p ? p.stock : 0);
      if (q > 0) cart[it.id] = q; if (!p || p.stock < it.remaining) short.push(it.name); });
    if (o.done) toast('Pesanan ini sudah lengkap disiapkan.', 'info');
    else if (short.length) toast('Stok gudang kurang untuk: ' + short.join(', ') + '. Tambahkan barang masuk dulu bila perlu.', 'error');
    renderCart();
  }

  async function submit() {
    const items = Object.keys(cart).map(id => ({ id: +id, qty: cart[id] }));
    const err = $('gError'); err.classList.add('hidden');
    const fail = m => { err.textContent = m; err.classList.remove('hidden'); };
    if (!items.length) return fail('Tambahkan minimal satu barang.');
    if (mode === 'out' && !$('gPac').value) {
      return fail('Pilih PAC tujuan pengiriman.');
    }
    const body = { mode, items, note: $('gNote').value || null };
    if (mode === 'out') {
      body.destination_type = 'pac';
      body.pac_user_id = +$('gPac').value;
      if (orderId) body.distribution_order_id = orderId;
    } else {
      body.source_note = $('gSource').value || null;
      if (dpcShipmentId) body.dpc_shipment_id = dpcShipmentId;
    }
    $('gSubmit').disabled = true;
    try {
      const d = await api(STORE, 'POST', body);
      toast(d.message);
      window.location.href = d.redirect_url || ORDERS_URL;
    }
    catch (e) { fail(e.message); $('gSubmit').disabled = false; }
  }

  $('gCats').addEventListener('click', e => { const b = e.target.closest('[data-c]'); if (!b) return; activeCat = +b.dataset.c; renderCats(); renderGrid(); });
  $('gSearch').addEventListener('input', renderGrid);
  $('gSearch').addEventListener('keydown', e => { if (e.key !== 'Enter') return; const v = e.target.value.trim().toLowerCase(); if (!v) return;
    const p = products.find(x => (x.barcode || '').toLowerCase() === v || (x.sku || '').toLowerCase() === v); if (p) { e.preventDefault(); add(p.id); e.target.value = ''; renderGrid(); } });
  $('gGrid').addEventListener('click', e => { const b = e.target.closest('[data-add]'); if (b) add(+b.dataset.add); });
  $('gCart').addEventListener('click', e => { const i = e.target.closest('[data-inc]'), d = e.target.closest('[data-dec]'), x = e.target.closest('[data-del]');
    if (i) add(+i.dataset.inc, 1); else if (d) add(+d.dataset.dec, -1); else if (x) { delete cart[+x.dataset.del]; renderCart(); } });
  $('gCart').addEventListener('change', e => { const q = e.target.closest('[data-qty]'); if (q) setQty(+q.dataset.qty, q.value); });
  $('gClear').addEventListener('click', () => { cart = {}; renderCart(); });
  $('gMode').addEventListener('click', e => { const b = e.target.closest('[data-mode]'); if (b) setMode(b.dataset.mode); });
  $('gOrder').addEventListener('change', e => { if (e.target.value) loadOrder(e.target.value); else { orderId = null; cart = {}; unlockPac(); renderCart(); } });
  if ($('gDpcShipment')) {
    $('gDpcShipment').addEventListener('change', e => {
      if (e.target.value) pullDpcShipment(e.target.value);
      else { dpcShipmentId = null; cart = {}; renderCart(); }
    });
  }
  $('gSubmit').addEventListener('click', submit);

  fillPacs(); fillOrders(); fillDpcShipments(); renderCats(); renderGrid(); renderCart();
  @if ($preOrder) $('gOrder').value = {{ $preOrder }}; loadOrder({{ $preOrder }}); @endif
})();
</script>
@endpush