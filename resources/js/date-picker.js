const MONTHS_FULL = [
    'Janeiro',
    'Fevereiro',
    'Março',
    'Abril',
    'Maio',
    'Junho',
    'Julho',
    'Agosto',
    'Setembro',
    'Outubro',
    'Novembro',
    'Dezembro',
];

const MONTHS_SHORT = ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'];
const WEEKDAYS = ['Do', 'Se', 'Te', 'Qu', 'Qi', 'Se', 'Sá'];
const WEEKDAYS_FULL = ['Domingo', 'Segunda-feira', 'Terça-feira', 'Quarta-feira', 'Quinta-feira', 'Sexta-feira', 'Sábado'];

function pad2(n) {
    return String(n).padStart(2, '0');
}

function toIso(year, monthIndex, day) {
    return `${year}-${pad2(monthIndex + 1)}-${pad2(day)}`;
}

function parseIso(iso) {
    if (!iso || typeof iso !== 'string') {
        return null;
    }
    const match = iso.match(/^(\d{4})-(\d{2})-(\d{2})$/);
    if (!match) {
        return null;
    }
    const year = Number(match[1]);
    const month = Number(match[2]) - 1;
    const day = Number(match[3]);
    if (month < 0 || month > 11 || day < 1 || day > 31) {
        return null;
    }
    return { year, month, day };
}

function monthKey(year, month) {
    return year * 12 + month;
}

function addMonths(year, month, delta) {
    const d = new Date(year, month + delta, 1);
    return { year: d.getFullYear(), month: d.getMonth() };
}

function resolveInitialMonths(mode, initialValue, initialStart, initialEnd) {
    const now = new Date();
    if (mode !== 'range') {
        const parsed = parseIso(initialValue);
        const left = parsed ? { year: parsed.year, month: parsed.month } : { year: now.getFullYear(), month: now.getMonth() };
        return { left, right: addMonths(left.year, left.month, 1) };
    }

    const startParsed = parseIso(initialStart);
    const endParsed = parseIso(initialEnd);

    if (startParsed && endParsed) {
        const sKey = monthKey(startParsed.year, startParsed.month);
        const eKey = monthKey(endParsed.year, endParsed.month);
        if (sKey < eKey) {
            return {
                left: { year: startParsed.year, month: startParsed.month },
                right: { year: endParsed.year, month: endParsed.month },
            };
        }
        const left = { year: startParsed.year, month: startParsed.month };
        return { left, right: addMonths(left.year, left.month, 1) };
    }

    const anchor = startParsed || endParsed;
    const left = anchor ? { year: anchor.year, month: anchor.month } : { year: now.getFullYear(), month: now.getMonth() };
    return { left, right: addMonths(left.year, left.month, 1) };
}

function todayIso() {
    const now = new Date();
    return toIso(now.getFullYear(), now.getMonth(), now.getDate());
}

function addDaysIso(iso, delta) {
    const parsed = parseIso(iso);
    if (!parsed) {
        return todayIso();
    }
    const date = new Date(parsed.year, parsed.month, parsed.day + delta);
    return toIso(date.getFullYear(), date.getMonth(), date.getDate());
}

function diffDaysInclusive(startIso, endIso) {
    const s = parseIso(startIso);
    const e = parseIso(endIso);
    if (!s || !e) {
        return 0;
    }
    const startUtc = Date.UTC(s.year, s.month, s.day);
    const endUtc = Date.UTC(e.year, e.month, e.day);
    return Math.round(Math.abs(endUtc - startUtc) / 86400000) + 1;
}

function formatBr(iso) {
    const parsed = parseIso(iso);
    if (!parsed) {
        return '';
    }
    return `${pad2(parsed.day)}/${pad2(parsed.month + 1)}/${parsed.year}`;
}

function formatBrLong(iso) {
    const parsed = parseIso(iso);
    if (!parsed) {
        return '';
    }
    const date = new Date(parsed.year, parsed.month, parsed.day);
    const weekday = WEEKDAYS_FULL[date.getDay()];
    const month = MONTHS_FULL[parsed.month].toLowerCase();
    return `${weekday}, ${pad2(parsed.day)} de ${month} de ${parsed.year}`;
}

function isValidCalendarDate(year, month, day) {
    if (year < 1000 || year > 9999 || month < 1 || month > 12 || day < 1 || day > 31) {
        return false;
    }
    const date = new Date(year, month - 1, day);
    return date.getFullYear() === year && date.getMonth() === month - 1 && date.getDate() === day;
}

function parseBrDate(input) {
    if (!input || typeof input !== 'string') {
        return null;
    }
    const trimmed = input.trim();
    const isoParsed = parseIso(trimmed);
    if (isoParsed && isValidCalendarDate(isoParsed.year, isoParsed.month + 1, isoParsed.day)) {
        return toIso(isoParsed.year, isoParsed.month, isoParsed.day);
    }

    const match = trimmed.match(/^(\d{1,2})[\/.-](\d{1,2})[\/.-](\d{2}|\d{4})$/);
    if (!match) {
        return null;
    }

    const day = Number(match[1]);
    const month = Number(match[2]);
    let year = Number(match[3]);
    if (match[3].length === 2) {
        year += year >= 70 ? 1900 : 2000;
    }

    if (!isValidCalendarDate(year, month, day)) {
        return null;
    }

    return toIso(year, month - 1, day);
}

function presetBounds(preset) {
    const today = todayIso();
    const parsed = parseIso(today);

    if (preset === 'today') {
        return { start: today, end: today };
    }
    if (preset === 'yesterday') {
        const yesterday = addDaysIso(today, -1);
        return { start: yesterday, end: yesterday };
    }
    if (preset === 'last_7') {
        return { start: addDaysIso(today, -6), end: today };
    }
    if (preset === 'last_30') {
        return { start: addDaysIso(today, -29), end: today };
    }
    if (preset === 'this_month' && parsed) {
        const lastDay = new Date(parsed.year, parsed.month + 1, 0).getDate();
        return {
            start: toIso(parsed.year, parsed.month, 1),
            end: toIso(parsed.year, parsed.month, lastDay),
        };
    }
    if (preset === 'last_month' && parsed) {
        const prev = new Date(parsed.year, parsed.month - 1, 1);
        const lastDay = new Date(prev.getFullYear(), prev.getMonth() + 1, 0).getDate();
        return {
            start: toIso(prev.getFullYear(), prev.getMonth(), 1),
            end: toIso(prev.getFullYear(), prev.getMonth(), lastDay),
        };
    }
    return null;
}

export default function jamesDatePicker({
    mode = 'single',
    initialValue = '',
    initialStart = '',
    initialEnd = '',
    placeholder = 'dd/mm/aaaa',
    titleStart = 'Data inicial',
    titleEnd = 'Data final',
    hasInitialError = false,
    allowSingleDay = true,
    defaultSelectionMode = 'range',
}) {
    const initialMonths = resolveInitialMonths(mode, initialValue, initialStart, initialEnd);

    return {
        mode,
        allowSingleDay,
        defaultSelectionMode,
        selectionMode: defaultSelectionMode === 'single' ? 'single' : 'range',
        value: String(initialValue ?? ''),
        typingMode: false,
        segDay: '',
        segMonth: '',
        segYear: '',
        typedTouched: false,
        startValue: String(initialStart ?? ''),
        endValue: String(initialEnd ?? ''),
        hoverDate: '',
        focusedIso: '',
        placeholder,
        titleStart,
        titleEnd,
        hasInitialError,
        errorCleared: false,
        missing: false,
        isDisabled: false,
        isMobile: false,
        keyboardOpen: false,
        bodyScrollLocked: false,
        prevBodyOverflow: '',
        snapshotStart: '',
        snapshotEnd: '',
        hasPendingChanges: false,
        closing: false,
        closeTimer: null,
        open: false,
        visible: false,
        ready: false,
        upwards: false,
        panelStyle: '',
        repositionHandler: null,
        disabledObserver: null,
        viewYear: initialMonths.left.year,
        viewMonth: initialMonths.left.month,
        viewMode: 'days',
        navDirection: '',
        rightYear: initialMonths.right.year,
        rightMonth: initialMonths.right.month,
        rightViewMode: 'days',
        rightNavDirection: '',
        weekdays: WEEKDAYS,
        monthsShort: MONTHS_SHORT,

        init() {
            const observed = this.mode === 'range' ? this.$refs.nativeStart : this.$refs.native;
            this.isDisabled = Boolean(observed?.disabled);

            this.$watch('value', (next) => {
                if (this.mode !== 'single') {
                    return;
                }
                this.missing = false;
                this.errorCleared = true;
                if (this.$refs.native && this.$refs.native.value !== String(next ?? '')) {
                    this.$refs.native.value = String(next ?? '');
                }
            });

            this.$nextTick(() => {
                if (this.mode === 'single' && this.value === '' && this.$refs.native?.value) {
                    this.value = String(this.$refs.native.value);
                }
                if (observed) {
                    this.disabledObserver = new MutationObserver(() => {
                        this.isDisabled = Boolean(observed.disabled);
                        if (this.isDisabled && this.open) {
                            this.close(false);
                        }
                    });
                    this.disabledObserver.observe(observed, {
                        attributes: true,
                        attributeFilter: ['disabled'],
                    });
                }
            });
        },

        destroy() {
            clearTimeout(this.closeTimer);
            this.detachPositionListeners();
            this.unlockBodyScroll();
            try {
                this.$refs.panel?.hidePopover?.();
            } catch {}
            this.disabledObserver?.disconnect();
        },

        get displayValue() {
            return formatBr(this.value) || this.placeholder;
        },

        get displayStart() {
            return formatBr(this.startValue) || this.titleStart;
        },

        get displayEnd() {
            return formatBr(this.endValue) || this.titleEnd;
        },

        get hasValue() {
            if (this.mode === 'range') {
                return Boolean(this.startValue || this.endValue);
            }
            return Boolean(this.value);
        },

        get leftGridMotionClass() {
            if (this.navDirection === 'next') {
                return 'date-grid-slide-next';
            }
            if (this.navDirection === 'prev') {
                return 'date-grid-slide-prev';
            }
            return '';
        },

        get rightGridMotionClass() {
            if (this.rightNavDirection === 'next') {
                return 'date-grid-slide-next';
            }
            if (this.rightNavDirection === 'prev') {
                return 'date-grid-slide-prev';
            }
            return '';
        },

        get gridMotionClass() {
            return this.leftGridMotionClass;
        },

        get isSingleDaySelection() {
            return this.mode === 'range' && this.allowSingleDay && this.selectionMode === 'single';
        },

        get isSameDayRange() {
            return this.mode === 'range' && Boolean(this.startValue) && this.startValue === this.endValue;
        },

        get rangeSummary() {
            if (this.isSingleDaySelection) {
                return !this.startValue ? 'Selecione um dia' : `${formatBr(this.startValue)} · Dia único`;
            }
            if (!this.startValue) {
                return 'Selecione o início e o fim';
            }
            if (!this.endValue && !this.hoverDate) {
                return `${formatBr(this.startValue)} → Selecione a data final`;
            }
            const { start, end } = this.effectiveRangeBounds();
            if (start === end) {
                return `${formatBr(start)} · 1 dia`;
            }
            const days = diffDaysInclusive(start, end);
            const label = days === 1 ? '1 dia' : `${days} dias`;
            return `${formatBr(start)} → ${formatBr(end)} · ${label}`;
        },

        setSelectionMode(nextMode) {
            if (
                this.mode !== 'range' ||
                !this.allowSingleDay ||
                (nextMode !== 'single' && nextMode !== 'range') ||
                nextMode === this.selectionMode
            ) {
                return;
            }
            this.selectionMode = nextMode;
            this.hoverDate = '';
            if (nextMode === 'single' && this.startValue) {
                if (this.endValue && this.endValue !== this.startValue) {
                    const parsed = parseIso(this.startValue);
                    if (parsed) {
                        this.viewYear = parsed.year;
                        this.viewMonth = parsed.month;
                    }
                }
            } else if (nextMode === 'range') {
                this.syncRightAfterLeft();
            }
            this.$nextTick(() => this.positionPanel());
        },

        isPresetActive(preset) {
            if (this.mode !== 'range' || !this.startValue || !this.endValue) {
                return false;
            }
            const bounds = presetBounds(preset);
            if (!bounds) {
                return false;
            }
            return this.startValue === bounds.start && this.endValue === bounds.end;
        },

        triggerSlide(direction, side = 'left') {
            if (side === 'right') {
                this.rightNavDirection = '';
                requestAnimationFrame(() => {
                    this.rightNavDirection = direction;
                });
                return;
            }
            this.navDirection = '';
            requestAnimationFrame(() => {
                this.navDirection = direction;
            });
        },

        syncRightAfterLeft() {
            if (this.mode !== 'range') {
                return;
            }
            if (monthKey(this.viewYear, this.viewMonth) >= monthKey(this.rightYear, this.rightMonth)) {
                const next = addMonths(this.viewYear, this.viewMonth, 1);
                this.rightYear = next.year;
                this.rightMonth = next.month;
                this.triggerSlide('next', 'right');
            }
        },

        syncLeftAfterRight() {
            if (this.mode !== 'range') {
                return;
            }
            if (monthKey(this.rightYear, this.rightMonth) <= monthKey(this.viewYear, this.viewMonth)) {
                const prev = addMonths(this.rightYear, this.rightMonth, -1);
                this.viewYear = prev.year;
                this.viewMonth = prev.month;
                this.triggerSlide('prev', 'left');
            }
        },

        monthLabel(year, month) {
            return `${MONTHS_FULL[month]} ${year}`;
        },

        get secondMonth() {
            return this.rightMonth;
        },

        get secondYear() {
            return this.rightYear;
        },

        get yearGridStart() {
            return Math.floor(this.viewYear / 12) * 12;
        },

        get yearGrid() {
            const start = this.yearGridStart;
            return Array.from({ length: 12 }, (_, idx) => start + idx);
        },

        get rightYearGridStart() {
            return Math.floor(this.rightYear / 12) * 12;
        },

        get rightYearGrid() {
            const start = this.rightYearGridStart;
            return Array.from({ length: 12 }, (_, idx) => start + idx);
        },

        get typedIso() {
            if (!this.segDay || !this.segMonth || this.segYear.length !== 4) {
                return null;
            }
            const day = Number(this.segDay);
            const month = Number(this.segMonth);
            const year = Number(this.segYear);
            if (!isValidCalendarDate(year, month, day)) {
                return null;
            }
            return toIso(year, month - 1, day);
        },

        get typedPreview() {
            return this.typedIso ? formatBrLong(this.typedIso) : '';
        },

        get typedError() {
            const hasAny = this.segDay !== '' || this.segMonth !== '' || this.segYear !== '';
            if (!hasAny) {
                return '';
            }
            const isComplete = this.segDay.length >= 1 && this.segMonth.length >= 1 && this.segYear.length === 4;
            if ((isComplete || this.typedTouched) && !this.typedIso) {
                return 'Data inválida. Verifique dia, mês e ano.';
            }
            return '';
        },

        get primaryGrid() {
            return this.buildMonthGrid(this.viewYear, this.viewMonth, this.mode === 'single');
        },

        get secondaryGrid() {
            return this.buildMonthGrid(this.rightYear, this.rightMonth, false);
        },

        buildMonthGrid(year, month, includeOutsideDays = false) {
            const firstDay = new Date(year, month, 1).getDay();
            const daysInMonth = new Date(year, month + 1, 0).getDate();
            const today = todayIso();
            const cells = [];

            if (includeOutsideDays) {
                const prev = addMonths(year, month, -1);
                const prevDays = new Date(prev.year, prev.month + 1, 0).getDate();
                for (let i = firstDay - 1; i >= 0; i--) {
                    const day = prevDays - i;
                    const iso = toIso(prev.year, prev.month, day);
                    cells.push({ empty: false, key: iso, iso, day, inMonth: false, isToday: iso === today, col: cells.length % 7 });
                }
            } else {
                for (let i = 0; i < firstDay; i++) {
                    cells.push({ empty: true, key: `pad-pre-${year}-${month}-${i}`, col: i % 7 });
                }
            }

            for (let day = 1; day <= daysInMonth; day++) {
                const iso = toIso(year, month, day);
                const col = cells.length % 7;
                cells.push({ empty: false, key: iso, iso, day, inMonth: true, isToday: iso === today, col });
            }

            if (includeOutsideDays) {
                const next = addMonths(year, month, 1);
                let nextDay = 1;
                while (cells.length < 42) {
                    const iso = toIso(next.year, next.month, nextDay);
                    cells.push({ empty: false, key: iso, iso, day: nextDay, inMonth: false, isToday: iso === today, col: cells.length % 7 });
                    nextDay++;
                }
            } else {
                let padIdx = 0;
                while (cells.length < 42) {
                    cells.push({ empty: true, key: `pad-post-${year}-${month}-${padIdx}`, col: cells.length % 7 });
                    padIdx++;
                }
            }

            return cells;
        },

        toggleHeadingMode() {
            this.navDirection = '';
            if (this.viewMode === 'days') {
                this.viewMode = 'months';
            } else if (this.viewMode === 'months') {
                this.viewMode = 'years';
            } else {
                this.viewMode = 'days';
            }
        },

        selectMonth(monthIndex) {
            this.viewMonth = monthIndex;
            this.viewMode = 'days';
            this.syncRightAfterLeft();
        },

        selectYear(year) {
            this.viewYear = year;
            this.viewMode = 'months';
            this.syncRightAfterLeft();
        },

        toggleRightHeadingMode() {
            this.rightNavDirection = '';
            if (this.rightViewMode === 'days') {
                this.rightViewMode = 'months';
            } else if (this.rightViewMode === 'months') {
                this.rightViewMode = 'years';
            } else {
                this.rightViewMode = 'days';
            }
        },

        selectRightMonth(monthIndex) {
            this.rightMonth = monthIndex;
            this.rightViewMode = 'days';
            this.syncLeftAfterRight();
        },

        selectRightYear(year) {
            this.rightYear = year;
            this.rightViewMode = 'months';
            this.syncLeftAfterRight();
        },

        prevStep() {
            if (this.viewMode === 'years') {
                this.viewYear -= 12;
                this.triggerSlide('prev', 'left');
                return;
            }
            if (this.viewMode === 'months') {
                this.viewYear -= 1;
                this.triggerSlide('prev', 'left');
                return;
            }
            this.prevMonth();
        },

        nextStep() {
            if (this.viewMode === 'years') {
                this.viewYear += 12;
                this.syncRightAfterLeft();
                this.triggerSlide('next', 'left');
                return;
            }
            if (this.viewMode === 'months') {
                this.viewYear += 1;
                this.syncRightAfterLeft();
                this.triggerSlide('next', 'left');
                return;
            }
            this.nextMonth();
        },

        prevMonth() {
            const prev = addMonths(this.viewYear, this.viewMonth, -1);
            this.viewYear = prev.year;
            this.viewMonth = prev.month;
            this.triggerSlide('prev', 'left');
        },

        nextMonth() {
            const next = addMonths(this.viewYear, this.viewMonth, 1);
            this.viewYear = next.year;
            this.viewMonth = next.month;
            this.syncRightAfterLeft();
            this.triggerSlide('next', 'left');
        },

        prevRightStep() {
            if (this.rightViewMode === 'years') {
                this.rightYear -= 12;
                this.syncLeftAfterRight();
                this.triggerSlide('prev', 'right');
                return;
            }
            if (this.rightViewMode === 'months') {
                this.rightYear -= 1;
                this.syncLeftAfterRight();
                this.triggerSlide('prev', 'right');
                return;
            }
            this.prevRightMonth();
        },

        nextRightStep() {
            if (this.rightViewMode === 'years') {
                this.rightYear += 12;
                this.triggerSlide('next', 'right');
                return;
            }
            if (this.rightViewMode === 'months') {
                this.rightYear += 1;
                this.triggerSlide('next', 'right');
                return;
            }
            this.nextRightMonth();
        },

        prevRightMonth() {
            const prev = addMonths(this.rightYear, this.rightMonth, -1);
            this.rightYear = prev.year;
            this.rightMonth = prev.month;
            this.syncLeftAfterRight();
            this.triggerSlide('prev', 'right');
        },

        nextRightMonth() {
            const next = addMonths(this.rightYear, this.rightMonth, 1);
            this.rightYear = next.year;
            this.rightMonth = next.month;
            this.triggerSlide('next', 'right');
        },

        isSelected(iso) {
            return this.mode === 'single' && this.value === iso;
        },

        effectiveRangeBounds() {
            if (!this.startValue) {
                return { start: '', end: '' };
            }
            if (this.endValue) {
                return this.startValue <= this.endValue
                    ? { start: this.startValue, end: this.endValue }
                    : { start: this.endValue, end: this.startValue };
            }
            if (this.hoverDate) {
                return this.startValue <= this.hoverDate
                    ? { start: this.startValue, end: this.hoverDate }
                    : { start: this.hoverDate, end: this.startValue };
            }
            return { start: this.startValue, end: this.startValue };
        },

        isRangeStart(iso) {
            if (this.mode !== 'range' || !this.startValue) {
                return false;
            }
            return this.effectiveRangeBounds().start === iso;
        },

        isRangeEnd(iso) {
            if (this.mode !== 'range' || !this.startValue) {
                return false;
            }
            if (!this.endValue && !this.hoverDate) {
                return this.startValue === iso;
            }
            return this.effectiveRangeBounds().end === iso;
        },

        isInRange(iso) {
            if (this.mode !== 'range' || !this.startValue) {
                return false;
            }
            const { start, end } = this.effectiveRangeBounds();
            return iso > start && iso < end;
        },

        rangeDayClass(cell) {
            if (cell.empty) {
                return '';
            }
            const iso = cell.iso;
            const focusRing = 'focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-accent';

            if (this.isSingleDaySelection) {
                if (this.startValue && iso === this.startValue) {
                    return `bg-accent text-neutral-950 font-semibold hover:bg-accent-hover rounded-lg ${focusRing}`;
                }
                return `text-neutral-700 hover:bg-neutral-100 rounded-lg ${focusRing}`;
            }

            if (this.startValue) {
                const { start, end } = this.effectiveRangeBounds();
                const isSingleDay = start === end;

                if (iso === start && iso === end) {
                    return `bg-accent text-neutral-950 font-semibold hover:bg-accent-hover rounded-lg ${focusRing}`;
                }
                if (iso === start) {
                    return isSingleDay
                        ? `bg-accent text-neutral-950 font-semibold hover:bg-accent-hover rounded-lg ${focusRing}`
                        : `bg-accent text-neutral-950 font-semibold hover:bg-accent-hover rounded-l-lg rounded-r-none ${focusRing}`;
                }
                if (iso === end) {
                    return isSingleDay
                        ? `bg-accent text-neutral-950 font-semibold hover:bg-accent-hover rounded-lg ${focusRing}`
                        : `bg-accent text-neutral-950 font-semibold hover:bg-accent-hover rounded-r-lg rounded-l-none ${focusRing}`;
                }
                if (iso > start && iso < end) {
                    const edgeRadius =
                        cell.col === 0 ? 'rounded-l-md rounded-r-none' : cell.col === 6 ? 'rounded-r-md rounded-l-none' : 'rounded-none';
                    return `bg-brand-50 text-brand-700 font-medium ${edgeRadius} ${focusRing}`;
                }
            }

            return `text-neutral-700 hover:bg-neutral-100 rounded-lg ${focusRing}`;
        },

        focusDayButton(iso) {
            this.focusedIso = iso;
            this.$nextTick(() => {
                const btn = this.$refs.panel?.querySelector(`[data-iso="${iso}"]`);
                btn?.focus?.({ preventScroll: true });
            });
        },

        ensureIsoVisible(iso) {
            const parsed = parseIso(iso);
            if (!parsed) {
                return;
            }
            const leftKey = monthKey(this.viewYear, this.viewMonth);
            const targetKey = monthKey(parsed.year, parsed.month);

            if (this.mode === 'range' && !this.isSingleDaySelection) {
                const rightKey = monthKey(this.rightYear, this.rightMonth);
                if (targetKey < leftKey) {
                    this.viewYear = parsed.year;
                    this.viewMonth = parsed.month;
                    this.triggerSlide('prev', 'left');
                } else if (targetKey > rightKey) {
                    this.rightYear = parsed.year;
                    this.rightMonth = parsed.month;
                    this.triggerSlide('next', 'right');
                }
                return;
            }

            if (targetKey !== leftKey) {
                this.viewYear = parsed.year;
                this.viewMonth = parsed.month;
                this.triggerSlide(targetKey > leftKey ? 'next' : 'prev', 'left');
            }
        },

        handleGridKeydown(event) {
            if (this.viewMode !== 'days' && this.rightViewMode !== 'days') {
                return;
            }
            const base = this.focusedIso || event.target?.dataset?.iso || this.value || this.startValue || todayIso();
            const parsed = parseIso(base);
            if (!parsed) {
                return;
            }

            let nextIso = null;
            if (event.key === 'ArrowLeft') {
                nextIso = addDaysIso(base, -1);
            } else if (event.key === 'ArrowRight') {
                nextIso = addDaysIso(base, 1);
            } else if (event.key === 'ArrowUp') {
                nextIso = addDaysIso(base, -7);
            } else if (event.key === 'ArrowDown') {
                nextIso = addDaysIso(base, 7);
            } else if (event.key === 'Home') {
                const weekday = new Date(parsed.year, parsed.month, parsed.day).getDay();
                nextIso = addDaysIso(base, -weekday);
            } else if (event.key === 'End') {
                const weekday = new Date(parsed.year, parsed.month, parsed.day).getDay();
                nextIso = addDaysIso(base, 6 - weekday);
            } else if (event.key === 'PageUp') {
                const d = new Date(parsed.year, parsed.month - 1, Math.min(parsed.day, new Date(parsed.year, parsed.month, 0).getDate()));
                nextIso = toIso(d.getFullYear(), d.getMonth(), d.getDate());
            } else if (event.key === 'PageDown') {
                const d = new Date(parsed.year, parsed.month + 1, Math.min(parsed.day, new Date(parsed.year, parsed.month + 2, 0).getDate()));
                nextIso = toIso(d.getFullYear(), d.getMonth(), d.getDate());
            } else if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                this.selectDay(base);
                return;
            }

            if (nextIso) {
                event.preventDefault();
                if (this.mode === 'range' && this.startValue && !this.endValue) {
                    this.hoverDate = nextIso;
                }
                this.ensureIsoVisible(nextIso);
                this.focusDayButton(nextIso);
            }
        },

        dispatchSingle() {
            if (!this.$refs.native) {
                return;
            }
            this.$refs.native.value = this.value;
            this.$refs.native.dispatchEvent(new Event('input', { bubbles: true }));
            this.$refs.native.dispatchEvent(new Event('change', { bubbles: true }));
        },

        dispatchRange() {
            if (this.$refs.nativeStart) {
                this.$refs.nativeStart.value = this.startValue;
                this.$refs.nativeStart.dispatchEvent(new Event('input', { bubbles: true }));
                this.$refs.nativeStart.dispatchEvent(new Event('change', { bubbles: true }));
            }
            if (this.$refs.nativeEnd) {
                this.$refs.nativeEnd.value = this.endValue;
                this.$refs.nativeEnd.dispatchEvent(new Event('input', { bubbles: true }));
                this.$refs.nativeEnd.dispatchEvent(new Event('change', { bubbles: true }));
            }
        },

        detectMobile() {
            return typeof window !== 'undefined' && window.innerWidth < 768;
        },

        enterTypingMode(initialDigit = '') {
            if (this.mode !== 'single') {
                return;
            }
            this.typedTouched = false;
            if (initialDigit !== '') {
                this.segDay = initialDigit;
                this.segMonth = '';
                this.segYear = '';
            } else {
                const parsed = parseIso(this.value);
                if (parsed) {
                    this.segDay = pad2(parsed.day);
                    this.segMonth = pad2(parsed.month + 1);
                    this.segYear = String(parsed.year);
                } else {
                    this.segDay = '';
                    this.segMonth = '';
                    this.segYear = '';
                }
            }
            this.typingMode = true;
            this.$nextTick(() => {
                this.positionPanel();
                const dayEl = this.$refs.segDay;
                if (dayEl) {
                    dayEl.focus({ preventScroll: true });
                    if (initialDigit === '') {
                        dayEl.select();
                    } else if (Number(initialDigit) >= 4) {
                        this.segDay = `0${initialDigit}`;
                        this.$refs.segMonth?.focus({ preventScroll: true });
                    }
                }
            });
        },

        exitTypingMode() {
            this.typingMode = false;
            this.typedTouched = false;
            const parsed = parseIso(this.typedIso || this.value);
            if (parsed) {
                this.viewYear = parsed.year;
                this.viewMonth = parsed.month;
                this.focusedIso = toIso(parsed.year, parsed.month, parsed.day);
            }
            this.$nextTick(() => {
                this.positionPanel();
                if (!this.isMobile) {
                    this.focusDayButton(this.focusedIso || this.value || todayIso());
                }
            });
        },

        handleSegmentPaste(event) {
            const pasted = event.clipboardData?.getData('text') ?? '';
            const iso = parseBrDate(pasted);
            if (!iso) {
                return;
            }
            event.preventDefault();
            const parsed = parseIso(iso);
            if (!parsed) {
                return;
            }
            this.segDay = pad2(parsed.day);
            this.segMonth = pad2(parsed.month + 1);
            this.segYear = String(parsed.year);
            this.typedTouched = false;
            this.$refs.segYear?.focus({ preventScroll: true });
        },

        handleSegmentInput(part, event) {
            const raw = event.target.value;
            const digits = raw.replace(/\D/g, '');
            this.typedTouched = false;

            if (part === 'day') {
                const clipped = digits.slice(0, 2);
                this.segDay = clipped;
                if (event.target.value !== clipped) {
                    event.target.value = clipped;
                }
                if (clipped.length === 1 && Number(clipped) >= 4) {
                    this.segDay = `0${clipped}`;
                    event.target.value = this.segDay;
                    this.$refs.segMonth?.focus({ preventScroll: true });
                    this.$refs.segMonth?.select?.();
                } else if (clipped.length === 2) {
                    this.$refs.segMonth?.focus({ preventScroll: true });
                    this.$refs.segMonth?.select?.();
                }
                return;
            }

            if (part === 'month') {
                const clipped = digits.slice(0, 2);
                this.segMonth = clipped;
                if (event.target.value !== clipped) {
                    event.target.value = clipped;
                }
                if (clipped.length === 1 && Number(clipped) >= 2) {
                    this.segMonth = `0${clipped}`;
                    event.target.value = this.segMonth;
                    this.$refs.segYear?.focus({ preventScroll: true });
                    this.$refs.segYear?.select?.();
                } else if (clipped.length === 2) {
                    this.$refs.segYear?.focus({ preventScroll: true });
                    this.$refs.segYear?.select?.();
                }
                return;
            }

            const clipped = digits.slice(0, 4);
            this.segYear = clipped;
            if (event.target.value !== clipped) {
                event.target.value = clipped;
            }
        },

        handleSegmentKeydown(part, event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                this.applyTypedDate();
                return;
            }
            if (event.key === 'Backspace' && event.target.value === '') {
                if (part === 'month') {
                    event.preventDefault();
                    this.$refs.segDay?.focus({ preventScroll: true });
                } else if (part === 'year') {
                    event.preventDefault();
                    this.$refs.segMonth?.focus({ preventScroll: true });
                }
                return;
            }
            if (event.key === 'ArrowLeft' && event.target.selectionStart === 0) {
                if (part === 'month') {
                    event.preventDefault();
                    this.$refs.segDay?.focus({ preventScroll: true });
                    this.$refs.segDay?.select?.();
                } else if (part === 'year') {
                    event.preventDefault();
                    this.$refs.segMonth?.focus({ preventScroll: true });
                    this.$refs.segMonth?.select?.();
                }
                return;
            }
            if (event.key === 'ArrowRight' && event.target.selectionEnd === event.target.value.length) {
                if (part === 'day') {
                    event.preventDefault();
                    this.$refs.segMonth?.focus({ preventScroll: true });
                    this.$refs.segMonth?.select?.();
                } else if (part === 'month') {
                    event.preventDefault();
                    this.$refs.segYear?.focus({ preventScroll: true });
                    this.$refs.segYear?.select?.();
                }
                return;
            }
            if (event.key === 'ArrowUp' || event.key === 'ArrowDown') {
                event.preventDefault();
                const delta = event.key === 'ArrowUp' ? 1 : -1;
                if (part === 'day') {
                    const cur = Number(this.segDay) || 1;
                    const next = cur + delta > 31 ? 1 : cur + delta < 1 ? 31 : cur + delta;
                    this.segDay = pad2(next);
                } else if (part === 'month') {
                    const cur = Number(this.segMonth) || 1;
                    const next = cur + delta > 12 ? 1 : cur + delta < 1 ? 12 : cur + delta;
                    this.segMonth = pad2(next);
                } else {
                    const cur = Number(this.segYear) || new Date().getFullYear();
                    this.segYear = String(Math.max(1000, Math.min(9999, cur + delta)));
                }
            }
        },

        applyTypedDate() {
            this.typedTouched = true;
            const iso = this.typedIso;
            if (!iso) {
                return;
            }
            this.selectDay(iso);
        },

        selectYesterday() {
            const yesterday = addDaysIso(todayIso(), -1);
            this.selectDay(yesterday);
        },

        selectDay(iso) {
            if (this.mode === 'single') {
                this.value = iso;
                this.missing = false;
                this.errorCleared = true;
                this.dispatchSingle();
                this.close(true, true);
                return;
            }

            if (this.mode === 'range' && this.isSingleDaySelection) {
                this.startValue = iso;
                this.endValue = iso;
                this.hoverDate = '';
                this.focusedIso = iso;
                this.hasPendingChanges = true;
                if (this.isMobile) {
                    return;
                }
                this.dispatchRange();
                this.hasPendingChanges = false;
                this.close(true, true);
                return;
            }

            if (!this.startValue || this.endValue) {
                this.startValue = iso;
                this.endValue = '';
                this.hoverDate = '';
                this.focusedIso = iso;
                this.hasPendingChanges = true;
                return;
            }

            if (iso < this.startValue) {
                this.endValue = this.startValue;
                this.startValue = iso;
            } else {
                this.endValue = iso;
            }
            this.hoverDate = '';
            this.hasPendingChanges = true;

            if (this.isMobile) {
                return;
            }

            this.dispatchRange();
            this.hasPendingChanges = false;
            this.close(true, true);
        },

        selectToday() {
            const today = todayIso();
            if (this.mode === 'range') {
                this.startValue = today;
                this.endValue = today;
                this.hoverDate = '';
                this.hasPendingChanges = true;
                if (this.isMobile) {
                    const parsed = parseIso(today);
                    if (parsed) {
                        this.viewYear = parsed.year;
                        this.viewMonth = parsed.month;
                    }
                    return;
                }
                this.dispatchRange();
                this.hasPendingChanges = false;
                this.close(true, true);
                return;
            }
            this.selectDay(today);
        },

        applyPreset(preset) {
            const bounds = presetBounds(preset);
            if (!bounds) {
                return;
            }
            this.startValue = bounds.start;
            this.endValue = bounds.end;
            this.hoverDate = '';
            this.hasPendingChanges = true;

            if (this.isMobile) {
                const parsed = parseIso(bounds.start);
                if (parsed) {
                    this.viewYear = parsed.year;
                    this.viewMonth = parsed.month;
                }
                return;
            }

            this.dispatchRange();
            this.hasPendingChanges = false;
            this.close(true, true);
        },

        confirmRange() {
            if (this.mode !== 'range') {
                return;
            }
            if (this.startValue && !this.endValue) {
                this.endValue = this.startValue;
            }
            this.hoverDate = '';
            this.dispatchRange();
            this.hasPendingChanges = false;
            this.close(true, true);
        },

        clear(refocus = true) {
            if (this.mode === 'range') {
                this.startValue = '';
                this.endValue = '';
                this.hoverDate = '';
                this.dispatchRange();
                this.hasPendingChanges = false;
            } else {
                this.value = '';
                this.dispatchSingle();
            }
            if (this.open) {
                this.close(refocus, true);
            }
        },

        positionPanel() {
            if (this.isMobile) {
                const vv = typeof window !== 'undefined' ? window.visualViewport : null;
                if (vv) {
                    const kbOpen = window.innerHeight - vv.height > 80;
                    this.keyboardOpen = kbOpen;
                    if (kbOpen) {
                        this.panelStyle = `top: ${Math.round(vv.offsetTop)}px; bottom: auto; height: ${Math.round(vv.height)}px;`;
                        return;
                    }
                } else {
                    this.keyboardOpen = false;
                }
                this.panelStyle = '';
                return;
            }
            this.keyboardOpen = false;
            const trigger = this.$refs.trigger;
            const panel = this.$refs.panel;
            if (!trigger || !panel) {
                return;
            }
            const rect = trigger.getBoundingClientRect();
            const gap = 6;
            const margin = 12;
            const viewportWidth = window.innerWidth;
            const viewportHeight = window.innerHeight;
            const isWide = this.mode === 'range' && !this.isSingleDaySelection;
            const panelWidth = Math.min(isWide ? 592 : 296, viewportWidth - 16);
            const estimatedHeight = isWide ? 400 : 360;
            const spaceBelow = Math.max(0, viewportHeight - rect.bottom - margin - gap);
            const spaceAbove = Math.max(0, rect.top - margin - gap);

            this.upwards = spaceBelow < estimatedHeight && spaceAbove > spaceBelow;
            const left = Math.max(8, Math.min(rect.left, viewportWidth - panelWidth - 8));
            const triggerCenterX = rect.left + (rect.width || 0) / 2;
            const originX = Math.round(Math.max(16, Math.min(panelWidth - 16, triggerCenterX - left)));
            const originY = this.upwards ? '100%' : '0%';
            const originVars = `--date-origin-x: ${originX}px; --date-origin-y: ${originY};`;

            if (this.upwards) {
                const bottom = Math.max(margin, viewportHeight - rect.top + gap);
                this.panelStyle = `position: fixed; left: ${left}px; width: ${panelWidth}px; bottom: ${bottom}px; top: auto; ${originVars}`;
            } else {
                const top = Math.max(margin, rect.bottom + gap);
                this.panelStyle = `position: fixed; left: ${left}px; width: ${panelWidth}px; top: ${top}px; bottom: auto; ${originVars}`;
            }
        },

        lockBodyScroll() {
            if (!this.isMobile || this.bodyScrollLocked || typeof document === 'undefined') {
                return;
            }
            this.scrollLockToken ??= `date-picker-${Math.random().toString(36).slice(2, 10)}`;
            window.lockAppScroll?.(this.scrollLockToken);
            this.bodyScrollLocked = true;
        },

        unlockBodyScroll() {
            if (!this.bodyScrollLocked || typeof document === 'undefined') {
                return;
            }
            window.unlockAppScroll?.(this.scrollLockToken);
            this.bodyScrollLocked = false;
        },

        attachPositionListeners() {
            this.detachPositionListeners();
            this.repositionHandler = () => {
                if (!this.open) {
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
                }
                this.positionPanel();
            };
            window.addEventListener('resize', this.repositionHandler, { passive: true });
            window.addEventListener('scroll', this.repositionHandler, { passive: true, capture: true });
            window.visualViewport?.addEventListener('resize', this.repositionHandler, { passive: true });
            window.visualViewport?.addEventListener('scroll', this.repositionHandler, { passive: true });
        },

        detachPositionListeners() {
            if (!this.repositionHandler) {
                return;
            }
            window.removeEventListener('resize', this.repositionHandler);
            window.removeEventListener('scroll', this.repositionHandler, { capture: true });
            window.visualViewport?.removeEventListener('resize', this.repositionHandler);
            window.visualViewport?.removeEventListener('scroll', this.repositionHandler);
            this.repositionHandler = null;
        },

        show() {
            if (this.isDisabled) {
                return;
            }
            clearTimeout(this.closeTimer);
            this.closing = false;
            this.visible = false;
            this.ready = false;
            this.isMobile = this.detectMobile();
            this.snapshotStart = this.startValue;
            this.snapshotEnd = this.endValue;
            this.hasPendingChanges = false;
            if (this.mode === 'range') {
                if (this.allowSingleDay && this.startValue && this.startValue === this.endValue) {
                    this.selectionMode = 'single';
                } else {
                    this.selectionMode =
                        this.defaultSelectionMode === 'single' && this.allowSingleDay ? 'single' : 'range';
                }
            }
            const resolved = resolveInitialMonths(this.mode, this.value, this.startValue, this.endValue);
            this.viewYear = resolved.left.year;
            this.viewMonth = resolved.left.month;
            this.rightYear = resolved.right.year;
            this.rightMonth = resolved.right.month;
            this.focusedIso = (this.mode === 'range' ? this.startValue || this.endValue : this.value) || todayIso();
            this.typingMode = false;
            this.typedTouched = false;
            this.viewMode = 'days';
            this.rightViewMode = 'days';
            this.navDirection = '';
            this.rightNavDirection = '';
            this.hoverDate = '';
            this.positionPanel();
            this.lockBodyScroll();
            this.open = true;

            this.$nextTick(() => {
                try {
                    if (
                        this.$refs.panel &&
                        typeof this.$refs.panel.showPopover === 'function' &&
                        !this.$refs.panel.matches(':popover-open')
                    ) {
                        this.$refs.panel.showPopover();
                    }
                } catch {}
                void this.$refs.panel?.offsetHeight;
                this.positionPanel();
                this.attachPositionListeners();
                requestAnimationFrame(() => {
                    if (this.open && !this.closing) {
                        this.visible = true;
                        this.ready = true;
                    }
                });
                if (!this.isMobile) {
                    this.focusDayButton(this.focusedIso);
                }
            });
        },

        finishClose(refocus = true) {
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
            this.open = false;
            this.visible = false;
            this.closing = false;
            this.ready = false;
            this.keyboardOpen = false;
            this.hoverDate = '';
            this.navDirection = '';
            this.rightNavDirection = '';
            this.typingMode = false;
            this.typedTouched = false;
            this.viewMode = 'days';
            this.rightViewMode = 'days';
            if (refocus) {
                this.$refs.trigger?.focus?.();
            }
        },

        close(refocus = true, committed = false, immediate = false) {
            if (!this.open || this.closing) {
                return;
            }
            if (this.mode === 'range' && this.isMobile && !committed && this.hasPendingChanges) {
                this.startValue = this.snapshotStart;
                this.endValue = this.snapshotEnd;
                this.hasPendingChanges = false;
            }
            this.detachPositionListeners();
            clearTimeout(this.closeTimer);

            this.closing = true;
            this.visible = false;
            if (immediate) {
                this.finishClose(refocus);
                return;
            }

            const duration = this.isMobile ? 240 : 110;
            this.closeTimer = setTimeout(() => this.finishClose(refocus), duration);
        },
    };
}
