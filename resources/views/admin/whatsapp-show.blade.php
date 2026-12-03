@extends('layouts.panel')
@section('title', 'Status Pesan')
@section('heading', 'Status Pengiriman WhatsApp')
@section('actions')<a href="{{ route('admin.whatsapp.index') }}" class="btn-press bg-white border border-forest/10 px-5 py-3 rounded-2xl text-sm font-bold"><i class="fa-solid fa-arrow-left mr-2"></i>Kembali</a>@endsection
@section('content')
<div class="grid lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm space-y-3 text-sm">
        <p class="text-xs font-extrabold uppercase tracking-wider text-slate-400">Pesan</p>
        @if ($m->image_url)<img src="{{ $m->image_url }}" class="rounded-2xl w-full" alt="">@endif
        <p class="whitespace-pre-line">{{ $m->body ?: '[Hanya gambar]' }}</p>
        <div class="pt-3 border-t border-forest/10 grid grid-cols-2 gap-2 text-center">
            @foreach ([['Total', $m->total, 'text-forest'], ['Terkirim', $m->sent_count, 'text-emerald-600'], ['Gagal', $m->failed_count, 'text-red-500'], ['Dilewati', $m->skipped_count, 'text-amber-600']] as [$l, $v, $c])<div class="bg-cream rounded-xl py-2"><p class="font-num font-extrabold text-xl {{ $c }}">{{ $v }}</p><p class="text-[10px] uppercase text-slate-500 font-bold">{{ $l }}</p></div>@endforeach</div>
        <p class="text-xs text-slate-500">Target: {{ $m->audience }} · oleh {{ $m->user?->name }} · {{ $m->created_at->format('d/m/Y H:i') }}</p>
        <a href="{{ request()->fullUrl() }}" class="btn-press block text-center bg-forest text-white py-2.5 rounded-xl text-xs font-bold"><i class="fa-solid fa-rotate mr-1"></i>Muat ulang status</a>
    </div>
    <div class="lg:col-span-2 bg-white rounded-[2rem] border border-forest/5 shadow-sm overflow-x-auto">
        <table class="w-full text-sm min-w-[560px]"><thead class="bg-cream text-[11px] uppercase tracking-wider text-slate-500"><tr><th class="text-left p-4">Penerima</th><th class="text-left">Nomor</th><th>Status</th><th>Coba</th><th class="text-left">Keterangan</th></tr></thead><tbody class="divide-y divide-forest/5">
        @foreach ($recipients as $r)<tr><td class="p-4 font-bold">{{ $r->name }}</td><td class="font-num">{{ \App\Support\Fmt::maskPhone($r->phone) }}</td>
            <td class="text-center"><span class="text-[10px] font-extrabold px-2.5 py-1 rounded-full {{ ['sent' => 'bg-emerald-100 text-emerald-700', 'simulated' => 'bg-sky-100 text-sky-700', 'failed' => 'bg-red-100 text-red-600', 'skipped' => 'bg-amber-100 text-amber-700', 'queued' => 'bg-slate-200 text-slate-600'][$r->status] ?? '' }}">{{ ['sent' => 'Terkirim', 'simulated' => 'Simulasi', 'failed' => 'Gagal', 'skipped' => 'Dilewati', 'queued' => 'Antre'][$r->status] ?? $r->status }}</span></td>
            <td class="text-center font-num">{{ $r->attempts }}</td><td class="text-xs text-slate-500 max-w-[220px] truncate" title="{{ $r->response }}">{{ $r->response }}</td></tr>@endforeach</tbody></table>
        <div class="p-4">{{ $recipients->links() }}</div>
    </div>
</div>
@endsection
