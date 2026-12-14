@extends('layouts.app')

@section('title', 'Pembayaran')
@section('page_title', 'Manajemen Pembayaran')
@section('page_subtitle', 'Catat pelunasan siswa baru maupun penambahan paket siswa lama')

@section('content')
    @php
        use App\Enums\PaymentStatus;

        $formatRupiah = static fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
    @endphp

    <div
        x-data="{
            studentMode: @js(old('student_mode', 'new')),
            createMethod: @js(old('payment_method', 'transfer')),
            previewImageUrl: '',
            previewTitle: '',
            editForm: {
                action: @js(old('_edit_action', '')),
                student_name: @js(old('_student_name', '')),
                branch: @js(old('branch', 'Wirasaba')),
                packet_id: @js(old('packet_id', '')),
                payment_method: @js(old('payment_method', 'transfer')),
                status: @js(old('status', 'approved')),
            },
            openEdit(payload) {
                this.editForm = payload;
                $dispatch('open-modal', 'edit-payment-modal');
            },
            openPreview(url, title) {
                this.previewImageUrl = url;
                this.previewTitle = title;
                $dispatch('open-modal', 'preview-evidence-modal');
            }
        }"
    >
        <x-table-controls :paginator="$payments" search-placeholder="Cari UUID, nama siswa, atau paket...">
            <x-slot:filters>
                <select name="branch" onchange="this.form.submit()" aria-label="Filter cabang" class="h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-700 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                    <option value="">Semua Cabang</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->value }}" @selected(request('branch') === $branch->value)>{{ $branch->label() }}</option>
                    @endforeach
                </select>
                <select name="status" onchange="this.form.submit()" aria-label="Filter status" class="h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-700 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                    <option value="">Semua Status</option>
                    @foreach ($paymentStatuses as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </x-slot:filters>

            <x-slot:actions>
                <button
                    type="button"
                    x-on:click="$dispatch('open-modal', 'create-payment-modal')"
                    class="inline-flex h-10 items-center justify-center gap-1.5 rounded-lg bg-brand-400 px-4 text-sm font-semibold text-slate-900 shadow-xs hover:bg-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400"
                >
                    + Catat Pembayaran
                </button>
            </x-slot:actions>

            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                <table class="w-full min-w-[900px] text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Siswa & Transaksi</th>
                            <th class="px-4 py-3">Cabang</th>
                            <th class="px-4 py-3">Paket</th>
                            <th class="px-4 py-3">Nominal</th>
                            <th class="px-4 py-3">Bukti</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Dibuat Pada</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($payments as $payment)
                            @php
                                $statusStyle = $payment->status === PaymentStatus::Approved
                                    ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                                    : 'border-rose-200 bg-rose-50 text-rose-800';
                                $editPayload = [
                                    'action' => route('admin.payments.update', $payment),
                                    'student_name' => $payment->student?->name ?? 'Siswa Terhapus',
                                    'branch' => $payment->branch->value,
                                    'packet_id' => (string) $payment->packet_id,
                                    'payment_method' => $payment->payment_method->value,
                                    'status' => $payment->status->value,
                                ];
                            @endphp
                            <tr class="hover:bg-brand-50/40">
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-slate-900">{{ $payment->student?->name ?? 'Siswa Terhapus' }}</p>
                                    <p class="font-mono text-[11px] text-slate-500">{{ substr($payment->id, 0, 13) }}…</p>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-800">
                                        {{ $payment->branch->label() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-slate-900">{{ $payment->packet?->name ?? '-' }}</p>
                                    <p class="text-xs text-slate-500">{{ $payment->payment_method->label() }}</p>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 font-semibold tabular-nums text-slate-900">
                                    {{ $formatRupiah($payment->amount) }}
                                </td>
                                <td class="px-4 py-3">
                                    @if ($payment->payment_evidence)
                                        <button
                                            type="button"
                                            x-on:click="openPreview(@js(asset('storage/'.$payment->payment_evidence)), @js('Bukti Pembayaran — '.($payment->student?->name ?? 'Siswa')))"
                                            class="inline-flex items-center gap-1 rounded-lg border border-brand-200 bg-brand-50 px-2.5 py-1 text-xs font-semibold text-slate-900 hover:bg-brand-100"
                                        >
                                            Lihat Bukti
                                        </button>
                                    @else
                                        <span class="text-xs text-slate-500">Tunai / Tanpa Bukti</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $statusStyle }}">
                                        {{ $payment->status->label() }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs tabular-nums text-slate-500">
                                    {{ $payment->created_at->translatedFormat('d M Y, H:i') }} WIB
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
                                                action: @js(route('admin.payments.destroy', $payment)),
                                                title: 'Hapus Transaksi Pembayaran',
                                                itemName: @js(($payment->student?->name ?? 'Siswa').' · '.$formatRupiah($payment->amount))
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
                                <td colspan="8" class="px-4 py-10 text-center text-sm text-slate-500">
                                    Tidak ada data pembayaran yang ditemukan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-table-controls>

        {{-- Modal Catat Pembayaran (2 Mode Alpine: Siswa Baru vs Siswa Lama) --}}
        <x-modal id="create-payment-modal" title="Catat Pembayaran" subtitle="Pilih mode Siswa Baru atau Siswa Lama (Tambah Paket)." max-width="xl">
            <form method="POST" action="{{ route('admin.payments.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <input type="hidden" name="_modal_id" value="create-payment-modal">
                <input type="hidden" name="student_mode" x-model="studentMode">

                {{-- Mode Switcher --}}
                <div class="grid grid-cols-2 gap-2 rounded-lg bg-slate-100 p-1">
                    <button
                        type="button"
                        x-on:click="studentMode = 'new'"
                        :class="studentMode === 'new' ? 'bg-brand-400 font-semibold text-slate-900 shadow-xs' : 'font-medium text-slate-600 hover:text-slate-900'"
                        class="rounded-md px-3 py-2 text-sm transition"
                    >
                        Siswa Baru
                    </button>
                    <button
                        type="button"
                        x-on:click="studentMode = 'existing'"
                        :class="studentMode === 'existing' ? 'bg-brand-400 font-semibold text-slate-900 shadow-xs' : 'font-medium text-slate-600 hover:text-slate-900'"
                        class="rounded-md px-3 py-2 text-sm transition"
                    >
                        Siswa Lama (Tambah Paket)
                    </button>
                </div>

                {{-- Form Siswa Baru --}}
                <div x-show="studentMode === 'new'" class="space-y-4">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="student_name" class="mb-1.5 block text-sm font-medium text-slate-700">Nama Siswa</label>
                            <input id="student_name" name="student_name" type="text" value="{{ old('student_name') }}" x-bind:required="studentMode === 'new'" class="block h-10 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                        </div>
                        <div>
                            <label for="student_phone" class="mb-1.5 block text-sm font-medium text-slate-700">Nomor HP / WA</label>
                            <input id="student_phone" name="student_phone" type="text" value="{{ old('student_phone') }}" x-bind:required="studentMode === 'new'" class="block h-10 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                        </div>
                    </div>
                    <div>
                        <label for="student_address" class="mb-1.5 block text-sm font-medium text-slate-700">Alamat Siswa</label>
                        <textarea id="student_address" name="student_address" rows="2" x-bind:required="studentMode === 'new'" class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">{{ old('student_address') }}</textarea>
                    </div>
                </div>

                {{-- Form Siswa Lama --}}
                <div x-show="studentMode === 'existing'" x-cloak>
                    <label for="existing_student_id" class="mb-1.5 block text-sm font-medium text-slate-700">Pilih Siswa (Status Selesai / Kedaluwarsa)</label>
                    <select id="existing_student_id" name="student_id" x-bind:required="studentMode === 'existing'" class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                        <option value="">-- Pilih Siswa Lama --</option>
                        @foreach ($eligibleStudents as $student)
                            <option value="{{ $student->id }}" @selected((string) old('student_id') === (string) $student->id)>
                                {{ $student->name }} · {{ $student->status->label() }} ({{ $student->branch->label() }})
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Detail Pembayaran --}}
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="create_payment_branch" class="mb-1.5 block text-sm font-medium text-slate-700">Cabang</label>
                        <select id="create_payment_branch" name="branch" required class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->value }}" @selected(old('branch', 'Wirasaba') === $branch->value)>{{ $branch->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="create_payment_packet" class="mb-1.5 block text-sm font-medium text-slate-700">Paket Kursus</label>
                        <select id="create_payment_packet" name="packet_id" required class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                            <option value="">-- Pilih Paket --</option>
                            @foreach ($packets as $packet)
                                <option value="{{ $packet->id }}" @selected((string) old('packet_id') === (string) $packet->id)>
                                    {{ $packet->name }} ({{ $packet->training_quota }}x · {{ $formatRupiah($packet->price) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="create_payment_method" class="mb-1.5 block text-sm font-medium text-slate-700">Metode Pembayaran</label>
                        <select id="create_payment_method" name="payment_method" x-model="createMethod" required class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                            @foreach ($paymentMethods as $method)
                                <option value="{{ $method->value }}">{{ $method->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="create_payment_status" class="mb-1.5 block text-sm font-medium text-slate-700">Status</label>
                        <select id="create_payment_status" name="status" required class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                            @foreach ($paymentStatuses as $status)
                                <option value="{{ $status->value }}" @selected(old('status', 'approved') === $status->value)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="create_payment_evidence" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Bukti Pembayaran
                        <span x-show="createMethod === 'transfer'" class="text-rose-600">* (Wajib untuk Transfer)</span>
                        <span x-show="createMethod === 'cash'" x-cloak class="text-slate-500">(Opsional untuk Tunai)</span>
                    </label>
                    <input id="create_payment_evidence" name="payment_evidence" type="file" accept="image/*" x-bind:required="createMethod === 'transfer'" class="block w-full rounded-lg border border-slate-300 text-xs text-slate-700 file:me-3 file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:font-semibold file:text-slate-700">
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-200 pt-4 sm:flex-row sm:justify-end">
                    <button type="button" x-on:click="$dispatch('close-modal', 'create-payment-modal')" class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="inline-flex h-10 items-center justify-center rounded-lg bg-brand-400 px-5 text-sm font-semibold text-slate-900 hover:bg-brand-500">Simpan Pembayaran</button>
                </div>
            </form>
        </x-modal>

        {{-- Modal Edit Pembayaran --}}
        <x-modal id="edit-payment-modal" title="Edit Pembayaran" subtitle="Perubahan paket atau status hanya berlaku pada pembayaran terakhir siswa sebelum kuota dipakai." max-width="lg">
            <form method="POST" x-bind:action="editForm.action" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="_modal_id" value="edit-payment-modal">
                <input type="hidden" name="_edit_action" x-model="editForm.action">
                <input type="hidden" name="_student_name" x-model="editForm.student_name">

                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm">
                    <span class="text-xs text-slate-500">Siswa:</span>
                    <span class="font-semibold text-slate-900" x-text="editForm.student_name"></span>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="edit_payment_branch" class="mb-1.5 block text-sm font-medium text-slate-700">Cabang</label>
                        <select id="edit_payment_branch" name="branch" x-model="editForm.branch" required class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900">
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->value }}">{{ $branch->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="edit_payment_packet" class="mb-1.5 block text-sm font-medium text-slate-700">Paket</label>
                        <select id="edit_payment_packet" name="packet_id" x-model="editForm.packet_id" required class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900">
                            @foreach ($packets as $packet)
                                <option value="{{ $packet->id }}">{{ $packet->name }} ({{ $formatRupiah($packet->price) }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="edit_payment_method" class="mb-1.5 block text-sm font-medium text-slate-700">Metode Bayar</label>
                        <select id="edit_payment_method" name="payment_method" x-model="editForm.payment_method" required class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900">
                            @foreach ($paymentMethods as $method)
                                <option value="{{ $method->value }}">{{ $method->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="edit_payment_status" class="mb-1.5 block text-sm font-medium text-slate-700">Status</label>
                        <select id="edit_payment_status" name="status" x-model="editForm.status" required class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900">
                            @foreach ($paymentStatuses as $status)
                                <option value="{{ $status->value }}">{{ $status->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="edit_payment_evidence" class="mb-1.5 block text-sm font-medium text-slate-700">Ganti Bukti Pembayaran (Opsional)</label>
                    <input id="edit_payment_evidence" name="payment_evidence" type="file" accept="image/*" class="block w-full rounded-lg border border-slate-300 text-xs text-slate-700 file:me-3 file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:font-semibold file:text-slate-700">
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-200 pt-4 sm:flex-row sm:justify-end">
                    <button type="button" x-on:click="$dispatch('close-modal', 'edit-payment-modal')" class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="inline-flex h-10 items-center justify-center rounded-lg bg-brand-400 px-5 text-sm font-semibold text-slate-900 hover:bg-brand-500">Simpan Perubahan</button>
                </div>
            </form>
        </x-modal>

        {{-- Modal Preview Bukti Pembayaran --}}
        <x-modal id="preview-evidence-modal" title="Pratinjau Bukti Pembayaran" max-width="lg">
            <div class="space-y-3 text-center">
                <p class="text-sm font-medium text-slate-700" x-text="previewTitle"></p>
                <img x-bind:src="previewImageUrl" alt="Bukti pembayaran" class="mx-auto max-h-[65dvh] rounded-xl border border-slate-200 object-contain">
            </div>
        </x-modal>
    </div>
@endsection
