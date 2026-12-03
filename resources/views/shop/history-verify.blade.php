@extends('layouts.shop')
@section('title', 'Verifikasi OTP | ' . config('hanura.name'))
@section('content')
<section class="max-w-xl mx-auto px-6 pt-6">
    <div class="bg-white rounded-[2.5rem] p-8 md:p-10 border border-forest/5 shadow-xl text-center">
        <div class="w-16 h-16 mx-auto rounded-2xl bg-lime text-forest flex items-center justify-center text-2xl"><i class="fa-solid fa-message"></i></div>
        <h1 class="text-2xl font-extrabold mt-5">Masukkan Kode OTP</h1>
        <p class="text-slate-500 mt-1 text-sm">Kode 6 digit dikirim ke nomor <b class="font-num">{{ $phone }}</b>. Berlaku {{ config('hanura.otp.ttl') }} menit.</p>
        @if ($demo)
            <div class="mt-4 bg-amber-50 border border-amber-200 rounded-2xl p-3 text-xs text-amber-800"><b>Mode demo (lokal):</b> kode OTP Anda <b class="font-num text-lg tracking-widest">{{ $demo }}</b><br>Pada produksi (OTP_DRIVER=whatsapp) kode hanya dikirim ke WhatsApp.</div>
        @endif
        <form method="POST" action="{{ route('history.verify.post') }}" class="mt-6 space-y-4">@csrf
            <input class="fm-input text-center font-num text-3xl tracking-[0.5em]" name="code" inputmode="numeric" maxlength="6" autocomplete="one-time-code" autofocus required>
            <button class="btn-press w-full bg-forest text-white py-4 rounded-2xl font-bold hover:bg-deep">Verifikasi & Buka Riwayat</button>
        </form>
        <form method="POST" action="{{ route('history.resend') }}" class="mt-3">@csrf<button class="text-sm font-bold text-deep hover:underline">Kirim ulang kode</button></form>
    </div>
</section>
@endsection
