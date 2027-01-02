@props([
    'nameStart' => 'date_start',
    'nameEnd' => 'date_end',
    'valueStart' => '',
    'valueEnd' => '',
    'titleStart' => 'Data inicial',
    'titleEnd' => 'Data final',
    'variant' => 'filter',
    'allowSingleDay' => true,
    'defaultMode' => 'range',
])

@php
    $isFilter = $variant === 'filter';
    $hasInitialValue = (string) $valueStart !== '' || (string) $valueEnd !== '';
    $triggerInitialStateClass = $isFilter
        ? ($hasInitialValue
            ? 'border-brand-200 bg-brand-50 text-neutral-900 font-medium pr-9'
            : 'border-neutral-200/80 bg-neutral-50 text-neutral-500 pr-3')
        : '';
    $isSameDayInitial = $valueStart && $valueStart === $valueEnd;
    $pickerId = $attributes->get('id') ?? 'date-range-' . substr(md5($nameStart . $nameEnd . $variant . uniqid('', true)), 0, 8);
    $nativeAttrs = $attributes->except(['id', 'class', 'style']);
@endphp

<div
    data-date-range-picker
    class="{{ trim(($isFilter ? 'w-full sm:w-auto' : 'w-full') . ' relative min-w-0 ' . $attributes->get('class', '')) }}"
    @if ($attributes->get('style')) style="{{ $attributes->get('style') }}" @endif
    x-data="jamesDatePicker({
        mode: 'range',
        initialStart: @js((string) $valueStart),
        initialEnd: @js((string) $valueEnd),
        titleStart: @js($titleStart),
        titleEnd: @js($titleEnd),
        allowSingleDay: @js((bool) $allowSingleDay),
        defaultSelectionMode: @js($defaultMode),
    })"
    x-on:click.outside="close(false)"
    x-on:keydown.escape.stop.prevent="if (open) close()"
>
    <input
        type="text"
        name="{{ $nameStart }}"
        x-ref="nativeStart"
        x-bind:value="startValue"
        tabindex="-1"
        aria-hidden="true"
        class="select-native-hidden"
        style="position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0;pointer-events:none;"
        {{ $nativeAttrs }}
    />
    <input
        type="text"
        name="{{ $nameEnd }}"
        x-ref="nativeEnd"
        x-bind:value="endValue"
        tabindex="-1"
        aria-hidden="true"
        class="select-native-hidden"
        style="position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0;pointer-events:none;"
        {{ $nativeAttrs }}
    />

    <div class="relative flex items-center">
        <button
            type="button"
            id="{{ $pickerId }}"
            x-ref="trigger"
            x-bind:disabled="isDisabled"
            aria-haspopup="dialog"
            aria-expanded="false"
            x-bind:aria-expanded="open"
            aria-controls="{{ $pickerId }}-panel"
            class="{{ ($isFilter
                ? 'date-trigger flex h-10 sm:h-9 w-full sm:w-auto min-w-0 items-center gap-2 rounded-lg border pl-3 text-start text-sm outline-none disabled:cursor-not-allowed disabled:opacity-50 cursor-pointer transition-[background-color,border-color,color,box-shadow] motion-duration-quick'
                : 'date-trigger flex h-11 w-full min-w-0 items-center gap-2.5 rounded-xl border border-neutral-200 bg-white pl-3.5 pr-10 text-start text-sm shadow-xs outline-none hover:border-neutral-300 disabled:cursor-not-allowed disabled:text-neutral-400 disabled:shadow-none disabled:opacity-60 cursor-pointer transition-[border-color,box-shadow,color] motion-duration-quick') . ($triggerInitialStateClass ? ' ' . $triggerInitialStateClass : '') }}"
            @if ($isFilter)
                x-bind:class="{
                    'border-accent bg-white text-neutral-900 ring-2 ring-accent/20': open,
                    'border-brand-200 bg-brand-50 text-neutral-900 font-medium': !open && hasValue,
                    'border-neutral-200/80 bg-neutral-50 text-neutral-500 hover:border-neutral-300 hover:bg-neutral-100 hover:text-neutral-900': !open && !hasValue,
                    'pr-9': hasValue,
                    'pr-3': !hasValue,
                }"
            @endif
            x-on:click="open ? close() : show()"
        >
            <x-heroicon-o-calendar-days class="size-4 shrink-0 text-neutral-400" />
            <span
                class="whitespace-nowrap tabular-nums"
                :class="startValue ? 'text-neutral-900 font-medium' : 'text-neutral-400'"
                x-text="displayStart"
            >{{ $valueStart ? \Carbon\Carbon::parse($valueStart)->format('d/m/Y') : $titleStart }}</span>
            <span
                x-show="!isSameDayRange"
                @if ($isSameDayInitial) style="display: none;" @endif
                class="shrink-0 text-xs text-neutral-300 select-none"
            >→</span>
            <span
                x-show="!isSameDayRange"
                @if ($isSameDayInitial) style="display: none;" @endif
                class="whitespace-nowrap tabular-nums"
                :class="endValue ? 'text-neutral-900 font-medium' : 'text-neutral-400'"
                x-text="displayEnd"
            >{{ $valueEnd ? \Carbon\Carbon::parse($valueEnd)->format('d/m/Y') : $titleEnd }}</span>
        </button>

        <button
            type="button"
            x-cloak
            x-show="hasValue && !isDisabled"
            x-on:click.stop="clear(false)"
            aria-label="Limpar período"
            class="absolute right-1.5 inline-flex size-6 cursor-pointer items-center justify-center rounded-md text-neutral-400 hover:bg-neutral-100 hover:text-neutral-700 active:scale-95 transition-colors motion-duration-quick"
        >
            <x-heroicon-m-x-mark class="size-3.5" />
        </button>
    </div>

    <div
        id="{{ $pickerId }}-panel"
        popover="manual"
        class="date-panel z-50"
        x-ref="panel"
        x-bind:data-direction="upwards ? 'up' : 'down'"
        x-bind:class="{ 'is-open': visible && !closing, 'is-closing': closing, 'is-ready': ready && open && !closing }"
        x-bind:style="panelStyle"
    >
        <div
            class="date-sheet-backdrop fixed inset-0 bg-neutral-950/50 touch-none overscroll-none md:hidden"
            data-sheet-backdrop
            aria-hidden="true"
            x-on:click.stop.prevent="close(false)"
        ></div>

        <div
            role="dialog"
            aria-label="Selecionar período"
            class="date-sheet-surface relative z-10 flex w-full flex-col overflow-hidden overscroll-contain rounded-t-2xl border border-neutral-200 bg-white shadow-lg md:rounded-xl"
            x-bind:aria-modal="isMobile ? 'true' : null"
            x-sheet-drag="{ media: '(max-width: 767px)', isOpen: () => open && !closing, dismiss: () => close(false, false, true) }"
        >
        {{-- Resumo vivo e alternância Período / Dia único --}}
        <div data-sheet-handle class="flex shrink-0 flex-col gap-2 border-b border-neutral-100 bg-neutral-50 px-3.5 pb-2.5 md:py-2">
            <div class="sheet-grabber md:hidden" aria-hidden="true"></div>
            <div class="flex items-center justify-between gap-2">
                @if ($allowSingleDay)
                    <div role="tablist" aria-label="Modo de seleção de data" class="relative grid shrink-0 grid-cols-2 items-center rounded-lg bg-neutral-200/70 p-0.5">
                        <span
                            aria-hidden="true"
                            class="pointer-events-none absolute inset-y-0.5 left-0.5 w-[calc(50%-2px)] rounded-md bg-white shadow-xs transition-transform duration-200 ease-[cubic-bezier(0.16,1,0.3,1)] motion-reduce:transition-none"
                            :class="isSingleDaySelection ? 'translate-x-full' : 'translate-x-0'"
                        ></span>
                        <button
                            type="button"
                            role="tab"
                            :aria-selected="(!isSingleDaySelection).toString()"
                            x-on:click="setSelectionMode('range')"
                            :class="!isSingleDaySelection ? 'text-neutral-900 font-semibold' : 'text-neutral-600 hover:text-neutral-900'"
                            class="relative z-10 cursor-pointer whitespace-nowrap rounded-md px-2.5 py-1 text-center text-xs transition-colors duration-150"
                        >
                            Período
                        </button>
                        <button
                            type="button"
                            role="tab"
                            :aria-selected="isSingleDaySelection.toString()"
                            x-on:click="setSelectionMode('single')"
                            :class="isSingleDaySelection ? 'text-neutral-900 font-semibold' : 'text-neutral-600 hover:text-neutral-900'"
                            class="relative z-10 cursor-pointer whitespace-nowrap rounded-md px-2.5 py-1 text-center text-xs transition-colors duration-150"
                        >
                            Dia único
                        </button>
                    </div>
                @else
                    <span
                        class="text-xs font-medium tabular-nums truncate"
                        :class="startValue && !endValue && !hoverDate ? 'text-accent-ink' : 'text-neutral-600'"
                        x-text="rangeSummary"
                    ></span>
                @endif
                <button
                    type="button"
                    x-on:click="close(true, false)"
                    aria-label="Fechar"
                    class="md:hidden inline-flex size-8 shrink-0 cursor-pointer items-center justify-center rounded-lg text-neutral-500 hover:bg-neutral-200/70 hover:text-neutral-900 active:scale-95"
                >
                    <x-heroicon-m-x-mark class="size-4" />
                </button>
            </div>
            @if ($allowSingleDay)
                <span
                    class="text-xs font-medium tabular-nums truncate"
                    :class="!isSingleDaySelection && startValue && !endValue && !hoverDate ? 'text-accent-ink' : 'text-neutral-600'"
                    x-text="rangeSummary"
                ></span>
            @endif
        </div>

        <div
            class="flex min-h-0 flex-1 flex-col overflow-y-auto overflow-x-hidden p-3 md:flex-row md:items-start"
            x-on:keydown="handleGridKeydown($event)"
        >
            {{-- Calendário esquerdo --}}
            <div class="w-full md:w-[270px] md:shrink-0">
                <div class="mb-2.5 flex items-center justify-between gap-2">
                    <button
                        type="button"
                        x-on:click="prevStep()"
                        aria-label="Anterior"
                        class="inline-flex size-10 md:size-8 cursor-pointer items-center justify-center rounded-lg text-neutral-500 hover:bg-neutral-100 hover:text-neutral-900 active:scale-95 transition-colors motion-duration-quick"
                    >
                        <x-heroicon-m-chevron-left class="size-4" />
                    </button>

                    <button
                        type="button"
                        x-on:click="toggleHeadingMode()"
                        class="cursor-pointer rounded-lg px-2.5 py-1 text-sm font-semibold text-neutral-900 hover:bg-neutral-100 active:scale-95 transition-colors motion-duration-quick"
                    >
                        <span x-show="viewMode === 'days'" x-text="monthLabel(viewYear, viewMonth)"></span>
                        <span x-show="viewMode === 'months'" class="tabular-nums" x-text="viewYear"></span>
                        <span x-show="viewMode === 'years'" class="tabular-nums" x-text="yearGridStart + ' – ' + (yearGridStart + 11)"></span>
                    </button>

                    <button
                        type="button"
                        x-on:click="nextStep()"
                        aria-label="Próximo"
                        class="inline-flex size-10 md:size-8 cursor-pointer items-center justify-center rounded-lg text-neutral-500 hover:bg-neutral-100 hover:text-neutral-900 active:scale-95 transition-colors motion-duration-quick"
                    >
                        <x-heroicon-m-chevron-right class="size-4" />
                    </button>
                </div>

                {{-- Dias esquerdo --}}
                <div x-show="viewMode === 'days'" :class="leftGridMotionClass">
                    <div class="mb-1 grid grid-cols-7 text-center">
                        <template x-for="(wd, idx) in weekdays" :key="'l-wd-' + idx">
                            <span class="py-1 text-xxs font-semibold uppercase text-neutral-400" x-text="wd"></span>
                        </template>
                    </div>

                    <div class="grid grid-cols-7 gap-y-0.5" x-on:mouseleave="hoverDate = ''">
                        <template x-for="cell in primaryGrid" :key="'l-' + cell.key">
                            <div>
                                <span x-show="cell.empty" class="block h-11 md:h-9 w-full" aria-hidden="true"></span>
                                <button
                                    x-show="!cell.empty"
                                    type="button"
                                    :data-iso="cell.iso"
                                    x-on:mouseenter="if (!isSingleDaySelection && startValue && !endValue) hoverDate = cell.iso"
                                    x-on:click="selectDay(cell.iso)"
                                    :class="rangeDayClass(cell)"
                                    class="relative flex h-11 md:h-9 w-full cursor-pointer items-center justify-center text-xs tabular-nums active:scale-95"
                                >
                                    <span x-text="cell.day"></span>
                                    <span
                                        x-show="cell.isToday"
                                        aria-hidden="true"
                                        class="absolute bottom-1 size-1 rounded-full"
                                        :class="(isRangeStart(cell.iso) || isRangeEnd(cell.iso)) ? 'bg-neutral-950' : 'bg-accent'"
                                    ></span>
                                </button>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Meses esquerdo --}}
                <div x-show="viewMode === 'months'" class="date-view-zoom grid grid-cols-3 gap-1.5 py-1">
                    <template x-for="(mLabel, mIdx) in monthsShort" :key="'lm-' + mLabel">
                        <button
                            type="button"
                            x-on:click="selectMonth(mIdx)"
                            :class="viewMonth === mIdx ? 'bg-accent text-neutral-950 font-semibold' : 'text-neutral-700 hover:bg-neutral-100'"
                            class="cursor-pointer rounded-lg py-2.5 text-xs font-medium active:scale-95 transition-colors motion-duration-quick"
                            x-text="mLabel"
                        ></button>
                    </template>
                </div>

                {{-- Anos esquerdo --}}
                <div x-show="viewMode === 'years'" class="date-view-zoom grid grid-cols-3 gap-1.5 py-1">
                    <template x-for="yr in yearGrid" :key="'ly-' + yr">
                        <button
                            type="button"
                            x-on:click="selectYear(yr)"
                            :class="viewYear === yr ? 'bg-accent text-neutral-950 font-semibold' : 'text-neutral-700 hover:bg-neutral-100'"
                            class="cursor-pointer rounded-lg py-2.5 text-xs font-medium tabular-nums active:scale-95 transition-colors motion-duration-quick"
                            x-text="yr"
                        ></button>
                    </template>
                </div>
            </div>

            {{-- Calendário direito (visível no desktop em modo período) --}}
            <div
                class="hidden md:block md:w-[270px] md:shrink-0 md:ml-3 md:pl-3 md:border-l md:border-neutral-100 transition-opacity duration-150 motion-reduce:transition-none"
                :class="isSingleDaySelection ? 'md:opacity-0 md:pointer-events-none' : 'md:opacity-100'"
                :aria-hidden="isSingleDaySelection ? 'true' : 'false'"
                x-bind:inert="isSingleDaySelection"
            >
                <div class="mb-2.5 flex items-center justify-between gap-2">
                    <button
                        type="button"
                        x-on:click="prevRightStep()"
                        aria-label="Anterior"
                        class="inline-flex size-8 cursor-pointer items-center justify-center rounded-lg text-neutral-500 hover:bg-neutral-100 hover:text-neutral-900 active:scale-95 transition-colors motion-duration-quick"
                    >
                        <x-heroicon-m-chevron-left class="size-4" />
                    </button>

                    <button
                        type="button"
                        x-on:click="toggleRightHeadingMode()"
                        class="cursor-pointer rounded-lg px-2.5 py-1 text-sm font-semibold text-neutral-900 hover:bg-neutral-100 active:scale-95 transition-colors motion-duration-quick"
                    >
                        <span x-show="rightViewMode === 'days'" x-text="monthLabel(rightYear, rightMonth)"></span>
                        <span x-show="rightViewMode === 'months'" class="tabular-nums" x-text="rightYear"></span>
                        <span x-show="rightViewMode === 'years'" class="tabular-nums" x-text="rightYearGridStart + ' – ' + (rightYearGridStart + 11)"></span>
                    </button>

                    <button
                        type="button"
                        x-on:click="nextRightStep()"
                        aria-label="Próximo"
                        class="inline-flex size-8 cursor-pointer items-center justify-center rounded-lg text-neutral-500 hover:bg-neutral-100 hover:text-neutral-900 active:scale-95 transition-colors motion-duration-quick"
                    >
                        <x-heroicon-m-chevron-right class="size-4" />
                    </button>
                </div>

                {{-- Dias direito --}}
                <div x-show="rightViewMode === 'days'" :class="rightGridMotionClass">
                    <div class="mb-1 grid grid-cols-7 text-center">
                        <template x-for="(wd, idx) in weekdays" :key="'r-wd-' + idx">
                            <span class="py-1 text-xxs font-semibold uppercase text-neutral-400" x-text="wd"></span>
                        </template>
                    </div>

                    <div class="grid grid-cols-7 gap-y-0.5" x-on:mouseleave="hoverDate = ''">
                        <template x-for="cell in secondaryGrid" :key="'r-' + cell.key">
                            <div>
                                <span x-show="cell.empty" class="block h-11 md:h-9 w-full" aria-hidden="true"></span>
                                <button
                                    x-show="!cell.empty"
                                    type="button"
                                    :data-iso="cell.iso"
                                    x-on:mouseenter="if (!isSingleDaySelection && startValue && !endValue) hoverDate = cell.iso"
                                    x-on:click="selectDay(cell.iso)"
                                    :class="rangeDayClass(cell)"
                                    class="relative flex h-11 md:h-9 w-full cursor-pointer items-center justify-center text-xs tabular-nums active:scale-95"
                                >
                                    <span x-text="cell.day"></span>
                                    <span
                                        x-show="cell.isToday"
                                        aria-hidden="true"
                                        class="absolute bottom-1 size-1 rounded-full"
                                        :class="(isRangeStart(cell.iso) || isRangeEnd(cell.iso)) ? 'bg-neutral-950' : 'bg-accent'"
                                    ></span>
                                </button>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Meses direito --}}
                <div x-show="rightViewMode === 'months'" class="date-view-zoom grid grid-cols-3 gap-1.5 py-1">
                    <template x-for="(mLabel, mIdx) in monthsShort" :key="'rm-' + mLabel">
                        <button
                            type="button"
                            x-on:click="selectRightMonth(mIdx)"
                            :class="rightMonth === mIdx ? 'bg-accent text-neutral-950 font-semibold' : 'text-neutral-700 hover:bg-neutral-100'"
                            class="cursor-pointer rounded-lg py-2.5 text-xs font-medium active:scale-95 transition-colors motion-duration-quick"
                            x-text="mLabel"
                        ></button>
                    </template>
                </div>

                {{-- Anos direito --}}
                <div x-show="rightViewMode === 'years'" class="date-view-zoom grid grid-cols-3 gap-1.5 py-1">
                    <template x-for="yr in rightYearGrid" :key="'ry-' + yr">
                        <button
                            type="button"
                            x-on:click="selectRightYear(yr)"
                            :class="rightYear === yr ? 'bg-accent text-neutral-950 font-semibold' : 'text-neutral-700 hover:bg-neutral-100'"
                            class="cursor-pointer rounded-lg py-2.5 text-xs font-medium tabular-nums active:scale-95 transition-colors motion-duration-quick"
                            x-text="yr"
                        ></button>
                    </template>
                </div>
            </div>
        </div>

        {{-- Atalhos rápidos --}}
        <div class="shrink-0 border-t border-neutral-100 bg-neutral-50 px-3 py-2">
            <div class="flex items-center justify-between gap-2">
                <div class="flex min-w-0 items-center gap-1 overflow-x-auto whitespace-nowrap md:flex-wrap">
                    <button type="button" x-on:click="applyPreset('today')" :class="isPresetActive('today') ? 'bg-brand-50 text-accent-ink font-semibold' : 'text-neutral-600 hover:bg-neutral-200 hover:text-neutral-900'" class="shrink-0 cursor-pointer rounded-md px-2.5 py-1.5 md:px-2 md:py-1 text-xs font-medium active:scale-95 transition-colors motion-duration-quick">Hoje</button>
                    <button type="button" x-on:click="applyPreset('yesterday')" :class="isPresetActive('yesterday') ? 'bg-brand-50 text-accent-ink font-semibold' : 'text-neutral-600 hover:bg-neutral-200 hover:text-neutral-900'" class="shrink-0 cursor-pointer rounded-md px-2.5 py-1.5 md:px-2 md:py-1 text-xs font-medium active:scale-95 transition-colors motion-duration-quick">Ontem</button>
                    <button type="button" x-show="!isSingleDaySelection" x-on:click="applyPreset('last_7')" :class="isPresetActive('last_7') ? 'bg-brand-50 text-accent-ink font-semibold' : 'text-neutral-600 hover:bg-neutral-200 hover:text-neutral-900'" class="shrink-0 cursor-pointer rounded-md px-2.5 py-1.5 md:px-2 md:py-1 text-xs font-medium active:scale-95 transition-colors motion-duration-quick">7 dias</button>
                    <button type="button" x-show="!isSingleDaySelection" x-on:click="applyPreset('this_month')" :class="isPresetActive('this_month') ? 'bg-brand-50 text-accent-ink font-semibold' : 'text-neutral-600 hover:bg-neutral-200 hover:text-neutral-900'" class="shrink-0 cursor-pointer rounded-md px-2.5 py-1.5 md:px-2 md:py-1 text-xs font-medium active:scale-95 transition-colors motion-duration-quick">Este mês</button>
                    <button type="button" x-show="!isSingleDaySelection" x-on:click="applyPreset('last_month')" :class="isPresetActive('last_month') ? 'bg-brand-50 text-accent-ink font-semibold' : 'text-neutral-600 hover:bg-neutral-200 hover:text-neutral-900'" class="shrink-0 cursor-pointer rounded-md px-2.5 py-1.5 md:px-2 md:py-1 text-xs font-medium active:scale-95 transition-colors motion-duration-quick">Mês passado</button>
                    <button type="button" x-show="!isSingleDaySelection" x-on:click="applyPreset('last_30')" :class="isPresetActive('last_30') ? 'bg-brand-50 text-accent-ink font-semibold' : 'text-neutral-600 hover:bg-neutral-200 hover:text-neutral-900'" class="shrink-0 cursor-pointer rounded-md px-2.5 py-1.5 md:px-2 md:py-1 text-xs font-medium active:scale-95 transition-colors motion-duration-quick">30 dias</button>
                </div>
                <button
                    type="button"
                    x-show="hasValue"
                    x-on:click="clear(true)"
                    class="hidden md:inline-flex cursor-pointer rounded-md px-2 py-1 text-xs font-medium text-neutral-500 hover:bg-neutral-200 hover:text-neutral-900 active:scale-95 transition-colors motion-duration-quick"
                >
                    Limpar
                </button>
            </div>
        </div>

        {{-- Rodapé mobile com confirmação explícita --}}
        <div class="flex shrink-0 items-center gap-2 border-t border-neutral-100 bg-white px-3 pt-2.5 pb-[max(0.75rem,env(safe-area-inset-bottom))] md:hidden">
            <button
                type="button"
                x-show="hasValue"
                x-on:click="clear(true)"
                class="inline-flex h-10 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-neutral-200 bg-white px-4 text-sm font-medium text-neutral-700 hover:bg-neutral-100 active:scale-95 transition-colors motion-duration-quick"
            >
                Limpar
            </button>
            <button
                type="button"
                :disabled="!startValue && !hasPendingChanges"
                x-on:click="confirmRange()"
                x-text="isSingleDaySelection ? 'Aplicar data' : 'Aplicar período'"
                class="inline-flex h-10 flex-1 cursor-pointer items-center justify-center rounded-lg bg-accent px-4 text-sm font-semibold text-neutral-950 hover:bg-accent-hover disabled:cursor-not-allowed disabled:opacity-40 active:scale-95 transition-colors motion-duration-quick"
            >
                Aplicar período
            </button>
        </div>
        </div>
    </div>
</div>
