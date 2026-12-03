@extends('layouts.panel')
@section('title', 'Kategori')
@section('heading', 'Kategori Produk')
@section('subheading', 'Kelompokkan produk agar mudah dicari pelanggan.')

@section('content')
<div class="grid lg:grid-cols-3 gap-6">
    <form method="POST" action="{{ route('admin.categories.store') }}" class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm space-y-4 h-fit">@csrf
        <h2 class="font-display font-extrabold text-lg">Tambah Kategori</h2>
        <div><label class="fm-label">Nama *</label><input name="name" required maxlength="100" value="{{ old('name') }}" class="fm-input"></div>
        <div><label class="fm-label">Ikon</label><select name="icon" class="fm-input">@foreach ($icons as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
        <div><label class="fm-label">Deskripsi</label><textarea name="description" rows="3" maxlength="300" class="fm-input">{{ old('description') }}</textarea></div>
        <button class="btn-press w-full bg-forest text-white py-3.5 rounded-2xl font-bold">Tambah</button>
    </form>

    <div class="lg:col-span-2 space-y-3">
        @foreach ($categories as $c)
            <div class="bg-white rounded-[1.75rem] p-5 border border-forest/5 shadow-sm">
                <form method="POST" action="{{ route('admin.categories.update', $c) }}" class="grid sm:grid-cols-12 gap-3 items-end">@csrf @method('PUT')
                    <div class="sm:col-span-1 hidden sm:flex w-11 h-11 rounded-xl bg-forest text-lime items-center justify-center"><i class="fa-solid {{ $c->icon }}"></i></div>
                    <div class="sm:col-span-4"><label class="fm-label">Nama</label><input name="name" value="{{ $c->name }}" required class="fm-input"></div>
                    <div class="sm:col-span-2"><label class="fm-label">Ikon</label><select name="icon" class="fm-input">@foreach ($icons as $k => $l)<option value="{{ $k }}" @selected($c->icon === $k)>{{ $l }}</option>@endforeach</select></div>
                    <div class="sm:col-span-3"><label class="fm-label">Deskripsi</label><input name="description" value="{{ $c->description }}" class="fm-input"></div>
                    <button class="btn-press sm:col-span-2 bg-lime text-forest rounded-2xl font-bold text-sm py-3">Simpan</button>
                </form>
                <div class="flex justify-between items-center mt-3 pt-3 border-t border-forest/5">
                    <span class="text-xs font-semibold text-slate-500">{{ $c->products_count }} produk</span>
                    <form method="POST" action="{{ route('admin.categories.destroy', $c) }}" data-confirm="Hapus kategori {{ $c->name }}?">@csrf @method('DELETE')
                        <button class="text-xs font-bold text-red-500 hover:underline"><i class="fa-solid fa-trash mr-1"></i>Hapus</button></form>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
