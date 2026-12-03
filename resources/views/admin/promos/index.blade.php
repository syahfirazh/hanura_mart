@extends('layouts.panel')
@section('title', 'Promo')
@section('heading', 'Promo & Diskon')
@section('subheading', 'Atur diskon persen atau nominal untuk produk pilihan.')
@section('actions')<a href="{{ route('admin.promos.create') }}" class="btn-press bg-forest text-white px-5 py-3 rounded-2xl text-sm font-bold"><i class="fa-solid fa-plus mr-2"></i>Buat Promo</a>@endsection

@section('content')
<div class="grid md:grid-cols-2 xl:grid-cols-3 gap-5">
@forelse ($promos as $p)
    @php($st = $p->status_label)
    <div class="bg-white rounded-[2rem] p-6 border border-forest/5 shadow-sm flex flex-col">
        <div class="flex justify-between items-start gap-3">
            <span class="px-3 py-1 rounded-full text-[10px] font-extrabold uppercase {{ $st === 'Berjalan' ? 'bg-lime text-forest' : ($st === 'Akan Datang' ? 'bg-amber-100 text-amber-700' : 'bg-slate-200 text-slate-500') }}">{{ $st }}</span>
            <span class="font-display font-extrabold text-2xl text-deep font-num">{{ $p->value_label }}</span>
        </div>
        <h3 class="font-display font-extrabold text-lg mt-3">{{ $p->name }}</h3>
        <p class="text-sm text-slate-500 mt-1 flex-1">{{ $p->description }}</p>
        <div class="text-xs text-slate-500 font-semibold mt-4 space-y-1">
            <p><i class="fa-solid fa-boxes-stacked w-4 text-deep"></i> {{ $p->products_count }} produk</p>
            <p><i class="fa-regular fa-calendar w-4 text-deep"></i> {{ $p->starts_at?->format('d/m/Y') ?? 'Sekarang' }} – {{ $p->ends_at?->format('d/m/Y') ?? 'Tanpa batas' }}</p>
        </div>
        <div class="flex gap-2 mt-5 pt-4 border-t border-forest/5">
            <a href="{{ route('admin.promos.edit', $p) }}" class="btn-press flex-1 text-center bg-cream hover:bg-lime/50 py-2.5 rounded-xl text-xs font-bold">Edit</a>
            <form method="POST" action="{{ route('admin.promos.destroy', $p) }}" data-confirm="Hapus promo {{ $p->name }}?">@csrf @method('DELETE')<button class="btn-press bg-red-50 text-red-500 hover:bg-red-100 px-4 py-2.5 rounded-xl text-xs font-bold">Hapus</button></form>
        </div>
    </div>
@empty
    <div class="md:col-span-3 text-center py-20 bg-white rounded-[2rem] border border-dashed border-sage"><i class="fa-solid fa-percent text-3xl text-sage"></i><p class="font-bold mt-3">Belum ada promo</p></div>
@endforelse
</div>
<div class="mt-6">{{ $promos->links() }}</div>
@endsection
