@php
    $activeRole = strtoupper(trim($role ?? 'OWNER'));
@endphp

<div class="flex flex-col items-center select-none">
    <div class="inline-flex flex-col items-center">
        {{-- Logo Singa (jarak rapat & simetris ke blok teks) --}}
        <img
            src="{{ asset('img/brand/hanura.png') }}"
            alt="Logo Gerai Pangan Nurani"
            class="w-16 h-16 object-contain mb-0.5 drop-shadow-sm"
        >

        {{-- Lebar disamakan persis dengan lebar blok GPN --}}
        <div class="w-[104px] flex flex-col items-stretch">
            <div class="w-full text-center font-extrabold text-[28px] leading-none tracking-[0.22em] pl-[0.22em] text-slate-900">
                GPN
            </div>

            <div class="w-full h-[2px] bg-amber-500 rounded-full my-1"></div>

            <div class="w-full flex justify-between items-center font-bold text-[12px] leading-none text-emerald-800 uppercase">
                @foreach(str_split($activeRole) as $char)
                    <span>{{ $char }}</span>
                @endforeach
            </div>
        </div>
    </div>
</div>