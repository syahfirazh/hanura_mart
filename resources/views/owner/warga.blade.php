@extends('layouts.panel')
@section('title', 'Data Warga')
@section('heading', 'Data Warga (Hanya-Lihat)')
@section('subheading', 'Monitoring data warga unik, NIK transparan, foto KTP, & per transaksi/PAC/Dapil.')
@section('actions')
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('owner.warga.pdf', request()->query()) }}" class="btn-press bg-rose-700 text-white px-4 py-3 rounded-2xl text-sm font-bold">
            <i class="fa-solid fa-file-pdf mr-2"></i>Export PDF
        </a>
        <a href="{{ route('owner.warga.excel', request()->query()) }}" class="btn-press bg-[#1c170c] text-gold px-5 py-3 rounded-2xl text-sm font-extrabold">
            <i class="fa-solid fa-file-excel mr-2"></i>Export Excel
        </a>
    </div>
@endsection
@section('content')
<div class="grid lg:grid-cols-12 gap-4 mb-5">
    <div class="lg:col-span-3 rounded-[1.75rem] p-5 bg-gradient-to-br from-[#1c170c] to-[#3a2f12] text-amber-50">
        <p class="text-[11px] font-extrabold uppercase tracking-wider opacity-70">Total Warga Unik (Keseluruhan)</p>
        <p class="font-display font-extrabold text-3xl mt-2 font-num">{{ \App\Support\Fmt::num($total) }}</p>
        <p class="text-[11px] text-amber-200/70 mt-1">Warga berulang tetap dihitung 1 orang.</p>
    </div>
    <div class="lg:col-span-3 rounded-[1.75rem] p-5 bg-white border border-gold/20 shadow-sm">
        <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Warga Unik Sesuai Filter</p>
        <p class="font-display font-extrabold text-3xl mt-2 font-num text-[#1c170c]">{{ \App\Support\Fmt::num($uniqueTotal ?? $warga->total()) }}</p>
        <p class="text-[11px] text-slate-500 mt-1">Total entri/transaksi tercatat: <b class="font-num">{{ \App\Support\Fmt::num($recordsCount ?? $warga->total()) }}</b></p>
    </div>
    <div class="lg:col-span-6 rounded-[1.75rem] p-5 bg-white border border-gold/20 shadow-sm flex items-center justify-between gap-4">
        <div>
            <p class="text-xs font-extrabold uppercase tracking-wider text-slate-400">Ringkasan Tampilan</p>
            <p class="text-sm text-slate-600 mt-1">Menampilkan <b class="font-num">{{ \App\Support\Fmt::num($recordsCount ?? $warga->total()) }}</b> catatan warga per transaksi/dokumen (<b class="font-num">{{ \App\Support\Fmt::num($uniqueTotal ?? $warga->total()) }}</b> warga unik).</p>
        </div>
    </div>
</div>

<form id="wargaFilterForm" method="GET" action="{{ route('owner.warga') }}" class="bg-white rounded-[2rem] p-5 border border-gold/20 shadow-sm grid md:grid-cols-12 gap-3 mb-5">
    <input name="q" value="{{ request('q') }}" placeholder="Cari nama / telepon warga…" class="fm-input md:col-span-3" data-auto-search>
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
    <div class="md:col-span-5 flex items-center justify-end gap-2">
        <a href="{{ route('owner.warga') }}" class="btn-press bg-cream text-slate-600 px-4 py-2.5 rounded-2xl text-xs font-bold">Reset</a>
    </div>
</form>

<div class="flex items-center justify-end mb-3">
    @include('partials.per-page', ['id' => 'owner_warga'])
</div>

<div class="bg-white rounded-[2rem] border border-gold/20 shadow-sm overflow-x-auto">
<table class="w-full text-sm min-w-[1040px]"><thead class="bg-cream text-[11px] uppercase tracking-wider text-slate-500"><tr>
    <th class="text-left p-4">Foto KTP</th>
    <th class="text-left">Nama</th>
    <th class="text-left">NIK</th>
    <th class="text-left">Telepon</th>
    <th class="text-left">Status</th>
    <th class="text-left">PAC</th>
    <th class="text-left">Dapil PAC</th>
    <th class="text-left">Validasi KTP</th>
</tr></thead><tbody class="divide-y divide-forest/5">
@forelse ($warga as $w)
@php($profile = $w->pac?->pacProfile)
<tr class="hover:bg-cream/50 align-top">
    <td class="p-3">
        @if ($w->ktp_path)
            <a href="{{ route('owner.warga.ktp', $w) }}" target="_blank" class="inline-block">
                <img src="{{ route('owner.warga.ktp', $w) }}" alt="KTP {{ $w->name }}" class="h-12 w-20 object-cover rounded-xl border border-gold/20">
            </a>
        @else
            <span class="text-xs text-slate-400">-</span>
        @endif
    </td>
    <td class="p-4 font-bold">{{ $w->name }}</td>
    <td class="font-num text-slate-700 pt-4">{{ $w->nik ?: '-' }}</td>
    <td class="font-num pt-4">{{ $w->phone }}</td>
    <td class="pt-4">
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
    <td class="pt-4"><b>{{ $profile?->pac_name ?? '-' }}</b><p class="text-xs text-slate-400">{{ $profile?->district?->name ?? '-' }}</p></td>
    <td class="text-xs font-semibold pt-4">{{ $profile?->dapil?->name ?? '-' }}</td>
    <td class="pt-4">
        @php($ktpBadge = $w->ktp_status === 'verified' ? 'bg-emerald-100 text-emerald-800' : ($w->ktp_status === 'rejected' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800'))
        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold {{ $ktpBadge }}">{{ $w->ktp_status_label }}</span>
        @if ($w->ktp_note)
            <p class="text-[11px] text-slate-500 mt-1 max-w-[200px]">{{ $w->ktp_note }}</p>
        @endif
    </td>
</tr>
@empty<tr><td colspan="8" class="p-10 text-center text-slate-400">Belum ada data warga.</td></tr>@endforelse</tbody></table></div>
<div class="mt-5">{{ $warga->links() }}</div>

@push('scripts')
<script>
(function () {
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