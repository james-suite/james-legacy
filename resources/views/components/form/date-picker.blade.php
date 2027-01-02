@props([
    'name' => '',
    'value' => '',
    'placeholder' => 'dd/mm/aaaa',
    'hasError' => false,
    'variant' => 'default',
    'required' => false,
    'clearable' => true,
])

@php
    $isFilter = $variant === 'filter';
    $isError = $hasError || ($name && $errors->has($name));
    $hasInitialValue = (string) $value !== '';
    $triggerInitialStateClass = $isFilter
        ? ($hasInitialValue
            ? 'border-brand-200 bg-brand-50 text-neutral-900 font-medium pr-9'
            : 'border-neutral-200/80 bg-neutral-50 text-neutral-500 pr-3')
        : (($isError ? 'border-red-600' : 'border-neutral-200') . ' ' . ($hasInitialValue ? 'text-neutral-700' : 'text-neutral-400'));
    $pickerId = $attributes->get('id') ?? 'date-' . ($name ?: 'field') . '-' . substr(md5($name . $variant . uniqid('', true)), 0, 8);
    $describedBy = $attributes->get('aria-describedby');

    $wrapperAttrs = $attributes
        ->whereStartsWith(['x-model'])
        ->merge([
            'class' => trim(($isFilter ? 'w-full sm:w-auto' : 'w-full') . ' relative min-w-0 ' . $attributes->get('class', '')),
            'style' => $attributes->get('style'),
        ]);

    $nativeAttrs = $attributes
        ->except(['id', 'name', 'class', 'style', 'aria-invalid', 'aria-describedby'])
        ->filter(fn ($val, $key) => !str_starts_with($key, 'x-model'));
@endphp

<div
    data-date-picker
    {{ $wrapperAttrs }}
    x-data="jamesDatePicker({
        mode: 'single',
        initialValue: @js((string) $value),
        placeholder: @js($placeholder),
        hasInitialError: @js((bool) $isError),
    })"
    x-modelable="value"
    x-on:click.outside="close(false)"
    x-on:keydown.escape.stop.prevent="if (open) close()"
>
    <input
        type="text"
        @if ($name) name="{{ $name }}" @endif
        id="{{ $pickerId }}-native"
        x-ref="native"
        x-bind:value="value"
        tabindex="-1"
        aria-hidden="true"
        class="select-native-hidden"
        style="position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0;pointer-events:none;"
        @required($required)
        x-on:invalid.prevent="missing = true; show()"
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
            x-bind:aria-invalid="missing || (!errorCleared && hasInitialError)"
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            class="{{ ($isFilter
                ? 'date-trigger flex h-10 sm:h-9 w-full sm:w-auto min-w-0 items-center gap-2 rounded-lg border pl-3 text-start text-sm outline-none disabled:cursor-not-allowed disabled:opacity-50 cursor-pointer touch-manipulation transition-[background-color,border-color,color,box-shadow] motion-duration-quick'
                : 'date-trigger flex h-11 w-full min-w-0 items-center gap-2.5 rounded-xl border bg-white pl-3.5 pr-10 text-start text-sm shadow-xs outline-none disabled:cursor-not-allowed disabled:text-neutral-400 disabled:shadow-none disabled:opacity-60 cursor-pointer touch-manipulation transition-[border-color,box-shadow,color] motion-duration-quick') . ' ' . $triggerInitialStateClass }}"
            @if ($isFilter)
                x-bind:class="{
                    'border-accent bg-white text-neutral-900 ring-2 ring-accent/20': open,
                    'border-brand-200 bg-brand-50 text-neutral-900 font-medium': !open && hasValue,
                    'border-neutral-200/80 bg-neutral-50 text-neutral-500 hover:border-neutral-300 hover:bg-neutral-100 hover:text-neutral-900': !open && !hasValue,
                    'pr-9': hasValue,
                    'pr-3': !hasValue,
                }"
            @else
                x-bind:class="{
                    'text-neutral-400': !hasValue,
                    'text-neutral-700': hasValue,
                    'border-accent ring-3 ring-accent/15': open && !missing && (errorCleared || !hasInitialError),
                    'border-red-600 ring-3 ring-red-600/15': missing,
                    'border-red-600': !missing && !errorCleared && hasInitialError,
                    'border-neutral-200 hover:border-neutral-300': !open && !missing && (errorCleared || !hasInitialError),
                }"
            @endif
            x-on:click="open ? close() : show()"
        >
            <x-heroicon-o-calendar-days class="size-4 shrink-0 text-neutral-400" />
            <span class="truncate whitespace-nowrap tabular-nums" x-text="displayValue">{{ $value ? \Carbon\Carbon::parse($value)->format('d/m/Y') : $placeholder }}</span>
        </button>

        @if ($clearable && !$required)
            <button
                type="button"
                x-cloak
                x-show="hasValue && !isDisabled"
                x-on:click.stop="clear(false)"
                aria-label="Limpar data"
                class="absolute right-1.5 inline-flex size-6 cursor-pointer touch-manipulation items-center justify-center rounded-md text-neutral-400 hover:bg-neutral-100 hover:text-neutral-700 active:scale-95 transition-colors motion-duration-quick"
            >
                <x-heroicon-m-x-mark class="size-3.5" />
            </button>
        @endif
    </div>

    <div
        id="{{ $pickerId }}-panel"
        popover="manual"
        class="date-panel z-50"
        x-ref="panel"
        x-bind:data-direction="upwards ? 'up' : 'down'"
        x-bind:data-keyboard-open="keyboardOpen ? 'true' : null"
        x-bind:class="{ 'is-open': visible && !closing, 'is-closing': closing }"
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
            aria-label="Selecionar data"
            class="date-sheet-surface sheet-safe-bottom md-sheet-reset-bottom-3 relative z-10 w-full overflow-y-auto overscroll-contain touch-pan-y rounded-t-2xl border border-neutral-200 bg-white px-3 pt-0 shadow-lg md:rounded-xl md:p-3"
            x-bind:aria-modal="isMobile ? 'true' : null"
            x-sheet-drag="{ media: '(max-width: 767px)', isOpen: () => open && !closing, dismiss: () => close(false, false, true) }"
        >
        {{-- Cabeçalho mobile do bottom sheet --}}
        <div data-sheet-handle class="mb-2 border-b border-neutral-100 pb-2 md:hidden">
            <div class="sheet-grabber" aria-hidden="true"></div>
            <div class="flex items-center justify-between gap-2">
                <span class="text-sm font-semibold text-neutral-900" x-text="typingMode ? 'Digitar data' : 'Selecionar data'"></span>
                <div class="flex items-center gap-1">
                    <button
                        type="button"
                        x-on:click="typingMode ? exitTypingMode() : enterTypingMode()"
                        :aria-label="typingMode ? 'Voltar ao calendário' : 'Digitar data'"
                        class="inline-flex h-9 cursor-pointer touch-manipulation items-center gap-1.5 rounded-lg px-2.5 text-xs font-medium text-neutral-600 hover:bg-neutral-100 hover:text-neutral-900 active:scale-95 transition-colors motion-duration-quick"
                    >
                        <x-heroicon-o-pencil-square x-show="!typingMode" class="size-4" />
                        <x-heroicon-o-calendar-days x-show="typingMode" class="size-4" />
                        <span x-text="typingMode ? 'Calendário' : 'Digitar'"></span>
                    </button>
                    <button
                        type="button"
                        aria-label="Fechar"
                        class="inline-flex size-9 cursor-pointer touch-manipulation items-center justify-center rounded-lg text-neutral-500 hover:bg-neutral-100 hover:text-neutral-900 active:scale-95"
                        x-on:click="close(true)"
                    >
                        <x-heroicon-m-x-mark class="size-4" />
                    </button>
                </div>
            </div>
        </div>

        {{-- Modo Calendário --}}
        <div
            x-show="!typingMode"
            x-on:keydown="if (!typingMode && !$event.ctrlKey && !$event.metaKey && !$event.altKey && /^[0-9]$/.test($event.key)) { $event.preventDefault(); enterTypingMode($event.key); }"
        >
            {{-- Cabeçalho --}}
            <div class="mb-2.5 flex items-center justify-between gap-2">
                <button
                    type="button"
                    x-on:click="prevStep()"
                    aria-label="Anterior"
                    class="inline-flex size-10 md:size-8 cursor-pointer touch-manipulation items-center justify-center rounded-lg text-neutral-500 hover:bg-neutral-100 hover:text-neutral-900 active:scale-95 transition-colors motion-duration-quick"
                >
                    <x-heroicon-m-chevron-left class="size-4" />
                </button>

                <button
                    type="button"
                    x-on:click="toggleHeadingMode()"
                    class="inline-flex cursor-pointer touch-manipulation items-center gap-1 rounded-lg px-2.5 py-1 text-sm font-semibold text-neutral-900 hover:bg-neutral-100 active:scale-95 transition-colors motion-duration-quick"
                >
                    <span x-show="viewMode === 'days'" x-text="monthLabel(viewYear, viewMonth)"></span>
                    <span x-show="viewMode === 'months'" class="tabular-nums" x-text="viewYear"></span>
                    <span x-show="viewMode === 'years'" class="tabular-nums" x-text="yearGridStart + ' – ' + (yearGridStart + 11)"></span>
                    <x-heroicon-m-chevron-down class="size-3.5 text-neutral-400 transition-transform motion-duration-quick" ::class="{ 'rotate-180': viewMode !== 'days' }" />
                </button>

                <button
                    type="button"
                    x-on:click="nextStep()"
                    aria-label="Próximo"
                    class="inline-flex size-10 md:size-8 cursor-pointer touch-manipulation items-center justify-center rounded-lg text-neutral-500 hover:bg-neutral-100 hover:text-neutral-900 active:scale-95 transition-colors motion-duration-quick"
                >
                    <x-heroicon-m-chevron-right class="size-4" />
                </button>
            </div>

            {{-- Dias --}}
            <div x-show="viewMode === 'days'" :class="gridMotionClass" x-on:keydown="handleGridKeydown($event)">
                <div class="mb-1 grid grid-cols-7 text-center">
                    <template x-for="(wd, idx) in weekdays" :key="'wd-' + idx">
                        <span class="py-1 text-xxs font-semibold uppercase text-neutral-400" x-text="wd"></span>
                    </template>
                </div>
                <div class="grid grid-cols-7 gap-y-0.5">
                    <template x-for="cell in primaryGrid" :key="cell.key">
                        <div class="flex justify-center">
                            <span x-show="cell.empty" class="h-11 w-11 md:h-9 md:w-9" aria-hidden="true"></span>
                            <button
                                x-show="!cell.empty"
                                type="button"
                                :data-iso="cell.iso"
                                x-on:click="selectDay(cell.iso)"
                                :class="isSelected(cell.iso)
                                    ? 'bg-accent text-neutral-950 font-semibold hover:bg-accent-hover'
                                    : (cell.inMonth
                                        ? 'date-day-btn text-neutral-700'
                                        : 'date-day-btn text-neutral-300')"
                                class="relative flex size-11 md:size-9 cursor-pointer touch-manipulation items-center justify-center rounded-lg text-xs tabular-nums active:scale-95 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-accent transition-colors motion-duration-quick"
                            >
                                <span x-text="cell.day"></span>
                                <span
                                    x-show="cell.isToday"
                                    aria-hidden="true"
                                    class="absolute bottom-1 size-1 rounded-full"
                                    :class="isSelected(cell.iso) ? 'bg-neutral-950' : 'bg-accent'"
                                ></span>
                            </button>
                        </div>
                    </template>
                </div>
            </div>

            {{-- Meses --}}
            <div x-show="viewMode === 'months'" class="date-view-zoom grid grid-cols-3 gap-1.5 py-1">
                <template x-for="(mLabel, mIdx) in monthsShort" :key="mLabel">
                    <button
                        type="button"
                        x-on:click="selectMonth(mIdx)"
                        :class="viewMonth === mIdx ? 'bg-accent text-neutral-950 font-semibold' : 'text-neutral-700 hover:bg-neutral-100'"
                        class="cursor-pointer touch-manipulation rounded-lg py-2.5 text-xs font-medium active:scale-95 transition-colors motion-duration-quick"
                        x-text="mLabel"
                    ></button>
                </template>
            </div>

            {{-- Anos --}}
            <div x-show="viewMode === 'years'" class="date-view-zoom grid grid-cols-3 gap-1.5 py-1">
                <template x-for="yr in yearGrid" :key="yr">
                    <button
                        type="button"
                        x-on:click="selectYear(yr)"
                        :class="viewYear === yr ? 'bg-accent text-neutral-950 font-semibold' : 'text-neutral-700 hover:bg-neutral-100'"
                        class="cursor-pointer touch-manipulation rounded-lg py-2.5 text-xs font-medium tabular-nums active:scale-95 transition-colors motion-duration-quick"
                        x-text="yr"
                    ></button>
                </template>
            </div>

            {{-- Rodapé --}}
            <div class="mt-2.5 flex items-center justify-between gap-2 border-t border-neutral-100 pt-2">
                <div class="flex items-center gap-1">
                    <button
                        type="button"
                        x-on:click="selectYesterday()"
                        class="cursor-pointer touch-manipulation rounded-md px-2 py-1 text-xs font-medium text-neutral-600 hover:bg-neutral-100 hover:text-neutral-900 active:scale-95 transition-colors motion-duration-quick"
                    >
                        Ontem
                    </button>
                    <button
                        type="button"
                        x-on:click="selectToday()"
                        class="cursor-pointer touch-manipulation rounded-md px-2 py-1 text-xs font-semibold text-accent-ink hover:bg-brand-50 active:scale-95 transition-colors motion-duration-quick"
                    >
                        Hoje
                    </button>
                </div>

                <div class="flex items-center gap-1">
                    <button
                        type="button"
                        x-on:click="enterTypingMode()"
                        class="hidden md:inline-flex cursor-pointer touch-manipulation items-center gap-1 rounded-md px-2 py-1 text-xs font-medium text-neutral-500 hover:bg-neutral-100 hover:text-neutral-900 active:scale-95 transition-colors motion-duration-quick"
                    >
                        <x-heroicon-o-pencil-square class="size-3.5" />
                        <span>Digitar</span>
                    </button>

                    @if ($clearable && !$required)
                        <button
                            type="button"
                            x-show="hasValue"
                            x-on:click="clear(true)"
                            class="cursor-pointer touch-manipulation rounded-md px-2 py-1 text-xs font-medium text-neutral-500 hover:bg-neutral-100 hover:text-neutral-800 active:scale-95 transition-colors motion-duration-quick"
                        >
                            Limpar
                        </button>
                    @endif
                </div>
            </div>
        </div>

        {{-- Modo Digitar Data (Segmentado dd / mm / aaaa) --}}
        <div x-show="typingMode" x-cloak class="date-view-zoom space-y-3 py-1">
            <div class="hidden md:flex items-center justify-between">
                <span class="text-xs font-semibold text-neutral-900">Digitar data</span>
                <button
                    type="button"
                    x-on:click="exitTypingMode()"
                    class="inline-flex cursor-pointer items-center gap-1 rounded-md px-2 py-1 text-xs font-medium text-neutral-500 hover:bg-neutral-100 hover:text-neutral-900 transition-colors motion-duration-quick"
                >
                    <x-heroicon-o-calendar-days class="size-3.5" />
                    <span>Calendário</span>
                </button>
            </div>

            <div class="grid grid-cols-[1fr_auto_1fr_auto_1.45fr] items-end gap-1.5">
                <div>
                    <label for="{{ $pickerId }}-seg-day" class="mb-1 block text-xs font-medium text-neutral-500">Dia</label>
                    <input
                        id="{{ $pickerId }}-seg-day"
                        type="text"
                        inputmode="numeric"
                        maxlength="2"
                        autocomplete="off"
                        placeholder="dd"
                        x-ref="segDay"
                        x-bind:value="segDay"
                        x-on:input="handleSegmentInput('day', $event)"
                        x-on:keydown="handleSegmentKeydown('day', $event)"
                        x-on:paste="handleSegmentPaste($event)"
                        x-on:focus="$event.target.select()"
                        class="h-11 md:h-10 w-full rounded-lg border border-neutral-200 bg-white px-2 text-center text-base md:text-sm font-medium tabular-nums text-neutral-900 placeholder-neutral-400 outline-none focus:border-accent focus:ring-3 focus:ring-accent/15 transition-[border-color,box-shadow] motion-duration-quick"
                    />
                </div>

                <span class="pb-2.5 text-sm font-medium text-neutral-300 select-none" aria-hidden="true">/</span>

                <div>
                    <label for="{{ $pickerId }}-seg-month" class="mb-1 block text-xs font-medium text-neutral-500">Mês</label>
                    <input
                        id="{{ $pickerId }}-seg-month"
                        type="text"
                        inputmode="numeric"
                        maxlength="2"
                        autocomplete="off"
                        placeholder="mm"
                        x-ref="segMonth"
                        x-bind:value="segMonth"
                        x-on:input="handleSegmentInput('month', $event)"
                        x-on:keydown="handleSegmentKeydown('month', $event)"
                        x-on:paste="handleSegmentPaste($event)"
                        x-on:focus="$event.target.select()"
                        class="h-11 md:h-10 w-full rounded-lg border border-neutral-200 bg-white px-2 text-center text-base md:text-sm font-medium tabular-nums text-neutral-900 placeholder-neutral-400 outline-none focus:border-accent focus:ring-3 focus:ring-accent/15 transition-[border-color,box-shadow] motion-duration-quick"
                    />
                </div>

                <span class="pb-2.5 text-sm font-medium text-neutral-300 select-none" aria-hidden="true">/</span>

                <div>
                    <label for="{{ $pickerId }}-seg-year" class="mb-1 block text-xs font-medium text-neutral-500">Ano</label>
                    <input
                        id="{{ $pickerId }}-seg-year"
                        type="text"
                        inputmode="numeric"
                        maxlength="4"
                        autocomplete="off"
                        placeholder="aaaa"
                        x-ref="segYear"
                        x-bind:value="segYear"
                        x-on:input="handleSegmentInput('year', $event)"
                        x-on:keydown="handleSegmentKeydown('year', $event)"
                        x-on:paste="handleSegmentPaste($event)"
                        x-on:focus="$event.target.select()"
                        class="h-11 md:h-10 w-full rounded-lg border border-neutral-200 bg-white px-2 text-center text-base md:text-sm font-medium tabular-nums text-neutral-900 placeholder-neutral-400 outline-none focus:border-accent focus:ring-3 focus:ring-accent/15 transition-[border-color,box-shadow] motion-duration-quick"
                    />
                </div>
            </div>

            <div class="min-h-4 text-xs">
                <p x-show="typedError" class="font-medium text-red-600" role="alert" x-text="typedError"></p>
                <p x-show="!typedError && typedPreview" class="text-neutral-500" x-text="typedPreview"></p>
                <p x-show="!typedError && !typedPreview" class="text-neutral-400">Digite ou cole uma data (dd/mm/aaaa).</p>
            </div>

            <div class="flex items-center justify-between gap-2 border-t border-neutral-100 pt-2.5">
                <div class="flex items-center gap-1">
                    <button
                        type="button"
                        x-on:click="selectYesterday()"
                        class="cursor-pointer touch-manipulation rounded-md px-2 py-1 text-xs font-medium text-neutral-600 hover:bg-neutral-100 hover:text-neutral-900 active:scale-95 transition-colors motion-duration-quick"
                    >
                        Ontem
                    </button>
                    <button
                        type="button"
                        x-on:click="selectToday()"
                        class="cursor-pointer touch-manipulation rounded-md px-2 py-1 text-xs font-semibold text-accent-ink hover:bg-brand-50 active:scale-95 transition-colors motion-duration-quick"
                    >
                        Hoje
                    </button>
                </div>

                <button
                    type="button"
                    x-on:click="applyTypedDate()"
                    :disabled="!typedIso"
                    class="inline-flex h-9 md:h-8 cursor-pointer touch-manipulation items-center justify-center rounded-lg bg-accent px-3.5 text-xs font-semibold text-neutral-950 hover:bg-accent-hover active:scale-95 disabled:cursor-not-allowed disabled:opacity-40 transition-colors motion-duration-quick"
                >
                    Aplicar
                </button>
            </div>
        </div>
        </div>
    </div>

    <p x-cloak x-show="missing" class="mt-1.5 text-xs font-medium text-red-600" role="alert">Selecione uma data.</p>
</div>
