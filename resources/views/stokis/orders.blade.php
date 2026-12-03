@extends('layouts.panel')
@section('title', 'Pesanan Borongan')
@section('heading', 'Pesanan Borongan')
@section('subheading', 'Invoice PAC yang diteruskan admin ke gudang Anda.')
@section('content')
<form class="mb-5">
    <select name="status" class="fm-input max-w-xs" onchange="this.form.submit()">
        <option value="">Semua status</option>
        @foreach (\App\Models\DistributionOrder::LABELS as $k => $l)
            @if ($k !== 'unsent')
                <option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>
            @endif
        @endforeach
    </select>
</form>

<div class="flex items-center justify-end mb-3">
    @include('partials.per-page', ['id' => 'stokis_orders'])
</div>

<div class="bg-white rounded-[2rem] border border-forest/5 shadow-sm overflow-x-auto">
    <table class="w-full text-sm min-w-[720px]">
        <thead class="bg-cream text-[11px] uppercase tracking-wider text-slate-500">
            <tr>
                <th class="text-left p-4">Invoice</th>
                <th class="text-left">PAC</th>
                <th class="text-left">Wilayah</th>
                <th>Status</th>
                <th>Dikirim Admin</th>
                <th></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-forest/5">
            @forelse ($dists as $d)
                @php($p = $d->order->user?->pacProfile)
                <tr class="hover:bg-cream/50">
                    <td class="p-4 font-bold font-num">{{ $d->order->invoice_no }}</td>
                    <td>
                        <b>{{ $p?->pac_name }}</b>
                        <p class="text-xs text-slate-400">{{ $p?->coordinator_name }}</p>
                    </td>
                    <td>{{ $p?->district?->name }}</td>
                    <td class="text-center">@include('partials.dist-badge', ['status' => $d->status])</td>
                    <td class="text-center text-xs font-num">{{ $d->sent_at?->format('d/m/Y H:i') }}</td>
                    <td class="p-4 text-right">
                        <a href="{{ route('stokis.orders.show', $d) }}" class="btn-press inline-block {{ $d->status === 'pending_confirmation' ? 'bg-hred' : 'bg-forest' }} text-white text-xs font-bold px-4 py-2 rounded-xl">
                            {{ $d->status === 'pending_confirmation' ? 'Konfirmasi' : 'Detail' }}
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="p-10 text-center text-slate-400">Belum ada pesanan.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-5">{{ $dists->links() }}</div>
@endsection