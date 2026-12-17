@extends('layouts.panel')
@section('title', 'Ranking PAC')
@section('heading', 'Ranking PAC Paling Aktif')
@section('subheading', 'Berdasarkan transaksi lunas ' . $f['from']->format('d/m/Y') . ' – ' . $f['to']->format('d/m/Y') . '.')
@section('content')
<form id="rankingFilterForm" method="GET" action="{{ url()->current() }}" class="bg-white rounded-[2rem] p-5 border border-gold/20 shadow-sm grid md:grid-cols-12 gap-3 mb-5">
    <select name="preset" class="fm-input md:col-span-3" data-auto-submit>
        @foreach (['today' => 'Hari ini', 'week' => 'Minggu ini', 'month' => 'Bulan ini', 'year' => 'Tahun ini', 'custom' => 'Rentang tanggal'] as $k => $l)
            <option value="{{ $k }}" @selected($f['preset'] === $k)>{{ $l }}</option>
        @endforeach
    </select>
    <input type="date" name="from" value="{{ $f['from']->toDateString() }}" class="fm-input md:col-span-2" data-auto-submit>
    <input type="date" name="to" value="{{ $f['to']->toDateString() }}" class="fm-input md:col-span-2" data-auto-submit>
    <select name="by" class="fm-input md:col-span-3" data-auto-submit>
        <option value="total" @selected($by === 'total')>Urut: Total pembelian</option>
        <option value="tx" @selected($by === 'tx')>Urut: Frekuensi transaksi</option>
        <option value="qty" @selected($by === 'qty')>Urut: Jumlah barang</option>
    </select>
    @if (!empty($dapils))
        <select name="dapil_id" id="rankDapilSel" class="fm-input md:col-span-3">
            <option value="">Semua Dapil</option>
            @foreach ($dapils as $d)
                <option value="{{ $d->id }}" @selected(request('dapil_id') == $d->id)>{{ $d->name }}</option>
            @endforeach
        </select>
    @endif
    @if (!empty($districts))
        <select name="district_id" id="rankDistrictSel" class="fm-input md:col-span-3">
            <option value="">Semua Kecamatan</option>
            @foreach ($districts as $k)
                <option value="{{ $k->id }}" data-dapil-id="{{ $k->dapil_id ?? '' }}" @selected(request('district_id') == $k->id)>{{ $k->name }}</option>
            @endforeach
        </select>
    @endif
    <div class="md:col-span-2 flex items-center justify-end">
        <a href="{{ url()->current() }}" class="btn-press bg-cream text-slate-600 px-4 py-2.5 rounded-2xl text-xs font-bold">Reset</a>
    </div>
</form>
@if ($ranking->count() >= 1)
<div class="grid sm:grid-cols-3 gap-4 mb-6">@foreach ($ranking->take(3) as $r)
    <div class="rounded-[2rem] p-6 text-center border border-gold/30 {{ $r->rank === 1 ? 'bg-gradient-to-b from-yellow-100 to-white sm:-translate-y-2' : 'bg-white' }} shadow-sm"><div class="text-4xl">@include('partials.crown', ['rank' => $r->rank])</div>
        <p class="font-display font-extrabold text-lg mt-2">{{ $r->pac_name }}</p><p class="text-xs text-slate-500">{{ $r->coordinator }} · {{ $r->district }}</p><p class="font-num font-extrabold text-xl mt-3">@rp($r->total)</p><p class="text-xs text-slate-500">{{ $r->tx }} transaksi · {{ $r->qty }} barang</p></div>@endforeach</div>
@endif
<div class="bg-white rounded-[2rem] border border-gold/20 shadow-sm overflow-x-auto"><table class="w-full text-sm min-w-[760px]"><thead class="bg-cream text-[11px] uppercase tracking-wider text-slate-500"><tr><th class="p-4">Peringkat</th><th class="text-left">PAC</th><th class="text-left">Koordinator</th><th class="text-left">Dapil</th><th class="text-left">Kecamatan</th><th>Transaksi</th><th>Barang</th><th class="text-right p-4">Total Pembelian</th></tr></thead><tbody class="divide-y divide-forest/5">
@forelse ($ranking as $r)<tr class="hover:bg-cream/50"><td class="p-4 text-center text-lg">@include('partials.crown', ['rank' => $r->rank])</td><td class="font-bold">{{ $r->pac_name }}</td><td>{{ $r->coordinator }}</td><td>{{ $r->dapil }}</td><td>{{ $r->district }}</td><td class="text-center font-num">{{ $r->tx }}</td><td class="text-center font-num">{{ $r->qty }}</td><td class="p-4 text-right font-num font-bold">@rp($r->total)</td></tr>
@empty<tr><td colspan="8" class="p-10 text-center text-slate-400">Belum ada pembelian borongan pada periode ini.</td></tr>@endforelse</tbody></table></div>

@push('scripts')
<script>
(function () {
    const form = document.getElementById('rankingFilterForm');
    if (!form) return;

    const dapilSel = document.getElementById('rankDapilSel');
    const distSel = document.getElementById('rankDistrictSel');
    const go = () => typeof form.requestSubmit === 'function' ? form.requestSubmit() : form.submit();

    if (dapilSel && distSel) {
        const allDist = Array.from(distSel.options).slice(1).map(o => ({
            value: o.value,
            text: o.text,
            dapilId: o.dataset.dapilId || '',
        }));

        const rebuild = (dId, pref) => {
            const first = distSel.options[0];
            distSel.innerHTML = '';
            if (first) distSel.appendChild(first);
            const list = dId ? allDist.filter(x => !x.dapilId || x.dapilId === String(dId)) : allDist;
            list.forEach(x => {
                const op = document.createElement('option');
                op.value = x.value;
                op.text = x.text;
                op.dataset.dapilId = x.dapilId;
                if (pref && String(pref) === String(x.value)) op.selected = true;
                distSel.appendChild(op);
            });
            if (!list.some(x => x.value === distSel.value)) distSel.value = '';
        };

        dapilSel.addEventListener('change', () => {
            rebuild(dapilSel.value, distSel.value);
            go();
        });

        distSel.addEventListener('change', () => {
            const op = distSel.options[distSel.selectedIndex];
            const pD = op ? (op.dataset.dapilId || '') : '';
            if (pD && dapilSel.value !== pD) {
                dapilSel.value = pD;
                rebuild(dapilSel.value, distSel.value);
            }
            go();
        });

        if (dapilSel.value) rebuild(dapilSel.value, distSel.value);
    }

    form.querySelectorAll('[data-auto-submit]').forEach(el => {
        el.addEventListener('change', go);
    });
})();
</script>
@endpush
@endsection