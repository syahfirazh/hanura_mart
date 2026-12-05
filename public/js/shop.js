/* Gerai Pangan HANURA - keranjang belanja pelanggan (drawer, AJAX, real-time) */
(function () {
  const { rp, esc, api, toast } = window.HN;
  const URLS = window.HN_CART || {};
  let state = { items: [], count: 0, subtotal: 0, discount: 0, extra_fee: 0, total: 0 };

  const $ = id => document.getElementById(id);
  const drawer = () => $('cartDrawer'), overlay = () => $('cartOverlay');

  function isCartOpen() {
    const d = drawer();
    return Boolean(d && d.classList.contains('open'));
  }

  function openCart() {
    const d = drawer(), o = overlay();
    if (!d || !o) return;
    d.classList.add('open');
    o.classList.add('open');
    document.body.style.overflow = 'hidden';
  }

  function closeCart() {
    const d = drawer(), o = overlay();
    if (!d || !o) return;
    d.classList.remove('open');
    o.classList.remove('open');
    document.body.style.overflow = '';
  }

  function toggleCart() {
    if (isCartOpen()) {
      closeCart();
    } else {
      openCart();
    }
  }

  function setBadge(count) {
    document.querySelectorAll('.cart-count').forEach(b => {
      const changed = b.textContent !== String(count);
      b.textContent = count;
      b.classList.toggle('hidden', count < 1);
      if (changed) { b.classList.remove('bump'); void b.offsetWidth; b.classList.add('bump'); }
    });
  }

  function render() {
    setBadge(state.count);
    const list = $('cartItems'); if (!list) return;

    if (!state.items.length) {
      list.innerHTML = '<div class="text-center py-16 px-6"><div class="w-20 h-20 mx-auto rounded-full bg-lime/50 flex items-center justify-center text-3xl text-deep mb-4"><i class="fa-solid fa-basket-shopping"></i></div><p class="font-display font-extrabold text-lg">Keranjang masih kosong</p><p class="text-sm text-slate-500 mt-1">Yuk pilih pupuk terbaik untuk tanaman Anda.</p><a href="' + URLS.shop + '" class="inline-block mt-5 bg-forest text-white px-6 py-3 rounded-2xl text-sm font-bold btn-press">Lihat Produk</a></div>';
    } else {
      list.innerHTML = state.items.map(i => (
        '<div class="flex gap-3 p-3 rounded-2xl bg-white border border-forest/5 shadow-sm" data-row="' + i.id + '">' +
        '<img src="' + esc(i.image) + '" alt="" class="w-20 h-20 rounded-xl object-cover bg-cream flex-shrink-0">' +
        '<div class="flex-1 min-w-0">' +
          '<div class="flex justify-between gap-2"><a href="' + URLS.product + '/' + esc(i.slug) + '" class="font-bold text-sm leading-snug line-clamp-2 hover:text-deep">' + esc(i.name) + '</a>' +
          '<button type="button" data-remove="' + i.id + '" class="text-slate-400 hover:text-red-500 transition btn-press" aria-label="Hapus"><i class="fa-solid fa-trash-can text-sm"></i></button></div>' +
          '<p class="text-xs text-slate-500 font-num mt-0.5">' + rp(i.unit_price) + (i.unit_price < i.price ? ' <s class="text-slate-400">' + rp(i.price) + '</s>' : '') + ' / ' + esc(i.unit) + '</p>' +
          '<div class="flex items-center justify-between mt-2">' +
            '<div class="flex items-center bg-cream rounded-xl">' +
              '<button type="button" data-dec="' + i.id + '" class="w-8 h-8 font-bold hover:text-deep btn-press" aria-label="Kurangi">−</button>' +
              '<input type="number" min="1" max="1000000" inputmode="numeric" pattern="[0-9]*" data-qty="' + i.id + '" data-prev="' + i.qty + '" value="' + i.qty + '" class="w-14 text-center text-sm font-bold font-num bg-white border border-forest/10 rounded-lg py-1 focus:outline-none focus:border-forest" aria-label="Jumlah ' + esc(i.name) + '">' +
              '<button type="button" data-inc="' + i.id + '" class="w-8 h-8 font-bold hover:text-deep btn-press" aria-label="Tambah">+</button></div>' +
            '<span class="font-extrabold text-sm font-num">' + rp(i.subtotal) + '</span></div>' +
        '</div></div>'
      )).join('');
    }

    $('cartCountText') && ($('cartCountText').textContent = state.count + ' item');
    $('cartSubtotal') && ($('cartSubtotal').textContent = rp(state.subtotal));
    $('cartDiscount') && ($('cartDiscount').textContent = '− ' + rp(state.discount));
    $('cartDiscountRow') && $('cartDiscountRow').classList.toggle('hidden', state.discount < 1);
    $('cartFeeRow') && $('cartFeeRow').classList.toggle('hidden', state.extra_fee < 1);
    $('cartFee') && ($('cartFee').textContent = rp(state.extra_fee));
    $('cartTotal') && ($('cartTotal').textContent = rp(state.total));
    const btn = $('cartCheckout');
    if (btn) { btn.classList.toggle('pointer-events-none', state.count < 1); btn.classList.toggle('opacity-40', state.count < 1); }
    $('cartFooter') && $('cartFooter').classList.toggle('hidden', state.count < 1);
  }

  async function run(fn, successMsg) {
    try { state = await fn(); render(); if (successMsg) toast(successMsg); }
    catch (e) { toast(e.message, 'error'); if (e.data && e.data.items) { state = e.data; render(); } }
  }

  function commitQtyInput(input) {
    const id = parseInt(input.dataset.qty, 10);
    const prev = parseInt(input.dataset.prev || '1', 10);
    const item = state.items.find(i => i.id === id);
    if (!item) return;

    const raw = String(input.value || '').trim();
    if (!raw) {
      input.value = prev;
      return;
    }

    const next = parseInt(raw, 10);
    if (isNaN(next) || next < 1) {
      input.value = prev;
      return;
    }

    if (next === item.qty) {
      input.value = item.qty;
      return;
    }

    return run(() => api(URLS.items + '/' + id, 'PATCH', { qty: next }));
  }

  async function load() {
    const list = $('cartItems');
    if (list) list.innerHTML = '<div class="space-y-3 p-1"><div class="skeleton h-24"></div><div class="skeleton h-24"></div></div>';
    try { state = await api(URLS.cart); } catch (e) { /* abaikan */ }
    render();
  }

  document.addEventListener('click', e => {
    const openBtn = e.target.closest('[data-open-cart]');
    if (openBtn) {
      e.preventDefault();
      e.stopPropagation();
      toggleCart();
      return;
    }

    const closeBtn = e.target.closest('[data-close-cart]');
    if (closeBtn) {
      e.preventDefault();
      e.stopPropagation();
      closeCart();
      return;
    }

    const add = e.target.closest('[data-add-to-cart]');
    if (add) {
      e.preventDefault();
      const qtyEl = add.dataset.qtyInput ? document.querySelector(add.dataset.qtyInput) : null;
      const qty = qtyEl ? Math.max(1, parseInt(qtyEl.value || '1', 10) || 1) : 1;
      add.disabled = true;
      api(URLS.add, 'POST', { product_id: parseInt(add.dataset.id, 10), qty })
        .then(d => { state = d; render(); toast(d.message || 'Ditambahkan ke keranjang.'); if (add.dataset.open === '1') openCart(); })
        .catch(err => toast(err.message, 'error'))
        .finally(() => { add.disabled = false; });
      return;
    }

    const inc = e.target.closest('[data-inc]'), dec = e.target.closest('[data-dec]'), rem = e.target.closest('[data-remove]');
    if (inc || dec || rem) {
      const id = parseInt((inc || dec || rem).dataset.inc || (inc || dec || rem).dataset.dec || (inc || dec || rem).dataset.remove, 10);
      const item = state.items.find(i => i.id === id); if (!item) return;
      if (rem) return run(() => api(URLS.items + '/' + id, 'DELETE'), 'Produk dihapus dari keranjang.');
      return run(() => api(URLS.items + '/' + id, 'PATCH', { qty: item.qty + (inc ? 1 : -1) }));
    }
    if (e.target.closest('[data-clear-cart]')) run(() => api(URLS.cart, 'DELETE'), 'Keranjang dikosongkan.');
  });

  document.addEventListener('change', e => {
    const qtyInput = e.target.closest('[data-qty]');
    if (qtyInput) commitQtyInput(qtyInput);
  });

  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') closeCart();
    const qtyInput = e.target.closest && e.target.closest('[data-qty]');
    if (qtyInput && e.key === 'Enter') {
      e.preventDefault();
      commitQtyInput(qtyInput);
    }
  });

  document.addEventListener('DOMContentLoaded', load);
  window.HNCart = { open: openCart, close: closeCart, toggle: toggleCart, reload: load };
})();