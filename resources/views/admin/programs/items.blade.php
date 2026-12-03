@extends('layouts.panel')
@section('title', 'Barang Program')
@section('heading', 'Barang Program: ' . $program->name)
@section('subheading', 'Barang yang dibawa ke program ini. Daftar, harga, dan stoknya berdiri sendiri — tidak terhubung ke produk online maupun POS kasir toko.')
@section('actions')
    <a href="{{ route('admin.programs.show', $program) }}" class="btn-press bg-white border border-forest/10 px-4 py-3 rounded-2xl text-sm font-bold"><i class="fa-solid fa-arrow-left mr-1"></i>Detail Program</a>
    @if ($program->isOpen())<a href="{{ route('admin.programs.pos', $program) }}" class="btn-press bg-hred text-white px-5 py-3 rounded-2xl text-sm font-extrabold"><i class="fa-solid fa-cash-register mr-1"></i>Buka Kasir Program</a>@endif
@endsection
@section('content')
<form method="POST" action="{{ route('admin.programs.items.store', $program) }}" enctype="multipart/form-data" class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm mb-6">@csrf
    <h3 class="font-display font-extrabold text-lg mb-4"><i class="fa-solid fa-plus text-hred mr-2"></i>Tambah Barang</h3>
    <div class="grid sm:grid-cols-2 lg:grid-cols-6 gap-3">
        <div class="lg:col-span-2"><label class="fm-label">Nama barang *</label><input name="name" value="{{ old('name') }}" class="fm-input" required></div>
        <div><label class="fm-label">Satuan *</label><input name="unit" value="{{ old('unit', 'pcs') }}" class="fm-input" required list="unitList"></div>
        <div><label class="fm-label">Harga (Rp) *</label><input name="price" type="number" min="0" value="{{ old('price') }}" class="fm-input font-num" required></div>
        <div><label class="fm-label">Jumlah dibawa *</label><input name="stock" type="number" min="0" value="{{ old('stock', 0) }}" class="fm-input font-num" required></div>
        <div><label class="fm-label">Foto (opsional)</label><input name="image" type="file" accept="image/*" class="block w-full text-[11px] file:mr-2 file:rounded-lg file:border-0 file:bg-lime file:px-3 file:py-2 file:font-bold file:text-forest"></div>
        <div class="lg:col-span-2"><input name="sku" value="{{ old('sku') }}" class="fm-input" placeholder="Kode / SKU (opsional)"></div>
        <div class="lg:col-span-2"><input name="barcode" value="{{ old('barcode') }}" class="fm-input" placeholder="Barcode (opsional, untuk scan kasir)"></div>
        <div class="lg:col-span-2 flex items-center justify-between gap-3"><label class="flex items-center gap-2 text-sm font-semibold"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" checked class="accent-forest w-4 h-4">Aktif dijual</label>
            <button class="btn-press bg-forest text-white px-7 py-3 rounded-2xl font-bold text-sm">Tambah Barang</button></div>
    </div>
    <datalist id="unitList"><option>pcs</option><option>kg</option><option>liter</option><option>pak</option><option>dus</option><option>botol</option><option>kaleng</option><option>bungkus</option></datalist>
</form>

<div class="bg-white rounded-[2rem] border border-forest/5 shadow-sm overflow-x-auto">
    <table class="w-full text-sm min-w-[860px]"><thead class="bg-cream text-[11px] uppercase tracking-wider text-slate-500"><tr><th class="text-left p-4">Barang</th><th class="text-right">Harga</th><th>Dibawa</th><th>Terjual</th><th>Sisa</th><th>Status</th><th></th></tr></thead><tbody class="divide-y divide-forest/5">
    @forelse ($items as $it)
        <tr class="hover:bg-cream/50"><td class="p-4"><div class="flex items-center gap-3"><img src="{{ $it['image'] }}" class="w-11 h-11 rounded-xl object-cover bg-cream" alt=""><div><b>{{ $it['name'] }}</b><p class="text-[11px] text-slate-400">{{ $it['unit'] }}{{ $it['sku'] ? ' · ' . $it['sku'] : '' }}{{ $it['barcode'] ? ' · ' . $it['barcode'] : '' }}</p></div></div></td>
            <td class="text-right font-num font-bold">@rp($it['price'])</td><td class="text-center font-num">{{ $it['brought'] }}</td><td class="text-center font-num">{{ $it['sold'] }}</td>
            <td class="text-center"><span class="px-3 py-1 rounded-full text-xs font-extrabold font-num {{ $it['stock'] < 1 ? 'bg-red-100 text-red-600' : ($it['stock'] <= 5 ? 'bg-orange-100 text-orange-600' : 'bg-emerald-100 text-emerald-700') }}">{{ $it['stock'] }}</span></td>
            <td class="text-center"><span class="text-[10px] font-extrabold px-2.5 py-1 rounded-full {{ $it['is_active'] ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-500' }}">{{ $it['is_active'] ? 'Aktif' : 'Nonaktif' }}</span></td>
            <td class="p-4 text-right whitespace-nowrap">
                <button type="button" class="btn-press bg-forest text-white text-xs font-bold px-3.5 py-2 rounded-xl" data-edit='@json($it)'><i class="fa-solid fa-pen mr-1"></i>Edit</button>
                <form method="POST" action="{{ route('admin.programs.items.destroy', [$program, $it['id']]) }}" class="inline" data-confirm="Hapus barang {{ $it['name'] }}? Bila sudah pernah terjual, barang hanya diarsipkan.">@csrf @method('DELETE')<button class="text-red-500 px-2" aria-label="Hapus"><i class="fa-solid fa-trash-can"></i></button></form></td></tr>
    @empty<tr><td colspan="7" class="p-10 text-center text-slate-400">Belum ada barang untuk program ini. Tambahkan barang yang dibawa ke bazar di atas.</td></tr>@endforelse</tbody></table>
</div>

{{-- Modal edit --}}
<div id="editModal" class="hidden fixed inset-0 z-[210] bg-forest/70 backdrop-blur-sm modal-bg p-3 overflow-y-auto">
    <form id="editForm" method="POST" enctype="multipart/form-data" class="bg-white rounded-[2rem] max-w-2xl mx-auto my-8 p-6 md:p-8 modal-card space-y-4">@csrf @method('PUT')
        <div class="flex items-center justify-between"><h3 class="font-display font-extrabold text-xl">Edit Barang</h3><button type="button" id="editClose" class="w-9 h-9 rounded-xl bg-cream" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button></div>
        <div class="grid sm:grid-cols-2 gap-3">
            <div class="sm:col-span-2"><label class="fm-label">Nama barang *</label><input name="name" id="eName" class="fm-input" required></div>
            <div><label class="fm-label">Satuan *</label><input name="unit" id="eUnit" class="fm-input" required></div>
            <div><label class="fm-label">Harga (Rp) *</label><input name="price" id="ePrice" type="number" min="0" class="fm-input font-num" required></div>
            <div><label class="fm-label">Stok saat ini *</label><input name="stock" id="eStock" type="number" min="0" class="fm-input font-num" required><p class="text-[11px] text-slate-500 mt-1">Mengubah angka ini dicatat sebagai penyesuaian stok.</p></div>
            <div><label class="fm-label">Ganti foto</label><input name="image" type="file" accept="image/*" class="block w-full text-[11px] file:mr-2 file:rounded-lg file:border-0 file:bg-lime file:px-3 file:py-2 file:font-bold file:text-forest"></div>
            <div><input name="sku" id="eSku" class="fm-input" placeholder="Kode / SKU"></div><div><input name="barcode" id="eBarcode" class="fm-input" placeholder="Barcode"></div>
            <label class="sm:col-span-2 flex items-center gap-2 text-sm font-semibold"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" id="eActive" value="1" class="accent-forest w-4 h-4">Aktif dijual di kasir</label>
        </div>
        <button class="btn-press w-full bg-hred text-white py-3.5 rounded-2xl font-extrabold">Simpan Perubahan</button>
    </form>
</div>
@endsection
@push('scripts')
<script>
(function () {
  const m = document.getElementById('editModal'), f = document.getElementById('editForm');
  const base = @json(url('/admin/program/' . $program->id . '/barang'));
  document.querySelectorAll('[data-edit]').forEach(b => b.addEventListener('click', () => {
    const d = JSON.parse(b.getAttribute('data-edit'));
    f.action = base + '/' + d.id;
    eName.value = d.name; eUnit.value = d.unit; ePrice.value = d.price; eStock.value = d.stock; eSku.value = d.sku || ''; eBarcode.value = d.barcode || ''; eActive.checked = !!d.is_active;
    m.classList.remove('hidden');
  }));
  document.getElementById('editClose').addEventListener('click', () => m.classList.add('hidden'));
})();
</script>
@endpush
