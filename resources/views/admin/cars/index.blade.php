@extends('layouts.app')

@section('title', 'Armada Mobil')
@section('page_title', 'Manajemen Armada Mobil')
@section('page_subtitle', 'Kelola kendaraan latihan Atma Stir (fleksibel lintas cabang)')

@section('content')
    @php
        use App\Enums\CarType;
    @endphp

    <div
        x-data="{
            previewPhotoUrl: '',
            previewPhotoTitle: '',
            editForm: {
                action: @js(old('_edit_action', '')),
                brand: @js(old('brand', '')),
                license_plate: @js(old('license_plate', '')),
                car_type: @js(old('car_type', 'manual')),
            },
            openEdit(payload) {
                this.editForm = payload;
                $dispatch('open-modal', 'edit-car-modal');
            },
            openPreview(url, title) {
                this.previewPhotoUrl = url;
                this.previewPhotoTitle = title;
                $dispatch('open-modal', 'preview-car-modal');
            }
        }"
    >
        <x-table-controls :paginator="$cars" search-placeholder="Cari merek mobil, plat nomor, atau transmisi...">
            <x-slot:actions>
                <button
                    type="button"
                    x-on:click="$dispatch('open-modal', 'create-car-modal')"
                    class="inline-flex h-10 items-center justify-center gap-1.5 rounded-lg bg-brand-400 px-4 text-sm font-semibold text-slate-900 shadow-xs hover:bg-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400"
                >
                    + Tambah Mobil
                </button>
            </x-slot:actions>

            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                <table class="w-full min-w-[720px] text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Foto</th>
                            <th class="px-4 py-3">Merek / Model</th>
                            <th class="px-4 py-3">Nomor Plat</th>
                            <th class="px-4 py-3">Transmisi</th>
                            <th class="px-4 py-3">Dibuat Pada</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($cars as $car)
                            @php
                                $typeStyle = $car->car_type === CarType::Matic
                                    ? 'border-indigo-200 bg-indigo-50 text-indigo-800'
                                    : 'border-slate-300 bg-slate-100 text-slate-800';
                                $editPayload = [
                                    'action' => route('admin.cars.update', $car),
                                    'brand' => $car->brand,
                                    'license_plate' => $car->license_plate,
                                    'car_type' => $car->car_type->value,
                                ];
                            @endphp
                            <tr class="hover:bg-brand-50/40">
                                <td class="px-4 py-3">
                                    @if ($car->photo)
                                        <button
                                            type="button"
                                            x-on:click="openPreview(@js(asset('storage/'.$car->photo)), @js($car->brand.' — '.$car->license_plate))"
                                            class="group relative block h-11 w-16 overflow-hidden rounded-lg border border-slate-200"
                                        >
                                            <img src="{{ asset('storage/'.$car->photo) }}" alt="{{ $car->brand }}" class="h-full w-full object-cover transition group-hover:scale-105">
                                        </button>
                                    @else
                                        <span class="flex h-11 w-16 items-center justify-center rounded-lg border border-dashed border-slate-300 bg-slate-50 text-[10px] font-medium text-slate-500">
                                            Tanpa Foto
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 font-semibold text-slate-900">{{ $car->brand }}</td>
                                <td class="px-4 py-3">
                                    <span class="rounded-md border border-slate-300 bg-slate-100 px-2 py-0.5 font-mono text-xs font-bold text-slate-900">
                                        {{ $car->license_plate }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $typeStyle }}">
                                        {{ $car->car_type->label() }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs tabular-nums text-slate-500">
                                    {{ $car->created_at->translatedFormat('d M Y, H:i') }} WIB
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
                                                action: @js(route('admin.cars.destroy', $car)),
                                                title: 'Hapus Data Mobil',
                                                itemName: @js($car->brand.' ('.$car->license_plate.')')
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
                                    Tidak ada data mobil yang ditemukan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-table-controls>

        {{-- Modal Tambah Mobil --}}
        <x-modal id="create-car-modal" title="Tambah Armada Mobil" max-width="md">
            <form method="POST" action="{{ route('admin.cars.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <input type="hidden" name="_modal_id" value="create-car-modal">

                <div>
                    <label for="create_car_brand" class="mb-1.5 block text-sm font-medium text-slate-700">Merek / Model Mobil</label>
                    <input id="create_car_brand" name="brand" type="text" value="{{ old('brand') }}" placeholder="Contoh: Toyota Avanza" required class="block h-10 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="create_car_plate" class="mb-1.5 block text-sm font-medium text-slate-700">Nomor Plat</label>
                        <input id="create_car_plate" name="license_plate" type="text" value="{{ old('license_plate') }}" placeholder="T 1234 AB" required class="block h-10 w-full rounded-lg border border-slate-300 px-3 font-mono text-sm uppercase text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                    </div>
                    <div>
                        <label for="create_car_type" class="mb-1.5 block text-sm font-medium text-slate-700">Transmisi</label>
                        <select id="create_car_type" name="car_type" required class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                            @foreach ($carTypes as $type)
                                <option value="{{ $type->value }}" @selected(old('car_type') === $type->value)>{{ $type->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="create_car_photo" class="mb-1.5 block text-sm font-medium text-slate-700">Foto Mobil (Opsional)</label>
                    <input id="create_car_photo" name="photo" type="file" accept="image/*" class="block w-full rounded-lg border border-slate-300 text-xs text-slate-700 file:me-3 file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:font-semibold file:text-slate-700">
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-200 pt-4 sm:flex-row sm:justify-end">
                    <button type="button" x-on:click="$dispatch('close-modal', 'create-car-modal')" class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="inline-flex h-10 items-center justify-center rounded-lg bg-brand-400 px-5 text-sm font-semibold text-slate-900 hover:bg-brand-500">Simpan Mobil</button>
                </div>
            </form>
        </x-modal>

        {{-- Modal Edit Mobil --}}
        <x-modal id="edit-car-modal" title="Edit Data Mobil" max-width="md">
            <form method="POST" x-bind:action="editForm.action" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="_modal_id" value="edit-car-modal">
                <input type="hidden" name="_edit_action" x-model="editForm.action">

                <div>
                    <label for="edit_car_brand" class="mb-1.5 block text-sm font-medium text-slate-700">Merek / Model Mobil</label>
                    <input id="edit_car_brand" name="brand" type="text" x-model="editForm.brand" required class="block h-10 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900">
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="edit_car_plate" class="mb-1.5 block text-sm font-medium text-slate-700">Nomor Plat</label>
                        <input id="edit_car_plate" name="license_plate" type="text" x-model="editForm.license_plate" required class="block h-10 w-full rounded-lg border border-slate-300 px-3 font-mono text-sm uppercase text-slate-900">
                    </div>
                    <div>
                        <label for="edit_car_type" class="mb-1.5 block text-sm font-medium text-slate-700">Transmisi</label>
                        <select id="edit_car_type" name="car_type" x-model="editForm.car_type" required class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900">
                            @foreach ($carTypes as $type)
                                <option value="{{ $type->value }}">{{ $type->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="edit_car_photo" class="mb-1.5 block text-sm font-medium text-slate-700">Ganti Foto Mobil (Opsional)</label>
                    <input id="edit_car_photo" name="photo" type="file" accept="image/*" class="block w-full rounded-lg border border-slate-300 text-xs text-slate-700 file:me-3 file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:font-semibold file:text-slate-700">
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-200 pt-4 sm:flex-row sm:justify-end">
                    <button type="button" x-on:click="$dispatch('close-modal', 'edit-car-modal')" class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="inline-flex h-10 items-center justify-center rounded-lg bg-brand-400 px-5 text-sm font-semibold text-slate-900 hover:bg-brand-500">Simpan Perubahan</button>
                </div>
            </form>
        </x-modal>

        {{-- Modal Preview Foto Mobil --}}
        <x-modal id="preview-car-modal" title="Pratinjau Foto Mobil" :fullscreen="true">
            <div class="flex h-full min-h-0 w-full flex-col items-center gap-3">
                <p class="shrink-0 text-center text-sm font-semibold text-slate-900" x-text="previewPhotoTitle"></p>
                <div class="flex min-h-0 w-full flex-1 items-center justify-center overflow-hidden rounded-xl border border-slate-200 bg-slate-50 p-2 sm:p-4">
                    <img x-bind:src="previewPhotoUrl" alt="Foto mobil" class="h-full w-full object-contain">
                </div>
            </div>
        </x-modal>
    </div>
@endsection
