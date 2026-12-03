@extends('layouts.panel')
@section('title', $w?->name)
@section('heading', $w?->name)
@section('actions')
    @if ($w)
        <a href="{{ route('admin.stokis.ship', ['warehouse_id' => $w->id]) }}" class="btn-press bg-forest text-white px-5 py-3 rounded-2xl text-sm font-bold mr-2">
            <i class="fa-solid fa-truck-ramp-box mr-2"></i>Kirim Barang ke Gudang Ini
        </a>
    @endif
    <a href="{{ route('admin.stokis.index') }}" class="btn-press bg-white border border-forest/10 px-5 py-3 rounded-2xl text-sm font-bold"><i class="fa-solid fa-arrow-left mr-2"></i>Kembali</a>
@endsection
@section('content')
<div class="grid lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm text-sm space-y-2">
        <h3 class="font-display font-extrabold text-lg mb-2">Profil Gudang</h3>
        <p><span class="text-slate-500">Stokis:</span> <b>{{ $stokis->stokisProfile?->stokis_name }}</b></p><p><span class="text-slate-500">Email:</span> {{ $stokis->email }}</p>
        <p><span class="text-slate-500">Telepon:</span> <b class="font-num">{{ \App\Support\Fmt::localPhone($w?->phone) }}</b></p><p><span class="text-slate-500">Wilayah:</span> {{ $w?->district?->name }} · {{ $w?->dapil?->name }}</p>
        <p><span class="text-slate-500">Alamat:</span> {{ $w?->address }}</p>
        <p><span class="text-slate-500">Verifikasi:</span> {{ $stokis->stokisProfile?->verified_at?->format('d/m/Y H:i') ?? 'Belum' }}</p>
        @if ($w)<a href="{{ $w->maps_link }}" target="_blank" rel="noopener" class="btn-press inline-block mt-2 bg-forest text-white px-4 py-2 rounded-xl text-xs font-bold"><i class="fa-solid fa-map-location-dot mr-1"></i>Google Maps</a>@endif
    </div>
    <div class="lg:col-span-2 bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm overflow-x-auto"><h3 class="font-display font-extrabold text-lg mb-3">Stok Gudang (hanya lihat)</h3>
        <table class="w-full text-sm min-w-[360px]"><tbody class="divide-y divide-forest/5">@forelse ($w?->stocks ?? [] as $s)<tr><td class="py-2.5 font-bold">{{ $s->product?->name }}</td><td class="text-right font-num">{{ $s->qty }} {{ $s->product?->unit }}</td></tr>@empty<tr><td class="py-6 text-center text-slate-400">Belum ada stok tercatat.</td></tr>@endforelse</tbody></table></div>
    <div class="lg:col-span-3 bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm overflow-x-auto"><h3 class="font-display font-extrabold text-lg mb-3">Invoice Stokis / Dokumen Gudang Terbaru</h3>
        <table class="w-full text-sm min-w-[560px]"><tbody class="divide-y divide-forest/5">
        @forelse ($docs as $dx)<tr><td class="py-2.5 font-bold font-num">{{ $dx->number }}</td><td class="text-xs font-num">{{ $dx->created_at->format('d/m/Y H:i') }}</td><td class="text-xs">{{ $dx->type_label }} → {{ $dx->destination_label }}</td><td class="text-center font-num">{{ $dx->total_qty }}</td>
            <td class="text-right"><a href="{{ route('admin.gudang.doc', $dx) }}" target="_blank" class="text-xs font-bold text-deep hover:underline mr-3">Lihat / Cetak</a><a href="{{ route('admin.gudang.doc.pdf', $dx) }}" class="text-xs font-bold text-amber-700 hover:underline">PDF</a></td></tr>
        @empty<tr><td class="py-5 text-center text-slate-400">Belum ada dokumen gudang.</td></tr>@endforelse</tbody></table></div>
</div>
@endsection