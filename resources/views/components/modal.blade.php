@props([
    'id',
    'title' => '',
    'subtitle' => null,
    'maxWidth' => 'lg',
    'fullscreen' => false,
    'show' => false,
    'closeable' => true,
])

@php
    $isFullscreen = (bool) $fullscreen;

    $maxWidthClass = match ($maxWidth) {
        'sm' => 'sm:max-w-sm',
        'md' => 'sm:max-w-md',
        'lg' => 'sm:max-w-lg',
        'xl' => 'sm:max-w-xl',
        '2xl' => 'sm:max-w-2xl',
        '3xl' => 'sm:max-w-3xl',
        default => 'sm:max-w-lg',
    };

    $wrapperClasses = $isFullscreen
        ? 'fixed inset-0 z-50 flex overflow-hidden p-0'
        : 'fixed inset-0 z-50 flex items-end justify-center overflow-y-auto p-0 sm:items-center sm:p-4';

    $panelClasses = $isFullscreen
        ? 'relative z-10 flex h-dvh w-screen flex-col overflow-hidden bg-white shadow-xl'
        : "relative z-10 flex max-h-[92dvh] w-full flex-col overflow-hidden rounded-t-2xl border border-slate-200 bg-white shadow-xl sm:rounded-xl {$maxWidthClass}";

    $bodyClasses = $isFullscreen
        ? 'flex min-h-0 flex-1 flex-col overflow-hidden p-4 sm:p-6'
        : 'flex-1 overflow-y-auto px-5 py-4 sm:px-6 sm:py-5';

    $initiallyOpen = (bool) $show || old('_modal_id') === $id;
@endphp

<div
    x-data="{
        open: @js($initiallyOpen),
        modalId: @js($id),
        closeable: @js((bool) $closeable),
        show() {
            this.open = true;
            document.body.classList.add('overflow-hidden');
        },
        hide() {
            if (! this.closeable) {
                return;
            }
            this.open = false;
            document.body.classList.remove('overflow-hidden');
        },
        init() {
            if (this.open) {
                document.body.classList.add('overflow-hidden');
            }
        }
    }"
    x-on:open-modal.window="
        if ($event.detail === modalId || $event.detail?.id === modalId) {
            show();
        }
    "
    x-on:close-modal.window="
        if (! $event.detail || $event.detail === modalId || $event.detail?.id === modalId) {
            hide();
        }
    "
    x-on:keydown.escape.window="if (open) hide()"
    x-show="open"
    x-cloak
    id="{{ $id }}"
    role="dialog"
    aria-modal="true"
    aria-labelledby="{{ $id }}-title"
    class="{{ $wrapperClasses }}"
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
        x-on:click="hide()"
        class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"
        aria-hidden="true"
    ></div>

    {{-- Panel Modal --}}
    <div
        x-show="open"
        x-transition:enter="ease-out duration-200"
        x-transition:enter-start="{{ $isFullscreen ? 'opacity-0' : 'opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95' }}"
        x-transition:enter-end="{{ $isFullscreen ? 'opacity-100' : 'opacity-100 translate-y-0 sm:scale-100' }}"
        x-transition:leave="ease-in duration-150"
        x-transition:leave-start="{{ $isFullscreen ? 'opacity-100' : 'opacity-100 translate-y-0 sm:scale-100' }}"
        x-transition:leave-end="{{ $isFullscreen ? 'opacity-0' : 'opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95' }}"
        {{ $attributes->merge([
            'class' => $panelClasses,
        ]) }}
    >
        {{-- Header --}}
        <div class="flex shrink-0 items-start justify-between gap-4 border-b border-slate-200 bg-white px-5 py-4 sm:px-6">
            <div class="min-w-0">
                <h3 id="{{ $id }}-title" class="text-base font-semibold text-slate-900 sm:text-lg">
                    {{ $title }}
                </h3>
                @if ($subtitle)
                    <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">{{ $subtitle }}</p>
                @endif
            </div>

            @if ($closeable)
                <button
                    type="button"
                    x-on:click="hide()"
                    aria-label="Tutup modal"
                    class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-brand-400"
                >
                    <svg class="h-4 w-4" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 14 14">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" />
                    </svg>
                </button>
            @endif
        </div>

        {{-- Body --}}
        <div class="{{ $bodyClasses }}">
            @php
                $modalErrorBag = (isset($errors) && $errors instanceof \Illuminate\Support\ViewErrorBag)
                    ? $errors
                    : session('errors');
            @endphp
            @if ($modalErrorBag && $modalErrorBag->any() && old('_modal_id') === $id)
                <div role="alert" class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800 sm:text-sm">
                    <p class="font-semibold">Mohon periksa kembali isian formulir:</p>
                    <ul class="mt-1 list-disc space-y-0.5 ps-4">
                        @foreach ($modalErrorBag->all() as $errorMessage)
                            <li>{{ $errorMessage }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            {{ $slot }}
        </div>

        {{-- Optional Footer --}}
        @isset($footer)
            <div class="flex flex-col-reverse gap-2 border-t border-slate-200 bg-slate-50 px-5 py-3.5 sm:flex-row sm:items-center sm:justify-end sm:px-6">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>
