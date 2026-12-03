/* Gerai Pangan HANURA - helper bersama (toko, admin, owner) */
(function () {
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const rp = n => 'Rp ' + Number(n || 0).toLocaleString('id-ID');
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  async function api(url, method = 'GET', body) {
    const res = await fetch(url, {
      method, credentials: 'same-origin',
      headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
      body: body ? JSON.stringify(body) : undefined,
    });
    let data = {};
    try { data = await res.json(); } catch (e) { /* bukan JSON */ }
    if (!res.ok) {
      let msg = data.message || 'Terjadi kesalahan. Coba lagi.';
      if (data.errors) msg = Object.values(data.errors).flat()[0] || msg;
      if (res.status === 419) msg = 'Sesi habis. Muat ulang halaman.';
      const err = new Error(msg); err.data = data; err.status = res.status; throw err;
    }
    return data;
  }

  function toast(message, type = 'success') {
    let box = document.getElementById('toasts');
    if (!box) { box = document.createElement('div'); box.id = 'toasts'; document.body.appendChild(box); }
    const icon = { success: 'fa-circle-check text-emerald-600', error: 'fa-circle-exclamation text-red-600', info: 'fa-circle-info text-orange-400' }[type] || 'fa-circle-info';
    const el = document.createElement('div');
    el.className = 'toast ' + type;
    el.innerHTML = '<i class="fa-solid ' + icon + ' mt-0.5"></i><span>' + esc(message) + '</span>';
    box.appendChild(el);
    setTimeout(() => { el.classList.add('out'); setTimeout(() => el.remove(), 300); }, 4200);
  }

  // Reveal on scroll
  function initReveal() {
    const els = document.querySelectorAll('.reveal');
    if (!('IntersectionObserver' in window)) { els.forEach(e => e.classList.add('in')); return; }
    const io = new IntersectionObserver(entries => {
      entries.forEach(en => { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
    }, { threshold: 0.12 });
    els.forEach(e => io.observe(e));
  }

  // Angka statistik beranimasi
  function animateCount(el) {
    const target = parseFloat(el.dataset.count || '0');
    const money = el.dataset.money === '1';
    const dur = 1200, t0 = performance.now();
    const fmt = v => money ? rp(v) : Math.round(v).toLocaleString('id-ID');
    (function step(t) {
      const p = Math.min(1, (t - t0) / dur), e = 1 - Math.pow(1 - p, 3);
      el.textContent = fmt(target * e);
      if (p < 1) requestAnimationFrame(step);
    })(t0);
  }
  function initCounters() {
    const els = document.querySelectorAll('[data-count]');
    if (!('IntersectionObserver' in window)) { els.forEach(animateCount); return; }
    const io = new IntersectionObserver(entries => {
      entries.forEach(en => { if (en.isIntersecting) { animateCount(en.target); io.unobserve(en.target); } });
    }, { threshold: 0.4 });
    els.forEach(e => io.observe(e));
  }

  // Menu mobile (hamburger)
  function initMenu() {
    const btn = document.getElementById('menuBtn'), menu = document.getElementById('mobileMenu');
    if (!btn || !menu) return;
    btn.addEventListener('click', e => {
      e.stopPropagation(); menu.classList.toggle('hidden');
      const i = btn.querySelector('i'); if (i) i.className = menu.classList.contains('hidden') ? 'fa-solid fa-bars-staggered' : 'fa-solid fa-xmark';
    });
    document.addEventListener('click', e => { if (!menu.contains(e.target) && !btn.contains(e.target)) menu.classList.add('hidden'); });
  }

  // Konfirmasi (SweetAlert2 bila ada) untuk form dengan data-confirm
  function initConfirm() {
    document.addEventListener('submit', e => {
      const f = e.target; const msg = f.dataset && f.dataset.confirm;
      if (!msg || f.dataset.confirmed) return;
      e.preventDefault();
      if (window.Swal) {
        Swal.fire({ title: 'Konfirmasi', text: msg, icon: 'warning', showCancelButton: true, confirmButtonColor: '#1B6B3A', cancelButtonColor: '#94a3b8', confirmButtonText: 'Ya, lanjutkan', cancelButtonText: 'Batal' })
          .then(r => { if (r.isConfirmed) { f.dataset.confirmed = '1'; f.submit(); } });
      } else if (confirm(msg)) { f.dataset.confirmed = '1'; f.submit(); }
    });
  }

  document.documentElement.classList.add('js');
  document.addEventListener('DOMContentLoaded', () => { initReveal(); initCounters(); initMenu(); initConfirm(); });
  window.HN = { csrf, rp, esc, api, toast };
})();