export default function jamesCommandPalette({ items, goShortcuts, searchUrl }) {
    return {
        open: false,
        shortcutsOpen: false,
        query: '',
        selectedIndex: 0,
        items,
        goShortcuts,
        searchUrl,
        remoteGroups: [],
        remoteLoading: false,
        remoteUnavailable: false,
        searchTimer: null,
        searchSeq: 0,
        previousFocus: null,
        gArmed: false,
        gTimer: null,
        isMac: /Mac|iPhone|iPad/i.test(navigator.platform || navigator.userAgent),

        init() {
            this.$watch('query', (val) => {
                this.selectedIndex = 0;
                if (this.open) {
                    this.queueRemoteSearch(val);
                }
            });
        },

        destroy() {
            clearTimeout(this.searchTimer);
            clearTimeout(this.gTimer);
            window.unlockAppScroll?.('command-palette');
        },

        normalize(text) {
            return String(text || '')
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLocaleLowerCase('pt-BR');
        },

        localTerm() {
            const raw = this.query.trim();
            return this.normalize(raw.startsWith('>') ? raw.slice(1).trim() : raw);
        },

        editDistance(a, b, maxDist) {
            const lenA = a.length;
            const lenB = b.length;
            if (Math.abs(lenA - lenB) > maxDist) {
                return maxDist + 1;
            }
            let prev = Array.from({ length: lenB + 1 }, (_, i) => i);
            for (let i = 1; i <= lenA; i++) {
                const curr = [i];
                let rowMin = curr[0];
                for (let j = 1; j <= lenB; j++) {
                    const cost = a[i - 1] === b[j - 1] ? 0 : 1;
                    curr[j] = Math.min(prev[j] + 1, curr[j - 1] + 1, prev[j - 1] + cost);
                    if (curr[j] < rowMin) {
                        rowMin = curr[j];
                    }
                }
                if (rowMin > maxDist) {
                    return maxDist + 1;
                }
                prev = curr;
            }
            return prev[lenB];
        },

        matchesTerm(haystack, term) {
            const normalizedHaystack = this.normalize(haystack);
            const words = normalizedHaystack.split(/\s+/).filter(Boolean);
            const tokens = term.split(/\s+/).filter(Boolean);

            return tokens.every((token) => {
                if (normalizedHaystack.includes(token)) {
                    return true;
                }
                if (token.length < 4) {
                    return false;
                }
                const maxDist = token.length >= 7 ? 2 : 1;
                return words.some((word) => {
                    if (this.editDistance(token, word, maxDist) <= maxDist) {
                        return true;
                    }
                    const prefix = word.slice(0, Math.min(word.length, token.length + 1));
                    return prefix.length >= 4 && this.editDistance(token, prefix, maxDist) <= maxDist;
                });
            });
        },

        get localGroups() {
            const term = this.localTerm();
            const matched =
                term === ''
                    ? this.items
                    : this.items.filter((item) =>
                          this.matchesTerm(`${item.label} ${item.keywords || ''} ${item.group}`, term)
                      );

            const groups = [];
            for (const groupName of ['Ações rápidas', 'Navegação']) {
                const groupItems = matched.filter((i) => i.group === groupName);
                if (groupItems.length > 0) {
                    groups.push({ key: `local-${groupName}`, label: groupName, items: groupItems });
                }
            }
            return groups;
        },

        get allGroups() {
            const rawGroups = [];
            for (const group of this.remoteGroups) {
                if (Array.isArray(group.items) && group.items.length > 0) {
                    rawGroups.push(group);
                }
            }
            for (const group of this.localGroups) {
                rawGroups.push(group);
            }

            let flatIdx = 0;
            return rawGroups.map((group) => ({
                ...group,
                items: group.items.map((item) => ({
                    ...item,
                    _flatIndex: flatIdx++,
                })),
            }));
        },

        get flatItems() {
            return this.allGroups.flatMap((group) => group.items);
        },

        get activeItemId() {
            const item = this.flatItems[this.selectedIndex];
            return item ? 'cmd-opt-' + item.id : null;
        },

        queueRemoteSearch(raw) {
            clearTimeout(this.searchTimer);
            const seq = ++this.searchSeq;
            const trimmed = String(raw || '').trim();

            if (trimmed.startsWith('>') || trimmed.length < 2) {
                this.remoteGroups = [];
                this.remoteLoading = false;
                this.remoteUnavailable = false;
                return;
            }

            this.remoteLoading = true;
            this.remoteUnavailable = false;
            this.searchTimer = setTimeout(() => this.runRemoteSearch(trimmed, seq), 280);
        },

        async runRemoteSearch(term, seq) {
            try {
                const url = `${this.searchUrl}?q=${encodeURIComponent(term)}`;
                const response = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });
                if (!response.ok) {
                    throw new Error('Search request failed');
                }
                const result = await response.json();
                if (seq !== this.searchSeq) {
                    return;
                }
                this.remoteUnavailable = Boolean(result?.unavailable);
                this.remoteGroups = Array.isArray(result?.groups) ? result.groups : [];
                this.selectedIndex = 0;
            } catch {
                if (seq === this.searchSeq) {
                    this.remoteUnavailable = true;
                    this.remoteGroups = [];
                }
            } finally {
                if (seq === this.searchSeq) {
                    this.remoteLoading = false;
                }
            }
        },

        isTypingTarget(el) {
            if (!el) return false;
            const tag = el.tagName?.toLowerCase();
            return tag === 'input' || tag === 'textarea' || tag === 'select' || el.isContentEditable;
        },

        openPalette() {
            this.shortcutsOpen = false;
            this.previousFocus = document.activeElement;
            this.query = '';
            this.selectedIndex = 0;
            this.remoteGroups = [];
            this.remoteUnavailable = false;
            this.remoteLoading = false;
            this.open = true;
            window.lockAppScroll?.('command-palette');
            this.$nextTick(() => {
                this.$refs.searchInput?.focus();
                this.$refs.searchInput?.select();
            });
        },

        closePalette() {
            clearTimeout(this.searchTimer);
            this.searchSeq++;
            this.open = false;
            window.unlockAppScroll?.('command-palette');
            this.$nextTick(() => this.previousFocus?.focus?.({ preventScroll: true }));
        },

        openShortcuts() {
            this.open = false;
            this.previousFocus = document.activeElement;
            this.shortcutsOpen = true;
            window.lockAppScroll?.('command-palette');
        },

        closeShortcuts() {
            this.shortcutsOpen = false;
            window.unlockAppScroll?.('command-palette');
            this.$nextTick(() => this.previousFocus?.focus?.({ preventScroll: true }));
        },

        scrollActiveIntoView(includeGroupHeader = false) {
            this.$nextTick(() => {
                const active = this.flatItems[this.selectedIndex];
                if (!active) return;
                const el = document.getElementById('cmd-opt-' + active.id);
                if (!el) return;
                if (includeGroupHeader) {
                    const groupEl = el.closest('[data-cmd-group]');
                    const heading = groupEl?.querySelector('[data-cmd-group-heading]');
                    heading?.scrollIntoView({ block: 'nearest' });
                }
                el.scrollIntoView({ block: 'nearest' });
            });
        },

        moveSelection(delta) {
            const len = this.flatItems.length;
            if (len === 0) return;
            this.selectedIndex = (this.selectedIndex + delta + len) % len;
            this.scrollActiveIntoView(false);
        },

        moveGroup(delta) {
            const groups = this.allGroups;
            if (!groups.length) return;
            const groupStarts = [];
            let offset = 0;
            for (const group of groups) {
                groupStarts.push(offset);
                offset += group.items.length;
            }
            let currentGroupIndex = 0;
            for (let i = 0; i < groupStarts.length; i++) {
                if (this.selectedIndex >= groupStarts[i]) {
                    currentGroupIndex = i;
                }
            }
            const nextGroupIndex = (currentGroupIndex + delta + groups.length) % groups.length;
            this.selectedIndex = groupStarts[nextGroupIndex];
            this.$refs.searchInput?.focus({ preventScroll: true });
            this.scrollActiveIntoView(true);
        },

        executeSelected() {
            const item = this.flatItems[this.selectedIndex] ?? this.flatItems[0];
            if (item) {
                this.executeItem(item);
            }
        },

        executeItem(item) {
            this.open = false;
            window.unlockAppScroll?.('command-palette');
            if (item.action === 'toggle-theme') {
                window.jamesTheme?.toggle();
                return;
            }
            if (item.action === 'open-shortcuts') {
                this.openShortcuts();
                return;
            }
            if (item.url) {
                window.location.assign(item.url);
            }
        },

        handleGlobalKeydown(event) {
            if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
                event.preventDefault();
                this.open ? this.closePalette() : this.openPalette();
                return;
            }

            if (this.open || this.shortcutsOpen || this.isTypingTarget(event.target)) {
                return;
            }

            if (event.metaKey || event.ctrlKey || event.altKey) {
                return;
            }

            const key = event.key.toLowerCase();

            if (this.gArmed) {
                clearTimeout(this.gTimer);
                this.gArmed = false;
                if (this.goShortcuts[key]) {
                    event.preventDefault();
                    window.location.assign(this.goShortcuts[key]);
                }
                return;
            }

            if (key === 'g') {
                this.gArmed = true;
                this.gTimer = setTimeout(() => {
                    this.gArmed = false;
                }, 800);
                return;
            }

            if (event.key === '/') {
                const search = document.querySelector('main input[name="search"], main input[type="search"]');
                if (search) {
                    event.preventDefault();
                    search.focus();
                    search.select?.();
                }
                return;
            }

            if (event.key === '?') {
                event.preventDefault();
                this.openShortcuts();
            }
        },
    };
}
