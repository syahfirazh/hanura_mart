@extends('layouts.panel')
@section('title', 'Periksa Dokumen')
@section('heading', 'Periksa Hasil Pembacaan')
@section('subheading', $import->original_name)
@section('actions')<a href="{{ route('pac.warga') }}" class="btn-press bg-white border border-forest/10 px-5 py-3 rounded-2xl text-sm font-bold"><i class="fa-solid fa-arrow-left mr-2"></i>Kembali</a>@endsection
@section('content')
@php($draft = $import->status === 'draft')
<div class="grid grid-cols-3 gap-4 mb-5">
    @foreach ([['Total baris', $import->total_rows, 'bg-white'], ['Valid', $import->valid_rows, 'bg-emerald-50 text-emerald-700'], ['Bermasalah', $import->invalid_rows, $import->invalid_rows ? 'bg-red-50 text-red-600' : 'bg-white']] as [$l, $v, $c])<div class="rounded-2xl p-4 border border-forest/5 {{ $c }}"><p class="text-[11px] font-extrabold uppercase tracking-wider opacity-70">{{ $l }}</p><p class="font-display font-extrabold text-2xl font-num">{{ $v }}</p></div>@endforeach</div>
@if ($draft)
<div class="mb-5 bg-gold/15 border border-gold/40 rounded-2xl p-4 text-sm flex flex-wrap items-center gap-3"><span class="flex-1 min-w-[240px]">Lengkapi <b>Nama, NIK, Telepon, dan Foto KTP</b> pada tiap warga. Baris bermasalah atau belum ada Foto KTP <b>tidak akan disimpan</b>. NIK ditampilkan penuh agar Anda dapat memeriksanya.</span>
    <form method="POST" action="{{ route('pac.warga.confirm', $import) }}" data-confirm="Simpan {{ $import->valid_rows }} data valid? Baris bermasalah dilewati.">@csrf<button class="btn-press bg-forest text-white px-6 py-3 rounded-2xl font-bold" @disabled($import->valid_rows < 1)><i class="fa-solid fa-check mr-2"></i>Konfirmasi & Simpan</button></form>
    <form method="POST" action="{{ route('pac.warga.destroy', $import) }}" data-confirm="Hapus draft dokumen ini?">@csrf @method('DELETE')<button class="text-sm font-bold text-red-500 hover:underline">Hapus draft</button></form></div>
@endif
<div class="bg-white rounded-[2rem] border border-forest/5 shadow-sm overflow-x-auto"><table class="w-full text-sm min-w-[980px]"><thead class="bg-cream text-[11px] uppercase tracking-wider text-slate-500"><tr><th class="p-3 text-left">#</th><th class="text-left">Nama</th><th class="text-left">NIK</th><th class="text-left">Telepon</th><th class="text-left">Foto KTP</th><th>Status</th><th></th></tr></thead><tbody class="divide-y divide-forest/5">
@foreach ($rows as $r)
    @php($ktpExists = filled($r->ktp_path) && \Illuminate\Support\Facades\Storage::disk('local')->exists($r->ktp_path))
    @php($ktpUrl = $ktpExists ? route('pac.warga.row.ktp', [$import, $r]) : null)
    <tr class="{{ $r->status === 'valid' ? '' : ($r->status === 'duplicate' ? 'bg-amber-50' : 'bg-red-50') }}">
    @if ($draft)
        <form id="rf{{ $r->id }}" method="POST" action="{{ route('pac.warga.row.update', [$import, $r]) }}" enctype="multipart/form-data">@csrf @method('PUT')</form>
        <td class="p-3 font-num text-slate-400">{{ $r->row_no }}</td>
        <td><input form="rf{{ $r->id }}" name="name" value="{{ $r->name }}" class="fm-input !py-2 text-xs"></td>
        <td><input form="rf{{ $r->id }}" name="nik" value="{{ $r->nik }}" inputmode="numeric" maxlength="16" class="fm-input !py-2 text-xs font-num"></td>
        <td><input form="rf{{ $r->id }}" name="phone" value="{{ $r->phone }}" class="fm-input !py-2 text-xs font-num"></td>
        <td class="p-2">
            <div class="flex flex-col gap-1.5 min-w-[210px]">
                @if (!$ktpExists)
                    <span class="text-[10px] font-bold text-red-600">Belum ada Foto KTP</span>
                @endif
                <input id="ktpRow{{ $r->id }}" form="rf{{ $r->id }}" type="file" name="ktp_photo" accept="image/jpeg,image/png,image/webp" class="sr-only ktp-file-input" data-preview="ktpRowPreview{{ $r->id }}" data-label="ktpRowLabel{{ $r->id }}">
                <div class="flex items-center gap-2.5">
                    <label for="ktpRow{{ $r->id }}" class="btn-press cursor-pointer inline-flex items-center gap-1 rounded-lg bg-lime px-2.5 py-1.5 text-[11px] font-bold text-forest hover:bg-lime/80 shrink-0">
                        <i class="fa-solid fa-id-card"></i>
                        <span>{{ $ktpExists ? 'Ganti KTP' : 'Pilih Foto KTP' }}</span>
                    </label>
                    <img id="ktpRowPreview{{ $r->id }}"
                         src="{{ $ktpUrl ?? '' }}"
                         alt="Preview KTP {{ $r->name }}"
                         title="Klik untuk memperbesar foto KTP"
                         class="ktp-preview-img h-11 w-16 object-cover rounded-lg border border-forest/20 bg-slate-100 cursor-zoom-in shrink-0 {{ $ktpUrl ? '' : 'hidden' }}">
                    <span id="ktpRowLabel{{ $r->id }}" class="text-[10px] text-slate-500 truncate max-w-[110px] {{ $ktpUrl ? 'hidden' : '' }}">Belum ada berkas dipilih</span>
                </div>
                @if ($ktpExists)
                    <a href="{{ $ktpUrl }}" target="_blank" class="text-[10px] font-bold text-forest hover:underline w-fit">Buka ukuran penuh</a>
                @endif
                @if ($r->ktp_check_note)
                    <span class="text-[10px] text-slate-500">{{ $r->ktp_check_note }}</span>
                @endif
            </div>
        </td>
        <td class="text-center px-2"><span class="text-[10px] font-extrabold px-2 py-1 rounded-full {{ $r->status === 'valid' ? 'bg-emerald-100 text-emerald-700' : ($r->status === 'duplicate' ? 'bg-amber-100 text-amber-700' : 'bg-red-100 text-red-600') }}">{{ ['valid' => 'Valid', 'invalid' => 'Tidak valid', 'duplicate' => 'Duplikat'][$r->status] ?? 'Tidak valid' }}</span>@if ($r->error)<p class="text-[10px] text-red-500 mt-1 max-w-[170px]">{{ $r->error }}</p>@endif</td>
        <td class="p-3 text-right whitespace-nowrap"><button form="rf{{ $r->id }}" class="btn-press bg-forest text-white text-[11px] font-bold px-3 py-2 rounded-lg">Simpan</button>
            <form method="POST" action="{{ route('pac.warga.row.delete', [$import, $r]) }}" class="inline">@csrf @method('DELETE')<button class="text-red-500 px-2" aria-label="Hapus"><i class="fa-solid fa-trash-can"></i></button></form></td>
    @else
        <td class="p-3 font-num text-slate-400">{{ $r->row_no }}</td>
        <td class="font-bold">{{ $r->name }}</td>
        <td class="font-num text-slate-700">{{ $r->nik ?: '-' }}</td>
        <td class="font-num">{{ $r->phone }}</td>
        <td class="p-2">
            @if ($ktpExists)
                <a href="{{ $ktpUrl }}" target="_blank" class="inline-flex items-center gap-2 text-[11px] font-bold text-forest hover:underline">
                    <img src="{{ $ktpUrl }}" alt="KTP {{ $r->name }}" class="h-11 w-16 object-cover rounded-lg border border-forest/15" onerror="this.style.display='none';">
                    <span>Lihat KTP</span>
                </a>
            @else
                <span class="text-xs text-slate-400">-</span>
            @endif
        </td>
        <td class="text-center text-xs">{{ $r->status }}</td>
        <td></td>
    @endif
    </tr>
@endforeach</tbody></table></div>
@if ($draft)
<form method="POST" action="{{ route('pac.warga.row.add', $import) }}" enctype="multipart/form-data" class="mt-5 bg-white rounded-[2rem] p-5 border border-forest/5 shadow-sm grid md:grid-cols-5 gap-3 items-end">@csrf
    <div><label class="fm-label">Nama</label><input name="name" class="fm-input" required></div>
    <div><label class="fm-label">NIK</label><input name="nik" class="fm-input font-num" maxlength="16" inputmode="numeric" required></div>
    <div><label class="fm-label">Telepon</label><input name="phone" class="fm-input font-num" required></div>
    <div>
        <label class="fm-label">Foto KTP (Wajib)</label>
        <input id="ktpNewRow" type="file" name="ktp_photo" accept="image/jpeg,image/png,image/webp" required class="sr-only ktp-file-input" data-preview="ktpNewRowPreview" data-label="ktpNewRowLabel">
        <div class="flex items-center gap-2.5 flex-wrap">
            <label for="ktpNewRow" class="btn-press cursor-pointer inline-flex items-center gap-1.5 rounded-xl bg-lime px-3.5 py-2.5 text-xs font-bold text-forest hover:bg-lime/80 shrink-0">
                <i class="fa-solid fa-id-card"></i>
                <span>Pilih Foto KTP</span>
            </label>
            <img id="ktpNewRowPreview"
                 src=""
                 alt="Preview Foto KTP Baru"
                 title="Klik untuk memperbesar foto KTP"
                 class="ktp-preview-img h-11 w-16 object-cover rounded-lg border border-forest/20 bg-slate-100 cursor-zoom-in shrink-0 hidden">
            <span id="ktpNewRowLabel" class="text-[11px] text-slate-500 truncate max-w-[130px]">Belum ada berkas dipilih</span>
        </div>
    </div>
    <button class="btn-press bg-gold text-forest py-3 rounded-2xl font-bold">+ Tambah Baris</button></form>
@endif

<div id="ktpLightbox" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/75 p-4">
    <div class="bg-white rounded-2xl max-w-2xl w-full p-4 shadow-xl border border-forest/10">
        <div class="flex items-center justify-between mb-3">
            <h4 id="ktpLightboxTitle" class="font-bold text-sm text-forest">Preview Foto KTP</h4>
            <button type="button" id="ktpLightboxClose" class="px-3 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-700">Tutup</button>
        </div>
        <div class="bg-slate-50 rounded-xl p-2 border border-slate-200 text-center">
            <img id="ktpLightboxImg" src="" alt="Preview Foto KTP" class="max-h-[70vh] mx-auto rounded-lg object-contain">
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const lightbox = document.getElementById('ktpLightbox');
    const lightboxImg = document.getElementById('ktpLightboxImg');
    const lightboxTitle = document.getElementById('ktpLightboxTitle');
    const lightboxClose = document.getElementById('ktpLightboxClose');

    function openLightbox(src, title) {
        if (!lightbox || !lightboxImg || !src) return;
        lightboxImg.src = src;
        if (lightboxTitle) {
            lightboxTitle.textContent = title || 'Preview Foto KTP';
        }
        lightbox.classList.remove('hidden');
        lightbox.classList.add('flex');
    }

    function closeLightbox() {
        if (!lightbox || !lightboxImg) return;
        lightbox.classList.add('hidden');
        lightbox.classList.remove('flex');
        lightboxImg.src = '';
    }

    if (lightboxClose) {
        lightboxClose.addEventListener('click', closeLightbox);
    }
    if (lightbox) {
        lightbox.addEventListener('click', function (e) {
            if (e.target === lightbox) {
                closeLightbox();
            }
        });
    }

    document.querySelectorAll('.ktp-preview-img').forEach(function (img) {
        img.addEventListener('click', function () {
            if (img.src) {
                openLightbox(img.src, img.getAttribute('alt') || 'Preview Foto KTP');
            }
        });
    });

    document.querySelectorAll('.ktp-file-input').forEach(function (input) {
        const previewId = input.getAttribute('data-preview');
        const labelId = input.getAttribute('data-label');
        const preview = previewId ? document.getElementById(previewId) : null;
        const label = labelId ? document.getElementById(labelId) : null;

        input.addEventListener('change', function () {
            const file = input.files && input.files.length ? input.files[0] : null;
            if (!file) {
                if (label) {
                    label.textContent = 'Belum ada berkas dipilih';
                    label.classList.remove('hidden');
                }
                if (preview && !preview.dataset.hasSaved) {
                    preview.classList.add('hidden');
                    preview.removeAttribute('src');
                }
                return;
            }

            const objectUrl = URL.createObjectURL(file);
            if (preview) {
                if (preview.dataset.objectUrl) {
                    URL.revokeObjectURL(preview.dataset.objectUrl);
                }
                preview.dataset.objectUrl = objectUrl;
                preview.src = objectUrl;
                preview.classList.remove('hidden');
            }
            if (label) {
                label.textContent = file.name;
                label.classList.add('hidden');
            }
        });
    });
});
</script>
@endpush