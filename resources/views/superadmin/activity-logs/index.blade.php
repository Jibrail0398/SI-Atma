@extends('layouts.app')

@section('title', 'Log Aktivitas')
@section('page_title', 'Log Aktivitas Sistem')
@section('page_subtitle', 'Rekam jejak audit permanen (tidak dapat diubah maupun dihapus) untuk pemeliharaan sistem')

@section('content')
    @php
        use App\Enums\ActivityAction;
    @endphp

    <div
        x-data="{
            detail: {
                description: '',
                action: '',
                actor: '',
                ip: '',
                created_at: '',
                properties: '{}',
            },
            openDetail(payload) {
                this.detail = payload;
                $dispatch('open-modal', 'activity-detail-modal');
            }
        }"
    >
        <x-table-controls :paginator="$logs" search-placeholder="Cari deskripsi, username, ID subjek, atau IP...">
            <x-slot:filters>
                <select name="action" onchange="this.form.submit()" aria-label="Filter aksi" class="h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-700 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                    <option value="">Semua Aksi</option>
                    @foreach ($actions as $action)
                        <option value="{{ $action->value }}" @selected(request('action') === $action->value)>{{ $action->label() }}</option>
                    @endforeach
                </select>

                <select name="subject_type" onchange="this.form.submit()" aria-label="Filter modul" class="h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-700 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400">
                    <option value="">Semua Modul</option>
                    @foreach ($subjectOptions as $className => $label)
                        <option value="{{ $className }}" @selected(request('subject_type') === $className)>{{ $label }}</option>
                    @endforeach
                </select>

                <input type="date" name="date_from" value="{{ request('date_from') }}" onchange="this.form.submit()" aria-label="Tanggal mulai" class="h-10 rounded-lg border border-slate-300 bg-white px-2.5 text-sm tabular-nums text-slate-700">
                <input type="date" name="date_to" value="{{ request('date_to') }}" onchange="this.form.submit()" aria-label="Tanggal akhir" class="h-10 rounded-lg border border-slate-300 bg-white px-2.5 text-sm tabular-nums text-slate-700">
            </x-slot:filters>

            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                <table class="w-full min-w-[840px] text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Waktu (WIB)</th>
                            <th class="px-4 py-3">Pengguna</th>
                            <th class="px-4 py-3">Aksi</th>
                            <th class="px-4 py-3">Deskripsi</th>
                            <th class="px-4 py-3">Alamat IP</th>
                            <th class="px-4 py-3 text-right">Detail</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($logs as $log)
                            @php
                                $badgeStyle = match ($log->action) {
                                    ActivityAction::Created, ActivityAction::Login => 'border-emerald-200 bg-emerald-50 text-emerald-800',
                                    ActivityAction::Updated => 'border-brand-200 bg-brand-50 text-amber-900',
                                    ActivityAction::Deleted, ActivityAction::LoginFailed => 'border-rose-200 bg-rose-50 text-rose-800',
                                    ActivityAction::Logout => 'border-slate-200 bg-slate-100 text-slate-700',
                                };
                                $detailPayload = [
                                    'description' => $log->description,
                                    'action' => $log->action->label(),
                                    'actor' => $log->user ? "{$log->user->name} (@{$log->user->username})" : 'Tidak Terautentikasi / Sistem',
                                    'ip' => $log->ip_address ?? '-',
                                    'created_at' => $log->created_at->translatedFormat('d M Y, H:i:s').' WIB',
                                    'properties' => json_encode($log->properties ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
                                ];
                            @endphp
                            <tr class="hover:bg-brand-50/40">
                                <td class="whitespace-nowrap px-4 py-3 text-xs tabular-nums text-slate-500">
                                    {{ $log->created_at->translatedFormat('d M Y, H:i:s') }} WIB
                                </td>
                                <td class="px-4 py-3">
                                    @if ($log->user)
                                        <p class="font-semibold text-slate-900">{{ $log->user->name }}</p>
                                        <p class="text-xs text-slate-500">{{ '@'.$log->user->username }}</p>
                                    @else
                                        <span class="text-xs italic text-slate-500">Sistem / Tamu</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $badgeStyle }}">
                                        {{ $log->action->label() }}
                                    </span>
                                </td>
                                <td class="max-w-md px-4 py-3 text-slate-700">{{ $log->description }}</td>
                                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-slate-500">{{ $log->ip_address ?? '-' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <button
                                        type="button"
                                        x-on:click="openDetail(@js($detailPayload))"
                                        class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                    >
                                        Lihat Perubahan
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-sm text-slate-500">
                                    Belum ada catatan aktivitas yang sesuai dengan filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-table-controls>

        {{-- Modal Detail Audit Diff --}}
        <x-modal id="activity-detail-modal" title="Detail Audit Perubahan Data" max-width="xl">
            <div class="space-y-4">
                <div class="grid grid-cols-1 gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs sm:grid-cols-2">
                    <div>
                        <span class="block text-slate-500">Pelaku</span>
                        <span class="font-semibold text-slate-900" x-text="detail.actor"></span>
                    </div>
                    <div>
                        <span class="block text-slate-500">Waktu</span>
                        <span class="font-semibold tabular-nums text-slate-900" x-text="detail.created_at"></span>
                    </div>
                    <div>
                        <span class="block text-slate-500">Tipe Aksi</span>
                        <span class="font-semibold text-slate-900" x-text="detail.action"></span>
                    </div>
                    <div>
                        <span class="block text-slate-500">Alamat IP</span>
                        <span class="font-mono font-semibold text-slate-900" x-text="detail.ip"></span>
                    </div>
                </div>

                <div>
                    <p class="mb-1 text-xs font-semibold uppercase tracking-wider text-slate-500">Ringkasan</p>
                    <p class="text-sm text-slate-800" x-text="detail.description"></p>
                </div>

                <div>
                    <p class="mb-1.5 text-xs font-semibold uppercase tracking-wider text-slate-500">Rincian Perubahan Data (Sebelum &amp; Sesudah)</p>
                    <pre class="max-h-72 overflow-auto rounded-xl border border-slate-200 bg-slate-900 p-4 font-mono text-xs leading-relaxed text-slate-100" x-text="detail.properties"></pre>
                </div>
            </div>
        </x-modal>
    </div>
@endsection
