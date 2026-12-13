@extends('layouts.panel')
@section('title', 'Dokumen Warga')
@section('heading', 'Dokumen Daftar Warga')
@section('subheading', 'Unggah Excel (.xlsx) atau Word (.docx) berisi Nama, NIK, dan Nomor Telepon warga.')
@section('content')
<div class="grid lg:grid-cols-3 gap-6">
    <form method="POST" action="{{ route('pac.warga.upload') }}" enctype="multipart/form-data" class="lg:col-span-1 bg-white rounded-[2rem] p-6 border border-gold/30 shadow-sm space-y-4">@csrf
        <div class="w-14 h-14 rounded-2xl bg-gold/20 text-forest flex items-center justify-center text-2xl"><i class="fa-solid fa-file-arrow-up"></i></div>
        <h3 class="font-display font-extrabold text-lg">Unggah Dokumen</h3>

        <div>
            <input id="wargaDocFile" type="file" name="file" required accept=".xlsx,.xls,.docx,.csv" class="sr-only">
            <div class="flex items-center gap-3 flex-wrap">
                <label for="wargaDocFile" class="btn-press cursor-pointer inline-flex items-center gap-2 rounded-xl bg-lime px-4 py-2.5 text-xs font-extrabold text-forest hover:bg-lime/80">
                    <i class="fa-solid fa-folder-open"></i>
                    <span>Pilih Berkas</span>
                </label>
                <span id="wargaDocFileName" class="text-xs text-slate-500 truncate max-w-[180px]">Belum ada berkas dipilih</span>
            </div>
        </div>

        <p class="text-[11px] text-slate-500">Format: .xlsx, .docx (tabel), .csv · maks. 4 MB · maks. {{ config('hanura.import.max_rows') }} baris. Berkas disimpan privat.</p>
        <button class="btn-press w-full bg-forest text-white py-3.5 rounded-2xl font-bold"><i class="fa-solid fa-wand-magic-sparkles mr-2"></i>Baca & Validasi</button>
        <a href="{{ route('pac.warga.template') }}" class="block text-center text-sm font-bold text-deep hover:underline"><i class="fa-solid fa-download mr-1"></i>Unduh template Excel</a>
        <p class="text-xs text-slate-500 pt-2 border-t border-forest/10">Warga tersimpan: <b class="font-num">{{ $count }}</b></p>
    </form>
    <div class="lg:col-span-2 bg-white rounded-[2rem] border border-forest/5 shadow-sm overflow-x-auto">
        <div class="flex items-center justify-end px-4 pt-4">
            @include('partials.per-page', ['id' => 'pac_warga_imports'])
        </div>
        <table class="w-full text-sm min-w-[520px]"><thead class="bg-cream text-[11px] uppercase tracking-wider text-slate-500"><tr><th class="text-left p-4">Berkas</th><th>Baris</th><th>Valid</th><th>Status</th><th></th></tr></thead><tbody class="divide-y divide-forest/5">
    @forelse ($imports as $im)<tr class="hover:bg-cream/50"><td class="p-4"><b class="truncate block max-w-[220px]">{{ $im->original_name }}</b><p class="text-xs text-slate-400">{{ $im->created_at->format('d/m/Y H:i') }}</p></td><td class="text-center font-num">{{ $im->total_rows }}</td><td class="text-center font-num text-emerald-600 font-bold">{{ $im->valid_rows }}</td>
        <td class="text-center"><span class="text-[10px] font-extrabold px-2.5 py-1 rounded-full {{ $im->status === 'confirmed' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">{{ $im->status === 'confirmed' ? 'Dikonfirmasi' : 'Draft' }}</span></td>
        <td class="p-4 text-right"><a href="{{ route('pac.warga.preview', $im) }}" class="btn-press inline-block bg-forest text-white text-xs font-bold px-3.5 py-2 rounded-xl">{{ $im->status === 'draft' ? 'Periksa' : 'Lihat' }}</a></td></tr>
    @empty<tr><td colspan="5" class="p-10 text-center text-slate-400">Belum ada dokumen.</td></tr>@endforelse</tbody></table><div class="p-4">{{ $imports->links() }}</div></div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('wargaDocFile');
    const label = document.getElementById('wargaDocFileName');
    if (!input || !label) return;
    input.addEventListener('change', function () {
        label.textContent = input.files && input.files.length
            ? input.files[0].name
            : 'Belum ada berkas dipilih';
    });
});
</script>
@endpush