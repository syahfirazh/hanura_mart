@php($c = [1 => ['text-yellow-400', 'Juara 1 (emas)'], 2 => ['text-slate-400', 'Juara 2 (perak)'], 3 => ['text-amber-700', 'Juara 3 (perunggu)']][$rank] ?? null)
@if ($c)<i class="fa-solid fa-crown {{ $c[0] }} drop-shadow" title="{{ $c[1] }}"></i>@else<span class="font-num text-xs text-slate-400 font-bold">#{{ $rank }}</span>@endif
