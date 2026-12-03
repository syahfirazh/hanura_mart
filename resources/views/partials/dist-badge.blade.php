@php
    $st = $status ?? 'pending_confirmation';
    $map = [
        'unsent' => [
            'label' => 'Perlu Kirim Admin',
            'class' => 'bg-amber-50 text-amber-800 border-amber-200',
            'icon'  => 'fa-user-check',
            'anim'  => 'hn-b-wait',
        ],
        'pending_confirmation' => [
            'label' => 'Terkirim ke Stokis · Menunggu Stokis',
            'class' => 'bg-amber-50 text-amber-800 border-amber-200',
            'icon'  => 'fa-paper-plane',
            'anim'  => 'hn-b-wait',
        ],
        'received' => [
            'label' => 'Stokis Konfirmasi & Menyiapkan Barang',
            'class' => 'bg-sky-50 text-sky-800 border-sky-200',
            'icon'  => 'fa-people-carry-box',
            'anim'  => 'hn-b-pack',
        ],
        'processing' => [
            'label' => 'Stokis Menyiapkan Barang',
            'class' => 'bg-sky-50 text-sky-800 border-sky-200',
            'icon'  => 'fa-people-carry-box',
            'anim'  => 'hn-b-pack',
        ],
        'shipping' => [
            'label' => 'Stokis Dalam Perjalanan',
            'class' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            'icon'  => 'fa-truck-fast',
            'anim'  => 'hn-b-drive',
        ],
        'delivered' => [
            'label' => 'Kiriman Selesai',
            'class' => 'bg-forest/10 text-forest border-forest/20',
            'icon'  => 'fa-circle-check',
            'anim'  => 'hn-b-done',
        ],
        'completed' => [
            'label' => 'Kiriman Selesai',
            'class' => 'bg-forest/10 text-forest border-forest/20',
            'icon'  => 'fa-circle-check',
            'anim'  => 'hn-b-done',
        ],
    ];
    $cfg = $map[$st] ?? [
        'label' => \Illuminate\Support\Str::headline((string) $st),
        'class' => 'bg-slate-100 text-slate-700 border-slate-200',
        'icon'  => 'fa-info-circle',
        'anim'  => '',
    ];
@endphp

@once
<style>
@keyframes hnBDrive {
    0%, 100% { transform: translateX(-2px) translateY(0); }
    50%      { transform: translateX(3px) translateY(-1px); }
}
@keyframes hnBPack {
    0%, 100% { transform: translateY(0) rotate(0deg); }
    50%      { transform: translateY(-2.5px) rotate(-4deg); }
}
@keyframes hnBWait {
    0%, 100% { transform: scale(1); opacity: 1; }
    50%      { transform: scale(1.12); opacity: 0.75; }
}
@keyframes hnBDone {
    0%   { transform: scale(0.75); }
    70%  { transform: scale(1.12); }
    100% { transform: scale(1); }
}
.hn-b-drive { display: inline-block; animation: hnBDrive 0.95s ease-in-out infinite; }
.hn-b-pack  { display: inline-block; animation: hnBPack 1.15s ease-in-out infinite; }
.hn-b-wait  { display: inline-block; animation: hnBWait 1.5s ease-in-out infinite; }
.hn-b-done  { display: inline-block; animation: hnBDone 0.45s ease-out 1; }
</style>
@endonce

<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-extrabold border whitespace-nowrap {{ $cfg['class'] }}">
    <i class="fa-solid {{ $cfg['icon'] }} {{ $cfg['anim'] }}"></i>
    <span>{{ $cfg['label'] }}</span>
</span>