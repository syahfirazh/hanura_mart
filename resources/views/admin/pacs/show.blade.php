@extends('layouts.panel')
@section('title', $pac->pacProfile?->pac_name)
@section('heading', $pac->pacProfile?->pac_name)
@section('actions')<a href="{{ route('admin.pacs.index') }}" class="btn-press bg-white border border-forest/10 px-5 py-3 rounded-2xl text-sm font-bold"><i class="fa-solid fa-arrow-left mr-2"></i>Kembali</a>@endsection
@section('content')
@php($p = $pac->pacProfile)
<div class="grid lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm text-sm space-y-2">
        <h3 class="font-display font-extrabold text-lg mb-2">Profil Koordinator</h3>
        <p><span class="text-slate-500">Koordinator:</span> <b>{{ $p->coordinator_name }}</b></p>
        <p><span class="text-slate-500">WhatsApp:</span> <b class="font-num">{{ \App\Support\Fmt::localPhone($p->phone) }}</b> <a class="text-green-600 font-bold ml-1" target="_blank" href="https://wa.me/{{ $p->phone }}"><i class="fa-brands fa-whatsapp"></i></a></p>
        <p><span class="text-slate-500">Email:</span> {{ $pac->email }}</p><p><span class="text-slate-500">Kecamatan:</span> {{ $p->district?->name }}</p><p><span class="text-slate-500">Dapil:</span> {{ $p->dapil?->name }}</p>
        <p><span class="text-slate-500">Alamat:</span> {{ $p->address }}</p>
        <a href="{{ $p->maps_link }}" target="_blank" rel="noopener" class="btn-press inline-block mt-2 bg-forest text-white px-4 py-2 rounded-xl text-xs font-bold"><i class="fa-solid fa-map-location-dot mr-1"></i>Lihat di Google Maps</a>
        <p class="pt-3 border-t border-forest/10 mt-3"><span class="text-slate-500">Data warga tersimpan:</span> <b class="font-num">{{ $wargaCount }}</b></p>
        <p><span class="text-slate-500">Promosi WA:</span> <b>{{ $p->wa_consent ? 'Setuju' : 'Tidak' }}</b></p>
    </div>
    <div class="lg:col-span-2 bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm overflow-x-auto">
        <h3 class="font-display font-extrabold text-lg mb-3">Transaksi Terbaru</h3>
        <table class="w-full text-sm min-w-[520px]"><tbody class="divide-y divide-forest/5">
        @forelse ($orders as $o)<tr><td class="py-3"><a href="{{ route('admin.borongan.show', $o) }}" class="font-bold font-num hover:text-deep">{{ $o->invoice_no }}</a><p class="text-xs text-slate-400">{{ $o->created_at->format('d/m/Y') }}</p></td>
            <td class="font-num font-bold text-right">@rp($o->grand_total)</td><td class="text-center"><span class="text-[10px] font-extrabold px-2.5 py-1 rounded-full {{ $o->payment_badge }}">{{ $o->payment_label }}</span></td>
            <td class="text-right">@if ($o->isPaid())@include('partials.dist-badge', ['status' => $o->distribution?->status])@endif</td></tr>
        @empty<tr><td class="py-6 text-center text-slate-400">Belum ada transaksi.</td></tr>@endforelse</tbody></table>
    </div>
</div>
@endsection
