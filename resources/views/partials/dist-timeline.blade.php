@php
    $distObj = $d ?? ($distribution ?? null);
    $st = $status ?? ($distObj?->status ?? 'pending_confirmation');
    $actorRole = $actor ?? 'pac';

    $currentStep = match ($st) {
        'unsent', 'pending_confirmation' => 1,
        'received', 'processing'           => 2,
        'shipping'                         => 3,
        'delivered', 'completed'           => 4,
        default                            => 1,
    };

    $scene = match ($currentStep) {
        1 => [
            'mode'  => 'admin',
            'title' => match ($actorRole) {
                'stokis' => 'Pesanan Masuk dari Admin · Konfirmasi & Siapkan Barang',
                'admin'  => 'Sudah Dikirim ke Stokis · Menunggu Konfirmasi Stokis',
                default  => 'Admin Telah Mengonfirmasi & Mengirim ke Stokis',
            },
            'desc'  => match ($actorRole) {
                'stokis' => 'Admin DPC telah mengonfirmasi dan mengirim pesanan ke gudang Anda. Silakan konfirmasi lalu siapkan barang.',
                'admin'  => 'Pesanan sudah dikonfirmasi dan diteruskan ke gudang stokis. Menunggu stokis mengonfirmasi & menyiapkan barang.',
                default  => 'Admin DPC telah mengonfirmasi dan mengirim pesanan ke stokis. Menunggu stokis mengonfirmasi & menyiapkan barang.',
            },
            'box'   => 'bg-amber-50/90 border-amber-200 text-amber-950',
        ],
        2 => [
            'mode'  => 'packing',
            'title' => match ($actorRole) {
                'stokis' => 'Stokis Konfirmasi & Menyiapkan Barang',
                'admin'  => 'Stokis Sedang Menyiapkan Barang',
                default  => 'Stokis Mengonfirmasi & Menyiapkan Barang',
            },
            'desc'  => match ($actorRole) {
                'stokis' => 'Pesanan telah dikonfirmasi. Siapkan barang di Kasir Gudang & terbitkan Invoice Stokis sebelum dikirim.',
                'admin'  => 'Stokis telah mengonfirmasi pesanan dan sedang menyiapkan barang untuk PAC.',
                default  => 'Stokis telah mengonfirmasi pesanan dan sedang mengecek serta mengemas barang.',
            },
            'box'   => 'bg-sky-50/90 border-sky-200 text-sky-950',
        ],
        3 => [
            'mode'  => 'shipping',
            'title' => match ($actorRole) {
                'stokis' => 'Pengiriman Sedang Berjalan ke PAC',
                'admin'  => 'Stokis Sedang Mengirim ke PAC',
                default  => 'Stokis Sedang Dalam Perjalanan',
            },
            'desc'  => match ($actorRole) {
                'stokis' => 'Armada stokis sedang mengantar pesanan menuju PAC. Unggah foto bukti saat barang tiba.',
                'admin'  => 'Armada stokis sedang dalam perjalanan menuju PAC.',
                default  => 'Mobil pengiriman stokis sedang melaju menuju lokasi PAC.',
            },
            'box'   => 'bg-emerald-50/90 border-emerald-200 text-emerald-950',
        ],
        default => [
            'mode'  => 'done',
            'title' => 'Kiriman Selesai',
            'desc'  => 'Barang pesanan telah sampai dan diterima oleh PAC.',
            'box'   => 'bg-forest/5 border-forest/20 text-forest',
        ],
    };

    $steps = [
        1 => [
            'label' => 'Admin konfirmasi & kirim ke stokis',
            'actor' => 'ADMIN',
            'icon'  => 'fa-paper-plane',
            'anim'  => 'hn-b-wait',
        ],
        2 => [
            'label' => 'Stokis konfirmasi & menyiapkan barang',
            'actor' => 'STOKIS',
            'icon'  => 'fa-people-carry-box',
            'anim'  => 'hn-b-pack',
        ],
        3 => [
            'label' => 'Stokis sedang dalam perjalanan',
            'actor' => 'STOKIS → PAC',
            'icon'  => 'fa-truck-fast',
            'anim'  => 'hn-b-drive',
        ],
        4 => [
            'label' => 'Kiriman selesai',
            'actor' => 'PAC',
            'icon'  => 'fa-circle-check',
            'anim'  => 'hn-b-done',
        ],
    ];
@endphp

@once
<style>
@keyframes hnRoadScroll {
    0%   { transform: translateX(0); }
    100% { transform: translateX(-36px); }
}
@keyframes hnCarDrive {
    0%, 100% { transform: translateY(0px) rotate(0deg); }
    25%      { transform: translateY(-2px) rotate(-0.8deg); }
    50%      { transform: translateY(0.5px) rotate(0.6deg); }
    75%      { transform: translateY(-1.5px) rotate(-0.5deg); }
}
@keyframes hnWheelSpin {
    0%   { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}
@keyframes hnWorkerLift {
    0%, 100% { transform: translateY(0px) rotate(0deg); }
    50%      { transform: translateY(-4px) rotate(-2deg); }
}
@keyframes hnBoxLift {
    0%, 100% { transform: translateY(0px) scale(1); }
    50%      { transform: translateY(-6px) scale(1.03); }
}
@keyframes hnAdminCheck {
    0%, 100% { transform: translateY(0px); }
    50%      { transform: translateY(-3px); }
}
@keyframes hnCloudDrift {
    0%   { transform: translateX(18px); opacity: 0.4; }
    50%  { opacity: 0.9; }
    100% { transform: translateX(-28px); opacity: 0.4; }
}

.hn-road-dashes {
    animation: hnRoadScroll 0.75s linear infinite;
}
.hn-car-body {
    transform-box: fill-box;
    transform-origin: center;
    animation: hnCarDrive 0.9s ease-in-out infinite;
}
.hn-wheel {
    transform-box: fill-box;
    transform-origin: center;
    animation: hnWheelSpin 0.65s linear infinite;
}
.hn-worker-arm {
    transform-box: fill-box;
    transform-origin: center;
    animation: hnWorkerLift 1.1s ease-in-out infinite;
}
.hn-box-float {
    transform-box: fill-box;
    transform-origin: center;
    animation: hnBoxLift 1.1s ease-in-out infinite;
}
.hn-admin-nod {
    transform-box: fill-box;
    transform-origin: center;
    animation: hnAdminCheck 1.4s ease-in-out infinite;
}
.hn-cloud {
    transform-box: fill-box;
    transform-origin: center;
    animation: hnCloudDrift 2.6s linear infinite;
}
</style>
@endonce

<div class="space-y-4">
    {{-- Scene Animasi Utama (Orang Menyiapkan Barang / Mobil Jalan / Admin / Selesai) --}}
    <div class="rounded-2xl border p-3.5 {{ $scene['box'] }}">
        <div class="flex items-center gap-3">
            <div class="w-24 h-20 rounded-xl bg-white/90 border border-black/5 flex items-center justify-center shrink-0 overflow-hidden shadow-inner">
                @if ($scene['mode'] === 'shipping')
                    <svg viewBox="0 0 120 90" class="w-full h-full">
                        <rect x="0" y="0" width="120" height="64" fill="#ecfdf5" />
                        <ellipse cx="32" cy="18" rx="9" ry="4" fill="#d1fae5" class="hn-cloud" />
                        <ellipse cx="88" cy="14" rx="11" ry="4.5" fill="#d1fae5" class="hn-cloud" style="animation-delay: -1.1s" />
                        <rect x="0" y="62" width="120" height="28" fill="#334155" />
                        <g class="hn-road-dashes">
                            <rect x="4" y="74" width="14" height="3" rx="1.5" fill="#facc15" />
                            <rect x="28" y="74" width="14" height="3" rx="1.5" fill="#facc15" />
                            <rect x="52" y="74" width="14" height="3" rx="1.5" fill="#facc15" />
                            <rect x="76" y="74" width="14" height="3" rx="1.5" fill="#facc15" />
                            <rect x="100" y="74" width="14" height="3" rx="1.5" fill="#facc15" />
                        </g>
                        <g class="hn-car-body">
                            <rect x="18" y="34" width="48" height="26" rx="4" fill="#065f46" />
                            <rect x="23" y="39" width="15" height="12" rx="2" fill="#fde68a" />
                            <rect x="42" y="39" width="15" height="12" rx="2" fill="#fde68a" />
                            <path d="M66 40 H86 L94 50 V60 H66 Z" fill="#059669" />
                            <path d="M70 43 H83 L88 50 H70 Z" fill="#e0f2fe" />
                            <g class="hn-wheel">
                                <circle cx="34" cy="61" r="7.5" fill="#0f172a" />
                                <circle cx="34" cy="61" r="3" fill="#cbd5e1" />
                            </g>
                            <g class="hn-wheel">
                                <circle cx="81" cy="61" r="7.5" fill="#0f172a" />
                                <circle cx="81" cy="61" r="3" fill="#cbd5e1" />
                            </g>
                        </g>
                    </svg>
                @elseif ($scene['mode'] === 'packing')
                    <svg viewBox="0 0 120 90" class="w-full h-full">
                        <rect x="0" y="0" width="120" height="90" fill="#f0f9ff" />
                        <rect x="0" y="72" width="120" height="18" fill="#e0f2fe" />
                        <rect x="52" y="54" width="56" height="5" rx="2" fill="#92400e" />
                        <rect x="58" y="59" width="4" height="13" fill="#78350f" />
                        <rect x="98" y="59" width="4" height="13" fill="#78350f" />
                        <g class="hn-box-float">
                            <rect x="67" y="37" width="24" height="17" rx="2.5" fill="#d97706" />
                            <line x1="79" y1="37" x2="79" y2="44" stroke="#fef3c7" stroke-width="2" />
                            <path d="M75 31 L79 26 L83 31" fill="none" stroke="#0284c7" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        </g>
                        <g class="hn-worker-arm">
                            <circle cx="34" cy="27" r="7.5" fill="#fed7aa" />
                            <path d="M25 24 Q34 15 43 24 Z" fill="#0284c7" />
                            <rect x="26" y="35" width="16" height="20" rx="5" fill="#0369a1" />
                            <path d="M41 41 L64 44" stroke="#fed7aa" stroke-width="4.5" stroke-linecap="round" />
                            <rect x="28" y="55" width="5" height="17" rx="2" fill="#1e293b" />
                            <rect x="35" y="55" width="5" height="17" rx="2" fill="#1e293b" />
                        </g>
                    </svg>
                @elseif ($scene['mode'] === 'done')
                    <svg viewBox="0 0 120 90" class="w-full h-full">
                        <rect x="0" y="0" width="120" height="90" fill="#f0fdf4" />
                        <circle cx="60" cy="45" r="26" fill="#dcfce7" />
                        <rect x="44" y="33" width="32" height="24" rx="4" fill="#16a34a" />
                        <path d="M51 45 L57 51 L70 38" fill="none" stroke="#ffffff" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                @else
                    <svg viewBox="0 0 120 90" class="w-full h-full">
                        <rect x="0" y="0" width="120" height="90" fill="#fffbeb" />
                        <rect x="22" y="58" width="76" height="5" rx="2" fill="#b45309" />
                        <g class="hn-admin-nod">
                            <circle cx="44" cy="28" r="7.5" fill="#fed7aa" />
                            <path d="M35 25 Q44 16 53 25 Z" fill="#d97706" />
                            <rect x="35" y="36" width="18" height="22" rx="5" fill="#b45309" />
                        </g>
                        <rect x="62" y="34" width="24" height="24" rx="3" fill="#ffffff" stroke="#f59e0b" stroke-width="2" />
                        <line x1="67" y1="41" x2="81" y2="41" stroke="#cbd5e1" stroke-width="2" stroke-linecap="round" />
                        <line x1="67" y1="47" x2="78" y2="47" stroke="#cbd5e1" stroke-width="2" stroke-linecap="round" />
                    </svg>
                @endif
            </div>

            <div class="min-w-0 flex-1">
                <p class="font-display font-extrabold text-sm leading-snug">{{ $scene['title'] }}</p>
                <p class="text-xs opacity-85 mt-1 leading-relaxed">{{ $scene['desc'] }}</p>
            </div>
        </div>
    </div>

    {{-- Daftar 4 Tahap Alur Pengiriman --}}
    <div class="space-y-2">
        @foreach ($steps as $num => $step)
            @php
                $isDone    = $currentStep > $num || ($currentStep === 4 && $num === 4);
                $isCurrent = $currentStep === $num && $currentStep < 4;
            @endphp
            <div class="flex items-center gap-3 rounded-xl px-3 py-2 text-xs transition {{ $isCurrent ? 'bg-forest/5 border border-forest/15 font-extrabold text-forest' : ($isDone ? 'bg-cream/60 font-bold text-slate-700' : 'text-slate-400') }}">
                <span class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 {{ $isCurrent ? 'bg-forest text-white shadow-sm' : ($isDone ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-400') }}">
                    <i class="fa-solid {{ $isDone ? 'fa-check' : $step['icon'] }} {{ $isCurrent ? $step['anim'] : '' }}"></i>
                </span>
                <span class="flex-1 leading-snug">{{ $step['label'] }}</span>
                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md bg-white/80 border border-black/5 text-slate-500 shrink-0">{{ $step['actor'] }}</span>
            </div>
        @endforeach
    </div>
</div>