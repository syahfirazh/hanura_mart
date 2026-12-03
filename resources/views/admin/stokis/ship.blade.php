@extends('layouts.panel')
@section('title', 'Kirim Barang ke Stokis')
@section('heading', 'Kirim Barang dari DPC ke Stokis')
@section('subheading', 'Pengiriman langsung dari DPC ke gudang stokis tanpa proses pembayaran. Otomatis menerbitkan nomor invoice dan menambah stok stokis.')
@section('actions')
    <a href="{{ route('admin.stokis.index') }}" class="btn-press bg-white border border-forest/10 px-5 py-3 rounded-2xl text-sm font-bold">
        <i class="fa-solid fa-arrow-left mr-2"></i>Kembali ke Stokis
    </a>
@endsection

@section('content')
<form method="POST" action="{{ route('admin.stokis.ship.store') }}" class="space-y-6" id="dpcShipForm">
    @csrf
    <div class="grid lg:grid-cols-12 gap-6">
        <div class="lg:col-span-5 bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm space-y-4">
            <h3 class="font-display font-extrabold text-lg">Informasi Pengiriman DPC</h3>

            <div>
                <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-500 mb-1.5">Gudang / Stokis Tujuan</label>
                <select name="warehouse_id" class="fm-input w-full" required>
                    <option value="">-- Pilih Stokis / Gudang --</option>
                    @foreach ($warehouses as $wh)
                        <option value="{{ $wh->id }}" @selected((int) old('warehouse_id', $selectedWarehouse ?? 0) === (int) $wh->id)>
                            {{ $wh->name }} ({{ $wh->district?->name ?? '-' }}{{ $wh->dapil?->name ? ' · ' . $wh->dapil->name : '' }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-500 mb-1.5">Catatan Pengiriman (Opsional)</label>
                <textarea name="note" rows="3" class="fm-input w-full" placeholder="Contoh: Distribusi rutin tahap 1 dari DPC ke Stokis">{{ old('note') }}</textarea>
            </div>

            <div class="rounded-2xl bg-emerald-50 border border-emerald-200/80 p-4 text-xs text-emerald-900 space-y-1">
                <p class="font-extrabold uppercase tracking-wider">Administrasi Otomatis</p>
                <p>• Tidak memerlukan pembayaran tagihan.</p>
                <p>• Nomor invoice pengiriman otomatis diterbitkan saat disimpan.</p>
                <p>• Stok gudang stokis tujuan otomatis bertambah.</p>
            </div>

            <button type="submit" class="btn-press w-full bg-forest text-white py-3.5 px-5 rounded-2xl text-sm font-extrabold">
                <i class="fa-solid fa-file-invoice mr-2"></i>Kirim Barang & Terbitkan Invoice
            </button>
        </div>

        <div class="lg:col-span-7 bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm">
            <div class="flex items-center justify-between gap-3 mb-4">
                <div>
                    <h3 class="font-display font-extrabold text-lg">Daftar Barang Dikirim</h3>
                    <p class="text-xs text-slate-400">Isi jumlah (qty) pada barang yang akan dikirim ke stokis.</p>
                </div>
                <button type="button" id="addShipRow" class="btn-press bg-cream text-forest px-4 py-2 rounded-xl text-xs font-bold border border-forest/10">
                    <i class="fa-solid fa-plus mr-1"></i>Tambah Baris
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm min-w-[540px]" id="shipItemsTable">
                    <thead class="bg-cream text-[11px] uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="text-left p-3">Produk / Barang</th>
                            <th class="text-center p-3 w-32">Jumlah (Qty)</th>
                            <th class="p-3 w-14"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-forest/5" id="shipItemsBody">
                        @php($oldItems = old('items', [['id' => $products->first()?->id, 'qty' => 1]]))
                        @foreach ($oldItems as $idx => $item)
                            <tr class="ship-row">
                                <td class="p-2.5">
                                    <select name="items[{{ $idx }}][id]" class="fm-input w-full" required>
                                        <option value="">-- Pilih Barang --</option>
                                        @foreach ($products as $p)
                                            <option value="{{ $p->id }}" @selected((int) ($item['id'] ?? 0) === (int) $p->id)>
                                                {{ $p->name }} ({{ $p->unit }})
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="p-2.5">
                                    <input type="number" name="items[{{ $idx }}][qty]" value="{{ (int) ($item['qty'] ?? 1) }}" min="1" max="1000000" class="fm-input w-full text-center font-num" required>
                                </td>
                                <td class="p-2.5 text-center">
                                    <button type="button" class="remove-row text-slate-400 hover:text-hred px-2 py-1" title="Hapus baris">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</form>

<div class="mt-8 bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm overflow-x-auto">
    <h3 class="font-display font-extrabold text-lg mb-4">Riwayat Invoice Pengiriman DPC ke Stokis</h3>
    <table class="w-full text-sm min-w-[720px]">
        <thead class="bg-cream text-[11px] uppercase tracking-wider text-slate-500">
            <tr>
                <th class="text-left p-3.5">No. Invoice</th>
                <th class="text-left p-3.5">Gudang / Stokis Tujuan</th>
                <th class="text-center p-3.5">Total Qty</th>
                <th class="text-left p-3.5">Status</th>
                <th class="text-left p-3.5">Tanggal</th>
                <th class="text-right p-3.5">Invoice</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-forest/5">
            @forelse ($recentShipments as $tx)
                <tr class="hover:bg-cream/50">
                    <td class="p-3.5 font-bold font-num">{{ $tx->number }}</td>
                    <td class="p-3.5 font-semibold">{{ $tx->warehouse?->name ?? '-' }}</td>
                    <td class="p-3.5 text-center font-num">{{ \App\Support\Fmt::num($tx->total_qty) }}</td>
                    <td class="p-3.5">
                        <span class="text-[10px] font-extrabold px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-700">
                            Diterima Stokis (Tanpa Bayar)
                        </span>
                    </td>
                    <td class="p-3.5 text-xs font-num text-slate-500">{{ $tx->created_at?->format('d/m/Y H:i') }}</td>
                    <td class="p-3.5 text-right whitespace-nowrap">
                        <a href="{{ route('admin.gudang.doc', $tx) }}" target="_blank" class="text-xs font-bold text-deep hover:underline mr-3">Lihat / Cetak</a>
                        <a href="{{ route('admin.gudang.doc.pdf', $tx) }}" class="text-xs font-bold text-amber-700 hover:underline">PDF</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="p-8 text-center text-slate-400">Belum ada pengiriman barang dari DPC ke Stokis.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const tbody = document.getElementById('shipItemsBody');
    const addBtn = document.getElementById('addShipRow');
    if (!tbody || !addBtn) return;

    const productOptionsHtml = `@foreach ($products as $p)<option value="{{ $p->id }}">{{ e($p->name) }} ({{ e($p->unit) }})</option>@endforeach`;
    let rowIndex = tbody.querySelectorAll('.ship-row').length;

    addBtn.addEventListener('click', function () {
        const tr = document.createElement('tr');
        tr.className = 'ship-row';
        tr.innerHTML = `
            <td class="p-2.5">
                <select name="items[${rowIndex}][id]" class="fm-input w-full" required>
                    <option value="">-- Pilih Barang --</option>
                    ${productOptionsHtml}
                </select>
            </td>
            <td class="p-2.5">
                <input type="number" name="items[${rowIndex}][qty]" value="1" min="1" max="1000000" class="fm-input w-full text-center font-num" required>
            </td>
            <td class="p-2.5 text-center">
                <button type="button" class="remove-row text-slate-400 hover:text-hred px-2 py-1" title="Hapus baris">
                    <i class="fa-solid fa-trash"></i>
                </button>
            </td>
        `;
        tbody.appendChild(tr);
        rowIndex++;
    });

    tbody.addEventListener('click', function (e) {
        const btn = e.target.closest('.remove-row');
        if (!btn) return;
        const rows = tbody.querySelectorAll('.ship-row');
        if (rows.length <= 1) return;
        btn.closest('.ship-row').remove();
    });
});
</script>
@endsection