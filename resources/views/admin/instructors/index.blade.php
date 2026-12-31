@extends('layouts.app')

@section('title', 'Manajemen Instruktur')
@section('page_title', 'Manajemen Instruktur')
@section('page_subtitle', 'Kelola data instruktur mengemudi Atma Stir beserta kesediaan mengajar per cabang')

@section('content')
    @php
        $allBranchValues = \App\Enums\Branch::values();
        $isCreateOld = old('_modal_id') === 'create-instructor-modal';
        $isEditOld = old('_modal_id') === 'edit-instructor-modal';
    @endphp

    <div
        x-data="{
            allBranchValues: @js($allBranchValues),
            createBranches: @js($isCreateOld ? array_values((array) old('available_branches', [])) : []),
            editForm: {
                action: @js($isEditOld ? old('_edit_action', '') : ''),
                name: @js($isEditOld ? old('name', '') : ''),
                username: @js($isEditOld ? old('username', '') : ''),
                phone: @js($isEditOld ? old('phone', '') : ''),
                available_branches: @js($isEditOld ? array_values((array) old('available_branches', [])) : []),
                address: @js($isEditOld ? old('address', '') : ''),
            },
            holidayModal: {
                instructorName: '',
                storeAction: '',
                holidays: [],
            },
            toggleAllCreateBranches() {
                this.createBranches = this.createBranches.length === this.allBranchValues.length
                    ? []
                    : [...this.allBranchValues];
            },
            toggleAllEditBranches() {
                this.editForm.available_branches = this.editForm.available_branches.length === this.allBranchValues.length
                    ? []
                    : [...this.allBranchValues];
            },
            openCreate() {
                if (this.$refs.createUsername) {
                    this.$refs.createUsername.value = '';
                }
                if (this.$refs.createPassword) {
                    this.$refs.createPassword.value = '';
                }
                $dispatch('open-modal', 'create-instructor-modal');
            },
            openEdit(payload) {
                this.editForm = {
                    ...payload,
                    available_branches: [...(payload.available_branches || [])],
                };
                $dispatch('open-modal', 'edit-instructor-modal');
            },
            openHolidays(payload) {
                this.holidayModal = {
                    instructorName: payload.name,
                    storeAction: payload.store_action,
                    holidays: payload.holidays || [],
                };
                $dispatch('open-modal', 'instructor-holidays-modal');
            }
        }"
    >
        <x-table-controls :paginator="$instructors" search-placeholder="Cari nama, username, atau telepon instruktur...">
            <x-slot:actions>
                <button
                    type="button"
                    x-on:click="openCreate()"
                    class="inline-flex h-10 items-center justify-center gap-1.5 rounded-lg bg-brand-400 px-4 text-sm font-semibold text-slate-900 shadow-xs transition hover:bg-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400"
                >
                    + Tambah Instruktur
                </button>
            </x-slot:actions>

            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                <table class="w-full min-w-[780px] text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Instruktur</th>
                            <th class="px-4 py-3">Telepon</th>
                            <th class="px-4 py-3">Kesediaan Mengajar</th>
                            <th class="px-4 py-3">Alamat</th>
                            <th class="px-4 py-3">Dibuat Pada</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($instructors as $instructor)
                            @php
                                $teachingBranches = $instructor->teachingBranches();
                                $upcomingHolidaysCount = $instructor->holidays
                                    ->filter(static fn ($holiday): bool => $holiday->holiday_date->gte(today()))
                                    ->count();
                                $holidaysPayload = [
                                    'name' => $instructor->name,
                                    'store_action' => route('admin.instructors.holidays.store', $instructor),
                                    'holidays' => $instructor->holidays->map(static fn ($holiday): array => [
                                        'id' => $holiday->id,
                                        'holiday_date' => $holiday->holiday_date->toDateString(),
                                        'formatted_date' => $holiday->holiday_date->translatedFormat('D, d M Y'),
                                        'reason' => $holiday->reason,
                                        'delete_action' => route('admin.instructors.holidays.destroy', [$instructor, $holiday]),
                                    ])->values()->all(),
                                ];
                                $editPayload = [
                                    'action' => route('admin.instructors.update', $instructor),
                                    'name' => $instructor->name,
                                    'username' => $instructor->username,
                                    'phone' => $instructor->phone ?? '',
                                    'available_branches' => $instructor->teachingBranchValues(),
                                    'address' => $instructor->address,
                                ];
                            @endphp
                            <tr class="hover:bg-brand-50/40">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        @if ($instructor->photo)
                                            <img src="{{ asset('storage/'.$instructor->photo) }}" alt="{{ $instructor->name }}" class="h-9 w-9 shrink-0 rounded-full border border-slate-200 object-cover">
                                        @else
                                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-slate-900">
                                                {{ mb_strtoupper(mb_substr($instructor->name, 0, 2)) }}
                                            </span>
                                        @endif
                                        <div>
                                            <p class="font-semibold text-slate-900">{{ $instructor->name }}</p>
                                            <p class="text-xs text-slate-500">{{ '@'.$instructor->username }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 tabular-nums text-slate-700">{{ $instructor->phone ?? '-' }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($teachingBranches as $teachingBranch)
                                            <span class="inline-flex rounded-full border border-brand-200 bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-slate-800">
                                                {{ $teachingBranch->label() }}
                                            </span>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="max-w-xs truncate px-4 py-3 text-slate-600" title="{{ $instructor->address }}">{{ $instructor->address }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs tabular-nums text-slate-500">
                                    {{ $instructor->created_at->translatedFormat('d M Y, H:i') }} WIB
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            x-on:click="openHolidays(@js($holidaysPayload))"
                                            class="inline-flex items-center gap-1.5 rounded-lg border border-amber-300 bg-amber-50 px-2.5 py-1.5 text-xs font-semibold text-amber-900 hover:bg-amber-100"
                                        >
                                            <span>Jadwal Libur</span>
                                            @if ($upcomingHolidaysCount > 0)
                                                <span class="rounded-full bg-amber-500 px-1.5 py-0.5 text-[10px] font-bold leading-none text-white">
                                                    {{ $upcomingHolidaysCount }}
                                                </span>
                                            @endif
                                        </button>
                                        <button
                                            type="button"
                                            x-on:click="openEdit(@js($editPayload))"
                                            class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                        >
                                            Edit
                                        </button>
                                        <button
                                            type="button"
                                            x-on:click="$dispatch('open-confirm-delete', {
                                                action: @js(route('admin.instructors.destroy', $instructor)),
                                                title: 'Hapus Data Instruktur',
                                                itemName: @js($instructor->name.' (@'.$instructor->username.')')
                                            })"
                                            class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100"
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-sm text-slate-500">
                                    Tidak ada data instruktur yang ditemukan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-table-controls>

        {{-- Modal Tambah Instruktur --}}
        <x-modal id="create-instructor-modal" title="Tambah Instruktur Baru" subtitle="Pilih cabang kesediaan mengajar agar jadwal otomatis menyesuaikan." max-width="lg">
            <form method="POST" action="{{ route('admin.instructors.store') }}" enctype="multipart/form-data" autocomplete="off" class="space-y-4">
                @csrf
                <input type="hidden" name="_modal_id" value="create-instructor-modal">

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="create_inst_name" class="mb-1.5 block text-sm font-medium text-slate-700">Nama Lengkap</label>
                        <input id="create_inst_name" name="name" type="text" value="{{ $isCreateOld ? old('name') : '' }}" required class="block h-10 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                    </div>
                    <div>
                        <label for="create_inst_username" class="mb-1.5 block text-sm font-medium text-slate-700">Username</label>
                        <input id="create_inst_username" x-ref="createUsername" name="username" type="text" value="{{ $isCreateOld ? old('username') : '' }}" autocomplete="off" required class="block h-10 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="create_inst_password" class="mb-1.5 block text-sm font-medium text-slate-700">Kata Sandi</label>
                        <input id="create_inst_password" x-ref="createPassword" name="password" type="password" value="" autocomplete="new-password" required minlength="6" class="block h-10 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                    </div>
                    <div>
                        <label for="create_inst_phone" class="mb-1.5 block text-sm font-medium text-slate-700">Nomor Telepon</label>
                        <input id="create_inst_phone" name="phone" type="text" value="{{ $isCreateOld ? old('phone') : '' }}" class="block h-10 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                    </div>
                </div>

                <div>
                    <div class="mb-1.5 flex items-center justify-between gap-2">
                        <span class="block text-sm font-medium text-slate-700">Kesediaan Mengajar di Cabang</span>
                        <button
                            type="button"
                            x-on:click="toggleAllCreateBranches()"
                            class="text-xs font-semibold text-amber-700 hover:text-amber-800"
                            x-text="createBranches.length === allBranchValues.length ? 'Batalkan Semua' : 'Pilih Semua Cabang'"
                        ></button>
                    </div>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                        @foreach ($branches as $branch)
                            <label
                                :class="createBranches.includes(@js($branch->value))
                                    ? 'border-brand-500 bg-brand-50 text-slate-900'
                                    : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'"
                                class="flex cursor-pointer items-center gap-2.5 rounded-lg border px-3 py-2.5 text-sm font-medium transition"
                            >
                                <input
                                    type="checkbox"
                                    name="available_branches[]"
                                    value="{{ $branch->value }}"
                                    x-model="createBranches"
                                    class="h-4 w-4 rounded border-slate-300 text-amber-500 focus:ring-brand-400"
                                >
                                <span>{{ $branch->label() }}</span>
                            </label>
                        @endforeach
                    </div>
                    <p class="mt-1 text-xs text-slate-500">Instruktur hanya akan muncul pada pemilihan jadwal di cabang yang dicentang.</p>
                </div>

                <div>
                    <label for="create_inst_photo" class="mb-1.5 block text-sm font-medium text-slate-700">Foto Profil (Opsional)</label>
                    <input id="create_inst_photo" name="photo" type="file" accept="image/*" class="block w-full rounded-lg border border-slate-300 text-xs text-slate-700 file:me-3 file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:font-semibold file:text-slate-700">
                </div>

                <div>
                    <label for="create_inst_address" class="mb-1.5 block text-sm font-medium text-slate-700">Alamat</label>
                    <textarea id="create_inst_address" name="address" rows="2" required class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">{{ $isCreateOld ? old('address') : '' }}</textarea>
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-200 pt-4 sm:flex-row sm:justify-end">
                    <button type="button" x-on:click="$dispatch('close-modal', 'create-instructor-modal')" class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="inline-flex h-10 items-center justify-center rounded-lg bg-brand-400 px-5 text-sm font-semibold text-slate-900 hover:bg-brand-500">Simpan Instruktur</button>
                </div>
            </form>
        </x-modal>

        {{-- Modal Edit Instruktur --}}
        <x-modal id="edit-instructor-modal" title="Edit Data Instruktur" subtitle="Kosongkan kata sandi jika tidak ingin mengubahnya." max-width="lg">
            <form method="POST" x-bind:action="editForm.action" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="_modal_id" value="edit-instructor-modal">
                <input type="hidden" name="_edit_action" x-model="editForm.action">

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="edit_inst_name" class="mb-1.5 block text-sm font-medium text-slate-700">Nama Lengkap</label>
                        <input id="edit_inst_name" name="name" type="text" x-model="editForm.name" required class="block h-10 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                    </div>
                    <div>
                        <label for="edit_inst_username" class="mb-1.5 block text-sm font-medium text-slate-700">Username</label>
                        <input id="edit_inst_username" name="username" type="text" x-model="editForm.username" required class="block h-10 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="edit_inst_password" class="mb-1.5 block text-sm font-medium text-slate-700">Kata Sandi Baru (Opsional)</label>
                        <input id="edit_inst_password" name="password" type="password" autocomplete="new-password" minlength="6" class="block h-10 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                    </div>
                    <div>
                        <label for="edit_inst_phone" class="mb-1.5 block text-sm font-medium text-slate-700">Nomor Telepon</label>
                        <input id="edit_inst_phone" name="phone" type="text" x-model="editForm.phone" class="block h-10 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                    </div>
                </div>

                <div>
                    <div class="mb-1.5 flex items-center justify-between gap-2">
                        <span class="block text-sm font-medium text-slate-700">Kesediaan Mengajar di Cabang</span>
                        <button
                            type="button"
                            x-on:click="toggleAllEditBranches()"
                            class="text-xs font-semibold text-amber-700 hover:text-amber-800"
                            x-text="editForm.available_branches.length === allBranchValues.length ? 'Batalkan Semua' : 'Pilih Semua Cabang'"
                        ></button>
                    </div>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                        @foreach ($branches as $branch)
                            <label
                                :class="editForm.available_branches.includes(@js($branch->value))
                                    ? 'border-brand-500 bg-brand-50 text-slate-900'
                                    : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'"
                                class="flex cursor-pointer items-center gap-2.5 rounded-lg border px-3 py-2.5 text-sm font-medium transition"
                            >
                                <input
                                    type="checkbox"
                                    name="available_branches[]"
                                    value="{{ $branch->value }}"
                                    x-model="editForm.available_branches"
                                    class="h-4 w-4 rounded border-slate-300 text-amber-500 focus:ring-brand-400"
                                >
                                <span>{{ $branch->label() }}</span>
                            </label>
                        @endforeach
                    </div>
                    <p class="mt-1 text-xs text-slate-500">Instruktur hanya akan muncul pada pemilihan jadwal di cabang yang dicentang.</p>
                </div>

                <div>
                    <label for="edit_inst_photo" class="mb-1.5 block text-sm font-medium text-slate-700">Ganti Foto Profil</label>
                    <input id="edit_inst_photo" name="photo" type="file" accept="image/*" class="block w-full rounded-lg border border-slate-300 text-xs text-slate-700 file:me-3 file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:font-semibold file:text-slate-700">
                </div>

                <div>
                    <label for="edit_inst_address" class="mb-1.5 block text-sm font-medium text-slate-700">Alamat</label>
                    <textarea id="edit_inst_address" name="address" rows="2" x-model="editForm.address" required class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400"></textarea>
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-200 pt-4 sm:flex-row sm:justify-end">
                    <button type="button" x-on:click="$dispatch('close-modal', 'edit-instructor-modal')" class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="inline-flex h-10 items-center justify-center rounded-lg bg-brand-400 px-5 text-sm font-semibold text-slate-900 hover:bg-brand-500">Simpan Perubahan</button>
                </div>
            </form>
        </x-modal>

        {{-- Modal Jadwal Libur Instruktur --}}
        <x-modal id="instructor-holidays-modal" title="Jadwal Libur Instruktur" subtitle="Instruktur tidak dapat dipilih pada tanggal libur di kalender jadwal." max-width="lg">
            <div class="space-y-5">
                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm">
                    <span class="text-xs text-slate-500">Instruktur:</span>
                    <span class="font-semibold text-slate-900" x-text="holidayModal.instructorName"></span>
                </div>

                <form method="POST" x-bind:action="holidayModal.storeAction" class="space-y-3 rounded-xl border border-slate-200 bg-white p-4">
                    @csrf
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tambah Tanggal Libur</p>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label for="holiday_date" class="mb-1 block text-xs font-medium text-slate-700">Tanggal Libur</label>
                            <input
                                id="holiday_date"
                                name="holiday_date"
                                type="date"
                                required
                                class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm tabular-nums text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400"
                            >
                        </div>
                        <div>
                            <label for="holiday_reason" class="mb-1 block text-xs font-medium text-slate-700">Keterangan (Opsional)</label>
                            <input
                                id="holiday_reason"
                                name="reason"
                                type="text"
                                maxlength="255"
                                placeholder="Contoh: Cuti pribadi"
                                class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400"
                            >
                        </div>
                    </div>
                    <div class="flex justify-end">
                        <button
                            type="submit"
                            class="inline-flex h-9 items-center justify-center rounded-lg bg-brand-400 px-4 text-xs font-semibold text-slate-900 hover:bg-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400"
                        >
                            + Simpan Tanggal Libur
                        </button>
                    </div>
                </form>

                <div class="space-y-2">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Daftar Tanggal Libur</p>

                    <template x-if="holidayModal.holidays.length === 0">
                        <p class="rounded-lg border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-xs text-slate-500">
                            Belum ada tanggal libur yang terdaftar untuk instruktur ini.
                        </p>
                    </template>

                    <div x-show="holidayModal.holidays.length > 0" class="divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white">
                        <template x-for="item in holidayModal.holidays" :key="item.id">
                            <div class="flex items-center justify-between gap-3 px-4 py-2.5">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold tabular-nums text-slate-900" x-text="item.formatted_date"></p>
                                    <p class="truncate text-xs text-slate-500" x-text="item.reason || 'Libur'"></p>
                                </div>
                                <form method="POST" x-bind:action="item.delete_action">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-100"
                                    >
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </x-modal>
    </div>
@endsection
