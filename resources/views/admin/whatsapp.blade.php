@extends('layouts.panel')
@section('title', 'WhatsApp')
@section('heading', 'Pesan WhatsApp')
@section('subheading', 'Broadcast ke pelanggan & PAC lewat antrean. Hanya penerima yang sudah menyetujui promosi.')
@section('content')
<div class="mb-5 rounded-2xl px-5 py-3.5 text-sm font-semibold flex items-center gap-3 {{ $live ? 'bg-emerald-50 border border-emerald-200 text-emerald-700' : 'bg-amber-50 border border-amber-200 text-amber-800' }}">
    <i class="fa-brands fa-whatsapp text-xl"></i>
    <span>{{ $live ? 'WhatsApp Business Cloud API aktif — pesan dikirim sungguhan melalui antrean.' : 'Mode demo (WHATSAPP_DRIVER=log): pesan masuk antrean & dicatat, tidak benar-benar dikirim. Isi kredensial di .env untuk mengaktifkan pengiriman asli.' }}</span>
</div>
<div class="grid lg:grid-cols-5 gap-6">
    <form id="waForm" method="POST" action="{{ route('admin.whatsapp.send') }}" enctype="multipart/form-data" class="lg:col-span-3 bg-white rounded-[2rem] p-6 md:p-8 border border-forest/5 shadow-sm space-y-5">
        @csrf
        <h3 class="font-display font-extrabold text-lg">1. Pilih Penerima</h3>
        <div class="grid sm:grid-cols-2 gap-4">
            <div><label class="fm-label">Target</label><select name="target" id="fTarget" class="fm-input" data-auto-count><option value="all">Semua (pelanggan + PAC)</option><option value="customers">Pelanggan umum</option><option value="pacs">PAC</option></select></div>
            <div><label class="fm-label">Min. jumlah pembelian</label><input type="number" min="0" name="min_orders" id="fMin" class="fm-input" placeholder="0 = semua" data-auto-count></div>
            <div><label class="fm-label">Dapil (PAC)</label><select name="dapil_id" id="fDapil" class="fm-input"><option value="">Semua dapil</option>@foreach ($dapils as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select></div>
            <div><label class="fm-label">Kecamatan (PAC)</label><select name="district_id" id="fDistrict" class="fm-input"><option value="">Semua kecamatan</option>@foreach ($districts as $d)<option value="{{ $d->id }}" data-dapil-id="{{ $d->dapil_id ?? '' }}">{{ $d->name }}</option>@endforeach</select></div>
            <div><label class="fm-label">Pembelian sejak</label><input type="date" name="from" id="fFrom" class="fm-input" data-auto-count></div>
            <div><label class="fm-label">Pembelian sampai</label><input type="date" name="to" id="fTo" class="fm-input" data-auto-count></div>
        </div>
        <details class="bg-cream rounded-2xl p-4"><summary class="text-sm font-bold cursor-pointer">Pilih penerima tertentu (opsional)</summary>
            <div class="grid sm:grid-cols-2 gap-4 mt-3">
                <div><label class="fm-label">Pelanggan</label><select name="customer_ids[]" id="fCust" multiple size="5" class="fm-input" data-auto-count>@foreach ($customers as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
                <div><label class="fm-label">PAC</label><select name="pac_ids[]" id="fPac" multiple size="5" class="fm-input" data-auto-count>@foreach ($pacs as $u)<option value="{{ $u->id }}">{{ $u->pacProfile?->pac_name }}</option>@endforeach</select></div></div>
            <p class="text-[11px] text-slate-500 mt-2">Kosongkan untuk memakai filter di atas. Tahan Ctrl/Cmd untuk memilih beberapa.</p></details>
        <div class="flex items-center gap-3 bg-lime/30 rounded-2xl p-4"><i class="fa-solid fa-users text-deep text-xl"></i><div class="flex-1"><p class="text-sm font-bold">Perkiraan penerima: <span id="recCount" class="font-num text-lg">…</span></p><p id="recSample" class="text-xs text-slate-500"></p></div>
            <button type="button" id="recBtn" class="btn-press text-xs font-bold bg-forest text-white px-4 py-2 rounded-xl">Hitung</button></div>

        <h3 class="font-display font-extrabold text-lg pt-2">2. Tulis Pesan</h3>
        <textarea name="body" id="fBody" rows="5" maxlength="1000" class="fm-input" placeholder="Halo! Promo beras premium hemat minggu ini…">{{ old('body') }}</textarea>
        <div><label class="fm-label">Gambar (opsional, JPG/PNG maks. 3 MB)</label><input type="file" name="image" id="fImg" accept="image/png,image/jpeg" class="block w-full text-xs file:mr-3 file:rounded-xl file:border-0 file:bg-lime file:px-4 file:py-2.5 file:font-bold file:text-forest"></div>
        <p class="text-[11px] text-slate-500"><i class="fa-solid fa-shield-halved text-deep mr-1"></i>Hanya pelanggan yang opt-in ({{ $consented }} dari {{ $total }}). Setiap pesan otomatis memuat petunjuk berhenti (STOP). Pengiriman dibatasi jeda & kuota harian.</p>
        <button class="btn-press w-full bg-hred text-white py-4 rounded-2xl font-extrabold"><i class="fa-solid fa-paper-plane mr-2"></i>Kirim ke Antrean</button>
    </form>

    <div class="lg:col-span-2 space-y-6">
        <div class="bg-[#e7f5dc] rounded-[2rem] p-6 border border-forest/5"><p class="text-xs font-extrabold uppercase tracking-wider text-slate-500 mb-3">Pratinjau Pesan</p>
            <div class="bg-white rounded-2xl rounded-tl-sm p-3 shadow-sm max-w-xs"><img id="pvImg" class="hidden rounded-xl mb-2 w-full" alt=""><p id="pvBody" class="text-sm whitespace-pre-line text-slate-700">Pesan Anda akan tampil di sini.</p><p class="text-[10px] text-slate-400 mt-2">Balas STOP untuk berhenti menerima promo.</p></div></div>
        <div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm"><h3 class="font-display font-extrabold text-lg mb-3">Riwayat Pesan</h3>
            @forelse ($messages as $m)
                <a href="{{ route('admin.whatsapp.show', $m) }}" class="block py-3 border-b border-forest/5 last:border-0 hover:bg-cream/60 rounded-xl px-2"><div class="flex justify-between gap-2"><p class="text-sm font-bold truncate">{{ \Illuminate\Support\Str::limit($m->body ?: '[Gambar]', 40) }}</p>
                    <span class="text-[10px] font-extrabold px-2 py-0.5 rounded-full {{ $m->status === 'done' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">{{ $m->status === 'done' ? 'Selesai' : 'Antrean' }}</span></div>
                    <p class="text-[11px] text-slate-400">{{ $m->created_at->format('d/m/Y H:i') }} · {{ $m->total }} penerima · terkirim {{ $m->sent_count }} · gagal {{ $m->failed_count }} · lewat {{ $m->skipped_count }}</p></a>
            @empty<p class="text-sm text-slate-400">Belum ada pesan.</p>@endforelse
            <div class="mt-3">{{ $messages->links() }}</div></div>
    </div>
</div>
@endsection
@push('scripts')
<script>
(function () {
  const f = document.getElementById('waForm');
  const dapilSel = document.getElementById('fDapil');
  const distSel = document.getElementById('fDistrict');
  const body = document.getElementById('fBody'), pv = document.getElementById('pvBody'), img = document.getElementById('fImg'), pvImg = document.getElementById('pvImg');
  body.addEventListener('input', () => pv.textContent = body.value || 'Pesan Anda akan tampil di sini.');
  img.addEventListener('change', () => { if (img.files[0]) { pvImg.src = URL.createObjectURL(img.files[0]); pvImg.classList.remove('hidden'); } else pvImg.classList.add('hidden'); });

  const allDist = distSel
    ? Array.from(distSel.options).slice(1).map(o => ({
        value: o.value,
        text: o.text,
        dapilId: o.dataset.dapilId || '',
      }))
    : [];

  const rebuildDistricts = (dapilId, preferredValue) => {
    if (!distSel) return;
    const first = distSel.options[0];
    distSel.innerHTML = '';
    if (first) distSel.appendChild(first);
    const list = dapilId
      ? allDist.filter(x => !x.dapilId || x.dapilId === String(dapilId))
      : allDist;
    list.forEach(x => {
      const op = document.createElement('option');
      op.value = x.value;
      op.text = x.text;
      op.dataset.dapilId = x.dapilId;
      if (preferredValue && String(preferredValue) === String(x.value)) {
        op.selected = true;
      }
      distSel.appendChild(op);
    });
    if (!list.some(x => x.value === distSel.value)) {
      distSel.value = '';
    }
  };

  async function count() {
    const fd = new FormData(f); fd.delete('body'); fd.delete('image');
    try {
      const r = await fetch(@json(route('admin.whatsapp.preview')), { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' }, body: fd });
      const d = await r.json();
      if (!r.ok) throw new Error(d.message || 'Gagal menghitung');
      document.getElementById('recCount').textContent = d.count; document.getElementById('recSample').textContent = d.sample.length ? 'Contoh: ' + d.sample.join(', ') : '';
    } catch (e) { HN.toast(e.message, 'error'); }
  }

  if (dapilSel && distSel) {
    dapilSel.addEventListener('change', () => {
      rebuildDistricts(dapilSel.value, distSel.value);
      count();
    });
    distSel.addEventListener('change', () => {
      const op = distSel.options[distSel.selectedIndex];
      const linkedDapil = op ? (op.dataset.dapilId || '') : '';
      if (linkedDapil && dapilSel.value !== linkedDapil) {
        dapilSel.value = linkedDapil;
        rebuildDistricts(dapilSel.value, distSel.value);
      }
      count();
    });
  }

  f.querySelectorAll('[data-auto-count]').forEach(el => {
    el.addEventListener('change', count);
    if (el.tagName === 'INPUT') {
      el.addEventListener('input', count);
    }
  });

  document.getElementById('recBtn').addEventListener('click', count); count();
})();
</script>
@endpush