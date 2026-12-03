@extends('layouts.panel')
@php($isEdit = $product->exists)
@section('title', $isEdit ? 'Edit Produk' : 'Tambah Produk')
@section('heading', $isEdit ? 'Edit Produk' : 'Tambah Produk Baru')
@section('subheading', 'Lengkapi data produk. Kolom bertanda * wajib diisi.')
@section('actions')<a href="{{ route('admin.products.index') }}" class="btn-press bg-white border border-forest/10 px-5 py-3 rounded-2xl text-sm font-bold"><i class="fa-solid fa-arrow-left mr-2"></i>Kembali</a>@endsection

@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ $isEdit ? route('admin.products.update', $product) : route('admin.products.store') }}" class="grid lg:grid-cols-3 gap-6">
    @csrf @if ($isEdit) @method('PUT') @endif

    <div class="lg:col-span-2 bg-white rounded-[2rem] p-6 md:p-8 border border-forest/5 shadow-sm space-y-5">
        <div><label class="fm-label">Nama Produk *</label><input name="name" required maxlength="150" value="{{ old('name', $product->name) }}" class="fm-input" placeholder="mis. Beras Premium 5 kg"></div>
        <div class="grid sm:grid-cols-2 gap-5">
            <div><label class="fm-label">Kategori *</label><select name="category_id" required class="fm-input"><option value="">Pilih kategori</option>
                @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $product->category_id) == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
            <div><label class="fm-label">SKU <span class="normal-case font-medium text-slate-400">(kosongkan = otomatis)</span></label><input name="sku" maxlength="40" value="{{ old('sku', $product->sku) }}" class="fm-input font-num"></div>
        </div>
        <div><label class="fm-label">Deskripsi</label><textarea name="description" rows="4" maxlength="3000" class="fm-input" placeholder="Keterangan produk">{{ old('description', $product->description) }}</textarea></div>
        <div class="grid sm:grid-cols-3 gap-5">
            <div><label class="fm-label">Harga Jual (Rp) *</label><input name="price" type="number" min="0" required value="{{ old('price', $product->price) }}" class="fm-input font-num"></div>
            <div><label class="fm-label">Harga Diskon (Rp)</label><input name="discount_price" type="number" min="0" value="{{ old('discount_price', $product->discount_price) }}" class="fm-input font-num" placeholder="Opsional"></div>
            <div><label class="fm-label">Barcode <span class="normal-case font-medium text-slate-400">(opsional, untuk scan POS)</span></label><input name="barcode" maxlength="40" value="{{ old('barcode', $product->barcode) }}" class="fm-input font-num"></div>
        </div>
        <div class="grid sm:grid-cols-3 gap-5">
            <div><label class="fm-label">Stok *</label><input name="stock" type="number" min="0" required value="{{ old('stock', $product->stock ?? 0) }}" class="fm-input font-num"></div>
            <div><label class="fm-label">Batas Stok Menipis *</label><input name="min_stock" type="number" min="0" required value="{{ old('min_stock', $product->min_stock ?? 10) }}" class="fm-input font-num"></div>
            <div><label class="fm-label">Satuan *</label><input name="unit" list="units" required maxlength="30" value="{{ old('unit', $product->unit ?? 'pcs') }}" class="fm-input">
                <datalist id="units">@foreach (['pcs','kg','gram','liter','ml','botol','pouch','kaleng','dus','pak','tray','karung'] as $u)<option value="{{ $u }}">@endforeach</datalist></div>
        </div>
    </div>

    <div class="space-y-6">
        <div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm">
            <label class="fm-label">Foto Produk <span id="pacPhotoRequired" class="text-hred {{ old('sell_pac', $product->sell_pac) ? '' : 'hidden' }}">* (Wajib untuk PAC)</span></label>
            <img id="imgPreview" src="{{ $product->image_url }}" class="w-full aspect-square object-cover rounded-2xl bg-cream mb-4" alt="">
            <input type="file" name="image" accept="image/png,image/jpeg,image/webp" class="block w-full text-xs file:mr-3 file:rounded-xl file:border-0 file:bg-lime file:px-4 file:py-2.5 file:font-bold file:text-forest hover:file:bg-sage"
                onchange="if(this.files[0]){document.getElementById('imgPreview').src=URL.createObjectURL(this.files[0])}">
            <p class="text-[11px] text-slate-400 mt-2">JPG/PNG/WEBP, maksimal 2 MB. Wajib diisi untuk produk khusus PAC.</p>
        </div>
        <div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm space-y-4">
            <label class="flex items-center justify-between cursor-pointer"><span class="font-bold text-sm">Produk aktif<span class="block text-[11px] font-medium text-slate-400">Master switch: nonaktif = tidak dijual di mana pun</span></span>
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active)) class="w-5 h-5 accent-forest"></label>
            <label class="flex items-center justify-between cursor-pointer"><span class="font-bold text-sm">Dijual online (umum)<span class="block text-[11px] font-medium text-slate-400">Tampil di katalog umum</span></span>
                <input id="sellOnlineInput" type="checkbox" name="sell_online" value="1" @checked(old('sell_online', $product->sell_online ?? true)) class="w-5 h-5 accent-forest"></label>
            <label class="flex items-center justify-between cursor-pointer"><span class="font-bold text-sm">Khusus PAC (borongan)<span class="block text-[11px] font-medium text-slate-400">Terpisah dari katalog umum; wajib foto produk</span></span>
                <input id="sellPacInput" type="checkbox" name="sell_pac" value="1" @checked(old('sell_pac', $product->sell_pac ?? false)) class="w-5 h-5 accent-forest"></label>
            <label class="flex items-center justify-between cursor-pointer"><span class="font-bold text-sm">Dijual offline (POS)<span class="block text-[11px] font-medium text-slate-400">Tampil di kasir</span></span>
                <input type="checkbox" name="sell_offline" value="1" @checked(old('sell_offline', $product->sell_offline ?? true)) class="w-5 h-5 accent-forest"></label>
            <label class="flex items-center justify-between cursor-pointer"><span class="font-bold text-sm">Produk unggulan<span class="block text-[11px] font-medium text-slate-400">Disorot di landing page</span></span>
                <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured)) class="w-5 h-5 accent-forest"></label>
        </div>
        <button class="btn-press w-full bg-forest text-white py-4 rounded-2xl font-extrabold hover:bg-deep"><i class="fa-solid fa-floppy-disk mr-2"></i>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Produk' }}</button>
    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
  const pacChk = document.getElementById('sellPacInput');
  const onlineChk = document.getElementById('sellOnlineInput');
  const reqBadge = document.getElementById('pacPhotoRequired');
  if (!pacChk) return;
  const syncPac = () => {
    const isPac = pacChk.checked;
    if (reqBadge) reqBadge.classList.toggle('hidden', !isPac);
    if (isPac && onlineChk) {
      onlineChk.checked = false;
    }
  };
  pacChk.addEventListener('change', syncPac);
  syncPac();
})();
</script>
@endpush