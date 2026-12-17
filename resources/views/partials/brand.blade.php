{{-- Logo + identitas GPH | GPN (Hanura/Singa hanya untuk Admin & Owner) --}}
@php
    $size = $size ?? 'md';
    $dark = $dark ?? false;
    $userRole = strtolower((string) (auth()->user()?->role?->name ?? ''));
    $showHanura = $forceHanura ?? in_array($userRole, ['admin', 'owner'], true);

    $h = ['sm' => 'h-8', 'md' => 'h-10', 'lg' => 'h-14'][$size] ?? 'h-10';
    $pairSize = ['sm' => 'w-8 h-8', 'md' => 'w-9 h-9', 'lg' => 'w-11 h-11'][$size] ?? 'w-9 h-9';
    $miniSize = ['sm' => 'w-3.5 h-3.5', 'md' => 'w-4 h-4', 'lg' => 'w-5 h-5'][$size] ?? 'w-4 h-4';
    $sub = $dark ? 'text-white/85' : 'text-slate-600';
    $ring = $dark ? 'ring-white/25 bg-white/10' : 'ring-emerald-900/10 bg-white';
@endphp

@if ($showHanura)
    <span class="inline-flex flex-col items-center justify-center text-center gap-1.5 group select-none">
        <span class="flex items-center justify-center">
            <img
                src="{{ asset('img/brand/hanura.png') }}"
                alt="Logo Gerai Pangan Nurani"
                class="{{ $h }} max-h-14 w-auto object-contain transition-transform duration-300 group-hover:scale-105 group-hover:-rotate-3 drop-shadow"
            >
        </span>
        <span class="inline-flex items-center justify-center gap-2 text-[10px] font-extrabold tracking-[0.18em] {{ $sub }}">
            <img src="{{ asset('img/brand/gph.png') }}" alt="GPH" class="{{ $miniSize }} rounded-full object-cover ring-1 {{ $ring }}">
            <span>GPH</span>
            <span class="text-amber-500 text-xs leading-none">|</span>
            <img src="{{ asset('img/brand/gpn.png') }}" alt="GPN" class="{{ $miniSize }} rounded-full object-cover ring-1 {{ $ring }}">
            <span>GPN</span>
        </span>
    </span>
@else
    <span class="inline-flex items-center gap-2.5 group select-none">
        <img
            src="{{ asset('img/brand/gph.png') }}"
            alt="Gerai Pangan Hemat"
            class="{{ $pairSize }} rounded-full object-cover ring-2 {{ $ring }} shadow-sm transition-transform duration-300 group-hover:scale-105"
        >
        <img
            src="{{ asset('img/brand/gpn.png') }}"
            alt="Gerai Pangan Nurani"
            class="{{ $pairSize }} rounded-full object-cover ring-2 {{ $ring }} shadow-sm transition-transform duration-300 group-hover:scale-105"
        >
        <span class="font-display font-extrabold tracking-[0.14em] {{ $size === 'lg' ? 'text-sm' : 'text-xs' }} {{ $dark ? 'text-white' : 'text-slate-900' }}">
            GPH <span class="text-amber-500 mx-1">|</span> GPN
        </span>
    </span>
@endif