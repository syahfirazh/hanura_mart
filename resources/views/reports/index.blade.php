@extends('layouts.panel')
@section('title', 'Laporan')
@section('heading', 'Laporan Penjualan')
@section('subheading', 'Periode ' . $f['from']->format('d/m/Y') . ' – ' . $f['to']->format('d/m/Y') . ' · seluruh transaksi berstatus lunas.')
@section('actions')
    @php($q = request()->query())
    <a href="{{ route($prefix . '.reports.print', $q) }}" target="_blank" class="btn-press bg-white border border-forest/10 px-4 py-3 rounded-2xl text-sm font-bold"><i class="fa-solid fa-print mr-1"></i>Cetak</a>
    <a href="{{ route($prefix . '.reports.pdf', $q) }}" class="btn-press bg-hred text-white px-4 py-3 rounded-2xl text-sm font-bold"><i class="fa-solid fa-file-pdf mr-1"></i>PDF</a>
    <a href="{{ route($prefix . '.reports.excel', $q) }}" class="btn-press bg-emerald-600 text-white px-4 py-3 rounded-2xl text-sm font-bold"><i class="fa-solid fa-file-excel mr-1"></i>Excel</a>
@endsection
@section('content')
<form id="reportFilterForm" method="GET" action="{{ url()->current() }}" class="bg-white rounded-[2rem] p-5 border border-forest/5 shadow-sm grid md:grid-cols-12 gap-3 mb-6">
    <select name="preset" class="fm-input md:col-span-2" data-auto-submit>@foreach (['today' => 'Harian (hari ini)', 'week' => 'Mingguan', 'month' => 'Bulanan', 'year' => 'Tahunan', 'custom' => 'Rentang tanggal'] as $k => $l)<option value="{{ $k }}" @selected($f['preset'] === $k)>{{ $l }}</option>@endforeach</select>
    <input type="date" name="from" value="{{ $f['from']->toDateString() }}" class="fm-input md:col-span-2" data-auto-submit><input type="date" name="to" value="{{ $f['to']->toDateString() }}" class="fm-input md:col-span-2" data-auto-submit>
    <select name="channel" class="fm-input md:col-span-3" data-auto-submit><option value="">Semua jenis transaksi</option>@foreach (\App\Models\Order::REPORT_CHANNELS as $k => $l)<option value="{{ $k }}" @selected($f['channel'] === $k)>{{ $l }}</option>@endforeach</select>
    <select name="method" class="fm-input md:col-span-3" data-auto-submit><option value="">Semua metode</option><option value="cash" @selected($f['method'] === 'cash')>Tunai</option><option value="qris" @selected($f['method'] === 'qris')>QRIS</option></select>
    <select name="dapil_id" id="repDapilSel" class="fm-input md:col-span-3"><option value="">Semua dapil</option>@foreach ($dapils as $d)<option value="{{ $d->id }}" @selected($f['dapil'] == $d->id)>{{ $d->name }}</option>@endforeach</select>
    <select name="district_id" id="repDistrictSel" class="fm-input md:col-span-3"><option value="">Semua kecamatan</option>@foreach ($districts as $d)<option value="{{ $d->id }}" data-dapil-id="{{ $d->dapil_id ?? '' }}" @selected($f['district'] == $d->id)>{{ $d->name }}</option>@endforeach</select>
    <select name="pac_id" id="repPacSel" class="fm-input md:col-span-3"><option value="">Semua PAC</option>@foreach ($pacs as $u)<option value="{{ $u->id }}" data-dapil-id="{{ $u->pacProfile?->dapil_id ?? '' }}" data-district-id="{{ $u->pacProfile?->district_id ?? '' }}" @selected($f['pac'] == $u->id)>{{ $u->pacProfile?->pac_name }}</option>@endforeach</select>
    <select name="warehouse_id" class="fm-input md:col-span-3" data-auto-submit><option value="">Semua stokis</option>@foreach ($warehouses as $w)<option value="{{ $w->id }}" @selected($f['warehouse'] == $w->id)>{{ $w->name }}</option>@endforeach</select>
</form>
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    @foreach ([['Total Penjualan', \App\Support\Fmt::rp($summary['revenue']), 'bg-forest text-white'], ['Jumlah Transaksi', $summary['transactions'], 'bg-white'], ['Produk Terjual', $summary['items_sold'], 'bg-white'], ['Rata-rata / Transaksi', \App\Support\Fmt::rp($summary['avg']), 'bg-gold/20']] as [$t, $v, $c])<div class="rounded-[1.75rem] p-5 border border-forest/5 shadow-sm {{ $c }}"><p class="text-[11px] font-extrabold uppercase tracking-wider opacity-70">{{ $t }}</p><p class="font-display font-extrabold text-2xl mt-2 font-num">{{ $v }}</p></div>@endforeach</div>
<div class="grid md:grid-cols-3 gap-4 mt-4">@foreach (['online' => ['Online (Umum)', 'fa-globe'], 'pos' => ['POS Kasir', 'fa-cash-register'], 'pac' => ['Borongan PAC', 'fa-truck-ramp-box']] as $k => [$l, $ic])<div class="bg-white rounded-[1.75rem] p-5 border border-forest/5 shadow-sm flex items-center gap-4"><div class="w-12 h-12 rounded-2xl bg-lime text-forest flex items-center justify-center text-xl"><i class="fa-solid {{ $ic }}"></i></div><div><p class="text-xs font-bold text-slate-500">{{ $l }}</p><p class="font-num font-extrabold text-lg">@rp($summary['by_channel'][$k]['revenue'])</p><p class="text-[11px] text-slate-400">{{ $summary['by_channel'][$k]['tx'] }} transaksi</p></div></div>@endforeach</div>
<div class="grid lg:grid-cols-3 gap-6 mt-6">
    <div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm"><h3 class="font-display font-extrabold text-lg mb-3">Produk Terlaris</h3>@forelse ($summary['top_qty'] as $p)<div class="flex justify-between text-sm py-1.5 border-b border-forest/5 last:border-0"><span class="font-semibold pr-2">{{ $p->product_name }}</span><b class="font-num">{{ $p->qty }}</b></div>@empty<p class="text-sm text-slate-400">Belum ada data.</p>@endforelse</div>
    <div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm"><h3 class="font-display font-extrabold text-lg mb-3">Kategori</h3>@forelse ($summary['categories'] as $c)<div class="flex justify-between text-sm py-1.5 border-b border-forest/5 last:border-0"><span class="font-semibold">{{ $c->category }}</span><b class="font-num">@rp($c->revenue)</b></div>@empty<p class="text-sm text-slate-400">Belum ada data.</p>@endforelse</div>
    <div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm"><h3 class="font-display font-extrabold text-lg mb-3"><i class="fa-solid fa-crown text-yellow-400 mr-1"></i>Ranking PAC</h3>@forelse ($ranking->take(5) as $r)<div class="flex items-center gap-2 text-sm py-1.5 border-b border-forest/5 last:border-0"><span class="w-6 text-center">@include('partials.crown', ['rank' => $r->rank])</span><span class="flex-1 font-semibold truncate">{{ $r->pac_name }}</span><b class="font-num">@rp($r->total)</b></div>@empty<p class="text-sm text-slate-400">Belum ada data.</p>@endforelse</div>
</div>
<div class="bg-white rounded-[2rem] border border-forest/5 shadow-sm overflow-x-auto mt-6"><table class="w-full text-sm min-w-[860px]"><thead class="bg-cream text-[11px] uppercase tracking-wider text-slate-500"><tr><th class="text-left p-4">Invoice</th><th class="text-left">Tanggal</th><th>Jenis</th><th class="text-left">Pembeli</th><th class="text-left">Wilayah</th><th class="text-left">Stokis</th><th>Metode</th><th>Item</th><th class="text-right p-4">Total</th></tr></thead><tbody class="divide-y divide-forest/5">
@forelse ($rows as $o)@php($pp = $o->user?->pacProfile)<tr class="hover:bg-cream/50"><td class="p-4 font-bold font-num"><a href="{{ route($prefix . '.orders.invoice', $o) }}" target="_blank" class="hover:text-deep">{{ $o->invoice_no }}</a></td><td class="font-num text-xs">{{ $o->paid_at?->format('d/m/Y H:i') }}</td><td class="text-center"><span class="text-[10px] font-extrabold px-2 py-0.5 rounded-full {{ $o->channel_badge }}">{{ $o->channel_label }}</span></td>
    <td>{{ $o->channel === 'pac' ? $pp?->pac_name : ($o->customer_name ?: 'Walk-in') }}</td><td class="text-xs">{{ $pp ? $pp->district?->name . ' · ' . $pp->dapil?->name : '-' }}</td><td class="text-xs">{{ $o->distribution?->warehouse?->name ?? '-' }}</td><td class="text-center uppercase text-xs font-bold">{{ $o->paymentMethod?->code }}</td><td class="text-center font-num">{{ $o->items_qty }}</td><td class="p-4 text-right font-num font-bold">@rp($o->grand_total)</td></tr>
@empty<tr><td colspan="9" class="p-10 text-center text-slate-400">Tidak ada transaksi pada filter ini.</td></tr>@endforelse</tbody>
<tfoot><tr class="bg-forest text-white"><td colspan="8" class="p-4 font-extrabold">TOTAL PENJUALAN</td><td class="p-4 text-right font-num font-extrabold">@rp($summary['revenue'])</td></tr></tfoot></table></div>
@push('scripts')
<script>
(function () {
  const form = document.getElementById('reportFilterForm');
  const pacSel = document.getElementById('repPacSel');
  const dapilSel = document.getElementById('repDapilSel');
  const distSel = document.getElementById('repDistrictSel');
  if (!form || !dapilSel || !distSel) return;

  const allDist = Array.from(distSel.options).slice(1).map(o => ({ value: o.value, text: o.text, dapilId: o.dataset.dapilId || '' }));
  const go = () => typeof form.requestSubmit === 'function' ? form.requestSubmit() : form.submit();

  const rebuild = (dId, pref) => {
    const first = distSel.options[0];
    distSel.innerHTML = '';
    if (first) distSel.appendChild(first);
    const list = dId ? allDist.filter(x => !x.dapilId || x.dapilId === String(dId)) : allDist;
    list.forEach(x => {
      const op = document.createElement('option');
      op.value = x.value; op.text = x.text; op.dataset.dapilId = x.dapilId;
      if (pref && String(pref) === String(x.value)) op.selected = true;
      distSel.appendChild(op);
    });
    if (!list.some(x => x.value === distSel.value)) distSel.value = '';
  };

  if (pacSel) {
    pacSel.addEventListener('change', () => {
      const op = pacSel.options[pacSel.selectedIndex];
      const pD = op ? (op.dataset.dapilId || '') : '';
      const pK = op ? (op.dataset.districtId || '') : '';
      if (pD) { dapilSel.value = pD; rebuild(pD, pK); } else { rebuild(dapilSel.value, pK || distSel.value); }
      if (pK) distSel.value = pK;
      go();
    });
  }
  dapilSel.addEventListener('change', () => { rebuild(dapilSel.value, distSel.value); go(); });
  distSel.addEventListener('change', () => {
    const op = distSel.options[distSel.selectedIndex];
    const pD = op ? (op.dataset.dapilId || '') : '';
    if (pD && dapilSel.value !== pD) { dapilSel.value = pD; rebuild(dapilSel.value, distSel.value); }
    go();
  });
  form.querySelectorAll('[data-auto-submit]').forEach(el => el.addEventListener('change', go));
  if (dapilSel.value) rebuild(dapilSel.value, distSel.value);
})();
</script>
@endpush
@endsection