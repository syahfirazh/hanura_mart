@php
    $role = strtoupper(trim($role ?? 'OWNER'));
    $subtitle = $subtitle ?? null;
    $hasLion = in_array($role, ['OWNER', 'ADMIN'], true);
@endphp

<div class="flex flex-col items-center select-none">
    <div class="inline-flex flex-col items-center">
        @if ($hasLion)
            <img
                src="{{ asset('img/brand/hanura.png') }}"
                alt="Logo Gerai Pangan Nurani"
                class="w-16 h-16 object-contain mb-1.5 drop-shadow-sm"
            >
        @else
            <div class="flex items-center justify-center gap-2.5 mb-2">
                <img
                    src="{{ asset('img/brand/gph.png') }}"
                    alt="Gerai Pangan Hemat"
                    class="w-12 h-12 rounded-full object-cover ring-2 ring-emerald-800/15 shadow-sm bg-white"
                >
                <img
                    src="{{ asset('img/brand/gpn.png') }}"
                    alt="Gerai Pangan Nurani"
                    class="w-12 h-12 rounded-full object-cover ring-2 ring-amber-500/30 shadow-sm bg-white"
                >
            </div>
        @endif

        {{-- Lebar disamakan persis dengan blok GPN --}}
        <div class="w-[108px] flex flex-col items-stretch">
            <div class="w-full text-center font-extrabold text-[28px] leading-none tracking-[0.22em] pl-[0.22em] text-slate-900">
                GPN
            </div>

            <div class="w-full h-[2px] bg-amber-500 rounded-full my-1"></div>

            <div class="w-full flex justify-between items-center font-bold text-[12px] leading-none text-emerald-800 uppercase">
                @foreach(str_split($role) as $char)
                    <span>{{ $char }}</span>
                @endforeach
            </div>
        </div>
    </div>

    @if($subtitle)
        <p class="mt-3 text-xs text-slate-500 text-center">{{ $subtitle }}</p>
    @endif
</div>