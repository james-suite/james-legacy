@php
    $items = [
        // Ações rápidas
        ['id' => 'action-new-tx', 'group' => 'Ações rápidas', 'label' => 'Nova transação', 'keywords' => 'despesa receita lancamento gasto compra', 'url' => route('financial.transactions.create'), 'shortcut' => null],
        ['id' => 'action-split', 'group' => 'Ações rápidas', 'label' => 'Dividir conta', 'keywords' => 'rateio acertos amigos grupo', 'url' => route('settlements.groups.create'), 'shortcut' => null],
        ['id' => 'action-new-contact', 'group' => 'Ações rápidas', 'label' => 'Novo contato', 'keywords' => 'pessoa amigo cadastro', 'url' => route('contacts.create'), 'shortcut' => null],
        ['id' => 'action-new-recurrence', 'group' => 'Ações rápidas', 'label' => 'Nova recorrência', 'keywords' => 'assinatura fixa mensal anual', 'url' => route('financial.recurrences.create'), 'shortcut' => null],
        ['id' => 'action-new-account', 'group' => 'Ações rápidas', 'label' => 'Nova conta', 'keywords' => 'banco carteira investimento', 'url' => route('financial.accounts.create'), 'shortcut' => null],
        ['id' => 'action-new-card', 'group' => 'Ações rápidas', 'label' => 'Novo cartão de crédito', 'keywords' => 'fatura limite credito', 'url' => route('financial.cards.create'), 'shortcut' => null],
        ['id' => 'action-new-tag', 'group' => 'Ações rápidas', 'label' => 'Nova tag', 'keywords' => 'categoria etiqueta financeiras', 'url' => route('financial.tags.create'), 'shortcut' => null],
        ['id' => 'action-theme', 'group' => 'Ações rápidas', 'label' => 'Alternar tema claro / escuro', 'keywords' => 'dark light modo aparencia', 'action' => 'toggle-theme', 'shortcut' => null],
        ['id' => 'action-shortcuts', 'group' => 'Ações rápidas', 'label' => 'Ver atalhos de teclado', 'keywords' => 'ajuda teclas keyboard shortcuts', 'action' => 'open-shortcuts', 'shortcut' => '?'],

        // Navegação
        ['id' => 'nav-dashboard', 'group' => 'Navegação', 'label' => 'Dashboard', 'keywords' => 'inicio home resumo', 'url' => route('dashboard'), 'shortcut' => 'G D'],
        ['id' => 'nav-fin-dashboard', 'group' => 'Navegação', 'label' => 'Finanças — Dashboard', 'keywords' => 'saldo projecao caixa grafico', 'url' => route('financial.dashboard'), 'shortcut' => 'G F'],
        ['id' => 'nav-fin-tx', 'group' => 'Navegação', 'label' => 'Transações', 'keywords' => 'extrato movimentacoes despesas receitas', 'url' => route('financial.transactions.index'), 'shortcut' => 'G T'],
        ['id' => 'nav-fin-rec', 'group' => 'Navegação', 'label' => 'Recorrências e Assinaturas', 'keywords' => 'assinaturas contas fixas mensal', 'url' => route('financial.recurrences.index'), 'shortcut' => 'G R'],
        ['id' => 'nav-fin-rep', 'group' => 'Navegação', 'label' => 'Relatórios Financeiros', 'keywords' => 'sankey evolucao categorias graficos', 'url' => route('financial.reports'), 'shortcut' => 'G L'],
        ['id' => 'nav-fin-acc', 'group' => 'Navegação', 'label' => 'Contas Bancárias', 'keywords' => 'bancos carteira saldos', 'url' => route('financial.accounts.index'), 'shortcut' => 'G B'],
        ['id' => 'nav-fin-cards', 'group' => 'Navegação', 'label' => 'Cartões de Crédito', 'keywords' => 'faturas limites credito', 'url' => route('financial.cards.index'), 'shortcut' => 'G C'],
        ['id' => 'nav-fin-tags', 'group' => 'Navegação', 'label' => 'Tags Financeiras', 'keywords' => 'categorias etiquetas', 'url' => route('financial.tags.index'), 'shortcut' => null],
        ['id' => 'nav-settlements', 'group' => 'Navegação', 'label' => 'Acertos', 'keywords' => 'dividas receber pagar pessoas', 'url' => route('settlements.index'), 'shortcut' => 'G A'],
        ['id' => 'nav-settlement-history', 'group' => 'Navegação', 'label' => 'Histórico de Acertos', 'keywords' => 'liquidacoes quitados pagos extrato acertos', 'url' => route('settlements.history'), 'shortcut' => null],
        ['id' => 'nav-settlement-groups', 'group' => 'Navegação', 'label' => 'Contas Divididas', 'keywords' => 'rateios grupos', 'url' => route('settlements.groups.index'), 'shortcut' => null],
        ['id' => 'nav-contacts', 'group' => 'Navegação', 'label' => 'Contatos', 'keywords' => 'pessoas agenda amigos', 'url' => route('contacts.index'), 'shortcut' => 'G P'],
        ['id' => 'nav-contact-groups', 'group' => 'Navegação', 'label' => 'Grupos de Contatos', 'keywords' => 'familia amigos listas pessoas', 'url' => route('contacts.groups.index'), 'shortcut' => null],
        ['id' => 'nav-notifications', 'group' => 'Navegação', 'label' => 'Notificações', 'keywords' => 'alertas avisos', 'url' => route('notifications.index'), 'shortcut' => 'G N'],
        ['id' => 'nav-audit', 'group' => 'Navegação', 'label' => 'Logs do Sistema', 'keywords' => 'auditoria historico atividades', 'url' => route('audit.index'), 'shortcut' => null],
        ['id' => 'nav-settings', 'group' => 'Navegação', 'label' => 'Configurações', 'keywords' => 'perfil senha conta tema', 'url' => route('settings'), 'shortcut' => 'G S'],
        ['id' => 'nav-tx-trashed', 'group' => 'Navegação', 'label' => 'Lixeira de Transações', 'keywords' => 'excluidas apagadas restaurar', 'url' => route('financial.transactions.trashed'), 'shortcut' => null],
        ['id' => 'nav-contacts-trashed', 'group' => 'Navegação', 'label' => 'Lixeira de Contatos', 'keywords' => 'excluidos apagados restaurar', 'url' => route('contacts.trashed'), 'shortcut' => null],
    ];

    $goShortcuts = [
        'd' => route('dashboard'),
        'f' => route('financial.dashboard'),
        't' => route('financial.transactions.index'),
        'r' => route('financial.recurrences.index'),
        'l' => route('financial.reports'),
        'b' => route('financial.accounts.index'),
        'c' => route('financial.cards.index'),
        'a' => route('settlements.index'),
        'p' => route('contacts.index'),
        'n' => route('notifications.index'),
        's' => route('settings'),
    ];
@endphp

<div
    x-data="jamesCommandPalette({
        items: {{ Js::from($items) }},
        goShortcuts: {{ Js::from($goShortcuts) }},
        searchUrl: {{ Js::from(route('command-palette.search')) }},
    })"
    @open-command-palette.window="openPalette()"
    @open-shortcuts-modal.window="openShortcuts()"
    @keydown.window="handleGlobalKeydown($event)"
>
    {{-- Command Palette --}}
    <template x-teleport="body">
        <div
            class="fixed inset-0 z-50 overflow-y-auto p-4 sm:pt-16"
            style="display: none;"
            x-show="open"
            @keydown.escape.window="if (open) closePalette()"
        >
            <div
                class="fixed inset-0 bg-neutral-900/50 transition-opacity"
                aria-hidden="true"
                x-show="open"
                x-transition:enter="motion-ease-smooth-out motion-duration-quick"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="motion-ease-smooth-out motion-duration-quick"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                @click="closePalette()"
            ></div>

            <div
                class="relative mx-auto w-full max-w-2xl overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-xl"
                role="dialog"
                aria-modal="true"
                aria-label="Busca rápida e comandos"
                x-show="open"
                x-transition:enter="motion-ease-smooth-out motion-duration-quick"
                x-transition:enter-start="opacity-0 scale-98"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="motion-ease-smooth-out motion-duration-quick"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-98"
            >
                <div class="flex items-center gap-3 border-b border-neutral-200 px-4">
                    <x-heroicon-o-magnifying-glass class="size-5 shrink-0 text-neutral-400" />
                    <input
                        type="text"
                        placeholder="Buscar registros, páginas ou ações (> só comandos)…"
                        class="h-12 w-full bg-transparent text-sm text-neutral-900 placeholder:text-neutral-400 focus:outline-none"
                        role="combobox"
                        aria-expanded="true"
                        aria-controls="james-cmd-listbox"
                        aria-autocomplete="list"
                        :aria-activedescendant="activeItemId"
                        x-ref="searchInput"
                        x-model="query"
                        @keydown.arrow-down.prevent="moveSelection(1)"
                        @keydown.arrow-up.prevent="moveSelection(-1)"
                        @keydown.tab.prevent="moveGroup($event.shiftKey ? -1 : 1)"
                        @keydown.enter.prevent="executeSelected()"
                    />
                    <span x-cloak x-show="remoteLoading" class="shrink-0 text-xs text-neutral-400" role="status">Buscando…</span>
                    <kbd class="hidden sm:inline-flex items-center rounded border border-neutral-200 bg-neutral-100 px-1.5 py-0.5 text-xxs font-semibold text-neutral-500">ESC</kbd>
                </div>

                <div
                    x-cloak
                    x-show="remoteUnavailable"
                    class="border-b border-amber-200 bg-amber-50 px-4 py-2 text-xs text-amber-700"
                    role="alert"
                >
                    A busca de registros está temporariamente indisponível. A navegação por páginas e ações continua funcionando normalmente.
                </div>

                <div
                    id="james-cmd-listbox"
                    role="listbox"
                    aria-label="Resultados da busca rápida"
                    class="max-h-[65vh] overflow-y-auto overscroll-contain p-2"
                >
                    <template x-if="flatItems.length === 0 && !remoteLoading">
                        <div class="px-4 py-8 text-center text-sm text-neutral-500">
                            Nenhum resultado encontrado para "<span class="font-semibold text-neutral-700" x-text="query"></span>".
                        </div>
                    </template>

                    <template x-for="group in allGroups" :key="group.key">
                        <div data-cmd-group class="mb-2 last:mb-0">
                            <div
                                data-cmd-group-heading
                                class="px-2.5 py-1.5 text-xxs font-semibold uppercase tracking-wider text-neutral-400"
                                x-text="group.label"
                            ></div>
                            <template x-for="item in group.items" :key="item.id">
                                <button
                                    type="button"
                                    role="option"
                                    tabindex="-1"
                                    class="flex w-full cursor-pointer items-center justify-between gap-3 rounded-lg px-2.5 py-2 text-left text-sm transition-colors motion-duration-quick"
                                    :id="'cmd-opt-' + item.id"
                                    :aria-selected="selectedIndex === item._flatIndex"
                                    :class="selectedIndex === item._flatIndex ? 'bg-brand-50 text-brand-700' : 'text-neutral-700 hover:bg-neutral-100'"
                                    @mouseenter="selectedIndex = item._flatIndex"
                                    @click="executeItem(item)"
                                >
                                    <div class="min-w-0 flex-1">
                                        <div
                                            class="truncate font-medium"
                                            :class="selectedIndex === item._flatIndex ? 'text-brand-700 font-semibold' : 'text-neutral-900'"
                                            x-text="item.title || item.label"
                                        ></div>
                                        <div
                                            x-show="item.subtitle"
                                            class="truncate text-xs text-neutral-500"
                                            x-text="item.subtitle"
                                        ></div>
                                    </div>
                                    <template x-if="item.badge">
                                        <span class="shrink-0 rounded-full bg-neutral-100 px-2 py-0.5 text-xxs font-medium text-neutral-600" x-text="item.badge"></span>
                                    </template>
                                    <template x-if="!item.badge && item.shortcut">
                                        <kbd class="shrink-0 rounded border border-neutral-200 bg-neutral-100 px-1.5 py-0.5 text-xxs font-semibold text-neutral-500" x-text="item.shortcut"></kbd>
                                    </template>
                                </button>
                            </template>
                        </div>
                    </template>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-neutral-200 bg-neutral-50 px-4 py-2 text-xxs text-neutral-500">
                    <div class="flex flex-wrap items-center gap-3">
                        <span><kbd class="rounded border border-neutral-200 bg-white px-1 py-0.5 font-semibold">↑↓</kbd> navegar</span>
                        <span><kbd class="rounded border border-neutral-200 bg-white px-1 py-0.5 font-semibold">Tab</kbd> grupos</span>
                        <span><kbd class="rounded border border-neutral-200 bg-white px-1 py-0.5 font-semibold">↵</kbd> abrir</span>
                        <span><kbd class="rounded border border-neutral-200 bg-white px-1 py-0.5 font-semibold">&gt;</kbd> só comandos</span>
                    </div>
                    <span><kbd class="rounded border border-neutral-200 bg-white px-1 py-0.5 font-semibold">?</kbd> atalhos</span>
                </div>
            </div>
        </div>
    </template>

    {{-- Modal de Atalhos (?) --}}
    <template x-teleport="body">
        <div
            class="fixed inset-0 z-50 overflow-y-auto p-4 sm:pt-20"
            style="display: none;"
            x-show="shortcutsOpen"
            @keydown.escape.window="if (shortcutsOpen) closeShortcuts()"
        >
            <div
                class="fixed inset-0 bg-neutral-900/50 transition-opacity"
                aria-hidden="true"
                x-show="shortcutsOpen"
                @click="closeShortcuts()"
            ></div>

            <div
                class="relative mx-auto w-full max-w-lg overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-xl"
                role="dialog"
                aria-modal="true"
                aria-labelledby="james-shortcuts-title"
                x-show="shortcutsOpen"
            >
                <div class="flex items-center justify-between border-b border-neutral-200 px-5 py-4">
                    <h3 id="james-shortcuts-title" class="text-base font-bold text-neutral-900">Atalhos de Teclado</h3>
                    <button
                        type="button"
                        class="inline-flex size-8 cursor-pointer items-center justify-center rounded-lg text-neutral-500 hover:bg-neutral-100 hover:text-neutral-900"
                        aria-label="Fechar atalhos"
                        @click="closeShortcuts()"
                    >
                        <x-heroicon-o-x-mark class="size-5" />
                    </button>
                </div>

                <div class="space-y-5 p-5 text-sm">
                    <div>
                        <h4 class="mb-2 text-xs font-semibold uppercase tracking-wider text-neutral-400">Globais</h4>
                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-neutral-700">Abrir busca rápida (Command Palette)</span>
                                <kbd class="rounded border border-neutral-200 bg-neutral-100 px-2 py-0.5 text-xs font-semibold text-neutral-700" x-text="isMac ? '⌘ K' : 'Ctrl K'"></kbd>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-neutral-700">Filtrar só páginas/ações na busca rápida</span>
                                <kbd class="rounded border border-neutral-200 bg-neutral-100 px-2 py-0.5 text-xs font-semibold text-neutral-700">&gt;</kbd>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-neutral-700">Pular entre grupos na busca rápida</span>
                                <kbd class="rounded border border-neutral-200 bg-neutral-100 px-2 py-0.5 text-xs font-semibold text-neutral-700">Tab / Shift+Tab</kbd>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-neutral-700">Focar busca na tela atual</span>
                                <kbd class="rounded border border-neutral-200 bg-neutral-100 px-2 py-0.5 text-xs font-semibold text-neutral-700">/</kbd>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-neutral-700">Mostrar esta ajuda</span>
                                <kbd class="rounded border border-neutral-200 bg-neutral-100 px-2 py-0.5 text-xs font-semibold text-neutral-700">?</kbd>
                            </div>
                        </div>
                    </div>

                    <div>
                        <h4 class="mb-2 text-xs font-semibold uppercase tracking-wider text-neutral-400">Ir para (tecle G e depois a letra)</h4>
                        <div class="grid grid-cols-2 gap-x-6 gap-y-2">
                            <div class="flex items-center justify-between"><span class="text-neutral-700">Dashboard</span><kbd class="rounded border border-neutral-200 bg-neutral-100 px-1.5 py-0.5 text-xs font-semibold text-neutral-700">G D</kbd></div>
                            <div class="flex items-center justify-between"><span class="text-neutral-700">Finanças</span><kbd class="rounded border border-neutral-200 bg-neutral-100 px-1.5 py-0.5 text-xs font-semibold text-neutral-700">G F</kbd></div>
                            <div class="flex items-center justify-between"><span class="text-neutral-700">Transações</span><kbd class="rounded border border-neutral-200 bg-neutral-100 px-1.5 py-0.5 text-xs font-semibold text-neutral-700">G T</kbd></div>
                            <div class="flex items-center justify-between"><span class="text-neutral-700">Recorrências</span><kbd class="rounded border border-neutral-200 bg-neutral-100 px-1.5 py-0.5 text-xs font-semibold text-neutral-700">G R</kbd></div>
                            <div class="flex items-center justify-between"><span class="text-neutral-700">Relatórios</span><kbd class="rounded border border-neutral-200 bg-neutral-100 px-1.5 py-0.5 text-xs font-semibold text-neutral-700">G L</kbd></div>
                            <div class="flex items-center justify-between"><span class="text-neutral-700">Contas</span><kbd class="rounded border border-neutral-200 bg-neutral-100 px-1.5 py-0.5 text-xs font-semibold text-neutral-700">G B</kbd></div>
                            <div class="flex items-center justify-between"><span class="text-neutral-700">Cartões</span><kbd class="rounded border border-neutral-200 bg-neutral-100 px-1.5 py-0.5 text-xs font-semibold text-neutral-700">G C</kbd></div>
                            <div class="flex items-center justify-between"><span class="text-neutral-700">Acertos</span><kbd class="rounded border border-neutral-200 bg-neutral-100 px-1.5 py-0.5 text-xs font-semibold text-neutral-700">G A</kbd></div>
                            <div class="flex items-center justify-between"><span class="text-neutral-700">Contatos</span><kbd class="rounded border border-neutral-200 bg-neutral-100 px-1.5 py-0.5 text-xs font-semibold text-neutral-700">G P</kbd></div>
                            <div class="flex items-center justify-between"><span class="text-neutral-700">Notificações</span><kbd class="rounded border border-neutral-200 bg-neutral-100 px-1.5 py-0.5 text-xs font-semibold text-neutral-700">G N</kbd></div>
                            <div class="flex items-center justify-between"><span class="text-neutral-700">Configurações</span><kbd class="rounded border border-neutral-200 bg-neutral-100 px-1.5 py-0.5 text-xs font-semibold text-neutral-700">G S</kbd></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>

@once
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('jamesCommandPalette', ({ items, goShortcuts, searchUrl }) => ({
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
            const matched = term === ''
                ? this.items
                : this.items.filter((item) => this.matchesTerm(`${item.label} ${item.keywords || ''} ${item.group}`, term));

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
            this.$nextTick(() => {
                this.$refs.searchInput?.focus();
                this.$refs.searchInput?.select();
            });
        },

        closePalette() {
            clearTimeout(this.searchTimer);
            this.searchSeq++;
            this.open = false;
            this.$nextTick(() => this.previousFocus?.focus?.());
        },

        openShortcuts() {
            this.open = false;
            this.previousFocus = document.activeElement;
            this.shortcutsOpen = true;
        },

        closeShortcuts() {
            this.shortcutsOpen = false;
            this.$nextTick(() => this.previousFocus?.focus?.());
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
                this.gTimer = setTimeout(() => { this.gArmed = false; }, 800);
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
    }));
});
</script>
@endonce
