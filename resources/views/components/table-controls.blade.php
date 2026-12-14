@props([
    'paginator' => null,
    'action' => null,
    'searchName' => 'search',
    'searchValue' => null,
    'searchPlaceholder' => 'Cari data...',
    'showSearch' => true,
    'showPagination' => true,
])

@php
    $formAction = $action ?? url()->current();
    $currentSearch = $searchValue ?? request()->query($searchName, '');
    $preservedSearchQuery = request()->except([$searchName, 'page']);
    $preservedPaginationQuery = request()->except(['page']);

    $flattenQuery = static function (array $params, string $prefix = '') use (&$flattenQuery): array {
        $result = [];
        foreach ($params as $key => $value) {
            $fieldName = $prefix === '' ? (string) $key : "{$prefix}[{$key}]";
            if (is_array($value)) {
                $result = [...$result, ...$flattenQuery($value, $fieldName)];
            } elseif ($value !== null && $value !== '') {
                $result[$fieldName] = (string) $value;
            }
        }

        return $result;
    };

    $searchHiddenFields = $flattenQuery($preservedSearchQuery);
    $paginationHiddenFields = $flattenQuery($preservedPaginationQuery);
@endphp

<div {{ $attributes->merge(['class' => 'space-y-4']) }}>
    {{-- Toolbar Pencarian, Filter, & Aksi --}}
    @if ($showSearch)
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <form method="GET" action="{{ $formAction }}" class="flex flex-1 flex-col gap-2 sm:flex-row sm:items-center">
                @foreach ($searchHiddenFields as $hiddenName => $hiddenValue)
                    <input type="hidden" name="{{ $hiddenName }}" value="{{ $hiddenValue }}">
                @endforeach

                <div class="relative w-full sm:max-w-xs md:max-w-sm">
                    <label for="table-search-{{ $searchName }}" class="sr-only">{{ $searchPlaceholder }}</label>
                    <div class="pointer-events-none absolute inset-y-0 start-0 flex items-center ps-3 text-slate-500">
                        <svg class="h-4 w-4" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 20 20">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m19 19-4-4m0-7A7 7 0 1 1 1 8a7 7 0 0 1 14 0Z" />
                        </svg>
                    </div>
                    <input
                        id="table-search-{{ $searchName }}"
                        type="search"
                        name="{{ $searchName }}"
                        value="{{ $currentSearch }}"
                        placeholder="{{ $searchPlaceholder }}"
                        class="block h-10 w-full rounded-lg border border-slate-300 bg-white ps-9 pe-3 text-sm text-slate-900 placeholder:text-slate-500 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400"
                    >
                </div>

                @isset($filters)
                    <div class="flex flex-wrap items-center gap-2">
                        {{ $filters }}
                    </div>
                @endisset

                <div class="flex items-center gap-2">
                    <button
                        type="submit"
                        class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-3.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-brand-400"
                    >
                        Cari
                    </button>

                    @if (filled($currentSearch))
                        <a
                            href="{{ $formAction.(count($searchHiddenFields) ? '?'.http_build_query($searchHiddenFields) : '') }}"
                            class="inline-flex h-10 items-center justify-center rounded-lg px-3 text-sm font-medium text-slate-500 transition hover:bg-slate-100 hover:text-slate-900"
                        >
                            Atur Ulang
                        </a>
                    @endif
                </div>
            </form>

            @isset($actions)
                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    {{ $actions }}
                </div>
            @endisset
        </div>
    @endif

    {{-- Konten Tabel (Opsional jika komponen membungkus tabel) --}}
    @if (trim($slot) !== '')
        <div>
            {{ $slot }}
        </div>
    @endif

    {{-- Pagination Kustom dengan Input Ketik Angka Halaman --}}
    @if ($showPagination && $paginator && $paginator->total() > 0)
        @php
            $currentPage = $paginator->currentPage();
            $lastPage = $paginator->lastPage();
            $startPage = max(1, $currentPage - 1);
            $endPage = min($lastPage, $currentPage + 1);
            $pageName = method_exists($paginator, 'getPageName') ? $paginator->getPageName() : 'page';
        @endphp

        <nav
            aria-label="Navigasi halaman"
            class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between"
        >
            {{-- Ringkasan Jumlah Data --}}
            <p class="text-xs text-slate-600 tabular-nums sm:text-sm">
                Menampilkan
                <span class="font-semibold text-slate-900">{{ $paginator->firstItem() ?? 0 }}</span>–<span class="font-semibold text-slate-900">{{ $paginator->lastItem() ?? 0 }}</span>
                dari
                <span class="font-semibold text-slate-900">{{ $paginator->total() }}</span>
                data
            </p>

            <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center sm:gap-4">
                {{-- Tombol Sebelumnya / Nomor / Berikutnya --}}
                <div class="flex flex-wrap items-center gap-1">
                    @if ($paginator->onFirstPage())
                        <span class="inline-flex h-9 cursor-not-allowed items-center rounded-lg border border-slate-200 bg-slate-50 px-3 text-xs font-medium text-slate-500 sm:text-sm">
                            Sebelumnya
                        </span>
                    @else
                        <a
                            href="{{ $paginator->previousPageUrl() }}"
                            class="inline-flex h-9 items-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-medium text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-brand-400 sm:text-sm"
                        >
                            Sebelumnya
                        </a>
                    @endif

                    @if ($startPage > 1)
                        <a
                            href="{{ $paginator->url(1) }}"
                            class="inline-flex h-9 min-w-9 items-center justify-center rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-medium tabular-nums text-slate-700 transition hover:bg-slate-50 sm:text-sm"
                        >
                            1
                        </a>
                        @if ($startPage > 2)
                            <span class="px-1 text-slate-500">…</span>
                        @endif
                    @endif

                    @for ($page = $startPage; $page <= $endPage; $page++)
                        @if ($page === $currentPage)
                            <span
                                aria-current="page"
                                class="inline-flex h-9 min-w-9 items-center justify-center rounded-lg border border-brand-500 bg-brand-400 px-2.5 text-xs font-semibold tabular-nums text-slate-900 sm:text-sm"
                            >
                                {{ $page }}
                            </span>
                        @else
                            <a
                                href="{{ $paginator->url($page) }}"
                                class="inline-flex h-9 min-w-9 items-center justify-center rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-medium tabular-nums text-slate-700 transition hover:bg-slate-50 sm:text-sm"
                            >
                                {{ $page }}
                            </a>
                        @endif
                    @endfor

                    @if ($endPage < $lastPage)
                        @if ($endPage < $lastPage - 1)
                            <span class="px-1 text-slate-500">…</span>
                        @endif
                        <a
                            href="{{ $paginator->url($lastPage) }}"
                            class="inline-flex h-9 min-w-9 items-center justify-center rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-medium tabular-nums text-slate-700 transition hover:bg-slate-50 sm:text-sm"
                        >
                            {{ $lastPage }}
                        </a>
                    @endif

                    @if ($paginator->hasMorePages())
                        <a
                            href="{{ $paginator->nextPageUrl() }}"
                            class="inline-flex h-9 items-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-medium text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-brand-400 sm:text-sm"
                        >
                            Berikutnya
                        </a>
                    @else
                        <span class="inline-flex h-9 cursor-not-allowed items-center rounded-lg border border-slate-200 bg-slate-50 px-3 text-xs font-medium text-slate-500 sm:text-sm">
                            Berikutnya
                        </span>
                    @endif
                </div>

                {{-- Lompat ke Halaman Langsung --}}
                <form
                    method="GET"
                    action="{{ $formAction }}"
                    x-data="{
                        targetPage: @js($currentPage),
                        maxPage: @js($lastPage),
                        clamp() {
                            const parsed = parseInt(this.targetPage, 10);
                            if (Number.isNaN(parsed) || parsed < 1) {
                                this.targetPage = 1;
                            } else if (parsed > this.maxPage) {
                                this.targetPage = this.maxPage;
                            } else {
                                this.targetPage = parsed;
                            }
                        }
                    }"
                    x-on:submit="clamp()"
                    class="flex items-center gap-2 border-t border-slate-200 pt-2.5 sm:border-s sm:border-t-0 sm:ps-4 sm:pt-0"
                >
                    @foreach ($paginationHiddenFields as $hiddenName => $hiddenValue)
                        <input type="hidden" name="{{ $hiddenName }}" value="{{ $hiddenValue }}">
                    @endforeach

                    <label for="jump-to-page-{{ $pageName }}" class="whitespace-nowrap text-xs font-medium text-slate-600 sm:text-sm">
                        Lompat ke halaman:
                    </label>

                    <input
                        id="jump-to-page-{{ $pageName }}"
                        type="number"
                        name="{{ $pageName }}"
                        min="1"
                        max="{{ $lastPage }}"
                        x-model="targetPage"
                        value="{{ $currentPage }}"
                        class="h-9 w-16 rounded-lg border border-slate-300 bg-white px-2 text-center text-sm font-medium tabular-nums text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400"
                    >

                    <span class="whitespace-nowrap text-xs text-slate-500 tabular-nums">dari {{ $lastPage }}</span>

                    <button
                        type="submit"
                        class="inline-flex h-9 items-center justify-center rounded-lg bg-brand-400 px-3 text-xs font-semibold text-slate-900 transition hover:bg-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-400 sm:text-sm"
                    >
                        Buka
                    </button>
                </form>
            </div>
        </nav>
    @endif
</div>
