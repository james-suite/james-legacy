export default function jamesSelect({
    initialValue,
    placeholder,
    searchableMode,
    creatable,
    isFilter,
    hasInitialError,
    maxLength,
    selectId,
}) {
    return {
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
        visible: false,
        closing: false,
        closeTimer: null,
        transitionGen: 0,
        upwards: false,
        panelStyle: '',
        listMaxHeight: '15rem',
        isMobile: false,
        bodyScrollLocked: false,
        prevBodyOverflow: '',
        prevHtmlOverflow: '',
        prevHtmlOverscroll: '',
        repositionHandler: null,
        viewportHandler: null,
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

            if (this.value === '' && this.$refs.native) {
                const explicitSelected = this.$refs.native.querySelector('option[selected]');
                if (explicitSelected) {
                    this.value = String(explicitSelected.value);
                }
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
                if (this.value === '' && this.$refs.native && !this.creatable && this.$refs.native.value !== '') {
                    this.value = String(this.$refs.native.value);
                }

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
            clearTimeout(this.closeTimer);
            this.detachPositionListeners();
            this.unlockBodyScroll();
            try {
                this.$refs.panel?.hidePopover?.();
            } catch {}
            this.optionsObserver?.disconnect();
            this.labelResizeObserver?.disconnect();
        },

        detectMobile() {
            return typeof window !== 'undefined' && window.matchMedia('(max-width: 767px)').matches;
        },

        closeDuration() {
            if (typeof window !== 'undefined' && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                return 100;
            }
            return this.isMobile ? 240 : 200;
        },

        sheetTitle() {
            const emptyOption = this.items.find((item) => item.value === '');
            if (this.isFilter && emptyOption?.label) {
                return emptyOption.label;
            }
            if (this.placeholder && this.placeholder !== 'Filtrar...') {
                return this.placeholder;
            }
            return emptyOption?.label || 'Selecionar opção';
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
            return this.items.filter((item) => !item.disabled && this.matches(item.label));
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

        updateViewportVars() {
            const panel = this.$refs.panel;
            if (!panel) {
                return;
            }
            if (!this.isMobile || typeof window === 'undefined' || !window.visualViewport) {
                panel.style.removeProperty('--select-vv-height');
                panel.style.removeProperty('--select-vv-top');
                return;
            }
            const vv = window.visualViewport;
            panel.style.setProperty('--select-vv-height', `${Math.round(vv.height)}px`);
            panel.style.setProperty('--select-vv-top', `${Math.round(vv.offsetTop)}px`);
        },

        lockBodyScroll() {
            if (!this.isMobile || this.bodyScrollLocked || typeof document === 'undefined') {
                return;
            }
            this.prevBodyOverflow = document.body.style.overflow;
            this.prevHtmlOverflow = document.documentElement.style.overflow;
            this.prevHtmlOverscroll = document.documentElement.style.overscrollBehavior;
            document.documentElement.style.overflow = 'hidden';
            document.body.style.overflow = 'hidden';
            document.documentElement.style.overscrollBehavior = 'none';
            this.bodyScrollLocked = true;
        },

        unlockBodyScroll() {
            if (!this.bodyScrollLocked || typeof document === 'undefined') {
                return;
            }
            document.documentElement.style.overflow = this.prevHtmlOverflow ?? '';
            document.body.style.overflow = this.prevBodyOverflow ?? '';
            document.documentElement.style.overscrollBehavior = this.prevHtmlOverscroll ?? '';
            this.bodyScrollLocked = false;
        },

        positionPanel() {
            if (this.isMobile) {
                this.panelStyle = '';
                this.updateViewportVars();
                return;
            }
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
            const triggerCenterX = rect.left + (rect.width || 0) / 2;
            const originX = Math.round(Math.max(16, Math.min(width - 16, triggerCenterX - left)));
            const originY = this.upwards ? '100%' : '0%';
            const originVars = `--select-origin-x: ${originX}px; --select-origin-y: ${originY};`;

            if (this.upwards) {
                const bottom = Math.max(margin, viewportHeight - rect.top + gap);
                this.panelStyle = `position: fixed; left: ${left}px; width: ${width}px; bottom: ${bottom}px; top: auto; ${originVars}`;
            } else {
                const top = Math.max(margin, rect.bottom + gap);
                this.panelStyle = `position: fixed; left: ${left}px; width: ${width}px; top: ${top}px; bottom: auto; ${originVars}`;
            }
        },

        attachPositionListeners() {
            this.detachPositionListeners();
            this.repositionHandler = (event) => {
                if (!this.open || this.closing) {
                    return;
                }
                const nextMobile = this.detectMobile();
                if (nextMobile !== this.isMobile) {
                    this.isMobile = nextMobile;
                    if (this.isMobile) {
                        this.lockBodyScroll();
                    } else {
                        this.unlockBodyScroll();
                    }
                    this.positionPanel();
                    return;
                }
                if (this.isMobile) {
                    this.updateViewportVars();
                    return;
                }
                if (event?.type === 'scroll' && this.$refs.panel?.contains(event.target)) {
                    return;
                }
                const rect = this.$refs.trigger?.getBoundingClientRect();
                if (rect && (rect.bottom < 0 || rect.top > window.innerHeight)) {
                    this.close(false);
                    return;
                }
                this.positionPanel();
            };
            this.viewportHandler = () => {
                if (this.open && !this.closing) {
                    this.updateViewportVars();
                }
            };
            window.addEventListener('resize', this.repositionHandler, { passive: true });
            window.addEventListener('scroll', this.repositionHandler, { passive: true, capture: true });
            if (window.visualViewport) {
                window.visualViewport.addEventListener('resize', this.viewportHandler, { passive: true });
                window.visualViewport.addEventListener('scroll', this.viewportHandler, { passive: true });
            }
        },

        detachPositionListeners() {
            if (this.repositionHandler) {
                window.removeEventListener('resize', this.repositionHandler);
                window.removeEventListener('scroll', this.repositionHandler, { capture: true });
                this.repositionHandler = null;
            }
            if (this.viewportHandler && window.visualViewport) {
                window.visualViewport.removeEventListener('resize', this.viewportHandler);
                window.visualViewport.removeEventListener('scroll', this.viewportHandler);
                this.viewportHandler = null;
            }
        },

        show() {
            if (this.isDisabled) {
                return;
            }
            const gen = ++this.transitionGen;
            clearTimeout(this.closeTimer);

            if (this.open && this.closing) {
                this.closing = false;
                this.isMobile = this.detectMobile();
                this.lockBodyScroll();
                this.positionPanel();
                this.attachPositionListeners();
                this.visible = true;
                const focusTarget = this.isMobile || !this.isSearchable ? this.$refs.list : this.$refs.searchInput;
                requestAnimationFrame(() => {
                    if (gen === this.transitionGen && this.open && !this.closing) {
                        focusTarget?.focus?.({ preventScroll: true });
                    }
                });
                return;
            }

            if (this.open) {
                return;
            }

            this.closing = false;
            this.visible = false;
            this.isMobile = this.detectMobile();
            this.syncOptionsFromNative();
            this.positionPanel();
            this.lockBodyScroll();
            this.open = true;

            this.$nextTick(() => {
                if (gen !== this.transitionGen || !this.open || this.closing) {
                    return;
                }
                try {
                    if (
                        this.$refs.panel &&
                        typeof this.$refs.panel.showPopover === 'function' &&
                        !this.$refs.panel.matches(':popover-open')
                    ) {
                        this.$refs.panel.showPopover();
                    }
                } catch {}

                // Commit hidden starting frame before toggling .is-open so CSS transitions run on first open.
                void this.$refs.panel?.offsetHeight;
                this.positionPanel();
                this.attachPositionListeners();

                const entries = this.allSelectableEntries();
                const selectedIdx = entries.findIndex((e) => e.value === String(this.value ?? ''));
                this.activeIndex = selectedIdx;
                this.activeKey = selectedIdx >= 0 ? entries[selectedIdx].key : '';

                const focusTarget = this.isMobile || !this.isSearchable ? this.$refs.list : this.$refs.searchInput;
                requestAnimationFrame(() => {
                    if (gen !== this.transitionGen || !this.open || this.closing) {
                        return;
                    }
                    this.positionPanel();
                    this.visible = true;
                    focusTarget?.focus?.({ preventScroll: true });
                    if (selectedIdx >= 0) {
                        const el = document.getElementById(entries[selectedIdx].id);
                        el?.scrollIntoView({ block: 'nearest' });
                    }
                });
            });
        },

        finishClose(refocus = true, gen = this.transitionGen) {
            if (gen !== this.transitionGen) {
                return;
            }
            try {
                if (
                    this.$refs.panel &&
                    typeof this.$refs.panel.hidePopover === 'function' &&
                    this.$refs.panel.matches(':popover-open')
                ) {
                    this.$refs.panel.hidePopover();
                }
            } catch {}
            this.unlockBodyScroll();
            this.$refs.panel?.style.removeProperty('--select-vv-height');
            this.$refs.panel?.style.removeProperty('--select-vv-top');
            this.open = false;
            this.visible = false;
            this.closing = false;
            this.query = '';
            if (refocus) {
                this.$refs.trigger?.focus?.({ preventScroll: true });
            }
        },

        close(refocus = true) {
            if (!this.open || this.closing) {
                return;
            }
            const gen = ++this.transitionGen;
            this.detachPositionListeners();
            this.closing = true;
            this.visible = false;
            clearTimeout(this.closeTimer);
            const duration = this.closeDuration();
            this.closeTimer = setTimeout(() => this.finishClose(refocus, gen), duration);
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
            const nextIdx =
                currentIdx === -1
                    ? direction > 0
                        ? 0
                        : entries.length - 1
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
                if (!this.creatable && this.$refs.native.value !== this.value) {
                    this.value = String(this.$refs.native.value);
                }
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
    };
}
