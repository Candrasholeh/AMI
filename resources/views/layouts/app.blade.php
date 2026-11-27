<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.partials.head')
    <title>@yield('title', 'SI-AMI UNIPDU')</title>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: white; }
        }
    </style>
</head>
<body class="min-h-screen lg:flex">

    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-[70] focus:bg-white focus:text-brand-800 focus:px-4 focus:py-2 focus:rounded-lg focus:shadow-lg">Lewati ke konten utama</a>

    @php
        $user     = Auth::user();
        $userName = $user->nama ?? $user->username;
        $roleName = ucfirst($user->role);
        // [route, pola route aktif, ikon, label]
        $nav = [
            ['audit.index',  'audit.*',  'layout-dashboard', 'Beranda'],
            ['jadwal.index', 'jadwal.*', 'calendar-days',    'Jadwal'],
        ];
        // Auditi punya menu Rekapitulasi (khusus prodinya)
        if ($user->role === 'auditi') {
            $nav[] = ['rekapprodi.index', 'rekapprodi.*', 'list-checks', 'Rekapitulasi'];
            $nav[] = ['akun.edit', 'akun.*', 'user', 'Akun'];
        }
    @endphp

    <!-- Sidebar (layar lebar) -->
    <aside class="no-print hidden lg:flex w-64 flex-none flex-col sticky top-0 h-screen z-40 bg-brand-900 text-brand-100">
        <div class="flex items-center gap-3 px-5 h-20 border-b border-white/10">
            <span class="flex-none w-10 h-10 rounded-xl bg-white grid place-items-center p-1"><img src="{{ asset('images/logo-unipdu.png') }}" alt="Logo UNIPDU" class="w-full h-full object-contain"></span>
            <div class="leading-tight">
                <p class="font-extrabold text-white">SI-AMI UNIPDU</p>
                <p class="text-xs text-brand-200">{{ $roleName }}</p>
            </div>
        </div>

        <nav class="flex-1 p-3 space-y-1" aria-label="Menu utama">
            @foreach($nav as [$route, $pattern, $icon, $label])
                @php $active = request()->routeIs($pattern); @endphp
                <a href="{{ route($route) }}" @if($active) aria-current="page" @endif
                   class="flex items-center gap-3 min-h-[46px] px-3.5 rounded-xl text-sm font-semibold transition {{ $active ? 'bg-white text-brand-900 shadow' : 'text-brand-100 hover:bg-white/10' }}">
                    <i data-lucide="{{ $icon }}" class="w-5 h-5"></i>
                    <span>{{ $label }}</span>
                </a>
            @endforeach
        </nav>

        <div class="p-4 border-t border-white/10 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="flex-none w-9 h-9 rounded-full bg-brand-700 border border-brand-500 grid place-items-center text-sm font-bold uppercase">{{ mb_substr($userName, 0, 1) }}</span>
                <div class="min-w-0 leading-tight">
                    <p class="text-sm font-semibold text-white truncate">{{ $userName }}</p>
                    <p class="text-xs text-brand-200">{{ $roleName }}</p>
                </div>
            </div>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="btn-icon text-brand-100 hover:bg-white/10" title="Keluar dari aplikasi" aria-label="Keluar">
                    <i data-lucide="log-out" class="w-5 h-5"></i>
                </button>
            </form>
        </div>
    </aside>

    <div class="flex-1 min-w-0 min-h-screen flex flex-col">
        <!-- Top bar (HP & tablet) -->
        <header class="no-print lg:hidden sticky top-0 z-30 bg-brand-900 text-white shadow-md">
            <div class="flex items-center justify-between gap-3 h-14 px-4 sm:px-6">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="flex-none w-9 h-9 rounded-xl bg-white grid place-items-center p-1"><img src="{{ asset('images/logo-unipdu.png') }}" alt="Logo UNIPDU" class="w-full h-full object-contain"></span>
                    <div class="leading-tight min-w-0">
                        <p class="font-extrabold truncate">SI-AMI UNIPDU</p>
                        <p class="text-[11px] text-brand-200 truncate">{{ $roleName }}: {{ $userName }}</p>
                    </div>
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-2 min-h-[44px] px-3 rounded-xl text-sm font-semibold text-brand-100 hover:bg-white/10" aria-label="Keluar">
                        <i data-lucide="log-out" class="w-5 h-5"></i>
                        <span class="hidden sm:inline">Keluar</span>
                    </button>
                </form>
            </div>
        </header>

        <main id="main" class="flex-1 w-full max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-5 sm:py-8 pb-28 lg:pb-8">
            @yield('content')
        </main>
    </div>

    <!-- Menu bawah (HP & tablet) -->
    <nav class="no-print lg:hidden fixed bottom-0 inset-x-0 z-40 bg-white border-t border-slate-200 shadow-[0_-4px_16px_rgba(15,23,42,.06)] pb-[env(safe-area-inset-bottom)]" aria-label="Menu utama">
        <ul class="grid {{ [2 => 'grid-cols-2', 3 => 'grid-cols-3', 4 => 'grid-cols-4'][count($nav)] ?? 'grid-cols-2' }}">
            @foreach($nav as [$route, $pattern, $icon, $label])
                @php $active = request()->routeIs($pattern); @endphp
                <li>
                    <a href="{{ route($route) }}" @if($active) aria-current="page" @endif
                       class="flex flex-col items-center justify-center gap-1 min-h-[62px] text-[11px] font-semibold transition {{ $active ? 'text-brand-700' : 'text-slate-500 hover:text-slate-800' }}">
                        <span class="grid place-items-center w-14 h-7 rounded-full {{ $active ? 'bg-brand-100' : '' }}">
                            <i data-lucide="{{ $icon }}" class="w-5 h-5"></i>
                        </span>
                        <span>{{ $label }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    @include('layouts.partials.foot')
</body>
</html>