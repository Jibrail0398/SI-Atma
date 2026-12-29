@extends('layouts.app')

@section('title', 'Paket Kursus')
@section('page_title', 'Manajemen Paket Kursus')
@section('page_subtitle', 'Daftar paket berlaku global lintas cabang dan dipublikasikan ke API publik')

@section('content')
    @php
        use App\Enums\CarType;

        $formatRupiah = static fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
        $isCreateOld = old('_modal_id') === 'create-packet-modal';
        $isEditOld = old('_modal_id') === 'edit-packet-modal';
    @endphp

    <div
        x-data="{
            editForm: {
                action: @js($isEditOld ? old('_edit_action', '') : ''),
                name: @js($isEditOld ? old('name', '') : ''),
                training_quota: @js($isEditOld ? old('training_quota', 10) : 10),
                price: @js($isEditOld ? old('price', 750000) : 750000),
                car_type: @js($isEditOld ? old('car_type', 'manual') : 'manual'),
                best_seller: @js($isEditOld ? (bool) old('best_seller', false) : false),
            },
            openEdit(payload) {
                this.editForm = {
                    ...payload,
                    best_seller: Boolean(payload.best_seller),
                };
                $dispatch('open-modal', 'edit-packet-modal');
            }
        }"
    >
        <x-table-controls :paginator="$packets" search-placeholder="Cari nama paket atau transmisi...">
            <x-slot:actions>
                <button
                    type="button"
                    x-on:click="$dispatch('open-modal', 'create-packet-modal')"
                    class="inline-flex h-10 items-center justify-center gap-1.5 rounded-lg bg-brand-400 px-4 text-sm font-semibold text-slate-900 shadow-xs hover:bg-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400"
                >
                    + Tambah Paket
                </button>
            </x-slot:actions>

            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                <table class="w-full min-w-[780px] text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Nama Paket</th>
                            <th class="px-4 py-3">Transmisi</th>
                            <th class="px-4 py-3">Best Seller</th>
                            <th class="px-4 py-3">Kuota Pertemuan</th>
                            <th class="px-4 py-3">Harga</th>
                            <th class="px-4 py-3">Dibuat Pada</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($packets as $packet)
                            @php
                                $typeStyle = $packet->car_type === CarType::Matic
                                    ? 'border-indigo-200 bg-indigo-50 text-indigo-800'
                                    : 'border-slate-300 bg-slate-100 text-slate-800';
                                $editPayload = [
                                    'action' => route('admin.packets.update', $packet),
                                    'name' => $packet->name,
                                    'training_quota' => $packet->training_quota,
                                    'price' => $packet->price,
                                    'car_type' => $packet->car_type->value,
                                    'best_seller' => (bool) $packet->best_seller,
                                ];
                            @endphp
                            <tr class="hover:bg-brand-50/40">
                                <td class="px-4 py-3 font-semibold text-slate-900">{{ $packet->name }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $typeStyle }}">
                                        {{ $packet->car_type->label() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    @if ($packet->best_seller)
                                        <span class="inline-flex items-center gap-1 rounded-full border border-amber-300 bg-brand-100 px-2.5 py-0.5 text-xs font-semibold text-slate-900">
                                            Best Seller
                                        </span>
                                    @else
                                        <span class="text-xs text-slate-400">Tidak</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 tabular-nums text-slate-700">{{ $packet->training_quota }} Jam</td>
                                <td class="whitespace-nowrap px-4 py-3 font-semibold tabular-nums text-slate-900">{{ $formatRupiah($packet->price) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs tabular-nums text-slate-500">
                                    {{ $packet->created_at->translatedFormat('d M Y, H:i') }} WIB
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
                                                action: @js(route('admin.packets.destroy', $packet)),
                                                title: 'Hapus Paket Kursus',
                                                itemName: @js($packet->name)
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
                                    Tidak ada data paket yang ditemukan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-table-controls>

        {{-- Modal Tambah Paket --}}
        <x-modal id="create-packet-modal" title="Tambah Paket Kursus" max-width="md">
            <form method="POST" action="{{ route('admin.packets.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="_modal_id" value="create-packet-modal">

                <div>
                    <label for="create_packet_name" class="mb-1.5 block text-sm font-medium text-slate-700">Nama Paket</label>
                    <input id="create_packet_name" name="name" type="text" value="{{ $isCreateOld ? old('name') : '' }}" placeholder="Contoh: Paket Reguler 10 Jam Manual" required class="block h-10 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="create_packet_quota" class="mb-1.5 block text-sm font-medium text-slate-700">Kuota Pertemuan (Jam)</label>
                        <input id="create_packet_quota" name="training_quota" type="number" min="1" max="100" value="{{ $isCreateOld ? old('training_quota', 10) : 10 }}" required class="block h-10 w-full rounded-lg border border-slate-300 px-3 text-sm tabular-nums text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                    </div>
                    <div>
                        <label for="create_packet_type" class="mb-1.5 block text-sm font-medium text-slate-700">Transmisi</label>
                        <select id="create_packet_type" name="car_type" required class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                            @foreach ($carTypes as $type)
                                <option value="{{ $type->value }}" @selected($isCreateOld && old('car_type') === $type->value)>{{ $type->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="create_packet_price" class="mb-1.5 block text-sm font-medium text-slate-700">Harga (Rupiah)</label>
                    <input id="create_packet_price" name="price" type="number" min="1000" step="1000" value="{{ $isCreateOld ? old('price', 750000) : 750000 }}" required class="block h-10 w-full rounded-lg border border-slate-300 px-3 text-sm tabular-nums text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                </div>

                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-3">
                    <input type="hidden" name="best_seller" value="0">
                    <label for="create_packet_best_seller" class="flex cursor-pointer items-start gap-2.5">
                        <input
                            id="create_packet_best_seller"
                            name="best_seller"
                            type="checkbox"
                            value="1"
                            @checked($isCreateOld && (bool) old('best_seller'))
                            class="mt-0.5 h-4 w-4 rounded border-slate-300 text-amber-500 focus:ring-brand-400"
                        >
                        <span>
                            <span class="block text-sm font-medium text-slate-900">Tandai sebagai Best Seller</span>
                            <span class="block text-xs text-slate-500">Ditampilkan sebagai <code>best_seller: true</code> pada API publik data paket.</span>
                        </span>
                    </label>
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-200 pt-4 sm:flex-row sm:justify-end">
                    <button type="button" x-on:click="$dispatch('close-modal', 'create-packet-modal')" class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="inline-flex h-10 items-center justify-center rounded-lg bg-brand-400 px-5 text-sm font-semibold text-slate-900 hover:bg-brand-500">Simpan Paket</button>
                </div>
            </form>
        </x-modal>

        {{-- Modal Edit Paket --}}
        <x-modal id="edit-packet-modal" title="Edit Paket Kursus" subtitle="Perubahan harga tidak memengaruhi transaksi pembayaran lama." max-width="md">
            <form method="POST" x-bind:action="editForm.action" class="space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="_modal_id" value="edit-packet-modal">
                <input type="hidden" name="_edit_action" x-model="editForm.action">

                <div>
                    <label for="edit_packet_name" class="mb-1.5 block text-sm font-medium text-slate-700">Nama Paket</label>
                    <input id="edit_packet_name" name="name" type="text" x-model="editForm.name" required class="block h-10 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900">
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="edit_packet_quota" class="mb-1.5 block text-sm font-medium text-slate-700">Kuota Pertemuan</label>
                        <input id="edit_packet_quota" name="training_quota" type="number" min="1" max="100" x-model="editForm.training_quota" required class="block h-10 w-full rounded-lg border border-slate-300 px-3 text-sm tabular-nums text-slate-900">
                    </div>
                    <div>
                        <label for="edit_packet_type" class="mb-1.5 block text-sm font-medium text-slate-700">Transmisi</label>
                        <select id="edit_packet_type" name="car_type" x-model="editForm.car_type" required class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900">
                            @foreach ($carTypes as $type)
                                <option value="{{ $type->value }}">{{ $type->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="edit_packet_price" class="mb-1.5 block text-sm font-medium text-slate-700">Harga (Rupiah)</label>
                    <input id="edit_packet_price" name="price" type="number" min="1000" step="1000" x-model="editForm.price" required class="block h-10 w-full rounded-lg border border-slate-300 px-3 text-sm tabular-nums text-slate-900">
                </div>

                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-3">
                    <input type="hidden" name="best_seller" value="0">
                    <label for="edit_packet_best_seller" class="flex cursor-pointer items-start gap-2.5">
                        <input
                            id="edit_packet_best_seller"
                            name="best_seller"
                            type="checkbox"
                            value="1"
                            x-model="editForm.best_seller"
                            class="mt-0.5 h-4 w-4 rounded border-slate-300 text-amber-500 focus:ring-brand-400"
                        >
                        <span>
                            <span class="block text-sm font-medium text-slate-900">Tandai sebagai Best Seller</span>
                            <span class="block text-xs text-slate-500">Ditampilkan sebagai <code>best_seller: true</code> pada API publik data paket.</span>
                        </span>
                    </label>
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-200 pt-4 sm:flex-row sm:justify-end">
                    <button type="button" x-on:click="$dispatch('close-modal', 'edit-packet-modal')" class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="inline-flex h-10 items-center justify-center rounded-lg bg-brand-400 px-5 text-sm font-semibold text-slate-900 hover:bg-brand-500">Simpan Perubahan</button>
                </div>
            </form>
        </x-modal>
    </div>
@endsection
