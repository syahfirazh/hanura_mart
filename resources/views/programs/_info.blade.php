{{-- Kartu informasi program. Variabel: $program --}}
<div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div><span class="text-[10px] font-extrabold px-3 py-1 rounded-full {{ $program->status_badge }}">{{ $program->status_label }}</span>
            <h2 class="font-display font-extrabold text-2xl mt-2">{{ $program->name }}</h2>
            @if ($program->description)<p class="text-sm text-slate-600 mt-1 max-w-3xl">{{ $program->description }}</p>@endif</div>
        <a href="{{ $program->maps_link }}" target="_blank" rel="noopener" class="btn-press bg-forest text-white px-4 py-2.5 rounded-xl text-xs font-bold"><i class="fa-solid fa-map-location-dot mr-1"></i>Google Maps</a>
    </div>
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-x-6 gap-y-3 mt-5 text-sm">
        <p><span class="block text-[11px] uppercase tracking-wider text-slate-400 font-bold">Tanggal</span><b>{{ $program->date_label }}</b>@if ($program->time_label)<span class="block text-xs text-slate-500">{{ $program->time_label }}</span>@endif</p>
        <p><span class="block text-[11px] uppercase tracking-wider text-slate-400 font-bold">Lokasi</span><b>{{ $program->venue }}</b><span class="block text-xs text-slate-500">{{ $program->address }}</span></p>
        <p><span class="block text-[11px] uppercase tracking-wider text-slate-400 font-bold">Daerah</span><b>{{ $program->district?->name }}</b><span class="block text-xs text-slate-500">{{ $program->dapil?->name }} · Kab. Sukabumi</span></p>
        <p><span class="block text-[11px] uppercase tracking-wider text-slate-400 font-bold">Penanggung Jawab</span><b>{{ $program->pic_name ?: '-' }}</b>@if ($program->pic_phone)<span class="block text-xs text-slate-500 font-num">{{ \App\Support\Fmt::localPhone($program->pic_phone) }}</span>@endif</p>
    </div>
    @if ($program->notes)<p class="text-xs text-slate-500 mt-4 bg-cream rounded-xl p-3">Catatan: {{ $program->notes }}</p>@endif
</div>
