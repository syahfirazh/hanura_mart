{{-- Laporan satu Program (tanpa grafik). Variabel: $program, $s (ringkasan), $orders (paginator), $viewer = admin|owner --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    @foreach ([['Total Pendapatan', \App\Support\Fmt::rp($s['revenue']), 'fa-sack-dollar', 'bg-gradient-to-br from-violet-700 to-violet-900 text-white'], ['Jumlah Transaksi', \App\Support\Fmt::num($s['transactions']), 'fa-receipt', 'bg-white'], ['Produk Terjual (qty)', \App\Support\Fmt::num($s['items_sold']), 'fa-box', 'bg-white'], ['Rata-rata / Transaksi', \App\Support\Fmt::rp($s['avg']), 'fa-calculator', 'bg-white']] as [$t, $v, $ic, $c])
        <div class="rounded-[1.75rem] p-5 border border-forest/5 shadow-sm {{ $c }}"><div class="flex justify-between"><p class="text-[11px] font-extrabold uppercase tracking-wider opacity-70">{{ $t }}</p><i class="fa-solid {{ $ic }} opacity-60"></i></div><p class="font-display font-extrabold text-2xl mt-3 font-num">{{ $v }}</p></div>
    @endforeach
</div>
<div class="grid md:grid-cols-4 gap-4 mt-4">
    <div class="bg-white rounded-[1.75rem] p-5 border border-forest/5 shadow-sm"><p class="text-xs font-bold text-slate-500"><i class="fa-solid fa-money-bill-wave text-emerald-600 mr-1"></i>Tunai</p><p class="font-num font-extrabold text-lg mt-1">@rp($s['cash']['revenue'])</p><p class="text-[11px] text-slate-400">{{ $s['cash']['tx'] }} transaksi</p></div>
    <div class="bg-white rounded-[1.75rem] p-5 border border-forest/5 shadow-sm"><p class="text-xs font-bold text-slate-500"><i class="fa-solid fa-qrcode text-violet-600 mr-1"></i>QRIS</p><p class="font-num font-extrabold text-lg mt-1">@rp($s['qris']['revenue'])</p><p class="text-[11px] text-slate-400">{{ $s['qris']['tx'] }} transaksi</p></div>
    <div class="bg-white rounded-[1.75rem] p-5 border border-forest/5 shadow-sm"><p class="text-xs font-bold text-slate-500"><i class="fa-solid fa-tags text-amber-600 mr-1"></i>Total Diskon/Promo</p><p class="font-num font-extrabold text-lg mt-1">@rp($s['discount'])</p><p class="text-[11px] text-slate-400">{{ $s['product_kinds'] }} jenis produk laku</p></div>
    <div class="bg-white rounded-[1.75rem] p-5 border border-forest/5 shadow-sm"><p class="text-xs font-bold text-slate-500"><i class="fa-solid fa-clock text-sky-600 mr-1"></i>Transaksi Pertama – Terakhir</p><p class="font-num font-bold text-sm mt-1">{{ $s['first_at']?->format('d/m/Y H:i') ?? '-' }}</p><p class="font-num font-bold text-sm">{{ $s['last_at']?->format('d/m/Y H:i') ?? '-' }}</p>
        @if ($s['pending'] || $s['failed'])<p class="text-[11px] text-slate-400 mt-1">Tidak lunas: {{ $s['failed'] }} · menunggu: {{ $s['pending'] }}</p>@endif</div>
</div>

<div class="grid lg:grid-cols-3 gap-6 mt-6">
    <div class="lg:col-span-2 bg-white rounded-[2rem] border border-forest/5 shadow-sm overflow-x-auto">
        <div class="p-6 pb-2"><h3 class="font-display font-extrabold text-lg">Rincian Produk Terjual</h3></div>
        <table class="w-full text-sm min-w-[520px]"><thead class="bg-cream text-[11px] uppercase tracking-wider text-slate-500"><tr><th class="text-left p-4">Produk</th><th>Terjual</th><th class="text-right">Diskon</th><th class="text-right p-4">Pendapatan</th></tr></thead><tbody class="divide-y divide-forest/5">
        @forelse ($s['products'] as $p)<tr class="hover:bg-cream/50"><td class="p-4 font-bold">{{ $p->product_name }}</td><td class="text-center font-num">{{ $p->qty }} {{ $p->unit }}</td><td class="text-right font-num text-slate-500">@rp($p->discount)</td><td class="p-4 text-right font-num font-bold">@rp($p->revenue)</td></tr>
        @empty<tr><td colspan="4" class="p-8 text-center text-slate-400">Belum ada produk terjual pada program ini.</td></tr>@endforelse</tbody>
        @if ($s['products']->count())<tfoot><tr class="bg-violet-50 font-extrabold"><td class="p-4">TOTAL</td><td class="text-center font-num">{{ $s['items_sold'] }}</td><td class="text-right font-num">@rp($s['discount'])</td><td class="p-4 text-right font-num">@rp($s['revenue'])</td></tr></tfoot>@endif</table>
    </div>
    <div class="bg-white rounded-[2rem] border border-forest/5 shadow-sm p-6"><h3 class="font-display font-extrabold text-lg mb-3">Per Kasir</h3>
        @forelse ($s['cashiers'] as $c)<div class="flex items-center justify-between py-2.5 border-b border-forest/5 last:border-0"><div><p class="font-bold text-sm">{{ $c->name ?? 'Tidak diketahui' }}</p><p class="text-[11px] text-slate-400">{{ $c->tx }} transaksi</p></div><b class="font-num text-sm">@rp($c->revenue)</b></div>@empty<p class="text-sm text-slate-400">Belum ada transaksi.</p>@endforelse</div>
</div>

<div class="bg-white rounded-[2rem] border border-forest/5 shadow-sm overflow-x-auto mt-6">
    <div class="p-6 pb-2"><h3 class="font-display font-extrabold text-lg"><i class="fa-solid fa-boxes-stacked text-hred mr-1"></i>Barang Program: Dibawa, Terjual, Sisa</h3><p class="text-xs text-slate-500">Barang khusus program ini (terpisah dari produk toko).</p></div>
    <table class="w-full text-sm min-w-[560px]"><thead class="bg-cream text-[11px] uppercase tracking-wider text-slate-500"><tr><th class="text-left p-4">Barang</th><th class="text-right">Harga</th><th>Dibawa</th><th>Terjual</th><th class="p-4">Sisa</th></tr></thead><tbody class="divide-y divide-forest/5">
    @forelse ($s['stock'] as $r)<tr class="hover:bg-cream/50"><td class="p-4 font-bold">{{ $r->name }} <span class="text-[11px] font-normal text-slate-400">{{ $r->unit }}{{ $r->active ? '' : ' · diarsipkan' }}</span></td><td class="text-right font-num">@rp($r->price)</td><td class="text-center font-num">{{ $r->brought }}</td><td class="text-center font-num">{{ $r->sold }}</td><td class="p-4 text-center font-num font-bold">{{ $r->left }}</td></tr>
    @empty<tr><td colspan="5" class="p-8 text-center text-slate-400">Belum ada barang program.</td></tr>@endforelse</tbody></table>
</div>

<div class="bg-white rounded-[2rem] border border-forest/5 shadow-sm overflow-x-auto mt-6">
    <div class="p-6 pb-2"><h3 class="font-display font-extrabold text-lg"><i class="fa-solid fa-percent text-hred mr-1"></i>Promo Program & Dampaknya</h3><p class="text-xs text-slate-500">Promo yang diatur untuk program ini, jumlah terjual, dan total potongan yang diberikan.</p></div>
    <table class="w-full text-sm min-w-[620px]"><thead class="bg-cream text-[11px] uppercase tracking-wider text-slate-500"><tr><th class="text-left p-4">Produk</th><th>Promo</th><th class="text-right">Harga Normal → Promo</th><th>Status</th><th>Terjual</th><th class="text-right p-4">Total Potongan</th></tr></thead><tbody class="divide-y divide-forest/5">
    @forelse ($s['promos'] as $r)<tr class="hover:bg-cream/50"><td class="p-4 font-bold">{{ $r->product }}<p class="text-[11px] font-normal text-slate-400">{{ $r->note }}</p></td><td class="text-center font-num font-bold">{{ $r->label }}</td><td class="text-right font-num text-xs"><s class="text-slate-400">@rp($r->price)</s> → <b>@rp($r->promo_price)</b></td>
        <td class="text-center"><span class="text-[10px] font-extrabold px-2.5 py-1 rounded-full {{ $r->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-500' }}">{{ $r->is_active ? 'Aktif' : 'Nonaktif' }}</span></td><td class="text-center font-num">{{ $r->qty }}</td><td class="p-4 text-right font-num font-bold">@rp($r->discount)</td></tr>
    @empty<tr><td colspan="6" class="p-8 text-center text-slate-400">Tidak ada promo yang diatur untuk program ini.</td></tr>@endforelse</tbody></table>
</div>

<div class="bg-white rounded-[2rem] border border-forest/5 shadow-sm overflow-x-auto mt-6">
    <div class="p-6 pb-2"><h3 class="font-display font-extrabold text-lg">Daftar Transaksi</h3></div>
    <table class="w-full text-sm min-w-[680px]"><thead class="bg-cream text-[11px] uppercase tracking-wider text-slate-500"><tr><th class="text-left p-4">Invoice</th><th class="text-left">Waktu</th><th class="text-left">Pelanggan</th><th>Metode</th><th>Item</th><th class="text-right p-4">Total</th>@if ($viewer === 'admin')<th></th>@endif</tr></thead><tbody class="divide-y divide-forest/5">
    @forelse ($orders as $o)<tr class="hover:bg-cream/50"><td class="p-4"><a href="{{ route($viewer . '.orders.invoice', $o) }}" target="_blank" class="font-bold font-num hover:text-deep">{{ $o->invoice_no }}</a></td><td class="font-num text-xs">{{ $o->paid_at?->format('d/m/Y H:i') }}</td><td>{{ $o->customer_name ?: 'Walk-in' }}</td><td class="text-center uppercase text-xs font-bold">{{ $o->paymentMethod?->code }}</td><td class="text-center font-num">{{ $o->items_qty }}</td><td class="p-4 text-right font-num font-bold">@rp($o->grand_total)</td>@if ($viewer === 'admin')<td class="pr-4 text-right"><form method="POST" action="{{ route('admin.programs.orders.cancel', [$program, $o]) }}" data-confirm="Batalkan transaksi {{ $o->invoice_no }}? Stok dikembalikan dan transaksi ditandai refund.">@csrf<button class="text-[11px] font-bold text-red-500 hover:underline">Batalkan</button></form></td>@endif</tr>
    @empty<tr><td colspan="7" class="p-8 text-center text-slate-400">Belum ada transaksi lunas.</td></tr>@endforelse</tbody></table>
    <div class="p-4">{{ $orders->links() }}</div>
</div>
