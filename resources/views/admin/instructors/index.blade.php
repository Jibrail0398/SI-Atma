@extends('layouts.app')

@section('title', 'Manajemen Instruktur')
@section('page_title', 'Manajemen Instruktur')
@section('page_subtitle', 'Kelola data instruktur mengemudi Atma Stir (fleksibel lintas cabang)')

@section('content')
    <div
        x-data="{
            editForm: {
                action: @js(old('_edit_action', '')),
                name: @js(old('name', '')),
                username: @js(old('username', '')),
                phone: @js(old('phone', '')),
                branch: @js(old('branch', 'Semua')),
                address: @js(old('address', '')),
            },
            openEdit(payload) {
                this.editForm = payload;
                $dispatch('open-modal', 'edit-instructor-modal');
            }
        }"
    >
        <x-table-controls :paginator="$instructors" search-placeholder="Cari nama, username, atau telepon instruktur...">
            <x-slot:actions>
                <button
                    type="button"
                    x-on:click="$dispatch('open-modal', 'create-instructor-modal')"
                    class="inline-flex h-10 items-center justify-center gap-1.5 rounded-lg bg-brand-400 px-4 text-sm font-semibold text-slate-900 shadow-xs transition hover:bg-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400"
                >
                    + Tambah Instruktur
                </button>
            </x-slot:actions>

            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Instruktur</th>
                            <th class="px-4 py-3">Telepon</th>
                            <th class="px-4 py-3">Penempatan Cabang</th>
                            <th class="px-4 py-3">Alamat</th>
                            <th class="px-4 py-3">Dibuat Pada</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($instructors as $instructor)
                            @php
                                $editPayload = [
                                    'action' => route('admin.instructors.update', $instructor),
                                    'name' => $instructor->name,
                                    'username' => $instructor->username,
                                    'phone' => $instructor->phone ?? '',
                                    'branch' => $instructor->branch->value,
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
                                    <span class="inline-flex rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-800">
                                        {{ $instructor->branch->label() }}
                                    </span>
                                </td>
                                <td class="max-w-xs truncate px-4 py-3 text-slate-600" title="{{ $instructor->address }}">{{ $instructor->address }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs tabular-nums text-slate-500">
                                    {{ $instructor->created_at->translatedFormat('d M Y, H:i') }} WIB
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
        <x-modal id="create-instructor-modal" title="Tambah Instruktur Baru" subtitle="Instruktur dapat melihat jadwalnya sendiri secara read-only." max-width="lg">
            <form method="POST" action="{{ route('admin.instructors.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <input type="hidden" name="_modal_id" value="create-instructor-modal">

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="create_inst_name" class="mb-1.5 block text-sm font-medium text-slate-700">Nama Lengkap</label>
                        <input id="create_inst_name" name="name" type="text" value="{{ old('name') }}" required class="block h-10 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                    </div>
                    <div>
                        <label for="create_inst_username" class="mb-1.5 block text-sm font-medium text-slate-700">Username</label>
                        <input id="create_inst_username" name="username" type="text" value="{{ old('username') }}" required class="block h-10 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="create_inst_password" class="mb-1.5 block text-sm font-medium text-slate-700">Kata Sandi</label>
                        <input id="create_inst_password" name="password" type="password" required minlength="6" class="block h-10 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                    </div>
                    <div>
                        <label for="create_inst_phone" class="mb-1.5 block text-sm font-medium text-slate-700">Nomor Telepon</label>
                        <input id="create_inst_phone" name="phone" type="text" value="{{ old('phone') }}" class="block h-10 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="create_inst_branch" class="mb-1.5 block text-sm font-medium text-slate-700">Penempatan Cabang</label>
                        <select id="create_inst_branch" name="branch" required class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->value }}" @selected(old('branch', 'Semua') === $branch->value)>{{ $branch->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="create_inst_photo" class="mb-1.5 block text-sm font-medium text-slate-700">Foto Profil (Opsional)</label>
                        <input id="create_inst_photo" name="photo" type="file" accept="image/*" class="block w-full rounded-lg border border-slate-300 text-xs text-slate-700 file:me-3 file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:font-semibold file:text-slate-700">
                    </div>
                </div>

                <div>
                    <label for="create_inst_address" class="mb-1.5 block text-sm font-medium text-slate-700">Alamat</label>
                    <textarea id="create_inst_address" name="address" rows="2" required class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">{{ old('address') }}</textarea>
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
                        <input id="edit_inst_password" name="password" type="password" minlength="6" class="block h-10 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                    </div>
                    <div>
                        <label for="edit_inst_phone" class="mb-1.5 block text-sm font-medium text-slate-700">Nomor Telepon</label>
                        <input id="edit_inst_phone" name="phone" type="text" x-model="editForm.phone" class="block h-10 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="edit_inst_branch" class="mb-1.5 block text-sm font-medium text-slate-700">Penempatan Cabang</label>
                        <select id="edit_inst_branch" name="branch" x-model="editForm.branch" required class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->value }}">{{ $branch->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="edit_inst_photo" class="mb-1.5 block text-sm font-medium text-slate-700">Ganti Foto Profil</label>
                        <input id="edit_inst_photo" name="photo" type="file" accept="image/*" class="block w-full rounded-lg border border-slate-300 text-xs text-slate-700 file:me-3 file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:font-semibold file:text-slate-700">
                    </div>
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
    </div>
@endsection
