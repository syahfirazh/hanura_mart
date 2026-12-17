<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
    <title>@yield('title', 'Dashboard') | {{ config('hanura.short') }} {{ \App\Support\Panel::for(auth()->user()->role->name)['title'] }}</title>
    @stack('head')
</head>
@php
    $user = auth()->user();
    $roleName = $user->role->name;
    $P = \App\Support\Panel::for($roleName);
    $light = $roleName === 'pac';
    $isAdminOrOwner = in_array(strtolower((string) $roleName), ['admin', 'owner'], true);
@endphp
<body class="overflow-x-hidden {{ $roleName === 'owner' ? 'bg-[#fbf7ea]' : '' }}">
    {{-- Overlay & sidebar (tetap menempel di kiri pada desktop, drawer di mobile) --}}
    <div id="sideOverlay" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-[120] hidden lg:hidden no-print"></div>

    <aside id="sidebar"
           style="position: fixed; top: 0; left: 0; bottom: 0; width: 16rem; overflow-y: auto;"
           class="no-print z-[130] flex flex-col justify-between transition-transform duration-300 -translate-x-full lg:translate-x-0 {{ $P['side'] }}">
        <div>
            <div class="px-5 pt-5 pb-4 {{ $light ? '' : 'border-b border-white/10' }}">
                <a href="{{ $P['home'] }}" class="block">
                    @include('partials.brand', ['size' => 'md', 'dark' => !$light, 'forceHanura' => $isAdminOrOwner])
                </a>
                <div class="mt-3">
                    <span class="inline-flex items-center gap-2 text-[10px] font-extrabold uppercase tracking-[0.18em] px-3 py-1.5 rounded-full {{ $P['chip'] }} {{ $roleName === 'owner' ? '' : 'text-white' }}">
                        <i class="fa-solid {{ $P['icon'] }} shrink-0"></i>
                        <span class="truncate">{{ $P['title'] }}</span>
                    </span>
                </div>
            </div>

            <nav aria-label="Navigasi Panel" class="px-3 py-3 space-y-1">
                @foreach ($P['menu'] as [$label, $url, $pattern, $icon])
                    @php($active = request()->routeIs($pattern))
                    <a href="{{ $url }}"
                       class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-[13px] font-bold leading-snug transition {{ $active ? $P['active'] : $P['hover'] }}">
                        <i class="{{ str_contains($icon, 'fa-brands') ? $icon : 'fa-solid ' . $icon }} w-5 text-center shrink-0"></i>
                        <span class="truncate">{{ $label }}</span>
                    </a>
                @endforeach
            </nav>
        </div>

        <div class="p-4 mt-4 {{ $light ? 'border-t border-gold/20' : 'border-t border-white/10' }}">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-9 h-9 rounded-full flex items-center justify-center font-extrabold shrink-0 {{ $P['chip'] }} {{ $roleName === 'owner' ? '' : 'text-white' }}">
                    {{ strtoupper(mb_substr($user->name, 0, 1)) }}
                </div>
                <div class="min-w-0 leading-tight">
                    <p class="text-sm font-bold truncate">{{ $user->name }}</p>
                    <p class="text-[10px] uppercase tracking-wider truncate {{ $P['muted'] }}">{{ $user->role->label }}</p>
                </div>
            </div>
            <div class="grid {{ $roleName === 'pac' ? 'grid-cols-2' : 'grid-cols-1' }} gap-2">
                @if ($roleName === 'pac')
                    <a href="{{ route('shop.index') }}" class="text-center text-[11px] font-bold rounded-xl py-2 bg-forest/5 whitespace-nowrap">
                        <i class="fa-solid fa-basket-shopping mr-1"></i>Belanja
                    </a>
                @endif
                <form method="POST" action="{{ route($roleName . '.logout') }}">
                    @csrf
                    <button class="w-full text-[11px] font-extrabold rounded-xl py-2 bg-red-500/90 text-white hover:bg-red-600 whitespace-nowrap">
                        <i class="fa-solid fa-power-off mr-1"></i>Keluar
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- Topbar / Header tetap menempel di atas saat di-scroll --}}
    <header style="top: 0;" class="no-print fixed right-0 left-0 lg:left-64 z-[90] min-h-[72px] py-2.5 bg-white/95 backdrop-blur border-b {{ $roleName === 'owner' ? 'border-gold/30' : 'border-forest/10' }} px-4 md:px-8 flex items-center gap-3">
        <button type="button" id="sideBtn" class="lg:hidden w-10 h-10 rounded-xl bg-forest/5 text-forest shrink-0 flex items-center justify-center" aria-label="Menu">
            <i class="fa-solid fa-bars"></i>
        </button>
        <div class="min-w-0">
            <p class="text-[10px] font-extrabold uppercase tracking-[0.2em] text-slate-400 truncate">{{ $P['title'] }}</p>
            <h1 class="font-display font-extrabold text-base md:text-xl truncate">@yield('heading', 'Dashboard')</h1>
        </div>
        <div class="ml-auto flex gap-2 flex-nowrap justify-end items-center shrink-0">@yield('actions')</div>
    </header>

    <div class="lg:pl-64 pt-[76px] min-h-screen">
        <main class="px-4 md:px-8 py-6">
            <div class="@yield('container', 'max-w-7xl') mx-auto">
                @hasSection('subheading')<p class="text-sm text-slate-500 mb-5 -mt-1">@yield('subheading')</p>@endif
                @if ($errors->any() && !View::hasSection('hide-errors'))
                    <div class="mb-6 bg-red-50 border border-red-200 text-red-700 rounded-2xl p-4 text-sm">
                        <p class="font-bold mb-1"><i class="fa-solid fa-circle-exclamation mr-1"></i>Periksa kembali isian Anda:</p>
                        <ul class="list-disc ml-5 space-y-0.5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    </div>
                @endif
                @yield('content')
            </div>
        </main>
    </div>

    <script>
    (function () {
      const s = document.getElementById('sidebar'), o = document.getElementById('sideOverlay'), b = document.getElementById('sideBtn');
      const toggle = open => { s.classList.toggle('-translate-x-full', !open); o.classList.toggle('hidden', !open); };
      b && b.addEventListener('click', () => toggle(s.classList.contains('-translate-x-full')));
      o && o.addEventListener('click', () => toggle(false));
    })();
    </script>
    @include('partials.flash')
    @stack('scripts')
</body>
</html>