@props([
    'dates',
    'anchorDate',
    'prevWeekDate',
    'nextWeekDate',
    'availability',
    'schedulesByDateAndSlot',
    'readonly' => false,
    'selectedBranch' => null,
    'branches' => [],
    'routeName' => 'admin.schedules.index',
])

@php
    use App\Enums\ScheduleStatus;
    use App\Models\Schedule;

    $allRows = [
        ['type' => 'slot', 'value' => '07:00-08:00', 'night' => false],
        ['type' => 'slot', 'value' => '08:00-09:00', 'night' => false],
        ['type' => 'slot', 'value' => '09:00-10:00', 'night' => false],
        ['type' => 'slot', 'value' => '10:00-11:00', 'night' => false],
        ['type' => 'slot', 'value' => '11:00-12:00', 'night' => false],
        ['type' => 'break', 'value' => '12:00-13:00', 'night' => false],
        ['type' => 'slot', 'value' => '13:00-14:00', 'night' => false],
        ['type' => 'slot', 'value' => '14:00-15:00', 'night' => false],
        ['type' => 'slot', 'value' => '15:00-16:00', 'night' => false],
        ['type' => 'slot', 'value' => '16:00-17:00', 'night' => false],
        ['type' => 'slot', 'value' => '17:00-18:00', 'night' => true],
        ['type' => 'slot', 'value' => '18:00-19:00', 'night' => true],
        ['type' => 'slot', 'value' => '19:00-20:00', 'night' => true],
    ];

    $todayStr = now()->toDateString();
    $initialMobileDay = $anchorDate->toDateString();
    $branchParam = $selectedBranch ? ['branch' => $selectedBranch->value] : [];
@endphp

<div
    x-data="{ mobileDay: @js($initialMobileDay) }"
    class="space-y-4"
>
    {{-- Header Kontrol: Tab Cabang (Admin) + Navigasi Minggu + Legenda --}}
    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            {{-- Tab Cabang (Hanya Admin) --}}
            @if (! $readonly && count($branches) > 0)
                <div class="flex flex-wrap items-center gap-1.5 rounded-lg bg-slate-100 p-1" role="tablist" aria-label="Pilih cabang">
                    @foreach ($branches as $branch)
                        @php $isSelected = $selectedBranch?->value === $branch->value; @endphp
                        <a
                            href="{{ route($routeName, ['branch' => $branch->value, 'date' => $anchorDate->toDateString()]) }}"
                            role="tab"
                            aria-selected="{{ $isSelected ? 'true' : 'false' }}"
                            class="inline-flex h-9 items-center gap-2 rounded-md px-3.5 text-sm transition {{ $isSelected
                                ? 'bg-brand-400 font-semibold text-slate-900 shadow-xs'
                                : 'font-medium text-slate-600 hover:bg-white hover:text-slate-900' }}"
                        >
                            <span>{{ $branch->label() }}</span>
                        </a>
                    @endforeach
                </div>
            @else
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-2 rounded-full border border-brand-200 bg-brand-50 px-3 py-1 text-xs font-semibold text-slate-900">
                        Mode Lihat Saja · Jadwal Harian Saya (Semua Cabang)
                    </span>
                </div>
            @endif

            {{-- Navigasi Tanggal --}}
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route($routeName, [...$branchParam, 'date' => $prevWeekDate]) }}"
                    class="inline-flex h-9 items-center justify-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-medium text-slate-700 transition hover:bg-slate-50 sm:text-sm"
                >
                    ← Minggu Lalu
                </a>
                <a
                    href="{{ route($routeName, [...$branchParam, 'date' => $todayStr]) }}"
                    class="inline-flex h-9 items-center justify-center rounded-lg border border-brand-300 bg-brand-50 px-3 text-xs font-semibold text-slate-900 transition hover:bg-brand-100 sm:text-sm"
                >
                    Hari Ini
                </a>
                <a
                    href="{{ route($routeName, [...$branchParam, 'date' => $nextWeekDate]) }}"
                    class="inline-flex h-9 items-center justify-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-medium text-slate-700 transition hover:bg-slate-50 sm:text-sm"
                >
                    Minggu Depan →
                </a>

                <form method="GET" action="{{ route($routeName) }}" class="flex items-center gap-1.5">
                    @if ($selectedBranch)
                        <input type="hidden" name="branch" value="{{ $selectedBranch->value }}">
                    @endif
                    <input
                        type="date"
                        name="date"
                        value="{{ $anchorDate->toDateString() }}"
                        onchange="this.form.submit()"
                        aria-label="Pilih tanggal kalender"
                        class="h-9 rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-medium tabular-nums text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400 sm:text-sm"
                    >
                </form>

                @if (! $readonly)
                    <button
                        type="button"
                        x-on:click="$dispatch('open-schedule-create', { date: @js($anchorDate->toDateString()), time_slot: '07:00-08:00' })"
                        class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg bg-brand-400 px-3.5 text-xs font-semibold text-slate-900 shadow-xs transition hover:bg-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400 sm:text-sm"
                    >
                        <span>+ Tambah Jadwal</span>
                    </button>
                @endif
            </div>
        </div>

        {{-- Legenda Status & Biaya Malam --}}
        <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-slate-100 pt-3 text-xs text-slate-600">
            <span class="inline-flex items-center gap-1.5">
                <span class="h-2.5 w-2.5 rounded-full bg-sky-600"></span>
                Belum Mulai
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="h-2.5 w-2.5 rounded-full bg-brand-400"></span>
                Sedang Berlangsung
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>
                Selesai
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="h-2.5 w-2.5 rounded-full bg-slate-400"></span>
                Dibatalkan
            </span>
            <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-300 bg-amber-100 px-2 py-0.5 font-medium text-slate-900">
                Jam Malam (17.00–20.00): +Rp 5.000
            </span>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-600 px-2 py-0.5 font-semibold text-white">
                Jadwal Habis
            </span>
            <span class="ms-auto hidden text-slate-500 tabular-nums md:inline">
                {{ $selectedBranch ? 'Kapasitas '.$selectedBranch->label() : 'Armada Global' }}: {{ $availability['total_instructors'] }} Instruktur · {{ $availability['total_matic_cars'] }} Matic · {{ $availability['total_manual_cars'] }} Manual
            </span>
        </div>
    </div>

    {{-- Mobile Day Switcher (< md) --}}
    <div class="grid grid-cols-7 gap-1 rounded-xl border border-slate-200 bg-white p-2 md:hidden">
        @foreach ($dates as $day)
            @php
                $dayStr = $day->toDateString();
                $dayInfo = $availability['days'][$dayStr] ?? ['is_full' => false];
            @endphp
            <button
                type="button"
                x-on:click="mobileDay = @js($dayStr)"
                :class="mobileDay === @js($dayStr)
                    ? 'bg-brand-400 text-slate-900 font-bold border-brand-500'
                    : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'"
                class="flex flex-col items-center rounded-lg border px-1 py-2 text-center transition"
            >
                <span class="text-[10px] uppercase">{{ $day->translatedFormat('D') }}</span>
                <span class="mt-0.5 text-sm tabular-nums">{{ $day->format('d') }}</span>
                @if ($dayInfo['is_full'])
                    <span class="mt-1 h-1.5 w-1.5 rounded-full bg-rose-600" title="Jadwal Habis"></span>
                @endif
            </button>
        @endforeach
    </div>

    {{-- Mobile Vertical Slot List (< md) --}}
    <div class="space-y-2 md:hidden">
        @foreach ($dates as $day)
            @php
                $dayStr = $day->toDateString();
                $dayInfo = $availability['days'][$dayStr] ?? ['is_full' => false, 'slots' => []];
            @endphp
            <div x-show="mobileDay === @js($dayStr)" x-cloak class="space-y-2">
                <div class="flex items-center justify-between rounded-xl border border-slate-200 bg-white px-4 py-3">
                    <div>
                        <p class="text-sm font-bold text-slate-900">{{ $day->translatedFormat('l, d M Y') }}</p>
                        <p class="text-xs text-slate-500">Slot 07.00 – 20.00 WIB</p>
                    </div>
                    @if ($dayInfo['is_full'])
                        <span class="rounded-full bg-rose-600 px-2.5 py-1 text-xs font-semibold text-white">Jadwal Habis</span>
                    @endif
                </div>

                @foreach ($allRows as $row)
                    @if ($row['type'] === 'break')
                        <div class="flex items-center justify-between rounded-xl border border-slate-200 bg-slate-100 px-4 py-3 text-xs font-semibold text-slate-500">
                            <span class="tabular-nums">{{ str_replace('-', ' - ', $row['value']) }}</span>
                            <span>Jam Istirahat (Terkunci)</span>
                        </div>
                    @else
                        @php
                            $slotStr = $row['value'];
                            $slotMeta = $dayInfo['slots'][$slotStr] ?? ['is_full' => false, 'remaining_capacity' => 0];
                            $cards = $schedulesByDateAndSlot[$dayStr][$slotStr] ?? [];
                        @endphp
                        <div class="rounded-xl border border-slate-200 {{ $row['night'] ? 'bg-brand-50/50' : 'bg-white' }} p-3">
                            <div class="mb-2 flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-bold tabular-nums text-slate-900">{{ str_replace('-', ' - ', $slotStr) }}</span>
                                    @if ($row['night'])
                                        <span class="rounded-full border border-amber-300 bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-slate-900">Malam +Rp 5.000</span>
                                    @endif
                                </div>
                                @if ($slotMeta['is_full'])
                                    <span class="rounded-full bg-rose-50 px-2 py-0.5 text-[10px] font-semibold text-rose-700">Slot Penuh</span>
                                @elseif (! $readonly)
                                    <button
                                        type="button"
                                        x-on:click="$dispatch('open-schedule-create', { date: @js($dayStr), time_slot: @js($slotStr) })"
                                        class="rounded-md bg-brand-400 px-2.5 py-1 text-[11px] font-semibold text-slate-900 hover:bg-brand-500"
                                    >
                                        + Tambah
                                    </button>
                                @endif
                            </div>

                            @forelse ($cards as $schedule)
                                @include('components.partials.schedule-card', ['schedule' => $schedule, 'readonly' => $readonly])
                            @empty
                                <p class="text-xs text-slate-500">Belum ada sesi terjadwal.</p>
                            @endforelse
                        </div>
                    @endif
                @endforeach
            </div>
        @endforeach
    </div>

    {{-- Desktop / Tablet 7-Day Calendar Grid (>= md) --}}
    <div class="hidden overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs md:block">
        <table class="w-full min-w-[980px] border-collapse text-left">
            <thead>
                <tr class="border-b border-slate-200 bg-slate-50">
                    <th class="w-32 border-e border-slate-200 px-3 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        Slot Jam
                    </th>
                    @foreach ($dates as $day)
                        @php
                            $dayStr = $day->toDateString();
                            $isToday = $dayStr === $todayStr;
                            $dayInfo = $availability['days'][$dayStr] ?? ['is_full' => false];
                        @endphp
                        <th class="w-40 border-e border-slate-200 px-3 py-3 last:border-e-0 {{ $isToday ? 'bg-brand-50/80' : '' }}">
                            <div class="flex items-start justify-between gap-1">
                                <div>
                                    <span class="block text-[11px] font-semibold uppercase tracking-wider {{ $isToday ? 'text-amber-800' : 'text-slate-500' }}">
                                        {{ $day->translatedFormat('D') }}
                                    </span>
                                    <span class="mt-0.5 block text-sm font-bold tabular-nums text-slate-900">
                                        {{ $day->translatedFormat('d M') }}
                                    </span>
                                </div>
                                @if ($dayInfo['is_full'])
                                    <span class="rounded-full bg-rose-600 px-2 py-0.5 text-[10px] font-semibold text-white">
                                        Jadwal Habis
                                    </span>
                                @elseif ($isToday)
                                    <span class="rounded-full bg-brand-400 px-2 py-0.5 text-[10px] font-semibold text-slate-900">
                                        Hari Ini
                                    </span>
                                @endif
                            </div>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @foreach ($allRows as $row)
                    @if ($row['type'] === 'break')
                        <tr class="bg-slate-100/90">
                            <td class="border-e border-slate-200 px-3 py-2.5 text-xs font-bold tabular-nums text-slate-500">
                                12.00 - 13.00
                            </td>
                            <td colspan="7" class="px-4 py-2.5 text-center text-xs font-semibold tracking-wide text-slate-500">
                                Jam Istirahat (12.00 – 13.00 WIB) · Tidak Tersedia untuk Penjadwalan
                            </td>
                        </tr>
                    @else
                        @php $slotStr = $row['value']; @endphp
                        <tr class="{{ $row['night'] ? 'bg-brand-50/40' : 'bg-white' }}">
                            <td class="border-e border-slate-200 px-3 py-2.5 align-top">
                                <span class="block text-xs font-bold tabular-nums text-slate-900">
                                    {{ str_replace('-', ' - ', $slotStr) }}
                                </span>
                                @if ($row['night'])
                                    <span class="mt-1 inline-block rounded-full border border-amber-300 bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-slate-900">
                                        +Rp 5.000
                                    </span>
                                @endif
                            </td>

                            @foreach ($dates as $day)
                                @php
                                    $dayStr = $day->toDateString();
                                    $slotMeta = $availability['days'][$dayStr]['slots'][$slotStr] ?? ['is_full' => false, 'remaining_capacity' => 0];
                                    $cards = $schedulesByDateAndSlot[$dayStr][$slotStr] ?? [];
                                @endphp
                                <td class="border-e border-slate-200 p-2 align-top last:border-e-0">
                                    <div class="flex min-h-14 flex-col gap-1.5">
                                        @foreach ($cards as $schedule)
                                            @include('components.partials.schedule-card', ['schedule' => $schedule, 'readonly' => $readonly])
                                        @endforeach

                                        @if ($slotMeta['is_full'])
                                            <span class="mt-auto inline-flex items-center justify-center rounded-md border border-rose-200 bg-rose-50 px-2 py-1 text-[10px] font-semibold text-rose-700">
                                                Slot Penuh
                                            </span>
                                        @elseif (! $readonly)
                                            <button
                                                type="button"
                                                x-on:click="$dispatch('open-schedule-create', { date: @js($dayStr), time_slot: @js($slotStr) })"
                                                class="mt-auto inline-flex w-full items-center justify-center rounded-md border border-dashed border-slate-300 px-2 py-1 text-[11px] font-medium text-slate-500 transition hover:border-brand-500 hover:bg-brand-50 hover:text-slate-900"
                                            >
                                                + Tambah ({{ $slotMeta['remaining_capacity'] }})
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            @endforeach
                        </tr>
                    @endif
                @endforeach
            </tbody>
        </table>
    </div>
</div>
