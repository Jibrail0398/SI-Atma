@extends('layouts.app')

@section('title', 'Dashboard Admin')
@section('page_title', 'Dashboard Operasional')
@section('page_subtitle', $metrics['filters']['period_label'].' · Cabang: '.$metrics['filters']['branch'])

@section('content')
    @php
        $filters = $metrics['filters'];
        $revenue = $metrics['revenue'];
        $students = $metrics['students'];
        $schedules = $metrics['schedules'];
        $trend = $metrics['trend'];
        $maxTrendTotal = max(1, (int) collect($trend)->max('total'));

        $formatRupiah = static fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
        $exportUrl = route('admin.dashboard.export', array_filter([
            'period' => $filters['period'],
            'branch' => $filters['branch'] !== 'Semua' ? $filters['branch'] : null,
            'date' => $filters['date'],
            'month' => $filters['month'],
            'year' => $filters['year'],
        ]));
    @endphp

    <div class="space-y-6">
        {{-- Filter Periode, Cabang, & Ekspor Excel --}}
        <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs sm:p-5">
            <form method="GET" action="{{ route('admin.dashboard') }}" class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <div class="grid flex-1 grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label for="filter_period" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">Periode</label>
                        <select id="filter_period" name="period" onchange="this.form.submit()" class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm font-medium text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                            <option value="daily" @selected($filters['period'] === 'daily')>Per Hari</option>
                            <option value="weekly" @selected($filters['period'] === 'weekly')>Per Minggu</option>
                            <option value="monthly" @selected($filters['period'] === 'monthly')>Per Bulan</option>
                            <option value="yearly" @selected($filters['period'] === 'yearly')>Per Tahun</option>
                        </select>
                    </div>

                    <div>
                        <label for="filter_branch" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">Cabang</label>
                        <select id="filter_branch" name="branch" onchange="this.form.submit()" class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm font-medium text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                            <option value="Semua" @selected($filters['branch'] === 'Semua')>Semua Cabang</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->value }}" @selected($filters['branch'] === $branch->value)>{{ $branch->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    @if (in_array($filters['period'], ['daily', 'weekly'], true))
                        <div>
                            <label for="filter_date" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">Tanggal Acuan</label>
                            <input id="filter_date" name="date" type="date" value="{{ $filters['date'] }}" onchange="this.form.submit()" class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm tabular-nums text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                        </div>
                    @elseif ($filters['period'] === 'monthly')
                        <div>
                            <label for="filter_month" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">Bulan & Tahun</label>
                            <input id="filter_month" name="month" type="month" value="{{ $filters['month'] }}" onchange="this.form.submit()" class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm tabular-nums text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                        </div>
                    @else
                        <div>
                            <label for="filter_year" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">Tahun</label>
                            <input id="filter_year" name="year" type="number" min="2020" max="2035" value="{{ $filters['year'] }}" onchange="this.form.submit()" class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm tabular-nums text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                        </div>
                    @endif

                    <div class="flex items-end">
                        <button type="submit" class="inline-flex h-10 w-full items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 hover:bg-slate-50">
                            Terapkan Filter
                        </button>
                    </div>
                </div>

                <div class="shrink-0">
                    <a
                        href="{{ $exportUrl }}"
                        class="inline-flex h-10 w-full items-center justify-center gap-2 rounded-lg bg-brand-400 px-4 text-sm font-semibold text-slate-900 shadow-xs transition hover:bg-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400 lg:w-auto"
                    >
                        <svg class="h-4 w-4" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 13V4M7 14H5a1 1 0 0 0-1 1v4a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-4a1 1 0 0 0-1-1h-2m-1-5-4 5-4-5m9 8h.01" />
                        </svg>
                        Ekspor Excel (.xlsx)
                    </a>
                </div>
            </form>
        </section>

        {{-- Kartu Ringkasan KPI --}}
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <article class="rounded-xl border border-brand-200 bg-brand-50/70 p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-amber-800">Total Uang Masuk</p>
                <p class="mt-2 text-2xl font-bold tabular-nums text-slate-900">{{ $formatRupiah($revenue['total']) }}</p>
                <p class="mt-1 text-xs text-slate-600 tabular-nums">
                    Paket {{ $formatRupiah($revenue['package']) }} + Malam {{ $formatRupiah($revenue['night_fee']) }}
                </p>
            </article>

            <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Pendapatan Paket</p>
                <p class="mt-2 text-2xl font-bold tabular-nums text-slate-900">{{ $formatRupiah($revenue['package']) }}</p>
                <p class="mt-1 text-xs text-slate-500 tabular-nums">
                    {{ $revenue['approved_payments_count'] }} disetujui · {{ $revenue['rejected_payments_count'] }} ditolak
                </p>
            </article>

            <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Siswa Aktif</p>
                <p class="mt-2 text-2xl font-bold tabular-nums text-slate-900">{{ $students['active'] }}</p>
                <p class="mt-1 text-xs text-slate-500 tabular-nums">
                    +{{ $students['new_in_period'] }} baru · {{ $students['complete'] }} selesai · {{ $students['expired'] }} kedaluwarsa
                </p>
            </article>

            <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Sesi Kursus</p>
                <p class="mt-2 text-2xl font-bold tabular-nums text-slate-900">{{ $schedules['total'] }}</p>
                <p class="mt-1 text-xs text-slate-500 tabular-nums">
                    {{ $schedules['complete'] }} selesai ({{ $schedules['night_sessions'] }} malam) · {{ $schedules['on_going'] }} berlangsung
                </p>
            </article>
        </section>

        {{-- Grafik Tren Pemasukan --}}
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Tren Pemasukan ({{ $filters['period_label'] }})</h2>
                    <p class="text-xs text-slate-500">Gabungan pembayaran paket disetujui dan biaya jam malam sesi selesai.</p>
                </div>
                <div class="flex items-center gap-4 text-xs text-slate-600">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-2.5 w-2.5 rounded-xs bg-brand-400"></span> Paket
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-2.5 w-2.5 rounded-xs bg-slate-800"></span> Biaya Malam
                    </span>
                </div>
            </div>

            <div class="overflow-x-auto pb-2">
                <div class="flex h-52 min-w-[540px] items-end gap-2 border-b border-slate-200 px-1 pt-6">
                    @foreach ($trend as $point)
                        @php
                            $packageHeight = $point['package'] > 0 ? max(4, (int) round(($point['package'] / $maxTrendTotal) * 160)) : 0;
                            $nightHeight = $point['night_fee'] > 0 ? max(4, (int) round(($point['night_fee'] / $maxTrendTotal) * 160)) : 0;
                        @endphp
                        <div class="group flex flex-1 flex-col items-center gap-1.5" title="{{ $point['label'] }}: {{ $formatRupiah($point['total']) }}">
                            <div class="flex w-full max-w-10 flex-col justify-end gap-0.5">
                                @if ($nightHeight > 0)
                                    <div style="height: {{ $nightHeight }}px" class="w-full rounded-t-sm bg-slate-800 transition group-hover:bg-slate-900"></div>
                                @endif
                                @if ($packageHeight > 0)
                                    <div style="height: {{ $packageHeight }}px" class="w-full {{ $nightHeight === 0 ? 'rounded-t-sm' : '' }} bg-brand-400 transition group-hover:bg-brand-500"></div>
                                @endif
                                @if ($packageHeight === 0 && $nightHeight === 0)
                                    <div class="h-1 w-full rounded-full bg-slate-100"></div>
                                @endif
                            </div>
                            <span class="truncate text-[10px] font-medium tabular-nums text-slate-500">{{ $point['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Utilisasi Instruktur & Armada Mobil --}}
        <section class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <h2 class="mb-3 text-base font-semibold text-slate-900">Utilisasi Instruktur (Sesi Selesai)</h2>
                @if (count($metrics['instructor_utilization']) === 0)
                    <p class="py-6 text-center text-sm text-slate-500">Belum ada sesi selesai pada periode ini.</p>
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach ($metrics['instructor_utilization'] as $row)
                            <div class="flex items-center justify-between py-2.5 text-sm">
                                <div>
                                    <p class="font-medium text-slate-900">{{ $row['name'] }}</p>
                                    <p class="text-xs text-slate-500">{{ $row['night_sessions'] }} sesi malam</p>
                                </div>
                                <span class="rounded-full border border-brand-200 bg-brand-50 px-2.5 py-0.5 text-xs font-semibold tabular-nums text-slate-900">
                                    {{ $row['sessions'] }} sesi
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <h2 class="mb-3 text-base font-semibold text-slate-900">Utilisasi Armada Mobil (Sesi Selesai)</h2>
                @if (count($metrics['car_utilization']) === 0)
                    <p class="py-6 text-center text-sm text-slate-500">Belum ada sesi selesai pada periode ini.</p>
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach ($metrics['car_utilization'] as $row)
                            <div class="flex items-center justify-between py-2.5 text-sm">
                                <div>
                                    <p class="font-medium text-slate-900">{{ $row['label'] }}</p>
                                    <p class="text-xs text-slate-500">Transmisi {{ $row['car_type'] }}</p>
                                </div>
                                <span class="rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-semibold tabular-nums text-slate-800">
                                    {{ $row['sessions'] }} sesi
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    </div>
@endsection
