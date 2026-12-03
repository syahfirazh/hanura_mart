@extends('layouts.shop')
@section('title', 'Riwayat Pembelian | ' . config('hanura.name'))
@section('content')
<section class="max-w-xl mx-auto px-6 pt-6">
    <div class="bg-white rounded-[2.5rem] p-8 md:p-10 border border-forest/5 shadow-xl">
        <div class="w-16 h-16 rounded-2xl bg-lime text-forest flex items-center justify-center text-2xl"><i class="fa-solid fa-clock-rotate-left"></i></div>
        <h1 class="text-3xl font-extrabold mt-5">Riwayat Pembelian</h1>
        <p class="text-slate-500 mt-1 text-sm">Tanpa login. Masukkan nama dan NIK yang dipakai saat berbelanja; kami akan mengirim kode OTP ke nomor telepon terdaftar untuk keamanan.</p>
        <form method="POST" action="{{ route('history.search') }}" class="space-y-4 mt-6">@csrf
            <div><label class="fm-label">Nama Lengkap</label><input class="fm-input" name="name" value="{{ old('name') }}" required maxlength="120"></div>
            <div><label class="fm-label">NIK (16 digit)</label><input class="fm-input font-num tracking-wider" name="nik" inputmode="numeric" maxlength="16" required autocomplete="off" placeholder="3201xxxxxxxxxxxx"></div>
            <button class="btn-press w-full bg-forest text-white py-4 rounded-2xl font-bold hover:bg-deep"><i class="fa-solid fa-shield-halved mr-2"></i>Lanjut Verifikasi OTP</button>
        </form>
        <p class="text-[11px] text-slate-500 mt-4"><i class="fa-solid fa-lock text-deep mr-1"></i>Nama & NIK hanya pencocokan awal. Riwayat baru terbuka setelah OTP benar. NIK tidak pernah ditampilkan utuh.</p>
    </div>
</section>
@endsection
