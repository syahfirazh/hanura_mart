@extends('layouts.panel')
@section('title', 'Aktivitas')
@section('heading', 'Aktivitas Sistem')
@section('content')
<div class="flex items-center justify-end mb-3">
    @include('partials.per-page', ['id' => 'owner_activity'])
</div>

<div class="bg-white rounded-[2rem] border border-gold/20 shadow-sm overflow-x-auto"><table class="w-full text-sm min-w-[560px]"><tbody class="divide-y divide-forest/5">@foreach ($logs as $l)<tr><td class="p-4 font-num text-xs text-slate-400 whitespace-nowrap">{{ $l->created_at->format('d/m/Y H:i') }}</td><td class="font-bold text-xs">{{ $l->action }}</td><td>{{ $l->description }}</td><td class="text-xs text-slate-500">{{ $l->user?->name ?? 'Sistem' }}</td></tr>@endforeach</tbody></table></div>
<div class="mt-5">{{ $logs->links() }}</div>
@endsection