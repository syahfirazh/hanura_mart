@extends('layouts.panel')
@section('title', 'Dashboard Owner')
@section('heading', 'Dashboard Owner')
@section('subheading', 'Monitoring penjualan & performa operasional. Hanya-lihat; tidak memuat modal/laba.')
@section('actions')<a href="{{ route('owner.reports') }}" class="btn-press bg-gold text-[#1c170c] px-5 py-3 rounded-2xl text-sm font-extrabold"><i class="fa-solid fa-file-lines mr-2"></i>Laporan</a>@endsection
@section('content')
@if (!empty($dapils) || !empty($districts) || !empty($pacs))
<form id="ownerDashFilterForm" method="GET" action="{{ url()->current() }}" class="bg-white rounded-[2rem] p-4 border border-gold/20 shadow-sm grid md:grid-cols-12 gap-3 mb-5 items-center">
    @if (!empty($pacs))
        <select name="pac_id" id="dashPacSel" class="fm-input md:col-span-4">
            <option value="">Semua PAC</option>
            @foreach ($pacs as $u)
                <option
                    value="{{ $u->id }}"
                    data-dapil-id="{{ $u->pacProfile?->dapil_id ?? '' }}"
                    data-district-id="{{ $u->pacProfile?->district_id ?? '' }}"
                    @selected(request('pac_id') == $u->id)
                >
                    {{ $u->pacProfile?->pac_name ?? $u->name }} ({{ $u->pacProfile?->dapil?->name ?? 'Tanpa Dapil' }})
                </option>
            @endforeach
        </select>
    @endif
    @if (!empty($dapils))
        <select name="dapil_id" id="dashDapilSel" class="fm-input md:col-span-3">
            <option value="">Semua Dapil</option>
            @foreach ($dapils as $d)
                <option value="{{ $d->id }}" @selected(request('dapil_id') == $d->id)>{{ $d->name }}</option>
            @endforeach
        </select>
    @endif
    @if (!empty($districts))
        <select name="district_id" id="dashDistrictSel" class="fm-input md:col-span-3">
            <option value="">Semua Kecamatan</option>
            @foreach ($districts as $k)
                <option value="{{ $k->id }}" data-dapil-id="{{ $k->dapil_id ?? '' }}" @selected(request('district_id') == $k->id)>{{ $k->name }}</option>
            @endforeach
        </select>
    @endif
    <div class="md:col-span-2 flex justify-end">
        <a href="{{ url()->current() }}" class="btn-press bg-cream text-slate-600 px-4 py-2.5 rounded-2xl text-xs font-bold">Reset</a>
    </div>
</form>
@endif

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    @foreach ([['Total Penjualan', \App\Support\Fmt::rp($stats['revenue']), 'fa-sack-dollar', 'bg-gradient-to-br from-[#1c170c] to-[#3a2f12] text-amber-50'], ['Total Transaksi', \App\Support\Fmt::num($stats['tx']), 'fa-receipt', 'bg-white'], ['Produk Terjual', \App\Support\Fmt::num($stats['items']), 'fa-box', 'bg-white'], ['Total Pelanggan', \App\Support\Fmt::num($stats['customers']), 'fa-users', 'bg-white'],
        ['Total PAC', $stats['pacs'], 'fa-people-group', 'bg-white'], ['Transaksi Online', $stats['online_tx'], 'fa-globe', 'bg-white'], ['Transaksi POS', $stats['pos_tx'], 'fa-cash-register', 'bg-white'], ['Transaksi Borongan', $stats['pac_tx'], 'fa-truck-ramp-box', 'bg-gold/20']] as $i => [$t, $v, $ic, $c])
        <div class="reveal rounded-[1.75rem] p-5 border border-gold/20 shadow-sm {{ $c }}" data-delay="{{ ($i % 4) + 1 }}"><div class="flex justify-between"><p class="text-[11px] font-extrabold uppercase tracking-wider opacity-70">{{ $t }}</p><i class="fa-solid {{ $ic }} text-gold"></i></div><p class="font-display font-extrabold text-2xl mt-3 font-num">{{ $v }}</p></div>
    @endforeach
</div>
<div class="grid lg:grid-cols-3 gap-6 mt-6">
    <div class="lg:col-span-2 bg-white rounded-[2rem] p-6 border border-gold/20 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4"><h3 class="font-display font-extrabold text-lg">Grafik & Tren Penjualan</h3>
            <div class="flex gap-2 flex-wrap"><select id="chCh" class="text-xs font-bold bg-cream rounded-lg px-2 py-1.5"><option value="">Semua jenis</option><option value="online">Online</option><option value="pos">POS</option><option value="pac">Borongan</option></select>
            <div class="flex gap-1 bg-cream rounded-xl p-1" id="periodTabs">@foreach (['daily' => 'Harian', 'weekly' => 'Mingguan', 'monthly' => 'Bulanan', 'yearly' => 'Tahunan'] as $k => $l)<button data-p="{{ $k }}" class="px-3 py-1.5 rounded-lg text-xs font-bold {{ $k === 'monthly' ? 'bg-[#1c170c] text-gold' : '' }}">{{ $l }}</button>@endforeach</div></div></div>
        <div class="h-72"><canvas id="salesChart"></canvas></div>
        <p id="trend" class="text-xs text-slate-500 mt-3"></p>
    </div>
    <div class="bg-white rounded-[2rem] p-6 border border-gold/20 shadow-sm"><h3 class="font-display font-extrabold text-lg mb-2">Komposisi Penjualan</h3><div class="h-56"><canvas id="chanChart"></canvas></div></div>
</div>
<div class="grid lg:grid-cols-3 gap-6 mt-6">
    <div class="lg:col-span-2 bg-white rounded-[2rem] p-6 border border-gold/20 shadow-sm overflow-x-auto">
        <div class="flex justify-between mb-3"><h3 class="font-display font-extrabold text-lg"><i class="fa-solid fa-crown text-yellow-400 mr-1"></i>PAC Paling Aktif (bulan ini)</h3><a href="{{ route('owner.ranking') }}" class="text-xs font-bold text-amber-700 hover:underline">Lengkap →</a></div>
        <table class="w-full text-sm min-w-[520px]"><tbody class="divide-y divide-forest/5">@forelse ($ranking as $r)<tr><td class="py-3 w-10 text-center text-lg">@include('partials.crown', ['rank' => $r->rank])</td><td><b>{{ $r->pac_name }}</b><p class="text-xs text-slate-400">{{ $r->coordinator }} · {{ $r->district }} · {{ $r->dapil }}</p></td><td class="text-center font-num text-xs">{{ $r->tx }} trx</td><td class="text-right font-num font-bold">@rp($r->total)</td></tr>@empty<tr><td class="py-6 text-center text-slate-400">Belum ada pembelian borongan bulan ini.</td></tr>@endforelse</tbody></table></div>
    <div class="bg-white rounded-[2rem] p-6 border border-gold/20 shadow-sm"><h3 class="font-display font-extrabold text-lg mb-3">Produk Terlaris (bulan ini)</h3>
        @forelse ($month['top_qty'] as $i => $p)<div class="flex items-center gap-3 py-2 border-b border-forest/5 last:border-0"><span class="w-6 h-6 rounded-lg bg-gold/30 text-xs font-extrabold flex items-center justify-center">{{ $i + 1 }}</span><p class="flex-1 text-sm font-bold">{{ $p->product_name }}</p><b class="font-num text-sm">{{ $p->qty }}</b></div>@empty<p class="text-sm text-slate-400">Belum ada data.</p>@endforelse</div>
</div>
<div class="grid lg:grid-cols-2 gap-6 mt-6">
    <div class="bg-white rounded-[2rem] p-6 border border-gold/20 shadow-sm"><h3 class="font-display font-extrabold text-lg mb-3">Penjualan per Dapil (borongan)</h3>
        @php($max = max(1, (int) ($month['by_dapil']->max('revenue') ?? 1)))
        @forelse ($month['by_dapil'] as $r)<div class="mb-3"><div class="flex justify-between text-sm"><b>{{ $r->label }}</b><span class="font-num">@rp($r->revenue)</span></div><div class="h-2 bg-cream rounded-full mt-1"><div class="h-2 rounded-full bg-gradient-to-r from-gold to-hred" style="width:{{ round($r->revenue / $max * 100) }}%"></div></div></div>@empty<p class="text-sm text-slate-400">Belum ada data.</p>@endforelse</div>
    <div class="bg-white rounded-[2rem] p-6 border border-gold/20 shadow-sm"><h3 class="font-display font-extrabold text-lg mb-3">Penjualan per Kecamatan (borongan)</h3>
        @php($max2 = max(1, (int) ($month['by_district']->max('revenue') ?? 1)))
        @forelse ($month['by_district']->take(8) as $r)<div class="mb-3"><div class="flex justify-between text-sm"><b>{{ $r->label }}</b><span class="font-num">@rp($r->revenue)</span></div><div class="h-2 bg-cream rounded-full mt-1"><div class="h-2 rounded-full bg-gradient-to-r from-deep to-gold" style="width:{{ round($r->revenue / $max2 * 100) }}%"></div></div></div>@empty<p class="text-sm text-slate-400">Belum ada data.</p>@endforelse</div>
</div>
<div class="grid lg:grid-cols-2 gap-6 mt-6">
    <div class="bg-white rounded-[2rem] p-6 border border-gold/20 shadow-sm overflow-x-auto"><h3 class="font-display font-extrabold text-lg mb-3">Performa Stokis (bulan ini)</h3>
        <table class="w-full text-sm min-w-[420px]"><thead class="text-[11px] uppercase text-slate-400"><tr><th class="text-left py-2">Gudang</th><th>Pesanan</th><th>Selesai</th><th>Rata² (jam)</th></tr></thead><tbody class="divide-y divide-forest/5">@forelse ($stokis as $s)<tr><td class="py-2.5 font-bold">{{ $s->warehouse }}</td><td class="text-center font-num">{{ $s->total }}</td><td class="text-center font-num">{{ $s->delivered }}</td><td class="text-center font-num">{{ $s->avg_hours ?? '-' }}</td></tr>@empty<tr><td colspan="4" class="py-6 text-center text-slate-400">Belum ada data.</td></tr>@endforelse</tbody></table></div>
    <div class="bg-white rounded-[2rem] p-6 border border-gold/20 shadow-sm overflow-x-auto"><h3 class="font-display font-extrabold text-lg mb-3">Performa Admin (bulan ini)</h3>
        <table class="w-full text-sm min-w-[420px]"><thead class="text-[11px] uppercase text-slate-400"><tr><th class="text-left py-2">Admin</th><th>Transaksi POS</th><th class="text-right">Omzet POS</th><th>Dikirim ke stokis</th></tr></thead><tbody class="divide-y divide-forest/5">@forelse ($admins as $a)<tr><td class="py-2.5 font-bold">{{ $a->name }}</td><td class="text-center font-num">{{ $a->pos_tx }}</td><td class="text-right font-num">@rp($a->pos_revenue)</td><td class="text-center font-num">{{ $a->dist_sent }}</td></tr>@empty<tr><td colspan="4" class="py-6 text-center text-slate-400">Belum ada data.</td></tr>@endforelse</tbody></table></div>
</div>
@endsection
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
  const fForm = document.getElementById('ownerDashFilterForm');
  const pacSel = document.getElementById('dashPacSel');
  const dapilSel = document.getElementById('dashDapilSel');
  const distSel = document.getElementById('dashDistrictSel');
  if (fForm && dapilSel && distSel) {
    const allDist = Array.from(distSel.options).slice(1).map(o => ({ value: o.value, text: o.text, dapilId: o.dataset.dapilId || '' }));
    const go = () => typeof fForm.requestSubmit === 'function' ? fForm.requestSubmit() : fForm.submit();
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
    if (dapilSel.value) rebuild(dapilSel.value, distSel.value);
  }

  let chart, period = 'monthly';
  async function load() {
    const params = new URLSearchParams({
      period,
      channel: document.getElementById('chCh').value,
      dapil_id: dapilSel?.value || '',
      district_id: distSel?.value || '',
      pac_id: pacSel?.value || '',
    });
    const d = await HN.api(@json(route('owner.api.sales')) + '?' + params.toString());
    if (chart) chart.destroy();
    chart = new Chart(document.getElementById('salesChart'), { type: 'line', data: { labels: d.labels, datasets: [{ label: 'Penjualan (Rp)', data: d.revenue, borderColor: '#F5A021', backgroundColor: 'rgba(245,160,33,.18)', fill: true, tension: .35, pointRadius: 3 }] },
      options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { ticks: { callback: v => 'Rp ' + Number(v).toLocaleString('id-ID') } } } } });
    const ch = d.change.revenue;
    document.getElementById('trend').textContent = 'Periode ini Rp ' + Number(d.current.revenue).toLocaleString('id-ID') + (ch === null ? ' (periode sebelumnya belum ada data)' : ' — ' + (ch >= 0 ? '▲ ' : '▼ ') + Math.abs(ch) + '% dibanding periode sebelumnya');
  }
  document.getElementById('periodTabs').addEventListener('click', e => { const b = e.target.closest('button'); if (!b) return; period = b.dataset.p;
    document.querySelectorAll('#periodTabs button').forEach(x => x.className = 'px-3 py-1.5 rounded-lg text-xs font-bold'); b.className = 'px-3 py-1.5 rounded-lg text-xs font-bold bg-[#1c170c] text-gold'; load(); });
  document.getElementById('chCh').addEventListener('change', load); load();
  new Chart(document.getElementById('chanChart'), { type: 'doughnut', data: { labels: ['Online', 'POS', 'Borongan PAC'], datasets: [{ data: [{{ $stats['online_rev'] }}, {{ $stats['pos_rev'] }}, {{ $stats['pac_rev'] }}], backgroundColor: ['#1B6B3A', '#D91E26', '#F5A021'], borderWidth: 0 }] }, options: { maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } } });
})();
</script>
@endpush