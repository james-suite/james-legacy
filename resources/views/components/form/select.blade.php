@props([
    'name' => '',
    'hasError' => false,
    'options' => null,
    'groups' => null,
    'value' => null,
    'placeholder' => 'Selecione uma opção',
    'searchable' => 'auto',
    'creatable' => false,
    'empty' => 'Nenhuma opção encontrada.',
    'variant' => 'default',
    'maxLength' => 255,
])

@php
    $isFilter = $variant === 'filter';
    $isError = $hasError || ($name && $errors->has($name));
    $selectId = $attributes->get('id') ?? 'select-' . ($name ?: 'field') . '-' . substr(md5($name . $variant . uniqid('', true)), 0, 8);
    $describedBy = $attributes->get('aria-describedby');
    $explicitSearchable = $creatable ? true : ($searchable === 'auto' ? 'auto' : filter_var($searchable, FILTER_VALIDATE_BOOLEAN));

    $initialLabel = $placeholder;
    $hasInitialSelection = false;

    if (is_array($groups)) {
        $found = false;
        $emptyLabel = null;
        foreach ($groups as $groupOptions) {
            if (!is_array($groupOptions)) {
                continue;
            }
            foreach ($groupOptions as $optValue => $optLabel) {
                if ((string) $optValue === '' && $emptyLabel === null) {
                    $emptyLabel = (string) $optLabel;
                }
                if ($value !== null && (string) $value === (string) $optValue) {
                    $initialLabel = (string) $optLabel;
                    $hasInitialSelection = (string) $value !== '';
                    $found = true;
                    break 2;
                }
            }
        }
        if (!$found && $emptyLabel !== null) {
            $initialLabel = $emptyLabel;
        }
    } elseif (is_array($options)) {
        $found = false;
        foreach ($options as $optValue => $optLabel) {
            if ($value !== null && (string) $value === (string) $optValue) {
                $initialLabel = (string) $optLabel;
                $hasInitialSelection = (string) $value !== '';
                $found = true;
                break;
            }
        }
        if (!$found && array_key_exists('', $options)) {
            $initialLabel = (string) $options[''];
        }
    } else {
        $slotHtml = (string) $slot;
        if (preg_match('/<option\b([^>]*\bselected\b[^>]*)>(.*?)<\/option>/is', $slotHtml, $match)) {
            $decodedLabel = trim(html_entity_decode(strip_tags($match[2]), ENT_QUOTES, 'UTF-8'));
            if ($decodedLabel !== '') {
                $initialLabel = $decodedLabel;
            }
            $optVal = '';
            if (preg_match('/\bvalue\s*=\s*(["\'])(.*?)\1/i', $match[1], $valMatch)) {
                $optVal = $valMatch[2];
            } elseif (preg_match('/\bvalue\s*=\s*([^\s>]+)/i', $match[1], $valMatch)) {
                $optVal = $valMatch[1];
            }
            $hasInitialSelection = $optVal !== '';
        } elseif (preg_match('/<option\b([^>]*)>(.*?)<\/option>/is', $slotHtml, $match)) {
            $decodedLabel = trim(html_entity_decode(strip_tags($match[2]), ENT_QUOTES, 'UTF-8'));
            if ($decodedLabel !== '') {
                $initialLabel = $decodedLabel;
            }
            $optVal = '';
            if (preg_match('/\bvalue\s*=\s*(["\'])(.*?)\1/i', $match[1], $valMatch)) {
                $optVal = $valMatch[2];
            } elseif (preg_match('/\bvalue\s*=\s*([^\s>]+)/i', $match[1], $valMatch)) {
                $optVal = $valMatch[1];
            }
            $hasInitialSelection = $optVal !== '';
        }
    }

    $triggerInitialStateClass = $isFilter
        ? ($hasInitialSelection
            ? 'border-brand-200 bg-brand-50 text-neutral-900 font-medium'
            : 'border-neutral-200/80 bg-neutral-50 text-neutral-600')
        : (($isError ? 'border-red-600' : 'border-neutral-200') . ' ' . ($hasInitialSelection ? 'text-neutral-700' : 'text-neutral-400'));

    $wrapperAttrs = $attributes
        ->whereStartsWith(['x-model'])
        ->merge([
            'class' => trim(($isFilter ? 'w-full sm:w-44 sm:shrink-0' : 'w-full') . ' relative min-w-0 ' . $attributes->get('class', '')),
            'style' => $attributes->get('style'),
        ]);

    $nativeAttrs = $attributes
        ->except(['id', 'name', 'class', 'style', 'aria-invalid', 'aria-describedby'])
        ->filter(fn ($val, $key) => !str_starts_with($key, 'x-model'));
@endphp

<div
    {{ $wrapperAttrs }}
    x-data="jamesSelect({
        initialValue: @js($value === null ? '' : (string) $value),
        placeholder: @js($placeholder),
        searchableMode: @js($explicitSearchable),
        creatable: @js((bool) $creatable),
        isFilter: @js($isFilter),
        hasInitialError: @js((bool) $isError),
        maxLength: @js((int) $maxLength),
        selectId: @js($selectId),
    })"
    x-modelable="value"
    x-on:click.outside="if (open && !closing) close(false)"
    x-on:keydown.escape.stop.prevent="if (open && !closing) close(true)"
    x-on:keydown="handleKeydown($event)"
>
    @if ($creatable && $name)
        <input type="hidden" name="{{ $name }}" x-bind:value="value" x-bind:disabled="isDisabled" />
    @endif

    <select
        @if ($name && !$creatable) name="{{ $name }}" @endif
        id="{{ $selectId }}-native"
        x-ref="native"
        tabindex="-1"
        aria-hidden="true"
        class="select-native-hidden"
        style="position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0;pointer-events:none;"
        x-on:invalid.prevent="missing = true; show()"
        {{ $nativeAttrs }}
    >
        @if (is_array($groups))
            @if ($placeholder !== '' && $value === null)
                <option value="">{{ $placeholder }}</option>
            @endif
            @foreach ($groups as $groupLabel => $groupOptions)
                <optgroup label="{{ $groupLabel }}">
                    @foreach ($groupOptions as $optValue => $optLabel)
                        <option value="{{ $optValue }}" @selected($value !== null && (string) $value === (string) $optValue)>{{ $optLabel }}</option>
                    @endforeach
                </optgroup>
            @endforeach
        @elseif (is_array($options))
            @if ($placeholder !== '')
                <option value="">{{ $placeholder }}</option>
            @endif
            @foreach ($options as $optValue => $optLabel)
                <option value="{{ $optValue }}" @selected($value !== null && (string) $value === (string) $optValue)>{{ $optLabel }}</option>
            @endforeach
        @else
            {{ $slot }}
        @endif
    </select>

    <button
        type="button"
        id="{{ $selectId }}"
        x-ref="trigger"
        x-bind:disabled="isDisabled"
        aria-haspopup="listbox"
        aria-expanded="false"
        x-bind:aria-expanded="open"
        x-bind:aria-label="currentLabel()"
        aria-controls="{{ $selectId }}-list"
        x-bind:aria-invalid="missing || (!errorCleared && hasInitialError)"
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        class="{{ ($isFilter
            ? 'select-trigger flex h-10 sm:h-9 w-full min-w-0 items-center justify-between gap-2 rounded-lg border px-3 text-start text-sm outline-none disabled:cursor-not-allowed disabled:opacity-50 cursor-pointer transition-[background-color,border-color,color,box-shadow] motion-duration-quick'
            : 'select-trigger flex h-11 w-full min-w-0 items-center justify-between gap-3 rounded-xl border bg-white px-4 text-start text-sm shadow-xs outline-none disabled:cursor-not-allowed disabled:text-neutral-400 disabled:shadow-none disabled:opacity-60 cursor-pointer transition-[border-color,box-shadow,color] motion-duration-quick') . ' ' . $triggerInitialStateClass }}"
        @if ($isFilter)
            x-bind:class="{
                'border-accent bg-white text-neutral-900 ring-2 ring-accent/20': open,
                'border-brand-200 bg-brand-50 text-neutral-900 font-medium hover:border-brand-200': !open && hasSelection(),
                'border-neutral-200/80 bg-neutral-50 text-neutral-600 hover:border-neutral-300 hover:bg-neutral-100 hover:text-neutral-900': !open && !hasSelection(),
            }"
        @else
            x-bind:class="{
                'text-neutral-400': !hasSelection(),
                'text-neutral-700': hasSelection(),
                'border-red-600 ring-3 ring-red-600/15': missing,
                'border-red-600': !missing && !errorCleared && hasInitialError,
                'border-neutral-200 hover:border-neutral-300': !missing && (errorCleared || !hasInitialError),
            }"
        @endif
        x-on:click="open ? (closing ? (!isMobile && show()) : close(!isMobile)) : show()"
    >
        <span
            x-ref="labelViewport"
            x-bind:class="labelOverflows && !open ? 'select-label-fade' : ''"
            class="select-label-viewport block min-w-0 flex-1 overflow-hidden select-none"
        >
            <span
                x-ref="labelText"
                x-bind:class="labelOverflows && !open ? 'select-label-marquee' : ''"
                x-bind:style="'--select-label-distance: ' + labelScrollDistance"
                class="block w-max whitespace-nowrap"
                x-text="currentLabel()"
            >{{ $initialLabel }}</span>
        </span>
        <x-heroicon-m-chevron-down
            class="size-4 shrink-0 text-neutral-400 transition-transform motion-duration-quick"
            x-bind:class="open && !closing ? 'rotate-180' : ''"
        />
    </button>

    <div
        x-ref="panel"
        popover="manual"
        x-bind:data-direction="upwards ? 'up' : 'down'"
        x-bind:class="{ 'is-open': visible, 'is-closing': closing }"
        x-bind:style="panelStyle"
        class="select-panel z-50"
    >
        <div
            class="select-sheet-backdrop fixed inset-0 bg-neutral-950/50 touch-none overscroll-none md:hidden"
            data-sheet-backdrop
            aria-hidden="true"
            x-on:click.stop.prevent="close(false)"
        ></div>

        <div
            class="select-sheet-surface sheet-safe-bottom-sm md-sheet-reset-bottom relative z-10 flex w-full flex-col overflow-hidden rounded-t-2xl border border-neutral-200 bg-white shadow-lg md:rounded-xl"
            x-bind:role="isMobile ? 'dialog' : null"
            x-bind:aria-modal="isMobile ? 'true' : null"
            x-bind:aria-label="isMobile ? sheetTitle() : null"
            x-sheet-drag="{ media: '(max-width: 767px)', isOpen: () => open && !closing, dismiss: () => close(false, true) }"
        >
            <div data-sheet-handle class="shrink-0 border-b border-neutral-100 md:hidden">
                <div class="sheet-grabber" aria-hidden="true"></div>
                <div class="flex items-center justify-between gap-2 pb-1.5 pl-4 pr-1.5">
                    <span class="min-w-0 truncate text-sm font-semibold text-neutral-900" x-text="sheetTitle()"></span>
                    <button
                        type="button"
                        aria-label="Fechar"
                        class="inline-flex size-11 shrink-0 cursor-pointer items-center justify-center rounded-lg text-neutral-500 hover:bg-neutral-100 hover:text-neutral-900 active:scale-95 transition-colors motion-duration-quick"
                        x-on:click.stop.prevent="close(false)"
                    >
                        <x-heroicon-m-x-mark class="size-5" />
                    </button>
                </div>
            </div>

            <div
                x-ref="search"
                x-show="isSearchable"
                class="select-search flex shrink-0 items-center gap-2 border-b border-neutral-200 px-3.5 py-2.5 md:px-3 md:py-2"
                x-on:input="activeIndex = -1"
            >
                <x-heroicon-m-magnifying-glass class="size-5 shrink-0 text-neutral-400 md:size-4" />
                <input
                    x-ref="searchInput"
                    x-model="query"
                    type="text"
                    autocomplete="off"
                    :maxlength="maxLength"
                    :placeholder="creatable ? 'Buscar ou digitar nova opção…' : 'Buscar opção…'"
                    aria-label="Buscar opção"
                    role="combobox"
                    aria-autocomplete="list"
                    x-bind:aria-expanded="open"
                    aria-controls="{{ $selectId }}-list"
                    x-bind:aria-activedescendant="activeOptionId()"
                    class="w-full min-w-0 bg-transparent text-base md:text-sm text-neutral-900 placeholder:text-neutral-400 outline-none"
                />
            </div>

            <div
                id="{{ $selectId }}-list"
                x-ref="list"
                data-select-list
                role="listbox"
                tabindex="-1"
                x-bind:aria-activedescendant="activeOptionId()"
                x-bind:style="isMobile ? '' : ('max-height: ' + listMaxHeight)"
                class="select-options min-h-0 flex-1 overflow-y-auto overscroll-contain touch-pan-y p-1.5 md:p-1 outline-none"
            >
                <template x-for="(group, groupIdx) in filteredGroups()" :key="group.label || ('__ungrouped_' + groupIdx)">
                    <div :class="groupIdx === 0 ? '' : 'mt-1.5 border-t border-neutral-100 pt-1.5'">
                        <div
                            x-show="group.label"
                            class="px-3 py-1.5 md:px-2.5 md:py-1 text-xxs font-semibold uppercase tracking-wider text-neutral-400"
                            x-text="group.label"
                        ></div>
                        <template x-for="opt in group.items" :key="opt.key">
                            <button
                                type="button"
                                role="option"
                                tabindex="-1"
                                data-select-option
                                :id="opt.id"
                                :disabled="opt.disabled"
                                :aria-selected="String(value) === opt.value"
                                :class="{
                                    'bg-brand-50 text-brand-700 font-medium': activeKey === opt.key,
                                    'text-neutral-700 hover:bg-neutral-100': activeKey !== opt.key && !opt.disabled,
                                    'opacity-40 cursor-not-allowed text-neutral-400': opt.disabled,
                                }"
                                class="flex min-h-11 w-full min-w-0 select-none items-center justify-between gap-2 rounded-lg px-3 py-2.5 text-start text-sm outline-none cursor-pointer transition-colors motion-duration-quick md:min-h-0 md:px-2.5 md:py-1.5"
                                x-on:focus="activeKey = opt.key"
                                x-on:mouseenter="if (!opt.disabled && !isMobile) activeKey = opt.key"
                                x-on:click="if (!opt.disabled) choose(opt.value)"
                            >
                                <span class="min-w-0 whitespace-normal wrap-break-word" x-text="opt.label"></span>
                                <span class="flex size-5 shrink-0 items-center justify-center md:size-4">
                                    <x-heroicon-m-check
                                        class="size-5 text-accent md:size-4"
                                        x-show="String(value) === opt.value && !opt.isCreate"
                                    />
                                </span>
                            </button>
                        </template>
                    </div>
                </template>

                <button
                    type="button"
                    role="option"
                    tabindex="-1"
                    data-select-option
                    data-select-create
                    x-show="canCreate()"
                    x-cloak
                    :id="selectId + '-create'"
                    :aria-selected="String(value) === query.trim()"
                    :class="activeKey === '__create__' ? 'bg-brand-50 text-brand-700 font-medium' : 'text-neutral-700 hover:bg-neutral-100'"
                    class="flex min-h-11 w-full select-none items-center gap-2 rounded-lg px-3 py-2.5 text-start text-sm outline-none cursor-pointer transition-colors motion-duration-quick md:min-h-0 md:px-2.5 md:py-2"
                    x-on:focus="activeKey = '__create__'"
                    x-on:mouseenter="if (!isMobile) activeKey = '__create__'"
                    x-on:click="choose(query.trim())"
                >
                    <x-heroicon-m-plus class="size-5 shrink-0 text-accent md:size-4" />
                    <span class="min-w-0 wrap-break-word">Usar “<span x-text="query.trim()"></span>”</span>
                </button>

                <p
                    x-cloak
                    x-show="flatVisibleOptions().length === 0 && !canCreate()"
                    class="px-3 py-4 text-center text-sm text-neutral-500"
                    role="status"
                >{{ $empty }}</p>
            </div>
        </div>
    </div>

    <p x-cloak x-show="missing" class="mt-1.5 text-xs font-medium text-red-600" role="alert">Selecione uma opção.</p>
</div>
