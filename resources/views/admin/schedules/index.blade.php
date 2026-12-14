@extends('layouts.app')

@section('title', 'Kalender Jadwal')
@section('page_title', 'Kalender Jadwal Kursus')
@section('page_subtitle', 'Kelola sesi mengemudi per cabang (07.00 – 20.00 WIB, istirahat 12.00 – 13.00 WIB)')

@section('content')
    <div
        x-data="{
            createForm: {
                branch: @js(old('branch', $selectedBranch->value)),
                session_date: @js(old('session_date', $anchorDate->toDateString())),
                time_slot: @js(old('time_slot', '07:00-08:00')),
                student_id: @js(old('student_id', '')),
                instructor_id: @js(old('instructor_id', '')),
                car_id: @js(old('car_id', '')),
                status: @js(old('status', 'on_going')),
            },
            editForm: {
                action: @js(old('_edit_action', '')),
                branch: @js(old('branch', $selectedBranch->value)),
                session_date: @js(old('session_date', $anchorDate->toDateString())),
                time_slot: @js(old('time_slot', '07:00-08:00')),
                student_name: @js(old('_student_name', '')),
                car_type: @js(old('_car_type', '')),
                instructor_id: @js(old('instructor_id', '')),
                car_id: @js(old('car_id', '')),
                status: @js(old('status', 'on_going')),
            },
            nightSlots: @js(\App\Models\Schedule::NIGHT_TIME_SLOTS),
            isNight(slot) {
                return this.nightSlots.includes(slot);
            },
            openCreate(payload) {
                this.createForm.branch = @js($selectedBranch->value);
                this.createForm.session_date = payload.date || @js($anchorDate->toDateString());
                this.createForm.time_slot = payload.time_slot || '07:00-08:00';
                this.createForm.status = 'on_going';
                $dispatch('open-modal', 'create-schedule-modal');
            },
            openEdit(payload) {
                this.editForm = {
                    action: payload.action,
                    branch: payload.branch,
                    session_date: payload.session_date,
                    time_slot: payload.time_slot,
                    student_name: payload.student_name,
                    car_type: payload.car_type,
                    instructor_id: String(payload.instructor_id),
                    car_id: String(payload.car_id),
                    status: payload.status,
                };
                $dispatch('open-modal', 'edit-schedule-modal');
            }
        }"
        x-on:open-schedule-create.window="openCreate($event.detail || {})"
        x-on:open-schedule-edit.window="openEdit($event.detail || {})"
    >
        <x-schedule-calendar
            :dates="$dates"
            :anchor-date="$anchorDate"
            :prev-week-date="$prevWeekDate"
            :next-week-date="$nextWeekDate"
            :availability="$availability"
            :schedules-by-date-and-slot="$schedulesByDateAndSlot"
            :selected-branch="$selectedBranch"
            :branches="$branches"
            route-name="admin.schedules.index"
        />

        {{-- Modal Tambah Jadwal --}}
        <x-modal id="create-schedule-modal" title="Tambah Jadwal Kursus" subtitle="Sistem otomatis mengecek bentrok armada, instruktur, transmisi, dan kuota siswa." max-width="xl">
            <form method="POST" action="{{ route('admin.schedules.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="_modal_id" value="create-schedule-modal">

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label for="create_branch" class="mb-1.5 block text-sm font-medium text-slate-700">Cabang</label>
                        <select id="create_branch" name="branch" x-model="createForm.branch" required class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->value }}">{{ $branch->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="create_session_date" class="mb-1.5 block text-sm font-medium text-slate-700">Tanggal Sesi</label>
                        <input id="create_session_date" name="session_date" type="date" x-model="createForm.session_date" required class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm tabular-nums text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                    </div>

                    <div>
                        <label for="create_time_slot" class="mb-1.5 block text-sm font-medium text-slate-700">Slot Jam</label>
                        <select id="create_time_slot" name="time_slot" x-model="createForm.time_slot" required class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm tabular-nums text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                            @foreach (\App\Models\Schedule::TIME_SLOTS as $slot)
                                <option value="{{ $slot }}">
                                    {{ str_replace('-', ' - ', $slot) }} {{ in_array($slot, \App\Models\Schedule::NIGHT_TIME_SLOTS, true) ? '(Malam +Rp 5.000)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div x-show="isNight(createForm.time_slot)" x-cloak class="rounded-lg border border-amber-300 bg-brand-50 px-3.5 py-2.5 text-xs font-medium text-slate-900">
                    Slot jam malam terpilih: otomatis dikenakan biaya tambahan <strong>Rp 5.000</strong> (dihitung ke uang masuk saat status <strong>Selesai</strong>).
                </div>

                <div>
                    <label for="create_student_id" class="mb-1.5 block text-sm font-medium text-slate-700">Siswa Aktif</label>
                    <select id="create_student_id" name="student_id" x-model="createForm.student_id" required class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                        <option value="">-- Pilih Siswa Aktif --</option>
                        @foreach ($activeStudents as $student)
                            @php $freeQuota = max(0, $student->remaining_quota - (int) $student->ongoing_schedules_count); @endphp
                            <option value="{{ $student->id }}">
                                {{ $student->name }} · {{ $student->packet?->car_type?->label() }} · Kuota Bebas: {{ $freeQuota }}/{{ $student->remaining_quota }} ({{ $student->branch->label() }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="create_instructor_id" class="mb-1.5 block text-sm font-medium text-slate-700">Instruktur</label>
                        <select id="create_instructor_id" name="instructor_id" x-model="createForm.instructor_id" required class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                            <option value="">-- Pilih Instruktur --</option>
                            @foreach ($instructors as $instructor)
                                <option value="{{ $instructor->id }}">{{ $instructor->name }} ({{ $instructor->branch->label() }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="create_car_id" class="mb-1.5 block text-sm font-medium text-slate-700">Mobil Latihan</label>
                        <select id="create_car_id" name="car_id" x-model="createForm.car_id" required class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                            <option value="">-- Pilih Mobil --</option>
                            @foreach ($cars as $car)
                                <option value="{{ $car->id }}">{{ $car->brand }} — {{ $car->license_plate }} ({{ $car->car_type->label() }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-200 pt-4 sm:flex-row sm:justify-end">
                    <button type="button" x-on:click="$dispatch('close-modal', 'create-schedule-modal')" class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Batal
                    </button>
                    <button type="submit" class="inline-flex h-10 items-center justify-center rounded-lg bg-brand-400 px-5 text-sm font-semibold text-slate-900 hover:bg-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                        Simpan Jadwal
                    </button>
                </div>
            </form>
        </x-modal>

        {{-- Modal Edit / Konfirmasi / Batalkan Jadwal --}}
        <x-modal id="edit-schedule-modal" title="Edit & Status Jadwal" subtitle="Ubah jam, armada, instruktur, atau konfirmasi status Selesai / Dibatalkan." max-width="xl">
            <form method="POST" x-bind:action="editForm.action" class="space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="_modal_id" value="edit-schedule-modal">
                <input type="hidden" name="_edit_action" x-model="editForm.action">
                <input type="hidden" name="_student_name" x-model="editForm.student_name">
                <input type="hidden" name="_car_type" x-model="editForm.car_type">

                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm">
                    <span class="text-xs text-slate-500">Siswa:</span>
                    <span class="font-semibold text-slate-900" x-text="editForm.student_name"></span>
                    <span class="ms-2 rounded-full border border-slate-300 bg-white px-2 py-0.5 text-xs font-medium text-slate-700" x-text="editForm.car_type"></span>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label for="edit_branch" class="mb-1.5 block text-sm font-medium text-slate-700">Cabang</label>
                        <select id="edit_branch" name="branch" x-model="editForm.branch" required class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->value }}">{{ $branch->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="edit_session_date" class="mb-1.5 block text-sm font-medium text-slate-700">Tanggal Sesi</label>
                        <input id="edit_session_date" name="session_date" type="date" x-model="editForm.session_date" required class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm tabular-nums text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                    </div>

                    <div>
                        <label for="edit_time_slot" class="mb-1.5 block text-sm font-medium text-slate-700">Slot Jam</label>
                        <select id="edit_time_slot" name="time_slot" x-model="editForm.time_slot" required class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm tabular-nums text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                            @foreach (\App\Models\Schedule::TIME_SLOTS as $slot)
                                <option value="{{ $slot }}">
                                    {{ str_replace('-', ' - ', $slot) }} {{ in_array($slot, \App\Models\Schedule::NIGHT_TIME_SLOTS, true) ? '(Malam +Rp 5.000)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="edit_instructor_id" class="mb-1.5 block text-sm font-medium text-slate-700">Instruktur</label>
                        <select id="edit_instructor_id" name="instructor_id" x-model="editForm.instructor_id" required class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                            @foreach ($instructors as $instructor)
                                <option value="{{ $instructor->id }}">{{ $instructor->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="edit_car_id" class="mb-1.5 block text-sm font-medium text-slate-700">Mobil Latihan</label>
                        <select id="edit_car_id" name="car_id" x-model="editForm.car_id" required class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                            @foreach ($cars as $car)
                                <option value="{{ $car->id }}">{{ $car->brand }} — {{ $car->license_plate }} ({{ $car->car_type->label() }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="edit_status" class="mb-1.5 block text-sm font-medium text-slate-700">Status Sesi</label>
                    <select id="edit_status" name="status" x-model="editForm.status" required class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                        @foreach ($scheduleStatuses as $status)
                            <option value="{{ $status->value }}">{{ $status->label() }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-500">
                        Mengubah ke <strong>Selesai</strong> mengurangi kuota siswa -1; mengubah ke <strong>Dibatalkan</strong> tidak mengurangi kuota.
                    </p>
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-200 pt-4 sm:flex-row sm:justify-end">
                    <button type="button" x-on:click="$dispatch('close-modal', 'edit-schedule-modal')" class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Batal
                    </button>
                    <button type="submit" class="inline-flex h-10 items-center justify-center rounded-lg bg-brand-400 px-5 text-sm font-semibold text-slate-900 hover:bg-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </x-modal>
    </div>
@endsection
