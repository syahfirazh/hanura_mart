{{-- Logo Partai Hanura + identitas kolaborasi GPH | GPN (dipakai header, login, footer) --}}
@php
    $size = $size ?? 'md';
    $dark = $dark ?? false;
    $h = ['sm' => 'h-8', 'md' => 'h-10', 'lg' => 'h-14'][$size] ?? 'h-10';
    $txt = $dark ? 'text-white' : 'text-forest';
    $sub = $dark ? 'text-white/80' : 'text-slate-500';
@endphp
<span class="inline-flex flex-col items-start gap-1 group">
    <span class="flex items-center gap-2.5">
        <img src="{{ asset('img/brand/hanura.png') }}" alt="Logo Partai Hanura" class="{{ $h }} max-h-14 w-auto object-contain transition-transform duration-300 group-hover:scale-105 group-hover:-rotate-3 drop-shadow">
        <span class="font-display font-extrabold tracking-tight leading-none {{ $txt }} {{ $size === 'lg' ? 'text-2xl' : 'text-xl' }}">HANURA</span>
    </span>
    <span class="inline-flex items-center gap-1.5 text-[10px] font-extrabold tracking-[0.18em] {{ $sub }}">
        <img src="{{ asset('img/brand/gph.png') }}" alt="GPH" class="w-4 h-4 max-h-4 rounded-full object-cover ring-1 ring-white/60">GPH
        <span class="text-gold text-xs leading-none">|</span>
        <img src="{{ asset('img/brand/gpn.png') }}" alt="GPN" class="w-4 h-4 max-h-4 rounded-full object-cover ring-1 ring-white/60">GPN
    </span>
</span>