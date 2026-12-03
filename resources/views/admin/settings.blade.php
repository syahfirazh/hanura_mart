@extends('layouts.panel')
@section('title', 'Pengaturan')
@section('heading', 'Pengaturan')
@section('subheading', 'Master wilayah: dapil Kabupaten Sukabumi dan relasinya dengan kecamatan.')
@section('content')
<div class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        @foreach ($dapils as $d)
            <div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm">
                <div class="flex justify-between items-center mb-3"><h3 class="font-display font-extrabold text-lg">{{ $d->name }}</h3><span class="text-xs font-bold text-slate-400">{{ $d->districts->count() }} kecamatan{{ $d->seats ? ' · ' . $d->seats . ' kursi' : '' }}</span></div>
                <div class="grid sm:grid-cols-2 gap-2">
                    @foreach ($d->districts as $k)
                        <form method="POST" action="{{ route('admin.settings.district.update', $k) }}" class="flex items-center gap-2 bg-cream rounded-xl pl-3 pr-1.5 py-1.5">@csrf @method('PUT')
                            <span class="flex-1 text-sm font-semibold truncate">{{ $k->name }}</span>
                            <select name="dapil_id" onchange="this.form.submit()" class="text-xs bg-white rounded-lg border border-forest/10 py-1 px-1.5"><option value="">—</option>@foreach ($dapils as $x)<option value="{{ $x->id }}" @selected($x->id === $k->dapil_id)>D{{ $x->number }}</option>@endforeach</select></form>
                    @endforeach
                </div>
            </div>
        @endforeach
        @if ($unassigned->count())<div class="bg-amber-50 border border-amber-200 rounded-[2rem] p-6"><h3 class="font-bold mb-2">Kecamatan tanpa dapil</h3>
            @foreach ($unassigned as $k)<form method="POST" action="{{ route('admin.settings.district.update', $k) }}" class="flex items-center gap-2 mb-1.5">@csrf @method('PUT')<span class="flex-1 text-sm">{{ $k->name }}</span>
                <select name="dapil_id" onchange="this.form.submit()" class="text-xs bg-white rounded-lg border py-1 px-1.5"><option value="">—</option>@foreach ($dapils as $x)<option value="{{ $x->id }}">D{{ $x->number }}</option>@endforeach</select></form>@endforeach</div>@endif
    </div>
    <div class="space-y-6">
        <form method="POST" action="{{ route('admin.settings.district.store') }}" class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm space-y-3">@csrf
            <h3 class="font-display font-extrabold text-lg">Tambah Kecamatan</h3>
            <input name="name" class="fm-input" placeholder="Nama kecamatan" required><select name="dapil_id" class="fm-input"><option value="">Tanpa dapil</option>@foreach ($dapils as $x)<option value="{{ $x->id }}">{{ $x->name }}</option>@endforeach</select>
            <button class="btn-press w-full bg-forest text-white py-3 rounded-2xl font-bold">Tambah</button></form>
        <form method="POST" action="{{ route('admin.settings.dapil.store') }}" class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm space-y-3">@csrf
            <h3 class="font-display font-extrabold text-lg">Tambah Dapil</h3>
            <input name="number" type="number" min="1" class="fm-input" placeholder="Nomor dapil" required><input name="seats" type="number" min="1" class="fm-input" placeholder="Jumlah kursi (opsional)">
            <button class="btn-press w-full bg-forest text-white py-3 rounded-2xl font-bold">Tambah</button></form>
        <div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm"><h3 class="font-display font-extrabold text-lg mb-3">Log Audit Terakhir</h3>
            @foreach ($logs as $l)<div class="py-2 border-b border-forest/5 last:border-0"><p class="text-xs font-bold">{{ $l->description }}</p><p class="text-[10px] text-slate-400">{{ $l->created_at->format('d/m H:i') }} · {{ $l->user?->name ?? 'Sistem' }}</p></div>@endforeach</div>
    </div>
</div>
@endsection
