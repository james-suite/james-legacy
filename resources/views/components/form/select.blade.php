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
        class="sr-only"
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
        @if (!$isFilter)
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
            class="select-label-viewport block min-w-0 flex-1 overflow-hidden"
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

@once
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('jamesSelect', ({
        initialValue,
        placeholder,
        searchableMode,
        creatable,
        isFilter,
        hasInitialError,
        maxLength,
        selectId,
    }) => ({
        value: String(initialValue ?? ''),
        placeholder,
        searchableMode,
        creatable,
        isFilter,
        hasInitialError,
        maxLength,
        selectId,
        query: '',
        open: false,
        upwards: false,
        panelStyle: '',
        listMaxHeight: '15rem',
        repositionHandler: null,
        activeKey: '',
        activeIndex: -1,
        missing: false,
        errorCleared: false,
        isDisabled: false,
        labelOverflows: false,
        labelScrollDistance: '0px',
        labelResizeObserver: null,
        optionsObserver: null,
        items: [],

        get isSearchable() {
            if (this.creatable || this.searchableMode === true) {
                return true;
            }
            if (this.searchableMode === false) {
                return false;
            }
            return this.items.filter((item) => item.value !== '').length >= 8;
        },

        init() {
            this.syncOptionsFromNative();
            this.isDisabled = Boolean(this.$refs.native?.disabled);

            if (this.value === '' && this.$refs.native && this.$refs.native.value !== '') {
                this.value = String(this.$refs.native.value);
            } else if (this.$refs.native && this.value !== '' && !this.creatable) {
                this.$refs.native.value = String(this.value);
            }

            this.$watch('value', (next) => {
                this.missing = false;
                this.errorCleared = true;
                if (this.$refs.native && !this.creatable) {
                    const target = String(next ?? '');
                    if (this.$refs.native.value !== target) {
                        this.$refs.native.value = target;
                    }
                }
                this.measureLabel();
            });

            this.$watch('query', () => {
                this.activeKey = '';
                this.activeIndex = -1;
            });

            this.$nextTick(() => {
                if (this.$refs.native) {
                    this.optionsObserver = new MutationObserver(() => {
                        this.isDisabled = Boolean(this.$refs.native?.disabled);
                        this.syncOptionsFromNative();
                        this.measureLabel();
                    });
                    this.optionsObserver.observe(this.$refs.native, {
                        childList: true,
                        subtree: true,
                        attributes: true,
                        attributeFilter: ['disabled', 'selected', 'value'],
                    });
                }

                if (this.$refs.labelViewport && this.$refs.labelText && typeof ResizeObserver !== 'undefined') {
                    this.labelResizeObserver = new ResizeObserver(() => this.measureLabel());
                    this.labelResizeObserver.observe(this.$refs.labelViewport);
                    this.labelResizeObserver.observe(this.$refs.labelText);
                }

                this.measureLabel();
            });
        },

        destroy() {
            this.detachPositionListeners();
            try { this.$refs.panel?.hidePopover?.(); } catch {}
            this.optionsObserver?.disconnect();
            this.labelResizeObserver?.disconnect();
        },

        syncOptionsFromNative() {
            const native = this.$refs.native;
            if (!native) {
                this.items = [];
                return;
            }

            const collected = [];
            let idx = 0;

            const pushOption = (el, groupLabel) => {
                collected.push({
                    key: `${idx}-${el.value}`,
                    id: `${this.selectId}-opt-${idx}`,
                    value: String(el.value),
                    label: (el.textContent || el.label || el.value).trim(),
                    disabled: Boolean(el.disabled),
                    group: groupLabel,
                });
                idx++;
            };

            for (const child of native.children) {
                if (child.tagName === 'OPTGROUP') {
                    const groupLabel = child.getAttribute('label') || '';
                    for (const opt of child.children) {
                        if (opt.tagName === 'OPTION') {
                            pushOption(opt, groupLabel);
                        }
                    }
                } else if (child.tagName === 'OPTION') {
                    pushOption(child, '');
                }
            }

            this.items = collected;
        },

        normalize(text) {
            return String(text || '')
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLocaleLowerCase('pt-BR');
        },

        matches(label) {
            const q = this.normalize(this.query.trim());
            if (!q) {
                return true;
            }
            return this.normalize(label).includes(q);
        },

        filteredGroups() {
            const groups = [];
            const map = new Map();

            for (const item of this.items) {
                if (!this.matches(item.label)) {
                    continue;
                }
                const key = item.group || '';
                if (!map.has(key)) {
                    const entry = { label: key, items: [] };
                    map.set(key, entry);
                    groups.push(entry);
                }
                map.get(key).items.push(item);
            }

            return groups;
        },

        canCreate() {
            if (!this.creatable) {
                return false;
            }
            const trimmed = this.query.trim();
            if (!trimmed) {
                return false;
            }
            const normalized = this.normalize(trimmed);
            return !this.items.some(
                (item) => this.normalize(item.value) === normalized || this.normalize(item.label) === normalized
            );
        },

        flatVisibleOptions() {
            const enabled = this.items.filter((item) => !item.disabled && this.matches(item.label));
            return enabled;
        },

        allSelectableEntries() {
            const entries = this.flatVisibleOptions().map((item) => ({
                key: item.key,
                id: item.id,
                value: item.value,
                isCreate: false,
            }));
            if (this.canCreate()) {
                entries.push({
                    key: '__create__',
                    id: `${this.selectId}-create`,
                    value: this.query.trim(),
                    isCreate: true,
                });
            }
            return entries;
        },

        hasSelection() {
            return this.value !== '' && this.value !== null && this.value !== undefined;
        },

        currentLabel() {
            const found = this.items.find((item) => item.value === String(this.value ?? ''));
            if (found) {
                return found.label;
            }
            if (this.creatable && this.hasSelection()) {
                return String(this.value);
            }
            return this.placeholder;
        },

        activeOptionId() {
            const entry = this.allSelectableEntries().find((e) => e.key === this.activeKey);
            return entry ? entry.id : '';
        },

        measureLabel() {
            this.$nextTick(() => {
                const viewport = this.$refs.labelViewport;
                const text = this.$refs.labelText;
                if (!viewport || !text) {
                    return;
                }
                const range = document.createRange();
                range.selectNodeContents(text);
                const textWidth = range.getBoundingClientRect().width;
                const distance = Math.ceil(Math.max(0, textWidth - viewport.clientWidth));
                this.labelOverflows = distance > 1;
                this.labelScrollDistance = `-${distance}px`;
            });
        },

        positionPanel() {
            const trigger = this.$refs.trigger;
            if (!trigger) {
                return;
            }
            const rect = trigger.getBoundingClientRect();
            const gap = 4;
            const margin = 12;
            const viewportHeight = window.innerHeight;
            const viewportWidth = window.innerWidth;
            const spaceBelow = Math.max(0, viewportHeight - rect.bottom - margin - gap);
            const spaceAbove = Math.max(0, rect.top - margin - gap);
            const searchHeight = this.isSearchable && this.$refs.search ? this.$refs.search.offsetHeight + 8 : 0;
            this.upwards = spaceBelow < 240 && spaceAbove > spaceBelow;
            const available = this.upwards ? spaceAbove : spaceBelow;
            const maxList = Math.max(120, Math.min(280, available - searchHeight - 12));
            this.listMaxHeight = `${maxList}px`;
            const minWidth = this.isFilter ? Math.max(rect.width, 220) : rect.width;
            const width = Math.min(minWidth, viewportWidth - 16);
            const left = Math.max(8, Math.min(rect.left, viewportWidth - width - 8));

            if (this.upwards) {
                const bottom = Math.max(margin, viewportHeight - rect.top + gap);
                this.panelStyle = `position: fixed; left: ${left}px; width: ${width}px; bottom: ${bottom}px; top: auto;`;
            } else {
                const top = Math.max(margin, rect.bottom + gap);
                this.panelStyle = `position: fixed; left: ${left}px; width: ${width}px; top: ${top}px; bottom: auto;`;
            }
        },

        attachPositionListeners() {
            this.detachPositionListeners();
            this.repositionHandler = () => {
                if (this.open) {
                    this.positionPanel();
                }
            };
            window.addEventListener('resize', this.repositionHandler, { passive: true });
            window.addEventListener('scroll', this.repositionHandler, { passive: true, capture: true });
        },

        detachPositionListeners() {
            if (!this.repositionHandler) {
                return;
            }
            window.removeEventListener('resize', this.repositionHandler);
            window.removeEventListener('scroll', this.repositionHandler, { capture: true });
            this.repositionHandler = null;
        },

        show() {
            if (this.isDisabled) {
                return;
            }
            this.syncOptionsFromNative();
            this.positionPanel();
            this.open = true;

            this.$nextTick(() => {
                try {
                    if (this.$refs.panel && typeof this.$refs.panel.showPopover === 'function' && !this.$refs.panel.matches(':popover-open')) {
                        this.$refs.panel.showPopover();
                    }
                } catch {}

                this.positionPanel();
                this.attachPositionListeners();

                const entries = this.allSelectableEntries();
                const selectedIdx = entries.findIndex((e) => e.value === String(this.value ?? ''));
                this.activeIndex = selectedIdx;
                this.activeKey = selectedIdx >= 0 ? entries[selectedIdx].key : '';

                const focusTarget = this.isSearchable ? this.$refs.searchInput : this.$refs.list;
                requestAnimationFrame(() => {
                    this.positionPanel();
                    focusTarget?.focus?.({ preventScroll: true });
                    if (selectedIdx >= 0) {
                        const el = document.getElementById(entries[selectedIdx].id);
                        el?.scrollIntoView({ block: 'nearest' });
                    }
                });
            });
        },

        close(refocus = true) {
            this.detachPositionListeners();
            try {
                if (this.$refs.panel && typeof this.$refs.panel.hidePopover === 'function' && this.$refs.panel.matches(':popover-open')) {
                    this.$refs.panel.hidePopover();
                }
            } catch {}
            this.open = false;
            this.query = '';
            if (refocus) {
                this.$refs.trigger?.focus?.();
            }
        },

        move(direction) {
            if (!this.open) {
                this.show();
                return;
            }
            const entries = this.allSelectableEntries();
            if (!entries.length) {
                return;
            }
            const currentIdx = entries.findIndex((e) => e.key === this.activeKey);
            const nextIdx = currentIdx === -1
                ? (direction > 0 ? 0 : entries.length - 1)
                : Math.max(0, Math.min(currentIdx + direction, entries.length - 1));
            this.moveTo(nextIdx);
        },

        moveTo(index) {
            const entries = this.allSelectableEntries();
            if (!entries.length) {
                return;
            }
            const clamped = Math.max(0, Math.min(index, entries.length - 1));
            const entry = entries[clamped];
            this.activeIndex = clamped;
            this.activeKey = entry.key;
            this.$nextTick(() => {
                const el = document.getElementById(entry.id);
                el?.scrollIntoView({ block: 'nearest' });
            });
        },

        choose(rawValue) {
            const next = String(rawValue ?? '');
            this.value = next;
            this.missing = false;
            this.errorCleared = true;

            if (this.$refs.native) {
                if (!this.creatable) {
                    this.$refs.native.value = next;
                }
                this.$refs.native.dispatchEvent(new Event('input', { bubbles: true }));
                this.$refs.native.dispatchEvent(new Event('change', { bubbles: true }));
            }

            this.close(true);
        },

        chooseActive() {
            const entries = this.allSelectableEntries();
            const target = entries.find((e) => e.key === this.activeKey) ?? entries[0];
            if (target) {
                this.choose(target.value);
            }
        },

        handleKeydown(event) {
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                this.move(1);
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                this.move(-1);
            } else if (event.key === 'Home' && this.open && event.target !== this.$refs.searchInput) {
                event.preventDefault();
                this.moveTo(0);
            } else if (event.key === 'End' && this.open && event.target !== this.$refs.searchInput) {
                event.preventDefault();
                this.moveTo(this.allSelectableEntries().length - 1);
            } else if (event.key === ' ' && !this.open && event.target === this.$refs.trigger) {
                event.preventDefault();
                this.show();
            } else if (event.key === 'Enter' && this.open) {
                event.preventDefault();
                event.stopPropagation();
                this.chooseActive();
            } else if (event.key === 'Tab' && this.open) {
                this.close(false);
            }
        },
    }));
});
</script>
@endonce
