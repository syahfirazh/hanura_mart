@extends('layouts.panel')
@section('title', 'Pesan WhatsApp')
@section('heading', 'Pesan WhatsApp')
@section('subheading', 'Kelola kontak manual, pilih penerima, tulis pesan, lalu kirim.')
@section('content')
<div class="mb-5 rounded-2xl px-5 py-3.5 text-sm font-semibold flex items-center gap-3 {{ $live ? 'bg-emerald-50 border border-emerald-200 text-emerald-800' : 'bg-amber-50 border border-amber-200 text-amber-900' }}">
    <i class="fa-brands fa-whatsapp text-xl shrink-0"></i>
    <span>{{ $live ? 'WhatsApp Business Cloud API aktif — pesan dikirim langsung.' : 'Mode demo (WHATSAPP_DRIVER=log): pesan langsung diproses & tercatat di riwayat.' }}</span>
</div>

<div class="grid xl:grid-cols-12 gap-6 items-start">
    {{-- Kolom Kiri (7/12): Kontak Manual & Form Broadcast --}}
    <div class="xl:col-span-7 space-y-6 min-w-0">
        {{-- Tambah Kontak Manual + Tabel Kontak Manual --}}
        <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="font-display font-extrabold text-base text-slate-900">Kontak WhatsApp Manual</h3>
                    <p class="text-xs text-slate-500">Tambah nama & nomor WA baru tanpa transaksi pembelian dulu.</p>
                </div>
                <span class="text-xs font-bold px-3 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200">
                    Warga: {{ $wargaCount }} · Kontak Manual: {{ $manualCount }}
                </span>
            </div>

            <form method="POST" action="{{ route($routePrefix . '.contact.store') }}" class="grid sm:grid-cols-3 gap-3">
                @csrf
                <div>
                    <label class="fm-label">Nama Lengkap</label>
                    <input type="text" name="contact_name" value="{{ old('contact_name') }}" class="fm-input bg-white" placeholder="Contoh: Ibu Rahma" required>
                </div>
                <div>
                    <label class="fm-label">Nomor WhatsApp</label>
                    <input type="text" name="contact_phone" value="{{ old('contact_phone') }}" class="fm-input bg-white" placeholder="081234567890" required>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="btn-press w-full bg-forest text-white py-3 px-4 rounded-xl text-xs font-extrabold hover:opacity-95 whitespace-nowrap">
                        <i class="fa-solid fa-user-plus mr-1.5"></i>Simpan Kontak
                    </button>
                </div>
            </form>

            {{-- Tabel Kontak Manual --}}
            <div class="overflow-x-auto border border-slate-200/80 rounded-2xl">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 text-slate-600 border-b border-slate-200/80">
                            <th class="py-2.5 px-3.5 font-extrabold w-12">#</th>
                            <th class="py-2.5 px-3.5 font-extrabold">Nama Kontak</th>
                            <th class="py-2.5 px-3.5 font-extrabold">Nomor WhatsApp</th>
                            <th class="py-2.5 px-3.5 font-extrabold text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($manualContacts as $idx => $mc)
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-2.5 px-3.5 text-slate-400 font-semibold">{{ $idx + 1 }}</td>
                                <td class="py-2.5 px-3.5 font-bold text-slate-800 break-words">{{ $mc->name }}</td>
                                <td class="py-2.5 px-3.5 font-mono text-slate-700 whitespace-nowrap">{{ $mc->phone }}</td>
                                <td class="py-2.5 px-3.5 text-right whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-700">
                                        Aktif WA
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-4 px-3.5 text-center text-slate-400">
                                    Belum ada kontak manual yang ditambahkan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Form Kirim Pesan --}}
        <form id="waForm" method="POST" action="{{ route($routePrefix . '.send') }}" enctype="multipart/form-data" class="bg-white rounded-3xl p-6 md:p-7 border border-slate-200/80 shadow-sm space-y-5">
            @csrf

            <div>
                <h3 class="font-display font-extrabold text-lg text-slate-900">1. Target Penerima</h3>
                <p class="text-xs text-slate-500 mt-0.5">Pilih kelompok penerima. Dapil dan kecamatan otomatis saling menyesuaikan.</p>
            </div>

            <div class="grid sm:grid-cols-3 gap-4">
                <div class="min-w-0">
                    <label class="fm-label">Kelompok Penerima</label>
                    <select name="target" id="fTarget" class="fm-input bg-white" data-auto-count>
                        <option value="all">Semua (Warga + Pelanggan + PAC)</option>
                        <option value="warga">Data Warga</option>
                        <option value="customers">Pelanggan & Kontak Manual</option>
                        <option value="pacs">PAC</option>
                    </select>
                </div>
                <div class="min-w-0">
                    <label class="fm-label">Dapil</label>
                    <select name="dapil_id" id="fDapil" class="fm-input bg-white">
                        <option value="">Semua Dapil</option>
                        @foreach ($dapils as $d)
                            <option value="{{ $d->id }}">{{ $d->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="min-w-0">
                    <label class="fm-label">Kecamatan</label>
                    <select name="district_id" id="fDistrict" class="fm-input bg-white">
                        <option value="">Semua Kecamatan</option>
                        @foreach ($districts as $d)
                            <option value="{{ $d->id }}" data-dapil-id="{{ $d->dapil_id ?? '' }}">{{ $d->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Filter Tambahan & Centang Warga / Kontak / PAC --}}
            <div class="border border-slate-200 rounded-2xl bg-slate-50/70 p-4">
                <button type="button" id="toggleExtraFilter" class="w-full flex items-center justify-between gap-2 text-left text-xs font-extrabold uppercase tracking-wider text-slate-700">
                    <span><i class="fa-solid fa-sliders mr-1.5 text-forest"></i>Filter Tambahan & Pilih Penerima Tertentu (Opsional)</span>
                    <i id="toggleExtraIcon" class="fa-solid fa-chevron-up text-slate-400 shrink-0"></i>
                </button>

                <div id="extraFilterPanel" class="mt-4 pt-4 border-t border-slate-200/80 space-y-4">
                    <div class="grid sm:grid-cols-3 gap-3">
                        <div>
                            <label class="fm-label">Min. Pembelian</label>
                            <input type="number" min="0" name="min_orders" id="fMin" class="fm-input bg-white" placeholder="0 = semua" data-auto-count>
                        </div>
                        <div>
                            <label class="fm-label">Dari Tanggal</label>
                            <input type="date" name="from" id="fFrom" class="fm-input bg-white" data-auto-count>
                        </div>
                        <div>
                            <label class="fm-label">Sampai Tanggal</label>
                            <input type="date" name="to" id="fTo" class="fm-input bg-white" data-auto-count>
                        </div>
                    </div>

                    <div class="space-y-3">
                        {{-- Daftar Data Warga --}}
                        <div class="bg-white rounded-xl border border-slate-200 p-3.5">
                            <div class="flex items-center justify-between gap-2 mb-2.5">
                                <p class="text-xs font-bold text-slate-800">Data Warga ({{ $wargas->count() }})</p>
                                <button type="button" id="toggleAllWarga" class="text-[11px] font-bold text-forest hover:underline shrink-0">Pilih Semua</button>
                            </div>
                            <div class="max-h-44 overflow-y-auto divide-y divide-slate-100 pr-1">
                                @forelse ($wargas as $w)
                                    <label class="flex items-center justify-between gap-3 text-xs text-slate-700 py-1.5 px-2 rounded hover:bg-slate-50 cursor-pointer">
                                        <span class="flex items-center gap-2 min-w-0">
                                            <input type="checkbox" name="warga_ids[]" value="{{ $w->id }}" class="warga-cb rounded border-slate-300 text-forest focus:ring-forest shrink-0" data-auto-count>
                                            <span class="font-medium text-slate-800 break-words">{{ $w->name }}</span>
                                        </span>
                                        <span class="font-mono text-[11px] text-slate-500 whitespace-nowrap shrink-0">{{ $w->phone }}</span>
                                    </label>
                                @empty
                                    <p class="text-xs text-slate-400 py-2">Belum ada data warga ber-nomor WA.</p>
                                @endforelse
                            </div>
                        </div>

                        <div class="grid sm:grid-cols-2 gap-3">
                            {{-- Pelanggan & Kontak Manual --}}
                            <div class="bg-white rounded-xl border border-slate-200 p-3.5 min-w-0">
                                <p class="text-xs font-bold text-slate-800 mb-2.5">Pelanggan & Kontak Manual ({{ $customers->count() }})</p>
                                <div class="max-h-40 overflow-y-auto divide-y divide-slate-100 pr-1">
                                    @forelse ($customers as $c)
                                        <label class="flex items-center justify-between gap-2 text-xs text-slate-700 py-1.5 px-2 rounded hover:bg-slate-50 cursor-pointer">
                                            <span class="flex items-center gap-2 min-w-0">
                                                <input type="checkbox" name="customer_ids[]" value="{{ $c->id }}" class="rounded border-slate-300 text-forest focus:ring-forest shrink-0" data-auto-count>
                                                <span class="font-medium text-slate-800 break-words">{{ $c->name }}</span>
                                            </span>
                                            <span class="font-mono text-[11px] text-slate-500 whitespace-nowrap shrink-0">{{ $c->phone }}</span>
                                        </label>
                                    @empty
                                        <p class="text-xs text-slate-400 py-2">Belum ada kontak tersimpan.</p>
                                    @endforelse
                                </div>
                            </div>

                            {{-- PAC --}}
                            <div class="bg-white rounded-xl border border-slate-200 p-3.5 min-w-0">
                                <p class="text-xs font-bold text-slate-800 mb-2.5">PAC ({{ $pacs->count() }})</p>
                                <div class="max-h-40 overflow-y-auto divide-y divide-slate-100 pr-1">
                                    @forelse ($pacs as $u)
                                        <label class="flex items-center gap-2 text-xs text-slate-700 py-1.5 px-2 rounded hover:bg-slate-50 cursor-pointer">
                                            <input type="checkbox" name="pac_ids[]" value="{{ $u->id }}" class="rounded border-slate-300 text-forest focus:ring-forest shrink-0" data-auto-count>
                                            <span class="font-medium text-slate-800 break-words">{{ $u->pacProfile?->pac_name ?? $u->name }}</span>
                                        </label>
                                    @empty
                                        <p class="text-xs text-slate-400 py-2">Belum ada data PAC.</p>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Ringkasan Jumlah Penerima --}}
            <div class="flex items-center gap-3.5 bg-emerald-50/80 border border-emerald-200/80 rounded-2xl p-4">
                <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-users"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-bold text-slate-900">Total Penerima Terdeteksi: <span id="recCount" class="font-num text-lg text-emerald-700">…</span></p>
                    <p id="recSample" class="text-xs text-slate-600 break-words mt-0.5"></p>
                </div>
            </div>

            <div class="pt-1">
                <h3 class="font-display font-extrabold text-lg text-slate-900 mb-3">2. Isi Pesan</h3>
                <textarea name="body" id="fBody" rows="4" maxlength="1000" class="fm-input bg-white" placeholder="Tulis pesan informasi atau promo di sini...">{{ old('body') }}</textarea>
            </div>

            <div>
                <label class="fm-label">Lampiran Gambar (Opsional, JPG/PNG maks. 3 MB)</label>
                <input type="file" name="image" id="fImg" accept="image/png,image/jpeg" class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-xl file:border-0 file:bg-emerald-50 file:px-4 file:py-2.5 file:font-bold file:text-emerald-800 hover:file:bg-emerald-100">
            </div>

            <button type="submit" class="btn-press w-full bg-hred text-white py-3.5 rounded-2xl font-extrabold text-sm shadow-sm hover:opacity-95">
                <i class="fa-solid fa-paper-plane mr-2"></i>Kirim Pesan WhatsApp
            </button>
        </form>
    </div>

    {{-- Kolom Kanan (5/12): Pratinjau & Riwayat --}}
    <div class="xl:col-span-5 space-y-6 min-w-0">
        <div class="bg-[#eef7e6] rounded-3xl p-6 border border-emerald-200/70">
            <p class="text-xs font-extrabold uppercase tracking-wider text-emerald-900/70 mb-3">Pratinjau Pesan</p>
            <div class="bg-white rounded-2xl rounded-tl-sm p-4 shadow-sm border border-slate-100">
                <img id="pvImg" class="hidden rounded-xl mb-2.5 w-full object-cover" alt="">
                <p id="pvBody" class="text-sm whitespace-pre-line text-slate-800 leading-relaxed break-words">Isi pesan akan tampil di sini.</p>
                <p class="text-[11px] text-slate-400 mt-3 pt-2 border-t border-slate-100">Balas STOP untuk berhenti menerima promo.</p>
            </div>
        </div>

        <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm">
            <h3 class="font-display font-extrabold text-base text-slate-900 mb-3">Riwayat Pengiriman</h3>
            @forelse ($messages as $m)
                <a href="{{ route($routePrefix . '.show', $m) }}" class="block py-3 border-b border-slate-100 last:border-0 hover:bg-slate-50 rounded-xl px-2.5 transition">
                    <div class="flex justify-between items-start gap-2">
                        <p class="text-sm font-bold text-slate-800 break-words">{{ \Illuminate\Support\Str::limit($m->body ?: '[Lampiran Gambar]', 45) }}</p>
                        <span class="text-[10px] font-extrabold px-2.5 py-0.5 rounded-full shrink-0 {{ $m->status === 'done' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                            {{ $m->status === 'done' ? 'Selesai' : 'Diproses' }}
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-400 mt-1">
                        {{ $m->created_at->format('d/m/Y H:i') }} · {{ $m->total }} penerima · terkirim {{ $m->sent_count }}
                    </p>
                </a>
            @empty
                <p class="text-sm text-slate-400">Belum ada riwayat pesan.</p>
            @endforelse
            <div class="mt-3">{{ $messages->links() }}</div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
  const f = document.getElementById('waForm');
  const dapilSel = document.getElementById('fDapil');
  const distSel = document.getElementById('fDistrict');
  const body = document.getElementById('fBody');
  const pv = document.getElementById('pvBody');
  const img = document.getElementById('fImg');
  const pvImg = document.getElementById('pvImg');
  const toggleBtn = document.getElementById('toggleExtraFilter');
  const extraPanel = document.getElementById('extraFilterPanel');
  const toggleIcon = document.getElementById('toggleExtraIcon');
  const toggleAllWarga = document.getElementById('toggleAllWarga');

  if (toggleBtn && extraPanel) {
    toggleBtn.addEventListener('click', () => {
      const isHidden = extraPanel.classList.contains('hidden');
      extraPanel.classList.toggle('hidden', !isHidden);
      if (toggleIcon) {
        toggleIcon.classList.toggle('fa-chevron-down', !isHidden);
        toggleIcon.classList.toggle('fa-chevron-up', isHidden);
      }
    });
  }

  if (toggleAllWarga) {
    toggleAllWarga.addEventListener('click', () => {
      const boxes = Array.from(document.querySelectorAll('.warga-cb'));
      if (!boxes.length) return;
      const allChecked = boxes.every(b => b.checked);
      boxes.forEach(b => { b.checked = !allChecked; });
      toggleAllWarga.textContent = !allChecked ? 'Batal Pilih' : 'Pilih Semua';
      count();
    });
  }

  body.addEventListener('input', () => {
    pv.textContent = body.value || 'Isi pesan akan tampil di sini.';
  });

  img.addEventListener('change', () => {
    if (img.files[0]) {
      pvImg.src = URL.createObjectURL(img.files[0]);
      pvImg.classList.remove('hidden');
    } else {
      pvImg.classList.add('hidden');
    }
  });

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
    const fd = new FormData(f);
    fd.delete('body');
    fd.delete('image');
    try {
      const r = await fetch(@json(route($routePrefix . '.preview')), {
        method: 'POST',
        headers: {
          'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
          'Accept': 'application/json'
        },
        body: fd
      });
      const d = await r.json();
      if (!r.ok) throw new Error(d.message || 'Gagal menghitung penerima');
      document.getElementById('recCount').textContent = d.count;
      const sampleList = Array.isArray(d.sample) ? d.sample.map(item => String(item).replace(/^Contoh:\s*/i, '')) : [];
      document.getElementById('recSample').textContent = sampleList.length ? 'Daftar penerima: ' + sampleList.join(', ') : '';
    } catch (e) {
      if (window.HN && HN.toast) HN.toast(e.message, 'error');
    }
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
    if (el.tagName === 'INPUT' && el.type !== 'checkbox') {
      el.addEventListener('input', count);
    }
  });

  count();
})();
</script>
@endpush