{{-- Promo khusus program (admin). Variabel: $program, $promos (array), $items (barang program) --}}
<div class="bg-white rounded-[2rem] border border-forest/5 shadow-sm p-6">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-1"><h3 class="font-display font-extrabold text-lg"><i class="fa-solid fa-percent text-hred mr-2"></i>Promo Program</h3>
        @if ($program->isOpen())<a href="{{ route('admin.programs.pos', $program) }}" class="text-xs font-bold text-deep hover:underline">Atur juga dari layar kasir →</a>@endif</div>
    <p class="text-xs text-slate-500 mb-4">Promo hanya untuk <b>barang program ini</b> dan hanya berlaku di kasir program (tidak memengaruhi produk toko, POS biasa, atau program lain). Satu promo per barang.</p>
    <form method="POST" action="{{ route('admin.programs.promos.store', $program) }}" class="grid sm:grid-cols-12 gap-3 bg-cream rounded-2xl p-4 mb-5">@csrf
        <div class="sm:col-span-5"><label class="fm-label">Barang program</label><select name="program_item_id" class="fm-input" required><option value="">— pilih barang —</option>@foreach (collect($items)->where('is_active', true) as $p)<option value="{{ $p['id'] }}">{{ $p['name'] }} ({{ \App\Support\Fmt::rp($p['price']) }})</option>@endforeach</select></div>
        <div class="sm:col-span-3"><label class="fm-label">Jenis</label><select name="type" class="fm-input"><option value="percent">Persen (%)</option><option value="nominal">Nominal (Rp)</option></select></div>
        <div class="sm:col-span-2"><label class="fm-label">Nilai</label><input type="number" min="1" name="value" class="fm-input font-num" required></div>
        <div class="sm:col-span-2 flex items-end"><button class="btn-press w-full bg-forest text-white py-3 rounded-2xl font-bold text-sm">Tambah</button></div>
        <div class="sm:col-span-12"><input name="note" class="fm-input" maxlength="150" placeholder="Catatan (opsional)"></div>
    </form>
    <div class="overflow-x-auto"><table class="w-full text-sm min-w-[640px]"><thead class="text-[11px] uppercase text-slate-400"><tr><th class="text-left py-2">Barang</th><th>Jenis / Nilai</th><th class="text-right">Harga Promo</th><th>Status</th><th></th></tr></thead><tbody class="divide-y divide-forest/5">
    @forelse ($promos as $r)
        <tr><td class="py-3 font-bold">{{ $r['product'] }}<p class="text-[11px] font-normal text-slate-400">{{ $r['note'] }}</p></td>
            <td class="text-center">
                <form method="POST" action="{{ route('admin.programs.promos.update', [$program, $r['id']]) }}" class="inline-flex gap-1.5 items-center">@csrf @method('PUT')
                    <select name="type" class="fm-input !py-1.5 !w-28 text-xs"><option value="percent" @selected($r['type'] === 'percent')>Persen</option><option value="nominal" @selected($r['type'] === 'nominal')>Nominal</option></select>
                    <input name="value" type="number" min="1" value="{{ $r['value'] }}" class="fm-input !py-1.5 !w-24 text-xs font-num"><input type="hidden" name="note" value="{{ $r['note'] }}">
                    <button class="btn-press bg-forest text-white text-[11px] font-bold px-3 py-2 rounded-lg">Simpan</button></form></td>
            <td class="text-right font-num"><s class="text-xs text-slate-400">@rp($r['price'])</s> <b>@rp($r['promo_price'])</b></td>
            <td class="text-center"><form method="POST" action="{{ route('admin.programs.promos.toggle', [$program, $r['id']]) }}">@csrf<button class="text-[10px] font-extrabold px-2.5 py-1 rounded-full {{ $r['is_active'] ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-500' }}">{{ $r['is_active'] ? 'Aktif' : 'Nonaktif' }}</button></form></td>
            <td class="text-right"><form method="POST" action="{{ route('admin.programs.promos.destroy', [$program, $r['id']]) }}" data-confirm="Hapus promo ini?">@csrf @method('DELETE')<button class="text-red-500 text-xs font-bold px-2" aria-label="Hapus"><i class="fa-solid fa-trash-can"></i></button></form></td></tr>
    @empty<tr><td colspan="5" class="py-6 text-center text-slate-400">Belum ada promo untuk program ini. Tambahkan barang program terlebih dahulu bila daftar barang masih kosong.</td></tr>@endforelse</tbody></table></div>
</div>
