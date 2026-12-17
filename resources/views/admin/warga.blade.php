@extends('layouts.panel')
@section('title', 'Data Warga')
@section('heading', 'Data Warga')
@section('subheading', 'Daftar warga & keanggotaan, input langsung oleh Admin, NIK transparan, validasi foto KTP, & rekap warga unik.')
@section('actions')
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.warga.pdf', request()->query()) }}" class="btn-press bg-rose-700 text-white px-4 py-3 rounded-2xl text-sm font-bold">
            <i class="fa-solid fa-file-pdf mr-2"></i>Export PDF
        </a>
        <a href="{{ route('admin.warga.excel', request()->query()) }}" class="btn-press bg-emerald-700 text-white px-5 py-3 rounded-2xl text-sm font-bold">
            <i class="fa-solid fa-file-excel mr-2"></i>Export Excel
        </a>
    </div>
@endsection
@section('content')
<div class="grid lg:grid-cols-12 gap-4 mb-5">
    <div class="lg:col-span-3 rounded-[1.75rem] p-5 bg-forest text-white">
        <p class="text-[11px] font-extrabold uppercase tracking-wider opacity-70">Total Warga Unik (Keseluruhan)</p>
        <p class="font-display font-extrabold text-3xl mt-2 font-num">{{ \App\Support\Fmt::num($total) }}</p>
        <p class="text-[11px] text-sage mt-1">Warga berulang tetap dihitung 1 orang.</p>
    </div>
    <div class="lg:col-span-3 rounded-[1.75rem] p-5 bg-white border border-forest/10 shadow-sm">
        <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Warga Unik Sesuai Filter</p>
        <p class="font-display font-extrabold text-3xl mt-2 font-num text-forest">{{ \App\Support\Fmt::num($uniqueTotal ?? $warga->total()) }}</p>
        <p class="text-[11px] text-slate-500 mt-1">Total entri/transaksi tercatat: <b class="font-num">{{ \App\Support\Fmt::num($recordsCount ?? $warga->total()) }}</b></p>
    </div>
    <div class="lg:col-span-6 bg-white rounded-[1.75rem] p-5 border border-forest/5 shadow-sm">
        <p class="text-xs font-extrabold uppercase tracking-wider text-slate-400 mb-2">Dokumen / Transaksi Terbaru</p>
        @forelse ($imports as $im)
            <div class="flex flex-wrap items-center justify-between gap-2 py-1.5 text-sm border-b border-forest/5 last:border-0">
                <span class="font-bold truncate max-w-[40%]">{{ $im->original_name }}</span>
                <span class="text-slate-500">{{ $im->user?->pacProfile?->pac_name }}</span>
                <span class="font-num">{{ $im->valid_rows }} warga</span>
                <a href="{{ route('admin.warga.file', $im) }}" class="text-xs font-bold text-deep hover:underline"><i class="fa-solid fa-download mr-1"></i>Berkas asli</a>
            </div>
        @empty
            <p class="text-sm text-slate-400">Belum ada dokumen.</p>
        @endforelse
    </div>
</div>

{{-- Form Tambah Data Warga Langsung oleh Admin --}}
<form method="POST" action="{{ route('admin.warga.store') }}" enctype="multipart/form-data" class="bg-white rounded-[2rem] p-5 border border-gold/40 shadow-sm mb-5 space-y-4">
    @csrf
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h3 class="font-display font-extrabold text-base text-forest">Tambah Data Warga &amp; Foto KTP (Admin)</h3>
            <p class="text-xs text-slate-500">Pilih pengelompokan tujuan (Keanggotaan, Personal / Pribadi, atau Masuk ke PAC) dan unggah Foto KTP.</p>
        </div>
    </div>

    <div class="grid md:grid-cols-12 gap-3 items-end">
        <div class="md:col-span-3">
            <label class="fm-label">Pengelompokan Tujuan</label>
            <select name="category" id="adminWargaCategory" class="fm-input" required>
                <option value="membership" @selected(old('category', 'membership') === 'membership')>Keanggotaan</option>
                <option value="personal" @selected(old('category') === 'personal')>Personal / Pribadi</option>
                <option value="pac" @selected(old('category') === 'pac')>Masuk ke PAC</option>
            </select>
        </div>

        <div class="md:col-span-3" id="adminWargaPacWrap">
            <label class="fm-label">PAC Tujuan</label>
            <select name="pac_user_id" id="adminWargaPacSelect" class="fm-input">
                <option value="">-- Pilih PAC --</option>
                @foreach ($pacs as $u)
                    <option value="{{ $u->id }}" @selected(old('pac_user_id') == $u->id)>
                        {{ $u->pacProfile?->pac_name ?? $u->name }} ({{ $u->pacProfile?->dapil?->name ?? 'Tanpa Dapil' }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="md:col-span-3">
            <label class="fm-label">Nama Lengkap</label>
            <input type="text" name="name" value="{{ old('name') }}" placeholder="Nama sesuai KTP" class="fm-input" required>
        </div>

        <div class="md:col-span-3">
            <label class="fm-label">NIK (16 Digit)</label>
            <input type="text" name="nik" value="{{ old('nik') }}" placeholder="3202xxxxxxxxxxxx" inputmode="numeric" maxlength="16" class="fm-input font-num" required>
        </div>

        <div class="md:col-span-3">
            <label class="fm-label">Nomor Telepon / WA</label>
            <input type="text" name="phone" value="{{ old('phone') }}" placeholder="08xxxxxxxxxx" class="fm-input font-num">
        </div>

        <div class="md:col-span-5">
            <label class="fm-label">Foto KTP (Wajib)</label>
            <input id="adminWargaKtpInput" type="file" name="ktp_photo" accept="image/jpeg,image/png,image/webp" required class="sr-only">
            <div class="flex items-center gap-3 flex-wrap">
                <label for="adminWargaKtpInput" class="btn-press cursor-pointer inline-flex items-center gap-2 rounded-xl bg-lime px-4 py-2.5 text-xs font-extrabold text-forest hover:bg-lime/80 shrink-0">
                    <i class="fa-solid fa-id-card"></i>
                    <span>Pilih Foto KTP</span>
                </label>
                <img id="adminWargaKtpPreview"
                     src=""
                     alt="Preview Foto KTP Warga Baru"
                     title="Klik untuk memperbesar preview KTP"
                     class="h-11 w-16 object-cover rounded-lg border border-forest/20 bg-slate-100 cursor-zoom-in shrink-0 hidden">
                <span id="adminWargaKtpLabel" class="text-xs text-slate-500">Belum ada foto dipilih</span>
            </div>
        </div>

        <div class="md:col-span-4 flex justify-end">
            <button type="submit" class="btn-press bg-forest text-white px-6 py-3 rounded-2xl text-sm font-bold w-full md:w-auto">
                <i class="fa-solid fa-user-plus mr-2"></i>Simpan Data Warga
            </button>
        </div>
    </div>
</form>

<form id="wargaFilterForm" method="GET" action="{{ route('admin.warga') }}" class="bg-white rounded-[2rem] p-5 border border-forest/5 shadow-sm grid md:grid-cols-12 gap-3 mb-5">
    <input name="q" value="{{ request('q') }}" placeholder="Cari nama / telepon warga…" class="fm-input md:col-span-3" data-auto-search>
    <select name="category" class="fm-input md:col-span-2" data-auto-submit>
        <option value="">Semua Kelompok</option>
        <option value="membership" @selected(request('category') === 'membership')>Keanggotaan</option>
        <option value="personal" @selected(request('category') === 'personal')>Personal / Pribadi</option>
        <option value="pac" @selected(request('category') === 'pac')>Masuk ke PAC</option>
    </select>
    <select name="pac_id" id="filterPac" class="fm-input md:col-span-3">
        <option value="">Semua PAC</option>
        @foreach ($pacs as $u)
            <option
                value="{{ $u->id }}"
                data-dapil-id="{{ $u->pacProfile?->dapil_id ?? '' }}"
                data-district-id="{{ $u->pacProfile?->district_id ?? '' }}"
                @selected(request('pac_id') == $u->id)
            >
                {{ $u->pacProfile?->pac_name ?? $u->name }} ({{ $u->pacProfile?->dapil?->name ?? 'Tanpa Dapil' }})
            </option>
        @endforeach
    </select>
    <select name="dapil_id" id="filterDapil" class="fm-input md:col-span-2">
        <option value="">Semua Dapil PAC</option>
        @foreach ($dapils as $d)
            <option value="{{ $d->id }}" @selected(request('dapil_id') == $d->id)>{{ $d->name }}</option>
        @endforeach
    </select>
    <select name="district_id" id="filterDistrict" class="fm-input md:col-span-2">
        <option value="">Semua Kecamatan</option>
        @foreach ($districts as $k)
            <option value="{{ $k->id }}" data-dapil-id="{{ $k->dapil_id ?? '' }}" @selected(request('district_id') == $k->id)>{{ $k->name }}</option>
        @endforeach
    </select>
    <select name="repeat_status" class="fm-input md:col-span-2" data-auto-submit>
        <option value="">Semua Status Warga</option>
        <option value="new" @selected(request('repeat_status') === 'new')>Warga Baru</option>
        <option value="repeat" @selected(request('repeat_status') === 'repeat')>Sudah Terdaftar (Berulang)</option>
    </select>
    <select name="ktp_status" class="fm-input md:col-span-2" data-auto-submit>
        <option value="">Semua Validasi KTP</option>
        <option value="pending" @selected(request('ktp_status') === 'pending')>Menunggu Cek</option>
        <option value="verified" @selected(request('ktp_status') === 'verified')>Terverifikasi</option>
        <option value="rejected" @selected(request('ktp_status') === 'rejected')>Ditolak</option>
    </select>
    <select name="import_id" class="fm-input md:col-span-3" data-auto-submit>
        <option value="">Semua Dokumen / Transaksi</option>
        @foreach ($allImports ?? [] as $imp)
            <option value="{{ $imp->id }}" @selected(request('import_id') == $imp->id)>
                #{{ $imp->id }} — {{ $imp->original_name }} ({{ $imp->user?->pacProfile?->pac_name ?? $imp->user?->name }})
            </option>
        @endforeach
    </select>
    <select name="source" class="fm-input md:col-span-2" data-auto-submit>
        <option value="">Semua sumber</option>
        @foreach ($sources as $src)
            <option value="{{ $src }}" @selected(request('source') === $src)>{{ $src }}</option>
        @endforeach
    </select>
    <div class="md:col-span-3 flex items-center justify-end gap-2">
        <a href="{{ route('admin.warga') }}" class="btn-press bg-cream text-slate-600 px-4 py-2.5 rounded-2xl text-xs font-bold">Reset</a>
    </div>
</form>

<div class="flex items-center justify-end mb-3">
    @include('partials.per-page', ['id' => 'admin_warga'])
</div>

<div class="bg-white rounded-[2rem] border border-forest/5 shadow-sm overflow-x-auto">
<table class="w-full text-sm min-w-[1140px]"><thead class="bg-cream text-[11px] uppercase tracking-wider text-slate-500"><tr>
    <th class="text-left p-4">Foto KTP</th>
    <th class="text-left">Nama</th>
    <th class="text-left">NIK</th>
    <th class="text-left">Telepon</th>
    <th class="text-left">Kelompok &amp; Status</th>
    <th class="text-left">PAC</th>
    <th class="text-left">Dapil PAC</th>
    <th class="text-left">Validasi KTP</th>
    <th class="text-left">Aksi Admin</th>
</tr></thead><tbody class="divide-y divide-forest/5">
@forelse ($warga as $w)
@php($profile = $w->pac?->pacProfile)
<tr class="hover:bg-cream/50 align-top">
    <td class="p-3">
        @if ($w->ktp_path)
            <a href="{{ route('admin.warga.ktp', $w) }}" target="_blank" class="inline-block group">
                <img src="{{ route('admin.warga.ktp', $w) }}" alt="KTP {{ $w->name }}" class="h-12 w-20 object-cover rounded-xl border border-forest/15 group-hover:scale-105 transition">
                <span class="block text-[10px] font-bold text-deep mt-1">Buka Foto</span>
            </a>
        @else
            <span class="text-xs text-red-500 font-semibold">Belum ada</span>
        @endif
    </td>
    <td class="p-4 font-bold">{{ $w->name }}</td>
    <td class="font-num text-slate-700 pt-4">{{ $w->nik ?: '-' }}</td>
    <td class="font-num pt-4">{{ $w->phone ?: '-' }}</td>
    <td class="pt-4 space-y-1">
        <div>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-forest/10 text-forest">
                {{ $w->category_label }}
            </span>
        </div>
        @if ($w->is_repeat)
            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800">
                Berulang ke-{{ max(2, (int) ($w->repeat_count ?? 2)) }}
            </span>
        @else
            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800">
                Warga Baru
            </span>
        @endif
    </td>
    <td class="pt-4"><b>{{ $profile?->pac_name ?? ($w->category === 'pac' ? '-' : $w->category_label) }}</b><p class="text-xs text-slate-400">{{ $profile?->district?->name ?? '-' }}</p></td>
    <td class="text-xs font-semibold pt-4">{{ $profile?->dapil?->name ?? '-' }}</td>
    <td class="pt-4">
        @php($ktpBadge = $w->ktp_status === 'verified' ? 'bg-emerald-100 text-emerald-800' : ($w->ktp_status === 'rejected' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800'))
        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold {{ $ktpBadge }}">{{ $w->ktp_status_label }}</span>
        @if ($w->ktp_note)
            <p class="text-[11px] text-slate-500 mt-1 max-w-[180px]">{{ $w->ktp_note }}</p>
        @endif
    </td>
    <td class="p-3">
        <form method="POST" action="{{ route('admin.warga.ktp.verify', $w) }}" class="space-y-1.5 min-w-[210px]">
            @csrf
            <input type="text" name="ktp_note" value="{{ $w->ktp_note }}" placeholder="Catatan / alasan tolak…" class="fm-input !py-1.5 !px-2.5 text-xs">
            <div class="flex items-center gap-1.5">
                <button type="submit" name="ktp_status" value="verified" class="btn-press bg-emerald-700 text-white text-[11px] font-bold px-2.5 py-1.5 rounded-lg">Valid</button>
                <button type="submit" name="ktp_status" value="rejected" class="btn-press bg-red-600 text-white text-[11px] font-bold px-2.5 py-1.5 rounded-lg">Tolak</button>
            </div>
        </form>
    </td>
</tr>
@empty<tr><td colspan="9" class="p-10 text-center text-slate-400">Belum ada data warga.</td></tr>@endforelse</tbody></table></div>
<div class="mt-5">{{ $warga->links() }}</div>

<div id="adminWargaKtpModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/75 p-4">
    <div class="bg-white rounded-2xl max-w-2xl w-full p-4 shadow-xl border border-forest/10">
        <div class="flex items-center justify-between mb-3">
            <h4 class="font-bold text-sm text-forest">Preview Foto KTP Warga</h4>
            <button type="button" id="adminWargaKtpModalClose" class="px-3 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-700">Tutup</button>
        </div>
        <div class="bg-slate-50 rounded-xl p-2 border border-slate-200 text-center">
            <img id="adminWargaKtpModalImg" src="" alt="Preview KTP" class="max-h-[70vh] mx-auto rounded-lg object-contain">
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    // Toggle PAC Tujuan berdasarkan pengelompokan
    const catSel = document.getElementById('adminWargaCategory');
    const pacWrap = document.getElementById('adminWargaPacWrap');
    const pacInput = document.getElementById('adminWargaPacSelect');

    const syncCategoryPac = () => {
        if (!catSel || !pacWrap) return;
        const isPac = catSel.value === 'pac';
        pacWrap.style.display = isPac ? '' : 'none';
        if (pacInput) {
            pacInput.required = isPac;
            if (!isPac) pacInput.value = '';
        }
    };

    if (catSel) {
        catSel.addEventListener('change', syncCategoryPac);
        syncCategoryPac();
    }

    // Preview Foto KTP langsung saat dipilih
    const ktpInput = document.getElementById('adminWargaKtpInput');
    const ktpPreview = document.getElementById('adminWargaKtpPreview');
    const ktpLabel = document.getElementById('adminWargaKtpLabel');
    const modal = document.getElementById('adminWargaKtpModal');
    const modalImg = document.getElementById('adminWargaKtpModalImg');
    const modalClose = document.getElementById('adminWargaKtpModalClose');

    if (ktpInput) {
        ktpInput.addEventListener('change', () => {
            const file = ktpInput.files && ktpInput.files[0] ? ktpInput.files[0] : null;
            if (!file) {
                if (ktpPreview) {
                    ktpPreview.classList.add('hidden');
                    ktpPreview.removeAttribute('src');
                }
                if (ktpLabel) {
                    ktpLabel.textContent = 'Belum ada foto dipilih';
                    ktpLabel.classList.remove('hidden');
                }
                return;
            }
            const url = URL.createObjectURL(file);
            if (ktpPreview) {
                if (ktpPreview.dataset.url) URL.revokeObjectURL(ktpPreview.dataset.url);
                ktpPreview.dataset.url = url;
                ktpPreview.src = url;
                ktpPreview.classList.remove('hidden');
            }
            if (ktpLabel) {
                ktpLabel.textContent = file.name;
                ktpLabel.classList.add('hidden');
            }
        });
    }

    if (ktpPreview && modal && modalImg) {
        ktpPreview.addEventListener('click', () => {
            if (!ktpPreview.src) return;
            modalImg.src = ktpPreview.src;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        });
    }

    const closeModal = () => {
        if (!modal || !modalImg) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        modalImg.src = '';
    };

    if (modalClose) modalClose.addEventListener('click', closeModal);
    if (modal) modal.addEventListener('click', (e) => {
        if (e.target === modal) closeModal();
    });

    // Filter PAC / Dapil / Kecamatan
    const form = document.getElementById('wargaFilterForm');
    const pacSel = document.getElementById('filterPac');
    const dapilSel = document.getElementById('filterDapil');
    const distSel = document.getElementById('filterDistrict');
    if (!form || !dapilSel || !distSel) return;

    const allDistricts = Array.from(distSel.options).slice(1).map((opt) => ({
        value: opt.value,
        text: opt.text,
        dapilId: opt.dataset.dapilId || '',
    }));

    const submitForm = () => {
        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
        } else {
            form.submit();
        }
    };

    const rebuildDistricts = (dapilId, preferredValue) => {
        const firstOpt = distSel.options[0];
        distSel.innerHTML = '';
        if (firstOpt) distSel.appendChild(firstOpt);

        const filtered = dapilId
            ? allDistricts.filter((d) => !d.dapilId || d.dapilId === String(dapilId))
            : allDistricts;

        filtered.forEach((d) => {
            const opt = document.createElement('option');
            opt.value = d.value;
            opt.text = d.text;
            opt.dataset.dapilId = d.dapilId;
            if (preferredValue && String(preferredValue) === String(d.value)) {
                opt.selected = true;
            }
            distSel.appendChild(opt);
        });

        if (!filtered.some((d) => d.value === distSel.value)) {
            distSel.value = '';
        }
    };

    const syncFromPac = () => {
        if (!pacSel || !pacSel.value) return;
        const selectedPac = pacSel.options[pacSel.selectedIndex];
        const pacDapilId = selectedPac ? (selectedPac.dataset.dapilId || '') : '';
        const pacDistrictId = selectedPac ? (selectedPac.dataset.districtId || '') : '';

        if (pacDapilId) {
            dapilSel.value = pacDapilId;
            rebuildDistricts(pacDapilId, pacDistrictId);
        } else {
            rebuildDistricts(dapilSel.value, pacDistrictId || distSel.value);
        }

        if (pacDistrictId) {
            distSel.value = pacDistrictId;
        }
    };

    if (pacSel) {
        pacSel.addEventListener('change', () => {
            syncFromPac();
            submitForm();
        });
    }

    dapilSel.addEventListener('change', () => {
        rebuildDistricts(dapilSel.value, distSel.value);
        submitForm();
    });

    distSel.addEventListener('change', () => {
        const selectedOpt = distSel.options[distSel.selectedIndex];
        const linkedDapilId = selectedOpt ? (selectedOpt.dataset.dapilId || '') : '';
        if (linkedDapilId && dapilSel.value !== linkedDapilId) {
            dapilSel.value = linkedDapilId;
            rebuildDistricts(dapilSel.value, distSel.value);
        }
        submitForm();
    });

    form.querySelectorAll('[data-auto-submit]').forEach((el) => {
        el.addEventListener('change', submitForm);
    });

    const searchInput = form.querySelector('[data-auto-search]');
    if (searchInput) {
        let timer = null;
        searchInput.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(submitForm, 450);
        });
    }

    if (pacSel && pacSel.value && !dapilSel.value && !distSel.value) {
        syncFromPac();
    } else if (dapilSel.value) {
        rebuildDistricts(dapilSel.value, distSel.value);
    }
})();
</script>
@endpush
@endsection