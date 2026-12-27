@props([
    'action' => '',
    'searchPlaceholder' => 'Buscar...',
    'searchName' => 'search',
    'searchValue' => request('search'),
    'filters' => ['search'],
    'showSearch' => true,
    'showMobileToggle' => true,
    'buttonClass' => 'sm:w-9 h-10 sm:h-9',
    'align' => 'center',
])

@php
    $hasFilters = collect($filters)->contains(fn ($filter) => request()->filled($filter));
    $activeFilterCount = collect($filters)
        ->reject(fn ($filter) => $filter === $searchName)
        ->filter(fn ($filter) => request()->filled($filter))
        ->count();
    $alignClass = match ($align) {
        'end' => 'sm:items-end',
        'start' => 'sm:items-start',
        default => 'sm:items-center',
    };
@endphp

<form
    {{ $attributes->merge(['action' => $action, 'method' => 'GET', 'class' => "t-acc t-acc--filter min-w-0 max-w-full flex flex-col sm:flex-row sm:flex-wrap items-stretch {$alignClass} gap-0 sm:gap-1.5 mb-4 sm:mb-6 bg-white p-1.5 rounded-xl border border-neutral-200 shadow-xs w-full sm:w-fit"]) }}
    x-data="{ loading: false, expanded: @js(!$showMobileToggle), searchQuery: {{ Js::from((string) $searchValue) }} }"
    data-open="{{ $showMobileToggle ? 'false' : 'true' }}"
    x-bind:data-open="expanded"
    @keydown.window="if ($event.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes($event.target.tagName) && !$event.target.isContentEditable && $refs.searchInput) { $event.preventDefault(); $refs.searchInput.focus(); }"
    @submit="loading = true"
>
    <!-- Top Bar (Mobile + Desktop) -->
    @if ($showSearch || ($showMobileToggle && ($slot->isNotEmpty() || $hasFilters)))
        <div class="flex min-w-0 items-center gap-1.5 w-full sm:w-auto sm:shrink-0">
            @if ($showSearch)
                <div class="relative min-w-0 flex-1 sm:flex-none sm:w-56 lg:w-64 sm:shrink-0 flex items-center h-10 sm:h-9 rounded-lg border border-neutral-200/80 bg-neutral-50 transition-[background-color,border-color,box-shadow] motion-duration-quick focus-within:bg-white focus-within:border-accent focus-within:ring-2 focus-within:ring-accent/20">
                    <div class="absolute left-3 flex items-center pointer-events-none">
                        <x-heroicon-m-magnifying-glass class="h-4 w-4 text-neutral-400" />
                    </div>
                    <input
                        x-ref="searchInput"
                        type="text"
                        name="{{ $searchName }}"
                        aria-label="{{ $searchPlaceholder }}"
                        placeholder="{{ $searchPlaceholder }}"
                        class="w-full h-full pl-9 pr-8 bg-transparent border-0 text-sm text-neutral-900 placeholder:text-neutral-400 focus:outline-none focus:ring-0"
                        x-model="searchQuery"
                    >
                    <button
                        type="button"
                        class="absolute right-1.5 inline-flex size-6 items-center justify-center rounded-md text-neutral-400 hover:bg-neutral-200/70 hover:text-neutral-700 cursor-pointer transition-colors"
                        aria-label="Limpar busca"
                        x-show="searchQuery.length > 0"
                        x-cloak
                        @click="searchQuery = ''; $refs.searchInput.focus()"
                    >
                        <x-heroicon-m-x-mark class="size-3.5" />
                    </button>
                </div>
            @endif

            @if ($showMobileToggle && ($slot->isNotEmpty() || $hasFilters))
                <button
                    type="button"
                    class="sm:hidden inline-flex shrink-0 cursor-pointer items-center justify-center gap-1.5 h-10 rounded-lg border px-3 text-xs font-semibold focus:outline-none transition-colors motion-duration-quick {{ !$showSearch ? 'flex-1' : '' }}"
                    :class="(expanded || {{ $activeFilterCount > 0 ? 'true' : 'false' }}) ? 'border-brand-200 bg-brand-50 text-neutral-900' : 'border-neutral-200/80 bg-neutral-50 text-neutral-700 hover:bg-neutral-100'"
                    :aria-expanded="expanded.toString()"
                    @click="expanded = !expanded"
                >
                    <x-heroicon-m-funnel class="size-3.5" aria-hidden="true" />
                    <span>Filtros</span>
                    @if ($activeFilterCount > 0)
                        <span class="flex h-4 min-w-4 items-center justify-center rounded-full bg-accent px-1 text-xxs font-bold leading-none text-neutral-950">
                            {{ $activeFilterCount }}
                        </span>
                    @endif
                    <x-heroicon-o-chevron-down class="t-acc-chevron size-3.5" aria-hidden="true" />
                </button>
            @endif

            @if ($slot->isEmpty() && !$hasFilters && $showSearch)
                <button type="submit" aria-label="Buscar" class="sm:hidden inline-flex shrink-0 items-center justify-center size-10 rounded-lg border border-neutral-200/80 bg-neutral-50 hover:bg-neutral-100 text-neutral-700 cursor-pointer transition-colors">
                    <x-heroicon-m-magnifying-glass class="w-4 h-4" />
                </button>
            @endif
        </div>
    @endif

    <!-- Collapsible Area (Mobile) / Inline Area (Desktop) -->
    @if ($slot->isNotEmpty() || $hasFilters || $showSearch)
        <div class="t-acc-panel t-acc-panel--desktop-open">
            <div class="t-acc-panel-inner sm:contents">
                <div class="mt-2 flex min-w-0 max-w-full flex-col items-stretch gap-2 border-t border-neutral-100 pt-2 sm:contents">
                    @if ($slot->isNotEmpty())
                        {{ $slot }}
                    @endif

                    <div class="flex items-center gap-1.5 pt-1 sm:contents">
                        @if ($hasFilters)
                            <a
                                href="{{ $action }}"
                                class="inline-flex flex-1 sm:flex-none items-center justify-center gap-1.5 h-10 sm:h-9 px-3 rounded-lg border border-neutral-200 bg-white text-xs font-semibold text-neutral-600 hover:bg-neutral-100 hover:text-neutral-900 whitespace-nowrap transition-colors motion-duration-quick"
                            >
                                <x-heroicon-m-x-mark class="size-3.5 shrink-0" />
                                <span>Limpar</span>
                            </a>
                        @endif

                        <button
                            type="submit"
                            aria-label="Buscar/Filtrar"
                            class="inline-flex flex-1 sm:flex-none items-center justify-center gap-2 {{ $buttonClass }} rounded-lg bg-neutral-900 text-white max-sm:dark:text-neutral-950 hover:bg-neutral-800 sm:bg-neutral-50 sm:border sm:border-neutral-200 sm:hover:bg-neutral-100 sm:text-neutral-700 sm:hover:text-neutral-900 transition-colors motion-duration-quick cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                        >
                            @if ($showSearch)
                                <x-heroicon-m-magnifying-glass class="w-4 h-4" />
                            @else
                                <x-heroicon-m-funnel class="w-4 h-4" />
                            @endif
                            <span class="sm:hidden text-sm font-semibold">Aplicar Filtros</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</form>
