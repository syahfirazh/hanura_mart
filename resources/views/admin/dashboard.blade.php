@extends('layouts.panel')
@section('title', 'Dashboard')
@section('heading', 'Dashboard Admin DPC')
@section('subheading', 'Ringkasan penjualan & operasional — seluruh angka dari database.')
@section('actions')
    <a href="{{ route('admin.pos') }}" class="btn-press bg-hred text-white px-5 py-3 rounded-2xl text-sm font-bold"><i class="fa-solid fa-cash-register mr-2"></i>POS Kasir</a>
    <a href="{{ route('admin.borongan.index') }}" class="btn-press bg-forest text-white px-5 py-3 rounded-2xl text-sm font-bold"><i class="fa-solid fa-truck-ramp-box mr-2"></i>Borongan</a>
@endsection
@section('content')
@if (($stats['waiting_approval'] ?? 0) > 0)
    <div class="mb-4 rounded-2xl border border-amber-300 bg-amber-50 p-4 shadow-sm space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="w-9 h-9 rounded-xl bg-amber-500 text-white flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-bell"></i>
                </span>
                <div>
                    <p class="text-sm font-extrabold text-amber-950">
                        Notifikasi: {{ $stats['waiting_approval'] }} pembayaran QRIS menunggu persetujuan admin
                    </p>
                    <p class="text-xs text-amber-800">
                        Klik transaksi di bawah untuk memeriksa bukti pembayaran, menyetujui, dan menerbitkan invoice.
                    </p>
                </div>
            </div>
            <a href="{{ route('admin.orders.index', ['payment' => 'waiting_approval']) }}"
               class="btn-press bg-amber-600 hover:bg-amber-700 text-white px-4 py-2 rounded-xl text-xs font-bold">
                Lihat Semua Antrean →
            </a>
        </div>

        @if (!empty($waitingApprovalOrders) && $waitingApprovalOrders->count())
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-2.5 pt-1">
                @foreach ($waitingApprovalOrders as $waOrder)
                    @php
                        $buyerName = $waOrder->channel === 'pac'
                            ? ($waOrder->user?->pacProfile?->pac_name ?? $waOrder->user?->name ?? 'PAC')
                            : ($waOrder->customer_name ?: ($waOrder->customer?->name ?? 'Konsumen'));
                    @endphp
                    <a href="{{ route('admin.orders.show', $waOrder) }}"
                       class="flex items-center justify-between gap-3 rounded-xl bg-white border border-amber-200 px-3.5 py-2.5 hover:border-amber-400 transition">
                        <div class="min-w-0">
                            <p class="text-xs font-extrabold font-num text-forest truncate">{{ $waOrder->order_number }}</p>
                            <p class="text-[11px] text-slate-600 truncate">{{ $buyerName }}</p>
                        </div>
                        <div class="text-right shrink-0">
                            <p class="text-xs font-extrabold font-num text-amber-900">@rp($waOrder->grand_total)</p>
                            <span class="text-[10px] font-bold text-emerald-700">Setujui →</span>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
@endif
@if ($stats['stokis_pending'] > 0)
    <a href="{{ route('admin.stokis.index', ['status' => 'pending']) }}" class="mb-4 flex items-center gap-3 bg-amber-50 border border-amber-200 rounded-2xl px-5 py-3.5 text-sm font-semibold"><i class="fa-solid fa-user-clock text-amber-600"></i>{{ $stats['stokis_pending'] }} akun stokis menunggu verifikasi →</a>
@endif
@if ($stats['bulk_unsent'] > 0)
    <a href="{{ route('admin.borongan.index', ['status' => 'unsent']) }}" class="mb-4 flex items-center gap-3 bg-red-50 border border-red-200 rounded-2xl px-5 py-3.5 text-sm font-semibold"><i class="fa-solid fa-truck-ramp-box text-hred"></i>{{ $stats['bulk_unsent'] }} invoice PAC belum dikirim ke stokis →</a>
@endif
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    @foreach ([
        ['Total Penjualan', \App\Support\Fmt::rp($stats['revenue']), 'fa-sack-dollar', 'from-hred to-[#a3141b] text-white'],
        ['Jumlah Transaksi', \App\Support\Fmt::num($stats['tx']), 'fa-receipt', 'from-forest to-deep text-white'],
        ['Menunggu Persetujuan', $stats['waiting_approval'], 'fa-file-invoice-dollar', 'from-amber-400 to-amber-500 text-forest'],
        ['Pembayaran Berhasil Hari Ini', $stats['paid_today'], 'fa-circle-check', 'from-white to-white text-forest'],
        ['Pesanan Pending', $stats['pending'], 'fa-hourglass-half', 'from-white to-white text-forest'],
        ['Total Produk', $stats['products'], 'fa-boxes-stacked', 'from-white to-white text-forest'],
        ['Total Pelanggan', $stats['customers'], 'fa-users', 'from-white to-white text-forest'],
        ['Total PAC', $stats['pacs'], 'fa-people-group', 'from-white to-white text-forest'],
        ['Stokis', $stats['stokis'], 'fa-store', 'from-white to-white text-forest'],
        ['Pesanan Borongan (lunas)', $stats['bulk'], 'fa-truck-ramp-box', 'from-gold to-amber-400 text-forest'],
        ['Stok Menipis', $stats['low_stock'], 'fa-triangle-exclamation', 'from-white to-white text-forest'],
        ['Program Aktif', $stats['programs'], 'fa-flag', 'from-white to-white text-forest'],
    ] as $i => [$t, $v, $ic, $cls])
        <div class="reveal rounded-[1.75rem] p-5 border border-forest/5 shadow-sm bg-gradient-to-br {{ $cls }}" data-delay="{{ ($i % 4) + 1 }}">
            <div class="flex justify-between items-start"><p class="text-[11px] font-extrabold uppercase tracking-wider opacity-70 leading-tight">{{ $t }}</p><i class="fa-solid {{ $ic }} opacity-60"></i></div>
            <p class="font-display font-extrabold text-2xl mt-3 font-num">{{ $v }}</p></div>
    @endforeach
</div>

<div class="grid lg:grid-cols-3 gap-6 mt-6">
    <div class="lg:col-span-2 bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4"><h3 class="font-display font-extrabold text-lg">Grafik Penjualan</h3>
            <div class="flex gap-1 bg-cream rounded-xl p-1" id="periodTabs">@foreach (['daily' => 'Harian', 'weekly' => 'Mingguan', 'monthly' => 'Bulanan', 'yearly' => 'Tahunan'] as $k => $l)<button data-p="{{ $k }}" class="px-3 py-1.5 rounded-lg text-xs font-bold {{ $k === 'daily' ? 'bg-forest text-white' : '' }}">{{ $l }}</button>@endforeach</div></div>
        <div class="h-72"><canvas id="salesChart"></canvas></div>
    </div>
    <div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm">
        <h3 class="font-display font-extrabold text-lg mb-4">Produk Terlaris</h3>
        @forelse ($top as $i => $t)
            <div class="flex items-center gap-3 py-2.5 {{ !$loop->last ? 'border-b border-forest/5' : '' }}"><span class="w-7 h-7 rounded-lg bg-lime text-forest text-xs font-extrabold flex items-center justify-center">{{ $i + 1 }}</span>
                <p class="flex-1 text-sm font-bold leading-snug">{{ $t->product_name }}</p><span class="font-num font-bold text-sm">{{ $t->qty }}</span></div>
        @empty<p class="text-sm text-slate-400">Belum ada penjualan.</p>@endforelse
    </div>
</div>

<div class="grid lg:grid-cols-3 gap-6 mt-6">
    <div class="lg:col-span-2 bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm overflow-x-auto">
        <div class="flex justify-between mb-3"><h3 class="font-display font-extrabold text-lg">Transaksi Terbaru</h3><a href="{{ route('admin.orders.index') }}" class="text-xs font-bold text-deep hover:underline">Semua →</a></div>
        <table class="w-full text-sm min-w-[480px]"><tbody class="divide-y divide-forest/5">
            @forelse ($recent as $o)
                <tr class="hover:bg-cream/60"><td class="py-3"><a href="{{ route('admin.orders.show', $o) }}" class="font-bold font-num hover:text-deep">{{ $o->invoice_no }}</a><p class="text-xs text-slate-400">{{ $o->created_at->format('d/m H:i') }}</p></td>
                    <td><span class="text-[10px] font-extrabold px-2.5 py-1 rounded-full {{ $o->channel_badge }}">{{ $o->channel_label }}</span></td>
                    <td class="font-num font-bold text-right">@rp($o->grand_total)</td><td class="text-right"><span class="text-[10px] font-extrabold px-2.5 py-1 rounded-full {{ $o->payment_badge }}">{{ $o->payment_label }}</span></td></tr>
            @empty<tr><td class="py-6 text-center text-slate-400">Belum ada transaksi.</td></tr>@endforelse
        </tbody></table>
    </div>
    <div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm">
        <div class="flex justify-between mb-3"><h3 class="font-display font-extrabold text-lg">Stok Menipis</h3><a href="{{ route('admin.stock', ['low' => 1]) }}" class="text-xs font-bold text-deep hover:underline">Lihat →</a></div>
        @forelse ($lowStock as $p)
            <a href="{{ route('admin.products.show', $p) }}" class="flex items-center gap-3 p-2 rounded-2xl hover:bg-cream"><img src="{{ $p->image_url }}" class="w-10 h-10 rounded-xl object-cover" alt=""><div class="flex-1 min-w-0"><p class="text-sm font-bold truncate">{{ $p->name }}</p></div>
                <span class="text-xs font-extrabold font-num {{ $p->stock < 1 ? 'text-red-500' : 'text-orange-500' }}">{{ $p->stock }}</span></a>
        @empty<p class="text-sm text-slate-400">Semua stok aman.</p>@endforelse
    </div>
</div>
@endsection
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
  let chart;
  async function load(p) {
    const d = await HN.api(@json(route('admin.api.sales')) + '?period=' + p);
    const cfg = { type: 'bar', data: { labels: d.labels, datasets: [{ label: 'Penjualan (Rp)', data: d.revenue, backgroundColor: '#D91E26', borderRadius: 8 }] },
      options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { ticks: { callback: v => 'Rp ' + Number(v).toLocaleString('id-ID') } } } } };
    if (chart) chart.destroy(); chart = new Chart(document.getElementById('salesChart'), cfg);
  }
  document.getElementById('periodTabs').addEventListener('click', e => { const b = e.target.closest('button'); if (!b) return;
    document.querySelectorAll('#periodTabs button').forEach(x => x.className = 'px-3 py-1.5 rounded-lg text-xs font-bold'); b.className = 'px-3 py-1.5 rounded-lg text-xs font-bold bg-forest text-white'; load(b.dataset.p); });
  load('daily');
})();
</script>
@endpush