@php
    $role = strtoupper(trim($role ?? 'OWNER'));
    $subtitle = $subtitle ?? null;
@endphp

<div class="flex flex-col items-center select-none">
    <div class="inline-flex flex-col items-center">
        {{-- Logo Singa (Rapat & Simetris ke Teks) --}}
        <img
            src="{{ asset('img/brand/hanura.png') }}"
            alt="Logo Gerai Pangan Nurani"
            class="w-16 h-16 object-contain mb-0.5 drop-shadow-sm"
        >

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
```[cite: 7]

---

### 2. Cara Memanggilnya di View Folder `auth/`

Buka file-file login di dalam folder `resources/views/auth/` (atau view login masing-masing role) lalu pasang `@include` yang sama agar posisi dan lebar tulisan role identik di semua form login[cite: 25]:

```blade
{{-- Login Owner --}}
@include('partials.login-brand-header', [
    'role' => 'OWNER',
    'subtitle' => 'Panel Monitoring Eksekutif'
])

{{-- Login Admin DPC --}}
@include('partials.login-brand-header', [
    'role' => 'ADMIN',
    'subtitle' => 'Portal Administrasi & Kasir DPC'
])

{{-- Login Stokis --}}
@include('partials.login-brand-header', [
    'role' => 'STOKIS',
    'subtitle' => 'Portal Gudang & Distribusi'
])

{{-- Login PAC --}}
@include('partials.login-brand-header', [
    'role' => 'PAC',
    'subtitle' => 'Portal Koordinator Wilayah PAC'
])
```[cite: 25]

*(Catatan: path gambar disesuaikan ke `asset('img/brand/hanura.png')` mengikuti struktur aset yang dipakai di aplikasi)*[cite: 7]. Kalau di dalam folder `resources/views/auth/` nama file login-nya berbeda (misalnya `login.blade.php` tunggal dengan variabel role), kirimkan saja isi file login tersebut ke sini biar langsung pas.