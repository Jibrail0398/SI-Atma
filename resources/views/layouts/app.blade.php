<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Atma Stir') — SI-Atma</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('storage/logo/AtmaStirLogo.svg') }}">
    <link rel="shortcut icon" href="{{ asset('storage/logo/AtmaStirLogo.svg') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body
    x-data="{ sidebarOpen: false }"
    x-on:keydown.escape.window="sidebarOpen = false"
    class="min-h-dvh bg-canvas font-sans text-ink antialiased"
>
    @php
        use App\Enums\UserRole;
        use Illuminate\Support\Facades\Route;

        $user = auth()->user();
        $role = $user?->role;
        $branchLabel = $user?->branch?->label() ?? 'Semua Cabang';
        $roleLabel = $role?->label() ?? 'Pengguna';
        $userInitials = collect(explode(' ', trim((string) ($user?->name ?? 'AS'))))
            ->filter()
            ->take(2)
            ->map(static fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');

        $safeRoute = static function (string $name, string $fallback): string {
            return Route::has($name) ? route($name) : url($fallback);
        };

        $navGroups = match ($role) {
            UserRole::Admin => [
                [
                    'label' => 'Operasional',
                    'items' => [
                        ['label' => 'Dashboard', 'href' => $safeRoute('admin.dashboard', '/admin/dashboard'), 'active' => request()->is('admin/dashboard*'), 'icon' => 'dashboard'],
                        ['label' => 'Kalender Jadwal', 'href' => $safeRoute('admin.schedules.index', '/admin/schedules'), 'active' => request()->is('admin/schedules*'), 'icon' => 'calendar'],
                        ['label' => 'Pembayaran', 'href' => $safeRoute('admin.payments.index', '/admin/payments'), 'active' => request()->is('admin/payments*'), 'icon' => 'payment'],
                        ['label' => 'Siswa', 'href' => $safeRoute('admin.students.index', '/admin/students'), 'active' => request()->is('admin/students*'), 'icon' => 'students'],
                    ],
                ],
                [
                    'label' => 'Master Data',
                    'items' => [
                        ['label' => 'Paket Kursus', 'href' => $safeRoute('admin.packets.index', '/admin/packets'), 'active' => request()->is('admin/packets*'), 'icon' => 'packet'],
                        ['label' => 'Armada Mobil', 'href' => $safeRoute('admin.cars.index', '/admin/cars'), 'active' => request()->is('admin/cars*'), 'icon' => 'car'],
                    ],
                ],
                [
                    'label' => 'Manajemen Akun',
                    'items' => [
                        ['label' => 'Instruktur', 'href' => $safeRoute('admin.instructors.index', '/admin/instructors'), 'active' => request()->is('admin/instructors*'), 'icon' => 'instructor'],
                        ['label' => 'Admin', 'href' => $safeRoute('admin.admins.index', '/admin/admins'), 'active' => request()->is('admin/admins*'), 'icon' => 'admin'],
                    ],
                ],
            ],
            UserRole::Instructor => [
                [
                    'label' => 'Menu Instruktur',
                    'items' => [
                        ['label' => 'Kalender Jadwal Saya', 'href' => $safeRoute('instructor.schedules.index', '/instructor/schedules'), 'active' => request()->is('instructor/schedules*'), 'icon' => 'calendar'],
                    ],
                ],
            ],
            UserRole::Superadmin => [
                [
                    'label' => 'Monitoring Sistem',
                    'items' => [
                        ['label' => 'Log Aktivitas', 'href' => $safeRoute('superadmin.activity-logs.index', '/superadmin/activity-logs'), 'active' => request()->is('superadmin/activity-logs*'), 'icon' => 'activity'],
                    ],
                ],
            ],
            default => [],
        };

        $logoutAction = Route::has('logout') ? route('logout') : url('/logout');
    @endphp

    {{-- Mobile/Tablet Drawer Backdrop --}}
    <div
        x-show="sidebarOpen"
        x-cloak
        x-transition:enter="ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        x-on:click="sidebarOpen = false"
        class="fixed inset-0 z-30 bg-slate-900/50 backdrop-blur-[1px] lg:hidden"
        aria-hidden="true"
    ></div>

    {{-- Sidebar Navigasi Responsif --}}
    <aside
        id="app-sidebar"
        aria-label="Navigasi utama"
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        class="fixed inset-y-0 start-0 z-40 flex w-64 flex-col border-r border-slate-200 bg-white transition-transform duration-200 ease-out lg:translate-x-0"
    >
        {{-- Brand Header --}}
        <div class="flex h-16 shrink-0 items-center justify-between border-b border-slate-200 px-5">
            <a href="{{ $navGroups[0]['items'][0]['href'] ?? url('/') }}" class="flex items-center gap-3 focus:outline-none">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand-400 text-slate-900 shadow-xs">
                    <svg class="h-5 w-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2" />
                        <circle cx="12" cy="12" r="2.5" stroke="currentColor" stroke-width="2" />
                        <path stroke="currentColor" stroke-linecap="round" stroke-width="2" d="M12 14.5V21M9.8 10.8 4 9m10.2 1.8L20 9" />
                    </svg>
                </span>
                <div class="leading-tight">
                    <span class="block text-base font-bold tracking-tight text-slate-900">Atma Stir</span>
                    <span class="block text-[11px] font-medium text-slate-500">Administrasi Internal</span>
                </div>
            </a>

            <button
                type="button"
                x-on:click="sidebarOpen = false"
                aria-label="Tutup menu navigasi"
                class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-brand-400 lg:hidden"
            >
                <svg class="h-4 w-4" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 14 14">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" />
                </svg>
            </button>
        </div>

        {{-- Menu Berdasarkan Role --}}
        <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-4">
            @foreach ($navGroups as $group)
                <div>
                    <p class="mb-2 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        {{ $group['label'] }}
                    </p>
                    <ul class="space-y-1">
                        @foreach ($group['items'] as $item)
                            <li>
                                <a
                                    href="{{ $item['href'] }}"
                                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm transition {{ $item['active']
                                        ? 'border-l-4 border-brand-400 bg-brand-50 font-semibold text-slate-900'
                                        : 'font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                                >
                                    <span class="{{ $item['active'] ? 'text-amber-700' : 'text-slate-500' }} shrink-0">
                                        @switch($item['icon'])
                                            @case('dashboard')
                                                <svg class="h-5 w-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4.5V19a1 1 0 0 0 1 1h15M7 14l4-4 4 4 5-5m0 0h-3.207M20 9v3.207" />
                                                </svg>
                                                @break
                                            @case('calendar')
                                                <svg class="h-5 w-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 10h16m-8-3V4M7 7V4m10 3V4M5 20h14a1 1 0 0 0 1-1V7a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1Z" />
                                                </svg>
                                                @break
                                            @case('payment')
                                                <svg class="h-5 w-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M6 14h2m3 0h5M3 7v10a1 1 0 0 0 1 1h16a1 1 0 0 0 1-1V7a1 1 0 0 0-1-1H4a1 1 0 0 0-1 1Z" />
                                                </svg>
                                                @break
                                            @case('students')
                                                <svg class="h-5 w-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                    <path stroke="currentColor" stroke-linecap="round" stroke-width="2" d="M16 19h4a1 1 0 0 0 1-1v-1a3 3 0 0 0-3-3h-2m-2.236-4a3 3 0 1 0 0-4M3 18v-1a3 3 0 0 1 3-3h4a3 3 0 0 1 3 3v1a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1Zm8-10a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                                </svg>
                                                @break
                                            @case('packet')
                                                <svg class="h-5 w-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 21v-9m3-4H7.5a2.5 2.5 0 1 1 0-5c1.5 0 2.875 1.25 3.875 2.5M14 21v-9m-9 0h14v8a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1v-8ZM4 8h16a1 1 0 0 1 1 1v3H3V9a1 1 0 0 1 1-1Zm12.155-5c-3 0-5.5 5-5.5 5h5.5a2.5 2.5 0 0 0 0-5Z" />
                                                </svg>
                                                @break
                                            @case('car')
                                                <svg class="h-5 w-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 17h14M6 17a2 2 0 1 1-4 0m4 0a2 2 0 1 0-4 0m18 0a2 2 0 1 1-4 0m4 0a2 2 0 1 0-4 0M3 13l2-5a2 2 0 0 1 1.85-1.25h10.3A2 2 0 0 1 19 8l2 5v4h-1M3 13v4h1m0-4h16" />
                                                </svg>
                                                @break
                                            @case('instructor')
                                                <svg class="h-5 w-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm0 0a8.949 8.949 0 0 0 4.951-1.488A3.987 3.987 0 0 0 13 16h-2a3.987 3.987 0 0 0-3.951 3.512A8.948 8.948 0 0 0 12 21Zm3-11a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                                </svg>
                                                @break
                                            @case('admin')
                                                <svg class="h-5 w-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14v3m-3-6V7a3 3 0 1 1 6 0v4m-8 0h10a1 1 0 0 1 1 1v7a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1v-7a1 1 0 0 1 1-1Z" />
                                                </svg>
                                                @break
                                            @default
                                                <svg class="h-5 w-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                                </svg>
                                        @endswitch
                                    </span>
                                    <span class="truncate">{{ $item['label'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>

        {{-- Sidebar Footer: Ringkasan Akun & Logout --}}
        @if ($user)
            <div class="shrink-0 border-t border-slate-200 bg-slate-50/70 p-3">
                <div class="flex items-center gap-3 rounded-lg px-2 py-1.5">
                    @if ($user->photo)
                        <img
                            src="{{ asset('storage/'.$user->photo) }}"
                            alt="{{ $user->name }}"
                            class="h-9 w-9 shrink-0 rounded-full border border-slate-200 object-cover"
                        >
                    @else
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-400 text-xs font-bold text-slate-900">
                            {{ $userInitials }}
                        </span>
                    @endif

                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-slate-900">{{ $user->name }}</p>
                        <p class="truncate text-xs text-slate-500">{{ '@'.$user->username }} · {{ $roleLabel }}</p>
                    </div>
                </div>

                <form method="POST" action="{{ $logoutAction }}" class="mt-2">
                    @csrf
                    <button
                        type="submit"
                        class="inline-flex h-9 w-full items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-700 focus:outline-none focus:ring-2 focus:ring-brand-400"
                    >
                        <svg class="h-4 w-4" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H8m12 0-4 4m4-4-4-4M9 4H7a3 3 0 0 0-3 3v10a3 3 0 0 0 3 3h2" />
                        </svg>
                        Keluar
                    </button>
                </form>
            </div>
        @endif
    </aside>

    {{-- Konten Utama + Topbar --}}
    <div class="flex min-h-dvh flex-col lg:ps-64">
        <header class="sticky top-0 z-20 flex h-16 shrink-0 items-center justify-between gap-4 border-b border-slate-200 bg-white/95 px-4 backdrop-blur-xs sm:px-6 lg:px-8">
            <div class="flex min-w-0 items-center gap-3">
                <button
                    type="button"
                    x-on:click="sidebarOpen = true"
                    aria-controls="app-sidebar"
                    aria-label="Buka menu navigasi"
                    class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-brand-400 lg:hidden"
                >
                    <svg class="h-5 w-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <path stroke="currentColor" stroke-linecap="round" stroke-width="2" d="M5 7h14M5 12h14M5 17h14" />
                    </svg>
                </button>

                <div class="min-w-0">
                    <h1 class="truncate text-base font-bold tracking-tight text-slate-900 sm:text-xl">
                        @yield('page_title', 'Dashboard')
                    </h1>
                    @hasSection('page_subtitle')
                        <p class="hidden truncate text-xs text-slate-500 sm:block">@yield('page_subtitle')</p>
                    @endif
                </div>
            </div>

            {{-- Info Cabang & Role User --}}
            <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                <div
                    class="inline-flex items-center gap-2 rounded-full border border-brand-200 bg-brand-50 px-3 py-1.5 text-xs font-semibold text-slate-900"
                    title="Penempatan cabang akun"
                >
                    <span class="h-2 w-2 rounded-full bg-brand-500" aria-hidden="true"></span>
                    <span class="hidden text-slate-500 sm:inline">Cabang:</span>
                    <span>{{ $branchLabel }}</span>
                </div>

                <span class="hidden rounded-full border border-slate-200 bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 md:inline-flex">
                    {{ $roleLabel }}
                </span>
            </div>
        </header>

        <main class="flex-1 p-4 sm:p-6 lg:p-8">
            <div class="mx-auto w-full max-w-7xl">
                @yield('content')
            </div>
        </main>
    </div>

    {{-- Komponen Global: Toast & Modal Konfirmasi Hapus --}}
    <x-toast />
    <x-confirm-delete-modal />

    @stack('modals')
    @stack('scripts')
</body>
</html>
