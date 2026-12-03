@extends('layouts.shop')
@section('title', 'Kontak | ' . config('hanura.name'))

@section('content')
<section class="max-w-5xl mx-auto px-6 pt-6">
    <div class="bg-forest rounded-[2.5rem] p-10 md:p-14 relative overflow-hidden">
        <div class="absolute -right-10 -top-10 w-72 h-72 bg-lime/20 rounded-full blur-3xl"></div>
        <p class="text-xs font-extrabold tracking-[0.25em] text-lime uppercase">Kontak</p>
        <h1 class="text-4xl font-extrabold text-white mt-2">Hubungi {{ config('hanura.name') }}</h1>
    </div>
    <div class="grid md:grid-cols-3 gap-6 mt-10">
        @foreach ([
            ['fa-location-dot', 'Alamat Toko', config('hanura.address'), null],
            ['fa-brands fa-whatsapp', 'WhatsApp', config('hanura.phone'), 'https://wa.me/' . config('hanura.whatsapp')],
            ['fa-envelope', 'Email', config('hanura.email'), 'mailto:' . config('hanura.email')],
        ] as $i => [$ic, $t, $v, $href])
            <div class="reveal card-hover bg-white rounded-[2rem] p-8 border border-forest/5" data-delay="{{ $i + 1 }}">
                <div class="w-14 h-14 rounded-2xl bg-lime text-forest flex items-center justify-center text-2xl"><i class="{{ str_contains($ic, 'fa-brands') ? $ic : 'fa-solid ' . $ic }}"></i></div>
                <h3 class="font-display font-extrabold text-lg mt-5">{{ $t }}</h3>
                @if ($href)<a href="{{ $href }}" target="_blank" rel="noopener" class="text-slate-600 mt-1 block hover:text-deep font-medium">{{ $v }}</a>
                @else<p class="text-slate-600 mt-1 font-medium">{{ $v }}</p>@endif
            </div>
        @endforeach
    </div>
    <div class="reveal bg-white rounded-[2rem] p-8 mt-8 border border-forest/5">
        <h3 class="font-display font-extrabold text-xl">Jam Operasional</h3>
        <p class="text-slate-600 mt-2 font-medium">Senin – Sabtu: 07.00 – 17.00 WIB · Minggu: 08.00 – 13.00 WIB</p>
    </div>
</section>
@endsection
