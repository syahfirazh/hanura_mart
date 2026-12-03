@extends('layouts.panel')
@section('title', 'Manajemen Stok')
@section('heading', 'Manajemen Stok Gudang')
@section('subheading', 'Anda hanya dapat melihat & mengubah stok gudang Anda sendiri.')
@section('content')

<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <form class="flex gap-2">
        <input name="q" value="{{ request('q') }}" placeholder="Cari produk…" class="fm-input max-w-sm">
        <button class="btn-press bg-forest text-white px-6 rounded-2xl font-bold">Cari</button>
    </form>
    <div class="flex flex-wrap items-center gap-3">
        @include('partials.per-page', ['id' => 'stokis_stock_products'])
        <button type="button" onclick="openAddProductModal()" class="btn-press bg-forest text-white px-5 py-3 rounded-2xl font-bold text-sm">
            + Tambah Barang
        </button>
    </div>
</div>

<div class="bg-white rounded-[2rem] border border-forest/5 shadow-sm overflow-x-auto">
    <table class="w-full text-sm min-w-[760px]">
        <thead class="bg-cream text-[11px] uppercase tracking-wider text-slate-500">
            <tr>
                <th class="text-left p-4">Produk</th>
                <th>Stok Gudang</th>
                <th>Barang Masuk / Keluar / Set</th>
                <th class="text-right p-4">Aksi Barang</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-forest/5">
            @foreach ($products as $p)
            @php
                $productPayload = [
                    'id'             => $p->id,
                    'name'           => $p->name,
                    'category_id'    => $p->category_id,
                    'unit'           => $p->unit,
                    'price'          => $p->price ?? 0,
                    'discount_price' => $p->discount_price,
                    'min_stock'      => $p->min_stock ?? 0,
                    'sku'            => $p->sku ?? '',
                    'barcode'        => $p->barcode ?? '',
                    'description'    => $p->description ?? '',
                ];
            @endphp
            <tr>
                <td class="p-4">
                    <div class="flex items-center gap-3">
                        <img src="{{ $p->image_url }}" class="w-10 h-10 rounded-xl object-cover" alt="">
                        <div>
                            <b>{{ $p->name }}</b>
                            <p class="text-xs text-slate-400">{{ $p->category?->name ?? '-' }} · {{ $p->unit }}</p>
                        </div>
                    </div>
                </td>
                <td class="text-center font-num font-extrabold text-lg">{{ $stocks[$p->id] ?? 0 }}</td>
                <td class="p-3">
                    <form method="POST" action="{{ route('stokis.stock.adjust', $p) }}" class="flex gap-1.5 items-center justify-center">
                        @csrf
                        <select name="type" class="fm-input !py-2 !w-24 text-xs">
                            <option value="in">Masuk</option>
                            <option value="out">Keluar</option>
                            <option value="set">Set</option>
                        </select>
                        <input name="quantity" type="number" min="0" required class="fm-input !py-2 !w-24 font-num text-xs" placeholder="Qty">
                        <input name="note" class="fm-input !py-2 text-xs hidden md:block" placeholder="Catatan" maxlength="200">
                        <button class="btn-press bg-forest text-white text-xs font-bold px-3 py-2 rounded-xl">OK</button>
                    </form>
                </td>
                <td class="p-4 text-right whitespace-nowrap">
                    <button type="button"
                        data-product='@json($productPayload)'
                        onclick="openEditProductModal(this)"
                        class="text-xs font-bold px-3 py-1.5 rounded-xl border border-forest/15 text-slate-700 hover:bg-cream">
                        Edit
                    </button>
                    <form method="POST" action="{{ route('stokis.stock.products.destroy', $p) }}" class="inline" onsubmit="return confirm('Hapus barang ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-xs font-bold px-3 py-1.5 rounded-xl border border-red-200 text-red-600 hover:bg-red-50">
                            Hapus
                        </button>
                    </form>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

<div class="mt-5">{{ $products->links() }}</div>

<div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm mt-6 overflow-x-auto">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
        <h3 class="font-display font-extrabold text-lg">Riwayat Stok Gudang</h3>
        @include('partials.per-page', ['id' => 'stokis_stock_movements'])
    </div>
    <table class="w-full text-sm min-w-[560px]">
        <thead class="text-[11px] uppercase text-slate-400">
            <tr>
                <th class="text-left py-2">Waktu</th>
                <th class="text-left">Produk</th>
                <th>Jenis</th>
                <th class="text-right">Perubahan</th>
                <th class="text-right">Sisa</th>
                <th class="text-left pl-4">Catatan</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-forest/5">
            @forelse ($movements as $m)
            <tr>
                <td class="py-2 font-num text-xs">{{ $m->created_at->format('d/m H:i') }}</td>
                <td class="font-bold">{{ $m->product?->name }}</td>
                <td class="text-center text-xs">{{ $m->type_label }}</td>
                <td class="text-right font-num font-bold {{ $m->quantity < 0 ? 'text-red-500' : 'text-emerald-600' }}">{{ $m->quantity > 0 ? '+' : '' }}{{ $m->quantity }}</td>
                <td class="text-right font-num">{{ $m->stock_after }}</td>
                <td class="pl-4 text-xs text-slate-500">{{ $m->note }}</td>
            </tr>
            @empty
            <tr><td colspan="6" class="py-6 text-center text-slate-400">Belum ada pergerakan stok.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $movements->links() }}</div>
</div>

{{-- Modal Tambah Barang --}}
<div id="addProductModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 p-4">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-display font-extrabold text-lg">Tambah Barang Gudang</h3>
            <button type="button" onclick="closeModal('addProductModal')" class="text-slate-400 hover:text-slate-700 font-bold">✕</button>
        </div>
        <form method="POST" action="{{ route('stokis.stock.products.store') }}" enctype="multipart/form-data" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-bold mb-1">Nama Barang</label>
                <input name="name" required class="fm-input w-full" placeholder="Contoh: Beras Medium 5kg">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold mb-1">Kategori</label>
                    <select name="category_id" required class="fm-input w-full">
                        @foreach ($categories as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Satuan</label>
                    <input name="unit" required class="fm-input w-full" placeholder="pcs / kg / sak">
                </div>
            </div>
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-bold mb-1">Stok Awal</label>
                    <input name="initial_qty" type="number" min="0" value="0" class="fm-input w-full font-num">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Harga</label>
                    <input name="price" type="number" min="0" value="0" class="fm-input w-full font-num">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Min. Stok</label>
                    <input name="min_stock" type="number" min="0" value="0" class="fm-input w-full font-num">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold mb-1">SKU (Opsional)</label>
                    <input name="sku" class="fm-input w-full">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Barcode (Opsional)</label>
                    <input name="barcode" class="fm-input w-full">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">Deskripsi (Opsional)</label>
                <input name="description" class="fm-input w-full" maxlength="1000">
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">Catatan Stok Awal (Opsional)</label>
                <input name="note" class="fm-input w-full" maxlength="200">
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">Foto Produk (Opsional)</label>
                <input name="image" type="file" accept="image/*" class="fm-input w-full text-xs">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('addProductModal')" class="px-4 py-2 rounded-xl border text-xs font-bold">Batal</button>
                <button type="submit" class="btn-press bg-forest text-white px-5 py-2 rounded-xl text-xs font-bold">Simpan Barang</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Edit Barang --}}
<div id="editProductModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 p-4">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-display font-extrabold text-lg">Edit Barang Gudang</h3>
            <button type="button" onclick="closeModal('editProductModal')" class="text-slate-400 hover:text-slate-700 font-bold">✕</button>
        </div>
        <form id="editProductForm" method="POST" action="" enctype="multipart/form-data" class="space-y-3">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-bold mb-1">Nama Barang</label>
                <input id="edit_name" name="name" required class="fm-input w-full">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold mb-1">Kategori</label>
                    <select id="edit_category_id" name="category_id" required class="fm-input w-full">
                        @foreach ($categories as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Satuan</label>
                    <input id="edit_unit" name="unit" required class="fm-input w-full">
                </div>
            </div>
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-bold mb-1">Harga</label>
                    <input id="edit_price" name="price" type="number" min="0" class="fm-input w-full font-num">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Min. Stok</label>
                    <input id="edit_min_stock" name="min_stock" type="number" min="0" class="fm-input w-full font-num">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">SKU</label>
                    <input id="edit_sku" name="sku" class="fm-input w-full">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold mb-1">Barcode</label>
                    <input id="edit_barcode" name="barcode" class="fm-input w-full">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Deskripsi</label>
                    <input id="edit_description" name="description" class="fm-input w-full">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">Ganti Foto Produk (Opsional)</label>
                <input name="image" type="file" accept="image/*" class="fm-input w-full text-xs">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('editProductModal')" class="px-4 py-2 rounded-xl border text-xs font-bold">Batal</button>
                <button type="submit" class="btn-press bg-forest text-white px-5 py-2 rounded-xl text-xs font-bold">Update Barang</button>
            </div>
        </form>
    </div>
</div>

<script>
function openAddProductModal() {
    const el = document.getElementById('addProductModal');
    el.classList.remove('hidden');
    el.classList.add('flex');
}
function openEditProductModal(btn) {
    const p = JSON.parse(btn.dataset.product || '{}');
    const form = document.getElementById('editProductForm');
    form.action = `/stokis/stok/produk/${p.id}`;
    document.getElementById('edit_name').value = p.name || '';
    document.getElementById('edit_category_id').value = p.category_id || '';
    document.getElementById('edit_unit').value = p.unit || '';
    document.getElementById('edit_price').value = p.price ?? 0;
    document.getElementById('edit_min_stock').value = p.min_stock ?? 0;
    document.getElementById('edit_sku').value = p.sku || '';
    document.getElementById('edit_barcode').value = p.barcode || '';
    document.getElementById('edit_description').value = p.description || '';
    const el = document.getElementById('editProductModal');
    el.classList.remove('hidden');
    el.classList.add('flex');
}
function closeModal(id) {
    const el = document.getElementById(id);
    el.classList.add('hidden');
    el.classList.remove('flex');
}
</script>
@endsection