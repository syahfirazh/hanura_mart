@extends('layouts.panel')
@section('title', $program->name)
@section('heading', 'Program: ' . $program->name)
@section('actions')
    <a href="{{ route('admin.programs.index') }}" class="btn-press bg-white border border-forest/10 px-4 py-3 rounded-2xl text-sm font-bold"><i class="fa-solid fa-arrow-left mr-1"></i>Semua Program</a>
    <a href="{{ route('admin.programs.edit', $program) }}" class="btn-press bg-forest text-white px-4 py-3 rounded-2xl text-sm font-bold"><i class="fa-solid fa-pen mr-1"></i>Edit</a>
    @if ($program->isOpen())<a href="{{ route('admin.programs.pos', $program) }}" class="btn-press bg-hred text-white px-5 py-3 rounded-2xl text-sm font-extrabold"><i class="fa-solid fa-cash-register mr-1"></i>Buka Kasir Program</a>@endif
@endsection
@section('content')
@include('programs._info', ['program' => $program])
<div class="bg-white rounded-[2rem] p-5 border border-forest/5 shadow-sm mt-5 flex flex-wrap items-center gap-3">
    <p class="text-sm font-bold mr-2">Status program:</p>
    @foreach (\App\Models\Program::STATUS as $k => $l)
        @if ($k !== $program->status)
        <form method="POST" action="{{ route('admin.programs.status', $program) }}" data-confirm="Ubah status program menjadi {{ $l }}?">@csrf<input type="hidden" name="status" value="{{ $k }}">
            <button class="btn-press text-xs font-bold px-4 py-2 rounded-xl {{ $k === 'active' ? 'bg-emerald-600 text-white' : ($k === 'cancelled' ? 'bg-red-50 text-red-600' : 'bg-cream text-forest') }}">{{ $k === 'active' ? 'Aktifkan' : ($k === 'finished' ? 'Tandai Selesai' : ($k === 'cancelled' ? 'Batalkan' : 'Jadikan Draft')) }}</button></form>
        @endif
    @endforeach
    @unless ($program->orders()->exists())
        <form method="POST" action="{{ route('admin.programs.destroy', $program) }}" class="ml-auto" data-confirm="Hapus program ini?">@csrf @method('DELETE')<button class="text-xs font-bold text-red-500 hover:underline">Hapus program</button></form>
    @endunless
</div>
@unless ($program->isOpen())<div class="mt-4 bg-amber-50 border border-amber-200 rounded-2xl px-5 py-3 text-sm font-semibold text-amber-800"><i class="fa-solid fa-lock mr-2"></i>Kasir program tertutup karena status program {{ strtolower($program->status_label) }}. Laporan tetap dapat dilihat.</div>@endunless
<div class="bg-white rounded-[2rem] border border-forest/5 shadow-sm p-6 mt-6">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-3"><div><h3 class="font-display font-extrabold text-lg"><i class="fa-solid fa-boxes-stacked text-hred mr-2"></i>Barang Program</h3>
        <p class="text-xs text-slate-500">Barang yang dibawa ke program ini — terpisah dari produk online & POS toko.</p></div>
        <a href="{{ route('admin.programs.items', $program) }}" class="btn-press bg-forest text-white px-5 py-2.5 rounded-xl text-sm font-bold"><i class="fa-solid fa-pen-to-square mr-1"></i>Kelola Barang (tambah / edit / hapus)</a></div>
    <div class="overflow-x-auto"><table class="w-full text-sm min-w-[520px]"><thead class="text-[11px] uppercase text-slate-400"><tr><th class="text-left py-2">Barang</th><th class="text-right">Harga</th><th>Dibawa</th><th>Terjual</th><th>Sisa</th></tr></thead><tbody class="divide-y divide-forest/5">
    @forelse (collect($items)->take(8) as $it)<tr><td class="py-2.5 font-bold">{{ $it['name'] }} <span class="text-[11px] font-normal text-slate-400">{{ $it['unit'] }}</span></td><td class="text-right font-num">@rp($it['price'])</td><td class="text-center font-num">{{ $it['brought'] }}</td><td class="text-center font-num">{{ $it['sold'] }}</td><td class="text-center font-num font-bold">{{ $it['stock'] }}</td></tr>
    @empty<tr><td colspan="5" class="py-6 text-center text-slate-400">Belum ada barang. Klik "Kelola Barang" untuk menambahkan barang yang dibawa ke program ini.</td></tr>@endforelse</tbody></table></div>
    @if (count($items) > 8)<p class="text-xs text-slate-400 mt-2">+ {{ count($items) - 8 }} barang lain…</p>@endif
</div>
<div class="mt-6">@include('programs._promos', ['program' => $program, 'promos' => $promos, 'items' => $items])</div>
<h2 class="font-display font-extrabold text-xl mt-8 mb-4">Laporan Penjualan Program</h2>
@include('programs._report', ['program' => $program, 's' => $s, 'orders' => $orders, 'viewer' => 'admin'])
@endsection
