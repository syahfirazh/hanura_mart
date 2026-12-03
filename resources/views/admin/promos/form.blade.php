@extends('layouts.panel')
@php($isEdit = $promo->exists)
@section('title', $isEdit ? 'Edit Promo' : 'Buat Promo')
@section('heading', $isEdit ? 'Edit Promo' : 'Buat Promo Baru')
@section('actions')<a href="{{ route('admin.promos.index') }}" class="btn-press bg-white border border-forest/10 px-5 py-3 rounded-2xl text-sm font-bold"><i class="fa-solid fa-arrow-left mr-2"></i>Kembali</a>@endsection

@section('content')
<form method="POST" action="{{ $isEdit ? route('admin.promos.update', $promo) : route('admin.promos.store') }}" class="grid lg:grid-cols-5 gap-6">
    @csrf @if ($isEdit) @method('PUT') @endif
    <div class="lg:col-span-2 bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm space-y-4 h-fit">
        <div><label class="fm-label">Nama Promo *</label><input name="name" required maxlength="120" value="{{ old('name', $promo->name) }}" class="fm-input"></div>
        <div><label class="fm-label">Target Promo *</label>
            <select name="audience" class="fm-input">
                <option value="general" @selected(old('audience', $promo->audience ?? 'general') === 'general')>Umum / Toko</option>
                <option value="pac" @selected(old('audience', $promo->audience ?? 'general') === 'pac')>Khusus PAC (Borongan)</option>
            </select>
        </div>
        <div><label class="fm-label">Deskripsi</label><textarea name="description" rows="2" maxlength="500" class="fm-input">{{ old('description', $promo->description) }}</textarea></div>
        <div class="grid grid-cols-2 gap-3">
            <div><label class="fm-label">Tipe Diskon</label><select name="type" class="fm-input"><option value="percent" @selected(old('type', $promo->type) === 'percent')>Persentase (%)</option><option value="nominal" @selected(old('type', $promo->type) === 'nominal')>Nominal (Rp)</option></select></div>
            <div><label class="fm-label">Nilai *</label><input name="value" type="number" min="1" required value="{{ old('value', $promo->value) }}" class="fm-input font-num"></div>
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div><label class="fm-label">Mulai</label><input name="starts_at" type="date" value="{{ old('starts_at', $promo->starts_at?->format('Y-m-d')) }}" class="fm-input"></div>
            <div><label class="fm-label">Berakhir</label><input name="ends_at" type="date" value="{{ old('ends_at', $promo->ends_at?->format('Y-m-d')) }}" class="fm-input"></div>
        </div>
        <label class="flex items-center justify-between cursor-pointer bg-cream rounded-2xl p-4"><span class="font-bold text-sm">Promo aktif</span><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $promo->is_active)) class="w-5 h-5 accent-forest"></label>
        <button class="btn-press w-full bg-forest text-white py-4 rounded-2xl font-extrabold"><i class="fa-solid fa-floppy-disk mr-2"></i>Simpan Promo</button>
    </div>

    <div class="lg:col-span-3 bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm">
        <div class="flex flex-wrap justify-between items-center gap-3 mb-4"><h2 class="font-display font-extrabold text-lg">Produk yang Mendapat Promo *</h2>
            <input id="prodSearch" placeholder="Cari produk…" class="fm-input max-w-[220px] !py-2"></div>
        <div id="prodList" class="grid sm:grid-cols-2 gap-2.5 max-h-[28rem] overflow-y-auto pr-1">
            @php($sel = collect(old('product_ids', $selected))->map(fn ($v) => (int) $v)->all())
            @foreach ($products as $p)
                <label data-name="{{ strtolower($p->name) }}" class="flex items-center gap-3 p-3 rounded-2xl border border-forest/10 hover:bg-lime/20 cursor-pointer has-[:checked]:bg-lime/40 has-[:checked]:border-deep">
                    <input type="checkbox" name="product_ids[]" value="{{ $p->id }}" @checked(in_array($p->id, $sel)) class="w-5 h-5 accent-forest">
                    <img src="{{ $p->image_url }}" class="w-10 h-10 rounded-lg object-cover" alt="">
                    <span class="min-w-0"><b class="text-sm block truncate">{{ $p->name }}</b><span class="text-[11px] text-slate-500 font-num">@rp($p->price)</span></span>
                </label>
            @endforeach
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
document.getElementById('prodSearch').addEventListener('input', function () {
  const q = this.value.toLowerCase();
  document.querySelectorAll('#prodList label').forEach(l => l.classList.toggle('hidden', q && !l.dataset.name.includes(q)));
});
</script>
@endpush