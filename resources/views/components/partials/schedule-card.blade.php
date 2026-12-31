@php
    use App\Enums\ScheduleStatus;

    $cardStyle = match ($schedule->status) {
        ScheduleStatus::NotStarted => 'border-sky-200 bg-sky-50 text-sky-950',
        ScheduleStatus::OnGoing => 'border-brand-300 bg-brand-50 text-slate-900',
        ScheduleStatus::Complete => 'border-emerald-200 bg-emerald-50 text-emerald-950',
        ScheduleStatus::Cancelled => 'border-slate-200 bg-slate-100 text-slate-500 opacity-75',
    };

    $badgeStyle = match ($schedule->status) {
        ScheduleStatus::NotStarted => 'bg-sky-600 text-white',
        ScheduleStatus::OnGoing => 'bg-brand-400 text-slate-900',
        ScheduleStatus::Complete => 'bg-emerald-600 text-white',
        ScheduleStatus::Cancelled => 'bg-slate-400 text-white',
    };

    $editPayload = [
        'id' => $schedule->id,
        'action' => route('admin.schedules.update', $schedule),
        'delete_action' => route('admin.schedules.destroy', $schedule),
        'branch' => $schedule->branch->value,
        'branch_label' => $schedule->branch->label(),
        'session_date' => $schedule->session_date->toDateString(),
        'time_slot' => $schedule->time_slot,
        'student_name' => $schedule->student?->name ?? 'Siswa Terhapus',
        'car_type' => $schedule->student?->packet?->car_type?->label() ?? '-',
        'instructor_id' => $schedule->instructor_id,
        'car_id' => $schedule->car_id,
        'status' => $schedule->status->value,
        'night_fee' => $schedule->night_fee,
    ];
@endphp

<div class="rounded-lg border p-2 text-xs transition {{ $cardStyle }}">
    <div class="flex items-start justify-between gap-1.5">
        <p class="truncate font-semibold {{ $schedule->status === ScheduleStatus::Cancelled ? 'line-through' : '' }}">
            {{ $schedule->student?->name ?? 'Siswa Terhapus' }}
        </p>
        <span class="shrink-0 rounded-full px-1.5 py-0.5 text-[10px] font-semibold {{ $badgeStyle }}">
            {{ $schedule->status->label() }}
        </span>
    </div>

    <div class="mt-1 space-y-0.5 text-[11px] text-slate-600">
        @if ($readonly)
            <p class="font-semibold text-slate-800">Cabang: {{ $schedule->branch->label() }}</p>
        @else
            <p class="truncate">Inst: {{ $schedule->instructor?->name ?? '-' }}</p>
        @endif
        <p class="truncate">
            {{ $schedule->car ? "{$schedule->car->brand} ({$schedule->car->license_plate})" : '-' }}
        </p>
    </div>

    @if (! $readonly)
        <div class="mt-1.5 flex items-center justify-end gap-1 border-t border-black/5 pt-1.5">
            <button
                type="button"
                x-on:click="$dispatch('open-schedule-edit', @js($editPayload))"
                class="rounded px-1.5 py-0.5 text-[10px] font-semibold text-slate-700 hover:bg-white/80 hover:text-slate-900"
            >
                Edit
            </button>
            <button
                type="button"
                x-on:click="$dispatch('open-confirm-delete', {
                    action: @js(route('admin.schedules.destroy', $schedule)),
                    title: 'Hapus Jadwal Kursus',
                    itemName: @js(($schedule->student?->name ?? 'Siswa').' · '.$schedule->session_date->format('d M Y').' ('.$schedule->time_slot.')')
                })"
                class="rounded px-1.5 py-0.5 text-[10px] font-semibold text-rose-700 hover:bg-rose-100"
            >
                Hapus
            </button>
        </div>
    @endif
</div>
