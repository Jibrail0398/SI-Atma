@extends('layouts.app')

@section('title', 'Kalender Jadwal')
@section('page_title', 'Kalender Jadwal Kursus')
@section('page_subtitle', 'Kelola sesi mengemudi per cabang (07.00 – 20.00 WIB, istirahat 12.00 – 13.00 WIB)')

@section('content')
    @php
        $isCreateOld = old('_modal_id') === 'create-schedule-modal';
        $isEditOld = old('_modal_id') === 'edit-schedule-modal';
    @endphp

    <div
        x-data="{
            availabilityUrl: @js(route('admin.schedules.availability')),
            students: @js($activeStudentsData),
            instructors: @js($instructorsData),
            cars: @js($carsData),
            occupiedSlots: @js($occupiedSlots),
            holidayInstructorsByDate: @js($holidayInstructorsByDate),
            loadedDates: @js($loadedDates),
            fetchedSlotKeys: {},
            loadingAvailability: false,
            createForm: {
                branch: @js($isCreateOld ? old('branch', $selectedBranch->value) : $selectedBranch->value),
                session_date: @js($isCreateOld ? old('session_date', $anchorDate->toDateString()) : $anchorDate->toDateString()),
                time_slot: @js($isCreateOld ? old('time_slot', '07:00-08:00') : '07:00-08:00'),
                student_id: @js($isCreateOld ? (string) old('student_id', '') : ''),
                instructor_id: @js($isCreateOld ? (string) old('instructor_id', '') : ''),
                car_id: @js($isCreateOld ? (string) old('car_id', '') : ''),
            },
            editForm: {
                id: @js($isEditOld ? (int) old('_schedule_id', 0) : 0),
                action: @js($isEditOld ? old('_edit_action', '') : ''),
                branch: @js($isEditOld ? old('branch', $selectedBranch->value) : $selectedBranch->value),
                session_date: @js($isEditOld ? old('session_date', $anchorDate->toDateString()) : $anchorDate->toDateString()),
                time_slot: @js($isEditOld ? old('time_slot', '07:00-08:00') : '07:00-08:00'),
                student_name: @js($isEditOld ? old('_student_name', '') : ''),
                car_type: @js($isEditOld ? old('_car_type', '') : ''),
                instructor_id: @js($isEditOld ? (string) old('instructor_id', '') : ''),
                original_instructor_id: @js($isEditOld ? (string) old('instructor_id', '') : ''),
                car_id: @js($isEditOld ? (string) old('car_id', '') : ''),
                status: @js($isEditOld ? old('status', 'not_started') : 'not_started'),
            },
            nightSlots: @js(\App\Models\Schedule::NIGHT_TIME_SLOTS),
            isNight(slot) {
                return this.nightSlots.includes(slot);
            },
            canMarkEditComplete() {
                if (!this.editForm.session_date || !this.editForm.time_slot || !this.editForm.time_slot.includes('-')) {
                    return false;
                }
                const endTime = this.editForm.time_slot.split('-')[1];
                const sessionEnd = new Date(`${this.editForm.session_date}T${endTime}:00+07:00`);
                return Date.now() >= sessionEnd.getTime();
            },
            instructorsForBranch(branch) {
                return this.instructors.filter((inst) => (inst.available_branches || []).includes(branch));
            },
            entriesForSlot(date, slot, ignoreScheduleId = null) {
                const entries = this.occupiedSlots[`${date}|${slot}`] || [];
                if (!ignoreScheduleId) {
                    return entries;
                }
                return entries.filter((entry) => Number(entry.id) !== Number(ignoreScheduleId));
            },
            isInstructorBooked(instructorId, date, slot, ignoreScheduleId = null) {
                return this.entriesForSlot(date, slot, ignoreScheduleId)
                    .some((entry) => Number(entry.instructor_id) === Number(instructorId));
            },
            isInstructorOnHoliday(instructorId, date) {
                return (this.holidayInstructorsByDate[date] || [])
                    .some((id) => Number(id) === Number(instructorId));
            },
            isInstructorUnavailable(instructorId, date, slot, ignoreScheduleId = null) {
                return this.isInstructorOnHoliday(instructorId, date)
                    || this.isInstructorBooked(instructorId, date, slot, ignoreScheduleId);
            },
            instructorOptionLabel(inst, date, slot, ignoreScheduleId = null) {
                if (this.isInstructorOnHoliday(inst.id, date)) {
                    return `${inst.name} — Sedang Libur`;
                }
                if (this.isInstructorBooked(inst.id, date, slot, ignoreScheduleId)) {
                    return `${inst.name} — Sudah terjadwal`;
                }
                return inst.name;
            },
            holidayInstructorsCount(branch, date) {
                return this.instructorsForBranch(branch)
                    .filter((inst) => this.isInstructorOnHoliday(inst.id, date))
                    .length;
            },
            isCarBooked(carId, date, slot, ignoreScheduleId = null) {
                return this.entriesForSlot(date, slot, ignoreScheduleId)
                    .some((entry) => Number(entry.car_id) === Number(carId));
            },
            isStudentBooked(studentId, date, slot, ignoreScheduleId = null) {
                return this.entriesForSlot(date, slot, ignoreScheduleId)
                    .some((entry) => Number(entry.student_id) === Number(studentId));
            },
            bookedInstructorsCount(branch, date, slot, ignoreScheduleId = null) {
                return this.instructorsForBranch(branch)
                    .filter((inst) => this.isInstructorBooked(inst.id, date, slot, ignoreScheduleId))
                    .length;
            },
            bookedCarsCount(date, slot, ignoreScheduleId = null) {
                return this.cars
                    .filter((car) => this.isCarBooked(car.id, date, slot, ignoreScheduleId))
                    .length;
            },
            sanitizeCreateSelection() {
                const eligibleInstructors = this.instructorsForBranch(this.createForm.branch);
                const instructorAllowed = eligibleInstructors.some(
                    (inst) => String(inst.id) === String(this.createForm.instructor_id)
                        && !this.isInstructorUnavailable(inst.id, this.createForm.session_date, this.createForm.time_slot)
                );
                if (!instructorAllowed) {
                    this.createForm.instructor_id = '';
                }

                if (
                    this.createForm.car_id !== ''
                    && this.isCarBooked(this.createForm.car_id, this.createForm.session_date, this.createForm.time_slot)
                ) {
                    this.createForm.car_id = '';
                }

                if (
                    this.createForm.student_id !== ''
                    && this.isStudentBooked(this.createForm.student_id, this.createForm.session_date, this.createForm.time_slot)
                ) {
                    this.createForm.student_id = '';
                }
            },
            sanitizeEditSelection() {
                if (this.editForm.status === 'cancelled') {
                    if (this.editForm.instructor_id === '' && this.editForm.original_instructor_id !== '') {
                        this.editForm.instructor_id = this.editForm.original_instructor_id;
                    }
                    return;
                }

                const eligibleInstructors = this.instructorsForBranch(this.editForm.branch);
                const instructorAllowed = eligibleInstructors.some(
                    (inst) => String(inst.id) === String(this.editForm.instructor_id)
                        && !this.isInstructorUnavailable(inst.id, this.editForm.session_date, this.editForm.time_slot, this.editForm.id)
                );
                if (!instructorAllowed) {
                    this.editForm.instructor_id = '';
                }

                if (
                    this.editForm.car_id !== ''
                    && this.isCarBooked(this.editForm.car_id, this.editForm.session_date, this.editForm.time_slot, this.editForm.id)
                ) {
                    this.editForm.car_id = '';
                }
            },
            async ensureSlotAvailability(branch, date, slot, mode) {
                if (mode === 'edit') {
                    this.sanitizeEditSelection();
                } else {
                    this.sanitizeCreateSelection();
                }

                if (!branch || !date || !slot) {
                    return;
                }

                const key = `${date}|${slot}`;
                if (this.loadedDates.includes(date) || this.fetchedSlotKeys[key]) {
                    return;
                }

                this.loadingAvailability = true;
                try {
                    const params = new URLSearchParams({
                        branch,
                        session_date: date,
                        time_slot: slot,
                    });
                    const response = await fetch(`${this.availabilityUrl}?${params.toString()}`, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });
                    if (response.ok) {
                        const data = await response.json();
                        this.occupiedSlots = {
                            ...this.occupiedSlots,
                            [data.slot_key]: data.occupied || [],
                        };
                        this.holidayInstructorsByDate = {
                            ...this.holidayInstructorsByDate,
                            [date]: data.holiday_instructor_ids || [],
                        };
                        this.fetchedSlotKeys[data.slot_key] = true;
                    }
                } finally {
                    this.loadingAvailability = false;
                    if (mode === 'edit') {
                        this.sanitizeEditSelection();
                    } else {
                        this.sanitizeCreateSelection();
                    }
                }
            },
            openCreate(payload) {
                this.createForm.branch = @js($selectedBranch->value);
                this.createForm.session_date = payload.date || @js($anchorDate->toDateString());
                this.createForm.time_slot = payload.time_slot || '07:00-08:00';
                this.ensureSlotAvailability(
                    this.createForm.branch,
                    this.createForm.session_date,
                    this.createForm.time_slot,
                    'create'
                );
                $dispatch('open-modal', 'create-schedule-modal');
            },
            openEdit(payload) {
                this.editForm = {
                    id: Number(payload.id || 0),
                    action: payload.action,
                    branch: payload.branch,
                    session_date: payload.session_date,
                    time_slot: payload.time_slot,
                    student_name: payload.student_name,
                    car_type: payload.car_type,
                    instructor_id: String(payload.instructor_id),
                    original_instructor_id: String(payload.instructor_id),
                    car_id: String(payload.car_id),
                    status: payload.status,
                };
                this.$nextTick(() => {
                    this.editForm.instructor_id = String(payload.instructor_id);
                    this.editForm.car_id = String(payload.car_id);
                    this.ensureSlotAvailability(
                        this.editForm.branch,
                        this.editForm.session_date,
                        this.editForm.time_slot,
                        'edit'
                    );
                });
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
        <x-modal id="create-schedule-modal" title="Tambah Jadwal Kursus" subtitle="Instruktur disesuaikan dengan kesediaan cabang, dan instruktur/mobil yang sudah terpakai di sesi sama otomatis terkunci." max-width="xl">
            <form method="POST" action="{{ route('admin.schedules.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="_modal_id" value="create-schedule-modal">

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label for="create_branch" class="mb-1.5 block text-sm font-medium text-slate-700">Cabang</label>
                        <select
                            id="create_branch"
                            name="branch"
                            x-model="createForm.branch"
                            x-on:change="ensureSlotAvailability(createForm.branch, createForm.session_date, createForm.time_slot, 'create')"
                            required
                            class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400"
                        >
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->value }}">{{ $branch->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="create_session_date" class="mb-1.5 block text-sm font-medium text-slate-700">Tanggal Sesi</label>
                        <input
                            id="create_session_date"
                            name="session_date"
                            type="date"
                            x-model="createForm.session_date"
                            x-on:change="ensureSlotAvailability(createForm.branch, createForm.session_date, createForm.time_slot, 'create')"
                            required
                            class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm tabular-nums text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400"
                        >
                    </div>

                    <div>
                        <label for="create_time_slot" class="mb-1.5 block text-sm font-medium text-slate-700">Slot Jam</label>
                        <select
                            id="create_time_slot"
                            name="time_slot"
                            x-model="createForm.time_slot"
                            x-on:change="ensureSlotAvailability(createForm.branch, createForm.session_date, createForm.time_slot, 'create')"
                            required
                            class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm tabular-nums text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400"
                        >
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
                        <template x-for="student in students" :key="student.id">
                            <option
                                :value="String(student.id)"
                                :disabled="isStudentBooked(student.id, createForm.session_date, createForm.time_slot)"
                                :selected="String(createForm.student_id) === String(student.id)"
                                x-text="isStudentBooked(student.id, createForm.session_date, createForm.time_slot) ? `${student.label} — Sudah terjadwal` : student.label"
                            ></option>
                        </template>
                    </select>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="create_instructor_id" class="mb-1.5 block text-sm font-medium text-slate-700">Instruktur</label>
                        <select id="create_instructor_id" name="instructor_id" x-model="createForm.instructor_id" required class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                            <option value="">-- Pilih Instruktur --</option>
                            <template x-for="inst in instructorsForBranch(createForm.branch)" :key="inst.id">
                                <option
                                    :value="String(inst.id)"
                                    :disabled="isInstructorUnavailable(inst.id, createForm.session_date, createForm.time_slot)"
                                    :selected="String(createForm.instructor_id) === String(inst.id)"
                                    x-text="instructorOptionLabel(inst, createForm.session_date, createForm.time_slot)"
                                ></option>
                            </template>
                        </select>
                        <p
                            x-show="instructorsForBranch(createForm.branch).length === 0"
                            x-cloak
                            class="mt-1 text-xs font-medium text-rose-600"
                        >
                            Belum ada instruktur yang bersedia mengajar di cabang ini.
                        </p>
                        <p
                            x-show="holidayInstructorsCount(createForm.branch, createForm.session_date) > 0"
                            x-cloak
                            class="mt-1 text-xs font-medium text-amber-700"
                            x-text="`${holidayInstructorsCount(createForm.branch, createForm.session_date)} instruktur sedang libur pada tanggal ini.`"
                        ></p>
                        <p
                            x-show="bookedInstructorsCount(createForm.branch, createForm.session_date, createForm.time_slot) > 0"
                            x-cloak
                            class="mt-1 text-xs text-slate-500"
                            x-text="`${bookedInstructorsCount(createForm.branch, createForm.session_date, createForm.time_slot)} instruktur sudah terjadwal dan tidak dapat dipilih pada sesi ini.`"
                        ></p>
                    </div>

                    <div>
                        <label for="create_car_id" class="mb-1.5 block text-sm font-medium text-slate-700">Mobil Latihan</label>
                        <select id="create_car_id" name="car_id" x-model="createForm.car_id" required class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                            <option value="">-- Pilih Mobil --</option>
                            <template x-for="car in cars" :key="car.id">
                                <option
                                    :value="String(car.id)"
                                    :disabled="isCarBooked(car.id, createForm.session_date, createForm.time_slot)"
                                    :selected="String(createForm.car_id) === String(car.id)"
                                    x-text="isCarBooked(car.id, createForm.session_date, createForm.time_slot) ? `${car.brand} — ${car.license_plate} (${car.car_type_label}) — Sudah terjadwal` : `${car.brand} — ${car.license_plate} (${car.car_type_label})`"
                                ></option>
                            </template>
                        </select>
                        <p
                            x-show="bookedCarsCount(createForm.session_date, createForm.time_slot) > 0"
                            x-cloak
                            class="mt-1 text-xs text-slate-500"
                            x-text="`${bookedCarsCount(createForm.session_date, createForm.time_slot)} mobil sudah terjadwal dan tidak dapat dipilih pada sesi ini.`"
                        ></p>
                    </div>
                </div>

                <div class="rounded-lg border border-sky-200 bg-sky-50 px-3.5 py-2.5 text-xs text-sky-900">
                    Status sesi ditetapkan otomatis berdasarkan waktu saat ini: <strong>Belum Mulai</strong> (belum masuk jam sesi), <strong>Sedang Berlangsung</strong> (saat jam sesi), atau <strong>Selesai</strong> (sudah melewati jam sesi).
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
                <input type="hidden" name="_schedule_id" x-model="editForm.id">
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
                        <select
                            id="edit_branch"
                            name="branch"
                            x-model="editForm.branch"
                            x-on:change="ensureSlotAvailability(editForm.branch, editForm.session_date, editForm.time_slot, 'edit')"
                            required
                            class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400"
                        >
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->value }}">{{ $branch->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="edit_session_date" class="mb-1.5 block text-sm font-medium text-slate-700">Tanggal Sesi</label>
                        <input
                            id="edit_session_date"
                            name="session_date"
                            type="date"
                            x-model="editForm.session_date"
                            x-on:change="ensureSlotAvailability(editForm.branch, editForm.session_date, editForm.time_slot, 'edit')"
                            required
                            class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm tabular-nums text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400"
                        >
                    </div>

                    <div>
                        <label for="edit_time_slot" class="mb-1.5 block text-sm font-medium text-slate-700">Slot Jam</label>
                        <select
                            id="edit_time_slot"
                            name="time_slot"
                            x-model="editForm.time_slot"
                            x-on:change="ensureSlotAvailability(editForm.branch, editForm.session_date, editForm.time_slot, 'edit')"
                            required
                            class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm tabular-nums text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400"
                        >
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
                            <option value="">-- Pilih Instruktur --</option>
                            <template x-for="inst in instructorsForBranch(editForm.branch)" :key="inst.id">
                                <option
                                    :value="String(inst.id)"
                                    :disabled="editForm.status !== 'cancelled' && isInstructorUnavailable(inst.id, editForm.session_date, editForm.time_slot, editForm.id)"
                                    :selected="String(editForm.instructor_id) === String(inst.id)"
                                    x-text="instructorOptionLabel(inst, editForm.session_date, editForm.time_slot, editForm.id)"
                                ></option>
                            </template>
                        </select>
                        <p
                            x-show="instructorsForBranch(editForm.branch).length === 0"
                            x-cloak
                            class="mt-1 text-xs font-medium text-rose-600"
                        >
                            Belum ada instruktur yang bersedia mengajar di cabang ini.
                        </p>
                        <p
                            x-show="holidayInstructorsCount(editForm.branch, editForm.session_date) > 0"
                            x-cloak
                            class="mt-1 text-xs font-medium text-amber-700"
                            x-text="`${holidayInstructorsCount(editForm.branch, editForm.session_date)} instruktur sedang libur pada tanggal ini.`"
                        ></p>
                        <p
                            x-show="bookedInstructorsCount(editForm.branch, editForm.session_date, editForm.time_slot, editForm.id) > 0"
                            x-cloak
                            class="mt-1 text-xs text-slate-500"
                            x-text="`${bookedInstructorsCount(editForm.branch, editForm.session_date, editForm.time_slot, editForm.id)} instruktur sudah terjadwal dan tidak dapat dipilih pada sesi ini.`"
                        ></p>
                    </div>

                    <div>
                        <label for="edit_car_id" class="mb-1.5 block text-sm font-medium text-slate-700">Mobil Latihan</label>
                        <select id="edit_car_id" name="car_id" x-model="editForm.car_id" required class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                            <option value="">-- Pilih Mobil --</option>
                            <template x-for="car in cars" :key="car.id">
                                <option
                                    :value="String(car.id)"
                                    :disabled="isCarBooked(car.id, editForm.session_date, editForm.time_slot, editForm.id)"
                                    :selected="String(editForm.car_id) === String(car.id)"
                                    x-text="isCarBooked(car.id, editForm.session_date, editForm.time_slot, editForm.id) ? `${car.brand} — ${car.license_plate} (${car.car_type_label}) — Sudah terjadwal` : `${car.brand} — ${car.license_plate} (${car.car_type_label})`"
                                ></option>
                            </template>
                        </select>
                        <p
                            x-show="bookedCarsCount(editForm.session_date, editForm.time_slot, editForm.id) > 0"
                            x-cloak
                            class="mt-1 text-xs text-slate-500"
                            x-text="`${bookedCarsCount(editForm.session_date, editForm.time_slot, editForm.id)} mobil sudah terjadwal dan tidak dapat dipilih pada sesi ini.`"
                        ></p>
                    </div>
                </div>

                <div>
                    <label for="edit_status" class="mb-1.5 block text-sm font-medium text-slate-700">Status Sesi</label>
                    <select id="edit_status" name="status" x-model="editForm.status" x-on:change="sanitizeEditSelection()" required class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                        @foreach ($scheduleStatuses as $status)
                            @if ($status === \App\Enums\ScheduleStatus::Complete)
                                <option value="{{ $status->value }}" :disabled="!canMarkEditComplete()">
                                    {{ $status->label() }}
                                </option>
                            @else
                                <option value="{{ $status->value }}">{{ $status->label() }}</option>
                            @endif
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-500">
                        Status <strong>Selesai</strong> hanya dapat dipilih setelah jam sesi berakhir (mengurangi kuota siswa -1). Sesi <strong>Belum Mulai</strong>, <strong>Sedang Berlangsung</strong>, maupun <strong>Selesai</strong> dapat diubah ke <strong>Dibatalkan</strong>.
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
