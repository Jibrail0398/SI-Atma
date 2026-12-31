@extends('layouts.app')

@section('title', 'Manajemen Admin')
@section('page_title', 'Manajemen Admin')
@section('page_subtitle', 'Kelola akun administrator sistem Atma Stir (terpisah dari halaman Instruktur)')

@section('content')
    @php
        $isCreateOld = old('_modal_id') === 'create-admin-modal';
        $isEditOld = old('_modal_id') === 'edit-admin-modal';
    @endphp

    <div
        x-data="{
            editForm: {
                action: @js($isEditOld ? old('_edit_action', '') : ''),
                name: @js($isEditOld ? old('name', '') : ''),
                username: @js($isEditOld ? old('username', '') : ''),
                phone: @js($isEditOld ? old('phone', '') : ''),
                branch: @js($isEditOld ? old('branch', $branches[0]->value ?? 'Semua') : ($branches[0]->value ?? 'Semua')),
                address: @js($isEditOld ? old('address', '') : ''),
            },
            openCreate() {
                if (this.$refs.createUsername) {
                    this.$refs.createUsername.value = '';
                }
                if (this.$refs.createPassword) {
                    this.$refs.createPassword.value = '';
                }
                $dispatch('open-modal', 'create-admin-modal');
            },
            openEdit(payload) {
                this.editForm = payload;
                $dispatch('open-modal', 'edit-admin-modal');
            }
        }"
    >
        <x-table-controls :paginator="$admins" search-placeholder="Cari nama, username, atau telepon admin...">
            <x-slot:actions>
                <button
                    type="button"
                    x-on:click="openCreate()"
                    class="inline-flex h-10 items-center justify-center gap-1.5 rounded-lg bg-brand-400 px-4 text-sm font-semibold text-slate-900 shadow-xs transition hover:bg-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400"
                >
                    + Tambah Admin
                </button>
            </x-slot:actions>

            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Admin</th>
                            <th class="px-4 py-3">Telepon</th>
                            <th class="px-4 py-3">Penempatan Cabang</th>
                            <th class="px-4 py-3">Alamat</th>
                            <th class="px-4 py-3">Dibuat Pada</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($admins as $admin)
                            @php
                                $editPayload = [
                                    'action' => route('admin.admins.update', $admin),
                                    'name' => $admin->name,
                                    'username' => $admin->username,
                                    'phone' => $admin->phone ?? '',
                                    'branch' => $admin->branch->value,
                                    'address' => $admin->address,
                                ];
                            @endphp
                            <tr class="hover:bg-brand-50/40">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        @if ($admin->photo)
                                            <img src="{{ asset('storage/'.$admin->photo) }}" alt="{{ $admin->name }}" class="h-9 w-9 shrink-0 rounded-full border border-slate-200 object-cover">
                                        @else
                                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-slate-900">
                                                {{ mb_strtoupper(mb_substr($admin->name, 0, 2)) }}
                                            </span>
                                        @endif
                                        <div>
                                            <p class="font-semibold text-slate-900">{{ $admin->name }}</p>
                                            <p class="text-xs text-slate-500">{{ '@'.$admin->username }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 tabular-nums text-slate-700">{{ $admin->phone ?? '-' }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full border border-brand-200 bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-slate-900">
                                        {{ $admin->branch->label() }}
                                    </span>
                                </td>
                                <td class="max-w-xs truncate px-4 py-3 text-slate-600" title="{{ $admin->address }}">{{ $admin->address }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs tabular-nums text-slate-500">
                                    {{ $admin->created_at->translatedFormat('d M Y, H:i') }} WIB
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
                                        @if ($admin->id !== auth()->id())
                                            <button
                                                type="button"
                                                x-on:click="$dispatch('open-confirm-delete', {
                                                    action: @js(route('admin.admins.destroy', $admin)),
                                                    title: 'Hapus Akun Admin',
                                                    itemName: @js($admin->name.' (@'.$admin->username.')')
                                                })"
                                                class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100"
                                            >
                                                Hapus
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-sm text-slate-500">
                                    Tidak ada data admin yang ditemukan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-table-controls>

        {{-- Modal Tambah Admin --}}
        <x-modal id="create-admin-modal" title="Tambah Akun Admin" subtitle="Hak akses admin baru akan mengikuti penempatan cabang yang dipilih." max-width="lg">
            <form method="POST" action="{{ route('admin.admins.store') }}" enctype="multipart/form-data" autocomplete="off" class="space-y-4">
                @csrf
                <input type="hidden" name="_modal_id" value="create-admin-modal">

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="create_admin_name" class="mb-1.5 block text-sm font-medium text-slate-700">Nama Lengkap</label>
                        <input id="create_admin_name" name="name" type="text" value="{{ $isCreateOld ? old('name') : '' }}" required class="block h-10 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                    </div>
                    <div>
                        <label for="create_admin_username" class="mb-1.5 block text-sm font-medium text-slate-700">Username</label>
                        <input id="create_admin_username" x-ref="createUsername" name="username" type="text" value="{{ $isCreateOld ? old('username') : '' }}" autocomplete="off" required class="block h-10 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="create_admin_password" class="mb-1.5 block text-sm font-medium text-slate-700">Kata Sandi</label>
                        <input id="create_admin_password" x-ref="createPassword" name="password" type="password" value="" autocomplete="new-password" required minlength="6" class="block h-10 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                    </div>
                    <div>
                        <label for="create_admin_phone" class="mb-1.5 block text-sm font-medium text-slate-700">Nomor Telepon (Opsional)</label>
                        <input id="create_admin_phone" name="phone" type="text" value="{{ $isCreateOld ? old('phone') : '' }}" class="block h-10 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="create_admin_branch" class="mb-1.5 block text-sm font-medium text-slate-700">Penempatan Cabang</label>
                        <select id="create_admin_branch" name="branch" required class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->value }}" @selected(($isCreateOld ? old('branch', $branches[0]->value ?? 'Semua') : ($branches[0]->value ?? 'Semua')) === $branch->value)>{{ $branch->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="create_admin_photo" class="mb-1.5 block text-sm font-medium text-slate-700">Foto Profil (Opsional)</label>
                        <input id="create_admin_photo" name="photo" type="file" accept="image/*" class="block w-full rounded-lg border border-slate-300 text-xs text-slate-700 file:me-3 file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:font-semibold file:text-slate-700">
                    </div>
                </div>

                <div>
                    <label for="create_admin_address" class="mb-1.5 block text-sm font-medium text-slate-700">Alamat</label>
                    <textarea id="create_admin_address" name="address" rows="2" required class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">{{ $isCreateOld ? old('address') : '' }}</textarea>
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-200 pt-4 sm:flex-row sm:justify-end">
                    <button type="button" x-on:click="$dispatch('close-modal', 'create-admin-modal')" class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="inline-flex h-10 items-center justify-center rounded-lg bg-brand-400 px-5 text-sm font-semibold text-slate-900 hover:bg-brand-500">Simpan Admin</button>
                </div>
            </form>
        </x-modal>

        {{-- Modal Edit Admin --}}
        <x-modal id="edit-admin-modal" title="Edit Akun Admin" subtitle="Kosongkan kata sandi jika tidak ingin menggantinya." max-width="lg">
            <form method="POST" x-bind:action="editForm.action" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="_modal_id" value="edit-admin-modal">
                <input type="hidden" name="_edit_action" x-model="editForm.action">

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="edit_admin_name" class="mb-1.5 block text-sm font-medium text-slate-700">Nama Lengkap</label>
                        <input id="edit_admin_name" name="name" type="text" x-model="editForm.name" required class="block h-10 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                    </div>
                    <div>
                        <label for="edit_admin_username" class="mb-1.5 block text-sm font-medium text-slate-700">Username</label>
                        <input id="edit_admin_username" name="username" type="text" x-model="editForm.username" required class="block h-10 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="edit_admin_password" class="mb-1.5 block text-sm font-medium text-slate-700">Kata Sandi Baru (Opsional)</label>
                        <input id="edit_admin_password" name="password" type="password" autocomplete="new-password" minlength="6" class="block h-10 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                    </div>
                    <div>
                        <label for="edit_admin_phone" class="mb-1.5 block text-sm font-medium text-slate-700">Nomor Telepon</label>
                        <input id="edit_admin_phone" name="phone" type="text" x-model="editForm.phone" class="block h-10 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="edit_admin_branch" class="mb-1.5 block text-sm font-medium text-slate-700">Penempatan Cabang</label>
                        <select id="edit_admin_branch" name="branch" x-model="editForm.branch" required class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->value }}">{{ $branch->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="edit_admin_photo" class="mb-1.5 block text-sm font-medium text-slate-700">Ganti Foto Profil</label>
                        <input id="edit_admin_photo" name="photo" type="file" accept="image/*" class="block w-full rounded-lg border border-slate-300 text-xs text-slate-700 file:me-3 file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:font-semibold file:text-slate-700">
                    </div>
                </div>

                <div>
                    <label for="edit_admin_address" class="mb-1.5 block text-sm font-medium text-slate-700">Alamat</label>
                    <textarea id="edit_admin_address" name="address" rows="2" x-model="editForm.address" required class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400"></textarea>
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-200 pt-4 sm:flex-row sm:justify-end">
                    <button type="button" x-on:click="$dispatch('close-modal', 'edit-admin-modal')" class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="inline-flex h-10 items-center justify-center rounded-lg bg-brand-400 px-5 text-sm font-semibold text-slate-900 hover:bg-brand-500">Simpan Perubahan</button>
                </div>
            </form>
        </x-modal>
    </div>
@endsection
