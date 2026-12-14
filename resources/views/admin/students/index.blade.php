@extends('layouts.app')

@section('title', 'Data Siswa')
@section('page_title', 'Manajemen Siswa')
@section('page_subtitle', 'Pendaftaran siswa baru dan tambah paket dilakukan melalui menu Pembayaran')

@section('content')
    @php
        use App\Enums\StudentStatus;
    @endphp

    <div
        x-data="{
            editForm: {
                action: @js(old('_edit_action', '')),
                name: @js(old('name', '')),
                phone: @js(old('phone', '')),
                address: @js(old('address', '')),
                branch: @js(old('branch', 'Wirasaba')),
                status: @js(old('status', 'active')),
            },
            openEdit(payload) {
                this.editForm = payload;
                $dispatch('open-modal', 'edit-student-modal');
            }
        }"
    >
        <x-table-controls :paginator="$students" search-placeholder="Cari nama, telepon, atau alamat siswa...">
            <x-slot:filters>
                <select name="branch" onchange="this.form.submit()" aria-label="Filter cabang" class="h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-700 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                    <option value="">Semua Cabang</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->value }}" @selected(request('branch') === $branch->value)>{{ $branch->label() }}</option>
                    @endforeach
                </select>
                <select name="status" onchange="this.form.submit()" aria-label="Filter status" class="h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-700 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </x-slot:filters>

            <x-slot:actions>
                <a
                    href="{{ route('admin.payments.index') }}"
                    class="inline-flex h-10 items-center justify-center rounded-lg bg-brand-400 px-4 text-sm font-semibold text-slate-900 shadow-xs hover:bg-brand-500"
                >
                    Daftar / Tambah Paket →
                </a>
            </x-slot:actions>

            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                <table class="w-full min-w-[820px] text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Siswa</th>
                            <th class="px-4 py-3">Cabang</th>
                            <th class="px-4 py-3">Paket Aktif</th>
                            <th class="px-4 py-3">Sisa Kuota</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Dibuat Pada</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($students as $student)
                            @php
                                $statusStyle = match ($student->status) {
                                    StudentStatus::Active => 'border-emerald-200 bg-emerald-50 text-emerald-800',
                                    StudentStatus::Complete => 'border-sky-200 bg-sky-50 text-sky-800',
                                    StudentStatus::Expired => 'border-rose-200 bg-rose-50 text-rose-800',
                                };
                                $editPayload = [
                                    'action' => route('admin.students.update', $student),
                                    'name' => $student->name,
                                    'phone' => $student->phone,
                                    'address' => $student->address,
                                    'branch' => $student->branch->value,
                                    'status' => $student->status->value,
                                ];
                            @endphp
                            <tr class="hover:bg-brand-50/40">
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-slate-900">{{ $student->name }}</p>
                                    <p class="text-xs tabular-nums text-slate-500">{{ $student->phone }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-800">
                                        {{ $student->branch->label() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-slate-900">{{ $student->packet?->name ?? '-' }}</p>
                                    <p class="text-xs text-slate-500">{{ $student->packet?->car_type?->label() ?? '-' }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center rounded-full border border-brand-200 bg-brand-50 px-2.5 py-0.5 text-xs font-bold tabular-nums text-slate-900">
                                        {{ $student->remaining_quota }} Pertemuan
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $statusStyle }}">
                                        {{ $student->status->label() }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs tabular-nums text-slate-500">
                                    {{ $student->created_at->translatedFormat('d M Y, H:i') }} WIB
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-1.5">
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
                                                action: @js(route('admin.students.destroy', $student)),
                                                title: 'Hapus Data Siswa',
                                                itemName: @js($student->name.' ('.$student->branch->label().')')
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
                                <td colspan="7" class="px-4 py-10 text-center text-sm text-slate-500">
                                    Tidak ada data siswa yang ditemukan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-table-controls>

        {{-- Modal Edit Siswa --}}
        <x-modal id="edit-student-modal" title="Edit Data Siswa" subtitle="Perbarui identitas siswa atau ubah status menjadi Kedaluwarsa bila masa belajar hangus." max-width="lg">
            <form method="POST" x-bind:action="editForm.action" class="space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="_modal_id" value="edit-student-modal">
                <input type="hidden" name="_edit_action" x-model="editForm.action">

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="edit_student_name" class="mb-1.5 block text-sm font-medium text-slate-700">Nama Lengkap</label>
                        <input id="edit_student_name" name="name" type="text" x-model="editForm.name" required class="block h-10 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                    </div>
                    <div>
                        <label for="edit_student_phone" class="mb-1.5 block text-sm font-medium text-slate-700">Nomor Telepon / WA</label>
                        <input id="edit_student_phone" name="phone" type="text" x-model="editForm.phone" required class="block h-10 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="edit_student_branch" class="mb-1.5 block text-sm font-medium text-slate-700">Cabang</label>
                        <select id="edit_student_branch" name="branch" x-model="editForm.branch" required class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->value }}">{{ $branch->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="edit_student_status" class="mb-1.5 block text-sm font-medium text-slate-700">Status</label>
                        <select id="edit_student_status" name="status" x-model="editForm.status" required class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}">{{ $status->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="edit_student_address" class="mb-1.5 block text-sm font-medium text-slate-700">Alamat</label>
                    <textarea id="edit_student_address" name="address" rows="2" x-model="editForm.address" required class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400"></textarea>
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-200 pt-4 sm:flex-row sm:justify-end">
                    <button type="button" x-on:click="$dispatch('close-modal', 'edit-student-modal')" class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="inline-flex h-10 items-center justify-center rounded-lg bg-brand-400 px-5 text-sm font-semibold text-slate-900 hover:bg-brand-500">Simpan Perubahan</button>
                </div>
            </form>
        </x-modal>
    </div>
@endsection
