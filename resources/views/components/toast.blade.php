@props([
    'duration' => 5000,
])

@php
    $initialToasts = [];

    if (session()->has('toast_success')) {
        $initialToasts[] = [
            'id' => uniqid('toast_', true),
            'type' => 'success',
            'title' => 'Berhasil',
            'message' => (string) session('toast_success'),
        ];
    }

    if (session()->has('success')) {
        $initialToasts[] = [
            'id' => uniqid('toast_', true),
            'type' => 'success',
            'title' => 'Berhasil',
            'message' => (string) session('success'),
        ];
    }

    if (session()->has('toast_error')) {
        $initialToasts[] = [
            'id' => uniqid('toast_', true),
            'type' => 'error',
            'title' => 'Gagal',
            'message' => (string) session('toast_error'),
        ];
    }

    if (session()->has('error')) {
        $initialToasts[] = [
            'id' => uniqid('toast_', true),
            'type' => 'error',
            'title' => 'Gagal',
            'message' => (string) session('error'),
        ];
    }

    $errorBag = (isset($errors) && $errors instanceof \Illuminate\Support\ViewErrorBag)
        ? $errors
        : session('errors');

    if ($errorBag && $errorBag->any() && ! session()->has('toast_error') && ! session()->has('error')) {
        $initialToasts[] = [
            'id' => uniqid('toast_', true),
            'type' => 'error',
            'title' => 'Validasi Gagal',
            'message' => (string) $errorBag->first(),
        ];
    }
@endphp

<div
    x-data="{
        toasts: @js($initialToasts),
        duration: @js((int) $duration),
        timers: {},
        init() {
            this.toasts.forEach((toast) => this.scheduleDismiss(toast.id));
        },
        push(payload) {
            if (! payload || ! payload.message) {
                return;
            }
            const type = payload.type === 'error' ? 'error' : 'success';
            const id = 'toast_' + Date.now() + '_' + Math.random().toString(36).slice(2, 7);
            this.toasts.push({
                id,
                type,
                title: payload.title || (type === 'error' ? 'Gagal' : 'Berhasil'),
                message: payload.message,
            });
            this.scheduleDismiss(id);
        },
        scheduleDismiss(id) {
            if (this.duration <= 0) {
                return;
            }
            this.clearTimer(id);
            this.timers[id] = setTimeout(() => this.remove(id), this.duration);
        },
        clearTimer(id) {
            if (this.timers[id]) {
                clearTimeout(this.timers[id]);
                delete this.timers[id];
            }
        },
        remove(id) {
            this.clearTimer(id);
            this.toasts = this.toasts.filter((toast) => toast.id !== id);
        }
    }"
    x-on:toast.window="push($event.detail)"
    aria-live="polite"
    {{ $attributes->merge([
        'class' => 'pointer-events-none fixed inset-x-4 top-4 z-50 flex flex-col items-end gap-2.5 sm:left-auto sm:right-5 sm:w-full sm:max-w-sm',
    ]) }}
>
    <template x-for="toast in toasts" :key="toast.id">
        <div
            x-on:mouseenter="clearTimer(toast.id)"
            x-on:mouseleave="scheduleDismiss(toast.id)"
            x-transition:enter="ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-2 sm:translate-y-0 sm:translate-x-4"
            x-transition:enter-end="opacity-100 translate-y-0 sm:translate-x-0"
            x-transition:leave="ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0 translate-x-4"
            :role="toast.type === 'error' ? 'alert' : 'status'"
            :class="toast.type === 'error'
                ? 'border-rose-200 bg-white'
                : 'border-emerald-200 bg-white'"
            class="pointer-events-auto flex w-full items-start gap-3 rounded-xl border p-3.5 shadow-lg"
        >
            {{-- Icon --}}
            <div
                :class="toast.type === 'error'
                    ? 'bg-rose-50 text-rose-600 border-rose-200'
                    : 'bg-emerald-50 text-emerald-600 border-emerald-200'"
                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border"
            >
                <template x-if="toast.type === 'success'">
                    <svg class="h-4 w-4" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 11.917 9.724 16.5 19 7.5" />
                    </svg>
                </template>
                <template x-if="toast.type === 'error'">
                    <svg class="h-4 w-4" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18 17.94 6M18 18 6.06 6" />
                    </svg>
                </template>
            </div>

            {{-- Content --}}
            <div class="min-w-0 flex-1">
                <p
                    :class="toast.type === 'error' ? 'text-rose-800' : 'text-emerald-800'"
                    class="text-sm font-semibold"
                    x-text="toast.title"
                ></p>
                <p class="mt-0.5 text-xs leading-relaxed text-slate-600 sm:text-sm" x-text="toast.message"></p>
            </div>

            {{-- Close --}}
            <button
                type="button"
                x-on:click="remove(toast.id)"
                aria-label="Tutup notifikasi"
                class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-brand-400"
            >
                <svg class="h-3.5 w-3.5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 14 14">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" />
                </svg>
            </button>
        </div>
    </template>
</div>
