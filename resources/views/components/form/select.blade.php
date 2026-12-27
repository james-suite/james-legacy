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
    x-on:click.outside="close(false)"
    x-on:keydown.escape.stop.prevent="if (open) close()"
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
        class="{{ $isFilter
            ? 'select-trigger flex w-full sm:w-auto min-w-0 items-center justify-between gap-2 rounded-md border-0 bg-transparent py-2 sm:py-1.5 pl-3 pr-2 text-start text-sm text-neutral-600 outline-none hover:bg-neutral-100 focus:bg-neutral-100 disabled:cursor-not-allowed disabled:opacity-50 cursor-pointer transition-[background-color,color] motion-duration-quick'
            : 'select-trigger flex h-11 w-full min-w-0 items-center justify-between gap-3 rounded-xl border bg-white px-4 text-start text-sm shadow-xs outline-none disabled:cursor-not-allowed disabled:text-neutral-400 disabled:shadow-none disabled:opacity-60 cursor-pointer transition-[border-color,box-shadow,color] motion-duration-quick' }}"
        @if ($isFilter)
            x-bind:class="hasSelection() ? 'text-neutral-900 font-medium' : 'text-neutral-600'"
        @else
            x-bind:class="{
                'text-neutral-400': !hasSelection(),
                'text-neutral-700': hasSelection(),
                'border-red-600 ring-3 ring-red-600/15': missing,
                'border-red-600': !missing && !errorCleared && hasInitialError,
                'border-neutral-200 hover:border-neutral-300': !missing && (errorCleared || !hasInitialError),
            }"
        @endif
        x-on:click="open ? close() : show()"
    >
        <span
            x-ref="labelViewport"
            x-bind:class="labelOverflows && !open ? 'select-label-fade' : ''"
            class="{{ $isFilter ? 'select-label-viewport block min-w-0 flex-1 sm:flex-none max-w-full sm:max-w-48 overflow-hidden' : 'select-label-viewport block min-w-0 flex-1 overflow-hidden' }}"
        >
            <span
                x-ref="labelText"
                x-bind:class="labelOverflows && !open ? 'select-label-marquee' : ''"
                x-bind:style="'--select-label-distance: ' + labelScrollDistance"
                class="block w-max whitespace-nowrap"
                x-text="currentLabel()"
            >{{ $placeholder }}</span>
        </span>
        <x-heroicon-m-chevron-down
            class="size-4 shrink-0 text-neutral-400 transition-transform motion-duration-quick"
            x-bind:class="open ? 'rotate-180' : ''"
        />
    </button>

    <div
        x-ref="panel"
        popover="manual"
        x-cloak
        x-show="open"
        x-transition.opacity.duration.100ms
        x-bind:style="panelStyle"
        class="select-panel z-50 overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-lg motion-reduce:transition-none"
    >
        <div
            x-ref="search"
            x-show="isSearchable"
            class="select-search flex items-center gap-2 border-b border-neutral-200 px-3 py-2"
            x-on:input="activeIndex = -1"
        >
            <x-heroicon-m-magnifying-glass class="size-4 shrink-0 text-neutral-400" />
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
                class="w-full min-w-0 bg-transparent text-sm text-neutral-900 placeholder:text-neutral-400 outline-none"
            />
        </div>

        <div
            id="{{ $selectId }}-list"
            x-ref="list"
            data-select-list
            role="listbox"
            tabindex="-1"
            x-bind:aria-activedescendant="activeOptionId()"
            x-bind:style="'max-height: ' + listMaxHeight"
            class="select-options overflow-y-auto p-1 outline-none"
        >
            <template x-for="(group, groupIdx) in filteredGroups()" :key="group.label || ('__ungrouped_' + groupIdx)">
                <div :class="groupIdx === 0 ? '' : 'mt-1.5 border-t border-neutral-100 pt-1.5'">
                    <div
                        x-show="group.label"
                        class="px-2.5 py-1 text-xxs font-semibold uppercase tracking-wider text-neutral-400"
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
                            class="flex w-full min-w-0 items-center justify-between gap-2 rounded-lg px-2.5 py-1.5 text-start text-sm outline-none cursor-pointer transition-colors motion-duration-quick"
                            x-on:focus="activeKey = opt.key"
                            x-on:mouseenter="if (!opt.disabled) activeKey = opt.key"
                            x-on:click="if (!opt.disabled) choose(opt.value)"
                        >
                            <span class="min-w-0 whitespace-normal wrap-break-word" x-text="opt.label"></span>
                            <span class="flex size-4 shrink-0 items-center justify-center">
                                <x-heroicon-m-check
                                    class="size-4 text-accent"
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
                class="flex w-full items-center gap-2 rounded-lg px-2.5 py-2 text-start text-sm outline-none cursor-pointer transition-colors motion-duration-quick"
                x-on:focus="activeKey = '__create__'"
                x-on:mouseenter="activeKey = '__create__'"
                x-on:click="choose(query.trim())"
            >
                <x-heroicon-m-plus class="size-4 shrink-0 text-accent" />
                <span class="min-w-0 wrap-break-word">Usar “<span x-text="query.trim()"></span>”</span>
            </button>

            <p
                x-cloak
                x-show="flatVisibleOptions().length === 0 && !canCreate()"
                class="px-3 py-3 text-center text-sm text-neutral-500"
                role="status"
            >{{ $empty }}</p>
        </div>
    </div>

    <p x-cloak x-show="missing" class="mt-1.5 text-xs font-medium text-red-600" role="alert">Selecione uma opção.</p>
</div>
