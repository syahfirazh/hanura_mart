@extends('layouts.panel')
@section('title', 'Riwayat Distribusi')
@section('heading', 'Riwayat Distribusi')
@section('content')
<div class="flex items-center justify-end mb-3">
    @include('partials.per-page', ['id' => 'stokis_history'])
</div>

<div class="bg-white rounded-[2rem] border border-forest/5 shadow-sm overflow-x-auto"><table class="w-full text-sm min-w-[620px]"><thead class="bg-cream text-[11px] uppercase tracking-wider text-slate-500"><tr><th class="text-left p-4">Invoice</th><th class="text-left">PAC</th><th>Status</th><th>Selesai</th><th>Bukti</th></tr></thead><tbody class="divide-y divide-forest/5">
@forelse ($dists as $d)<tr class="hover:bg-cream/50"><td class="p-4"><a href="{{ route('stokis.orders.show', $d) }}" class="font-bold font-num hover:text-deep">{{ $d->order->invoice_no }}</a></td><td>{{ $d->order->user?->pacProfile?->pac_name }}</td><td class="text-center">@include('partials.dist-badge', ['status' => $d->status])</td><td class="text-center font-num text-xs">{{ $d->delivered_at?->format('d/m/Y H:i') ?? '-' }}</td><td class="text-center">{{ $d->proofs->count() }} foto</td></tr>
@empty<tr><td colspan="5" class="p-10 text-center text-slate-400">Belum ada riwayat.</td></tr>@endforelse</tbody></table></div>
<div class="mt-5">{{ $dists->links() }}</div>
@endsection