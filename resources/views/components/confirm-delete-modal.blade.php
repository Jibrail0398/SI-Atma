@props([
    'id' => 'confirm-delete-modal',
    'title' => 'Konfirmasi Hapus Data',
    'message' => 'Apakah Anda yakin ingin menghapus data ini? Data akan dipindahkan ke arsip sementara dan tidak lagi tampil di daftar aktif.',
    'action' => '',
    'itemName' => '',
    'confirmText' => 'Ya, Hapus',
    'cancelText' => 'Batal',
])

<div
    x-data="{
        open: false,
        modalId: @js($id),
        action: @js($action),
        title: @js($title),
        message: @js($message),
        itemName: @js($itemName),
        confirmText: @js($confirmText),
        submitting: false,
        openDialog(payload = {}) {
            if (payload.id && payload.id !== this.modalId) {
                return;
            }
            this.action = payload.action ?? this.action;
            this.title = payload.title ?? @js($title);
            this.message = payload.message ?? @js($message);
            this.itemName = payload.itemName ?? '';
            this.confirmText = payload.confirmText ?? @js($confirmText);
            this.submitting = false;
            this.open = true;
            document.body.classList.add('overflow-hidden');
        },
        closeDialog() {
            if (this.submitting) {
                return;
            }
            this.open = false;
            document.body.classList.remove('overflow-hidden');
        }
    }"
    x-on:open-confirm-delete.window="openDialog($event.detail || {})"
    x-on:keydown.escape.window="if (open) closeDialog()"
    x-show="open"
    x-cloak
    id="{{ $id }}"
    role="alertdialog"
    aria-modal="true"
    aria-labelledby="{{ $id }}-title"
    aria-describedby="{{ $id }}-desc"
    class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto p-4"
>
    {{-- Backdrop --}}
    <div
        x-show="open"
        x-transition:enter="ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        x-on:click="closeDialog()"
        class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"
        aria-hidden="true"
    ></div>

    {{-- Panel Alert --}}
    <div
        x-show="open"
        x-transition:enter="ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        {{ $attributes->merge([
            'class' => 'relative z-10 w-full max-w-md overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl',
        ]) }}
    >
        <div class="p-5 sm:p-6">
            <div class="flex items-start gap-4">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-rose-200 bg-rose-50 text-rose-600">
                    <svg class="h-5 w-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 13V8m0 8h.01M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </div>

                <div class="min-w-0 flex-1">
                    <h3 id="{{ $id }}-title" class="text-base font-semibold text-slate-900" x-text="title"></h3>
                    <p id="{{ $id }}-desc" class="mt-1.5 text-sm leading-relaxed text-slate-600" x-text="message"></p>

                    <template x-if="itemName">
                        <div class="mt-3 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm font-medium text-rose-800">
                            <span class="text-xs font-normal text-rose-700">Data yang akan dihapus:</span>
                            <div class="truncate font-semibold" x-text="itemName"></div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <form
            method="POST"
            x-bind:action="action"
            x-on:submit="submitting = true"
            class="flex flex-col-reverse gap-2 border-t border-slate-200 bg-slate-50 px-5 py-3.5 sm:flex-row sm:items-center sm:justify-end sm:px-6"
        >
            @csrf
            @method('DELETE')

            <button
                type="button"
                x-on:click="closeDialog()"
                x-bind:disabled="submitting"
                class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-400 disabled:opacity-60"
            >
                {{ $cancelText }}
            </button>

            <button
                type="submit"
                x-bind:disabled="submitting || !action"
                class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-rose-600 px-4 text-sm font-semibold text-white transition hover:bg-rose-700 focus:outline-none focus:ring-2 focus:ring-rose-500 focus:ring-offset-1 disabled:cursor-not-allowed disabled:opacity-60"
            >
                <span x-show="!submitting" x-text="confirmText"></span>
                <span x-show="submitting" x-cloak>Menghapus...</span>
            </button>
        </form>
    </div>
</div>
