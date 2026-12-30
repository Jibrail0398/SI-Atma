@extends('layouts.guest')

@section('title', 'Masuk Sistem')

@section('content')
    @php
        use Illuminate\Support\Facades\Route;

        $loginAction = Route::has('login') ? route('login') : url('/login');
    @endphp

    <div class="grid min-h-dvh grid-cols-1 lg:grid-cols-12">
        {{-- Panel Branding Kiri (Desktop) --}}
        <section class="relative hidden flex-col justify-between overflow-hidden bg-brand-400 p-10 text-slate-900 lg:col-span-5 lg:flex xl:p-14">
            <div class="relative z-10 flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-900 text-brand-400 shadow-sm">
                    <svg class="h-6 w-6" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2" />
                        <circle cx="12" cy="12" r="2.5" stroke="currentColor" stroke-width="2" />
                        <path stroke="currentColor" stroke-linecap="round" stroke-width="2" d="M12 14.5V21M9.8 10.8 4 9m10.2 1.8L20 9" />
                    </svg>
                </span>
                <div>
                    <p class="text-lg font-bold tracking-tight text-slate-900">Atma Stir</p>
                    <p class="text-xs font-medium text-slate-800">Sistem Administrasi Internal</p>
                </div>
            </div>

            <div class="relative z-10 max-w-md space-y-5">
                <span class="inline-flex items-center gap-2 rounded-full border border-slate-900/15 bg-brand-50/80 px-3.5 py-1 text-xs font-semibold text-slate-900">
                    Wirasaba · Margasari · Galuh Mas
                </span>
                <h1 class="text-3xl font-bold leading-tight tracking-tight text-slate-900 xl:text-4xl">
                    Kelola jadwal latihan, armada, dan pembayaran dalam satu ruang kerja.
                </h1>
                <p class="text-sm leading-relaxed text-slate-800">
                    Dirancang khusus untuk Admin, Instruktur, dan Superadmin Atma Stir agar operasional harian kursus mengemudi berjalan tertib, cepat, dan akurat.
                </p>
            </div>

            <div class="relative z-10 flex flex-wrap items-center gap-3 text-xs font-medium text-slate-800">
                <span class="rounded-lg border border-slate-900/15 bg-brand-300/70 px-3 py-1.5">Jam Operasional 07.00 – 20.00 WIB</span>
                <span class="rounded-lg border border-slate-900/15 bg-brand-300/70 px-3 py-1.5">Akses Internal Terverifikasi</span>
            </div>

            {{-- Aksen Geometris Halus --}}
            <div class="pointer-events-none absolute -bottom-24 -right-24 h-72 w-72 rounded-full border-4 border-slate-900/10 bg-brand-300/50" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -top-16 right-12 h-40 w-40 rounded-full border-2 border-slate-900/10" aria-hidden="true"></div>
        </section>

        {{-- Panel Form Login --}}
        <main class="flex flex-col items-center justify-center px-4 py-10 sm:px-6 lg:col-span-7 lg:px-12">
            <div class="w-full max-w-md">
                {{-- Header Merek Mobile/Tablet --}}
                <div class="mb-6 flex items-center justify-center gap-3 lg:hidden">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-400 text-slate-900 shadow-xs">
                        <svg class="h-6 w-6" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2" />
                            <circle cx="12" cy="12" r="2.5" stroke="currentColor" stroke-width="2" />
                            <path stroke="currentColor" stroke-linecap="round" stroke-width="2" d="M12 14.5V21M9.8 10.8 4 9m10.2 1.8L20 9" />
                        </svg>
                    </span>
                    <div>
                        <p class="text-lg font-bold tracking-tight text-slate-900">Atma Stir</p>
                        <p class="text-xs font-medium text-slate-500">Sistem Administrasi Internal</p>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8">
                    <div class="mb-6">
                        <h2 class="text-2xl font-bold tracking-tight text-slate-900">Masuk ke Akun Anda</h2>
                        <p class="mt-1.5 text-sm text-slate-500">
                            Masukkan username dan kata sandi internal Atma Stir untuk melanjutkan.
                        </p>
                    </div>

                    @if ($errors->any())
                        <div
                            role="alert"
                            class="mb-5 flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800"
                        >
                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-rose-600" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 13V8m0 8h.01M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>
                            <div>
                                <p class="font-semibold">Gagal masuk</p>
                                <p class="mt-0.5 text-xs text-rose-700 sm:text-sm">{{ $errors->first() }}</p>
                            </div>
                        </div>
                    @endif

                    <form
                        method="POST"
                        action="{{ $loginAction }}"
                        x-data="{ showPassword: false, submitting: false }"
                        x-on:submit="submitting = true"
                        class="space-y-5"
                    >
                        @csrf

                        {{-- Username --}}
                        <div>
                            <label for="username" class="mb-1.5 block text-sm font-medium text-slate-700">
                                Username
                            </label>
                            <input
                                id="username"
                                name="username"
                                type="text"
                                value="{{ old('username') }}"
                                required
                                autofocus
                                autocomplete="username"
                                placeholder="Masukkan Username"
                                class="block h-11 w-full rounded-lg border {{ $errors->has('username') ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-300' : 'border-slate-300 focus:border-brand-500 focus:ring-brand-400' }} bg-white px-3.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2"
                            >
                            @error('username')
                                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Password --}}
                        <div>
                            <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700">
                                Kata Sandi
                            </label>
                            <div class="relative">
                                <input
                                    id="password"
                                    name="password"
                                    :type="showPassword ? 'text' : 'password'"
                                    required
                                    autocomplete="current-password"
                                    placeholder="Masukkan kata sandi"
                                    class="block h-11 w-full rounded-lg border {{ $errors->has('password') ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-300' : 'border-slate-300 focus:border-brand-500 focus:ring-brand-400' }} bg-white pe-11 ps-3.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2"
                                >
                                <button
                                    type="button"
                                    x-on:click="showPassword = !showPassword"
                                    :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                    class="absolute inset-y-0 end-0 flex items-center px-3 text-slate-500 transition hover:text-slate-800 focus:outline-none"
                                >
                                    <svg x-show="!showPassword" class="h-5 w-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                        <path stroke="currentColor" stroke-width="2" d="M21 12c0 1.2-4.03 6-9 6s-9-4.8-9-6c0-1.2 4.03-6 9-6s9 4.8 9 6Z" />
                                        <path stroke="currentColor" stroke-width="2" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                    <svg x-show="showPassword" x-cloak class="h-5 w-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.933 13.909A4.357 4.357 0 0 1 3 12c0-1 4-6 9-6m7.6 3.8A5.068 5.068 0 0 1 21 12c0 1-3 6-9 6-.314 0-.62-.014-.918-.04M5 19 19 5m-4 7a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                </button>
                            </div>
                            @error('password')
                                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Ingat Saya --}}
                        <div class="flex items-center justify-between">
                            <label for="remember" class="inline-flex cursor-pointer items-center gap-2 text-sm text-slate-600">
                                <input
                                    id="remember"
                                    name="remember"
                                    type="checkbox"
                                    value="1"
                                    @checked(old('remember'))
                                    class="h-4 w-4 rounded border-slate-300 text-brand-500 focus:ring-2 focus:ring-brand-400"
                                >
                                <span>Ingat saya di perangkat ini</span>
                            </label>
                        </div>

                        {{-- Tombol Masuk (Kuning Atma Stir + Teks Gelap Slate-900) --}}
                        <button
                            type="submit"
                            x-bind:disabled="submitting"
                            class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-lg bg-brand-400 px-5 text-sm font-semibold text-slate-900 shadow-xs transition hover:bg-brand-500 active:scale-[0.99] focus:outline-none focus:ring-2 focus:ring-brand-400 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-70"
                        >
                            <span x-show="!submitting">Masuk ke Sistem</span>
                            <span x-show="submitting" x-cloak>Memproses...</span>
                        </button>
                    </form>
                </div>

                <p class="mt-6 text-center text-xs text-slate-500">
                    © {{ date('Y') }} Atma Stir · Khusus Penggunaan Internal
                </p>
            </div>
        </main>
    </div>
@endsection
