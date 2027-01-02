@props([
    'label' => '',
    'name' => 'tags',
    'value' => [],
    'primaryValue' => null,
    'options' => [],
    'xName' => null,
    'xValue' => null,
    'xPrimaryValue' => null,
    'xDisablePrimary' => 'false',
])

@php
    $baseName = str_replace(['[', ']'], ['.', ''], $name);
    // Find base primary name, e.g. items[0][tags] -> items[0][primary_tag_id]
    // If it's just 'tags', it becomes 'primary_tag_id'
    $primaryName = str_replace('tags', 'primary_tag_id', $name);
    if (str_ends_with($primaryName, '[]')) {
        $primaryName = substr($primaryName, 0, -2);
    }
    $selectorId = 'tags-selector-' . md5($name);
    $dialogTitleId = $selectorId . '-dialog-title';
@endphp

<div x-data="{
    open: false,
    previouslyFocused: null,
    search: '',
    creatingTag: false,
    creatingLoading: false,
    creatingError: '',
    newTagName: '',
    newTagColor: '#3b82f6',
    newTagIcon: 'heroicon-o-tag',
    presetColors: ['#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#ec4899', '#06b6d4', '#64748b'],
    options: {{ Js::from($options) }},
    selectedIds: {{ $xValue ?: Js::from(is_array($value) ? array_values($value) : []) }} || [],
    primaryId: {{ $xPrimaryValue ?: Js::from($primaryValue) }} || null,

    init() {
        if (Array.isArray(this.selectedIds)) {
            this.selectedIds = this.selectedIds.map(Number);
        }
        if (this.primaryId) {
            this.primaryId = Number(this.primaryId);
        }
        window.addEventListener('james-tag-created', (event) => {
            const tag = event.detail;
            if (tag && !this.options.some(o => o.id === tag.id)) {
                this.options.push(tag);
                this.options.sort((a, b) => a.name.localeCompare(b.name, 'pt-BR'));
            }
        });
    },

    get selectedOptions() {
        return this.options.filter(o => this.selectedIds.includes(o.id));
    },

    get filteredOptions() {
        if (this.search === '') return this.options;
        const s = this.search.toLowerCase();
        return this.options.filter(o => o.name.toLowerCase().includes(s));
    },

    openModal() {
        window.dispatchEvent(new CustomEvent('james-tooltip-show', { detail: { id: null } }));
        this.previouslyFocused = document.activeElement;
        this.search = '';
        this.open = true;
        this.$nextTick(() => this.$refs.searchInput?.focus());
    },

    closeModal() {
        this.open = false;
        this.$nextTick(() => this.previouslyFocused?.focus());
    },

    toggleTag(id) {
        const index = this.selectedIds.indexOf(id);
        if (index > -1) {
            this.selectedIds.splice(index, 1);
            if (this.primaryId === id) {
                this.primaryId = this.selectedIds.length > 0 ? this.selectedIds[0] : null;
            }
        } else {
            this.selectedIds.push(id);
            if (!this.primaryId && !({{ $xDisablePrimary === 'false' ? 'false' : $xDisablePrimary }})) {
                this.primaryId = id;
            }
        }
    },

    setPrimary(id) {
        if (this.selectedIds.includes(id) && !({{ $xDisablePrimary === 'false' ? 'false' : $xDisablePrimary }})) {
            this.primaryId = id;
        }
    },

    openCreateForm(prefill = '') {
        this.creatingTag = true;
        this.creatingError = '';
        this.newTagName = prefill || this.search.trim();
        this.$nextTick(() => this.$refs.newTagNameInput?.focus());
    },

    cancelCreateForm() {
        this.creatingTag = false;
        this.creatingError = '';
        this.newTagName = '';
    },

    async createTag() {
        const name = this.newTagName.trim();
        if (!name || this.creatingLoading) {
            this.creatingError = 'Informe o nome da tag.';
            return;
        }

        this.creatingLoading = true;
        this.creatingError = '';

        try {
            const response = await fetch('{{ route('financial.tags.store') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                },
                body: JSON.stringify({
                    name,
                    color_hex: this.newTagColor,
                    icon: this.newTagIcon,
                }),
            });

            const data = await response.json();

            if (!response.ok) {
                this.creatingError = data.errors?.name?.[0] || data.message || 'Não foi possível criar a tag.';
                return;
            }

            window.dispatchEvent(new CustomEvent('james-tag-created', { detail: data }));

            if (!this.options.some(o => o.id === data.id)) {
                this.options.push(data);
                this.options.sort((a, b) => a.name.localeCompare(b.name, 'pt-BR'));
            }

            if (!this.selectedIds.includes(data.id)) {
                this.toggleTag(data.id);
            }

            this.search = '';
            this.cancelCreateForm();
            window.dispatchEvent(new CustomEvent('toast', { detail: { type: 'success', message: 'Tag criada e selecionada.' } }));
        } catch (e) {
            this.creatingError = 'Erro de conexão ao criar a tag.';
        } finally {
            this.creatingLoading = false;
        }
    }
}" class="w-full relative" x-effect="if ({{ $xDisablePrimary === 'false' ? 'false' : $xDisablePrimary }}) { primaryId = null; }">

    <!-- Trigger Button & Label -->
    <div class="grid w-full gap-1.5">
        @if($label)
            @if (isset($trigger))
                <span class="inline-flex items-center text-sm font-semibold text-neutral-700">{{ $label }}</span>
            @else
                <label for="{{ $selectorId }}" class="inline-flex items-center text-sm font-semibold text-neutral-700">{{ $label }}</label>
            @endif
        @endif

        @if(isset($trigger))
            <div class="cursor-pointer" @click="openModal()">
                {{ $trigger }}
            </div>
        @else
            <button
                id="{{ $selectorId }}"
                type="button"
                class="flex min-h-11 w-full flex-wrap items-center gap-2 rounded-xl border border-neutral-200 bg-white px-3 py-2 text-left transition-colors hover:border-accent"
                aria-haspopup="dialog"
                aria-controls="{{ $selectorId }}-dialog"
                :aria-expanded="open.toString()"
                @click="openModal()"
            >

                <template x-if="selectedOptions.length === 0">
                    <span class="text-sm text-neutral-400">Selecionar tags...</span>
                </template>

                <template x-for="opt in selectedOptions" :key="opt.id">
                    <span
                        class="tag-chip inline-flex items-center gap-1.5 rounded-md border px-2 py-0.5 text-xs font-semibold relative group"
                        :style="opt.color_hex ? '--tag-color: ' + opt.color_hex + ';' : ''"
                    >
                        <span x-show="primaryId === opt.id && !({{ $xDisablePrimary === 'false' ? 'false' : $xDisablePrimary }})" class="relative -ml-0.5 shrink-0 text-yellow-500">
                            <x-heroicon-s-star class="size-2.5" />
                        </span>
                        <span x-show="opt.svg" x-html="opt.svg" class="shrink-0 flex items-center *:size-3.5"></span>
                        <span x-text="opt.name"></span>
                    </span>
                </template>

                <span class="ml-auto flex items-center justify-center rounded-full p-1 text-neutral-400 transition-colors">
                    <x-heroicon-o-plus class="size-4" />
                </span>
            </button>
        @endif

        <template x-for="id in selectedIds" :key="id">
            <input type="hidden" :name="{{ $xName ? $xName : '`' . $name . (str_ends_with($name, '[]') ? '' : '[]') . '`' }}" :value="id">
        </template>
        <template x-if="primaryId && !({{ $xDisablePrimary === 'false' ? 'false' : $xDisablePrimary }})">
            <input type="hidden" :name="{{ $xName ? $xName . '.replace(\'[tags][]\', \'[primary_tag_id]\').replace(\'tags[]\', \'primary_tag_id\')' : '`' . $primaryName . '`' }}" :value="primaryId">
        </template>
        <x-form-error name="{{ $baseName }}" />
    </div>

    <!-- Modal -->
    <template x-teleport="body">
        <div class="fixed inset-0 z-50 overflow-y-auto overscroll-contain" style="display: none;" x-show="open" x-effect="open ? window.lockAppScroll?.(@js('tags-' . $selectorId)) : window.unlockAppScroll?.(@js('tags-' . $selectorId))" @keydown.escape.window="if (open) closeModal()">
            <div class="fixed inset-0 bg-neutral-900/50 touch-none overscroll-none transition-opacity" data-sheet-backdrop aria-hidden="true" x-ref="backdrop" x-show="open" x-transition.opacity @click.stop.prevent="closeModal()"></div>

            <div class="relative z-10 flex min-h-full items-end justify-center p-0 text-center sm:items-center sm:p-4" @click.self.stop.prevent="closeModal()">
                <div id="{{ $selectorId }}-dialog"
                     role="dialog"
                     aria-modal="true"
                     aria-labelledby="{{ $dialogTitleId }}"
                     class="sheet-modal-panel sheet-safe-bottom sm-sheet-reset-bottom relative flex max-h-[85vh] w-full flex-col overflow-hidden rounded-t-2xl rounded-b-none bg-white text-left shadow-xl transition-[transform,opacity] sm:my-8 sm:max-w-3xl sm:rounded-2xl"
                     x-show="open"
                     x-transition:enter="motion-ease-smooth-out motion-duration-fast"
                     x-transition:enter-start="translate-y-full sm:translate-y-0 sm:opacity-0 sm:motion-scale-large"
                     x-transition:enter-end="translate-y-0 sm:opacity-100 sm:scale-100"
                     x-transition:leave="motion-ease-smooth-out motion-duration-quick"
                     x-transition:leave-start="translate-y-0 sm:opacity-100 sm:scale-100"
                     x-transition:leave-end="translate-y-full sm:translate-y-0 sm:opacity-0 sm:motion-scale-large"
                     x-sheet-drag="{ media: '(max-width: 639px)', backdrop: () => $refs.backdrop, isOpen: () => open, dismiss: () => closeModal() }">

                    <div data-sheet-handle class="shrink-0 bg-white sm:hidden">
                        <div class="sheet-grabber" aria-hidden="true"></div>
                    </div>

                    <!-- Header -->
                    <div data-sheet-handle class="flex shrink-0 items-center justify-between border-b border-neutral-100 bg-white px-6 py-3 sm:rounded-t-2xl sm:py-4">
                        <div>
                            <h3 id="{{ $dialogTitleId }}" class="text-lg font-bold text-neutral-900">Selecione as Tags</h3>
                            <p class="text-sm text-neutral-500">Marque as tags relacionadas. Clique na estrela para definir a principal.</p>
                        </div>
                        <x-tooltip text="Fechar" position="top">
                            <button type="button" class="cursor-pointer rounded-full bg-neutral-50 p-1 text-neutral-400 transition-colors hover:bg-neutral-100 hover:text-neutral-600" aria-label="Fechar seletor de tags" @click="closeModal()">
                                <x-heroicon-o-x-mark class="size-5" />
                            </button>
                        </x-tooltip>
                    </div>

                    <!-- Search Bar -->
                    <div class="px-6 py-4 bg-neutral-50/50 border-b border-neutral-100 shrink-0">
                        <div class="relative">
                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 z-10">
                                <x-heroicon-o-magnifying-glass class="size-5 text-neutral-400" />
                            </div>
                            <x-input placeholder="Buscar tags pelo nome..." x-model="search" x-ref="searchInput" class="pl-10" />
                        </div>
                    </div>

                    <!-- Tags Grid -->
                    <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain touch-pan-y scroll-fade-y bg-white p-6">
                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
                            <template x-for="tag in filteredOptions" :key="tag.id">
                                <div class="relative">
                                    <button type="button"
                                        @click="toggleTag(tag.id)"
                                        class="group flex w-full flex-col items-center gap-3 rounded-xl border-2 p-4 text-center transition-all"
                                        :aria-pressed="selectedIds.includes(tag.id).toString()"
                                        :class="selectedIds.includes(tag.id) ? 'border-accent bg-accent/5 shadow-sm' : 'border-neutral-200 hover:border-neutral-300 hover:bg-neutral-50'">

                                    <div class="shrink-0 flex items-center justify-center font-medium w-12 h-12 text-2xl border-transparent text-white shadow-sm rounded-full transition-all"
                                         :style="`background-color: ${tag.color_hex || '#64748b'}; opacity: ${selectedIds.includes(tag.id) ? '1' : '0.85'};`">
                                        <div x-html="tag.svg" class="w-[55%] h-[55%] flex items-center justify-center [&>svg]:w-full [&>svg]:h-full"></div>
                                    </div>
                                    <span class="text-sm font-semibold transition-colors" :class="selectedIds.includes(tag.id) ? 'text-accent' : 'text-neutral-700 group-hover:text-neutral-900'" x-text="tag.name"></span>

                                    </button>

                                    <!-- Primary Tag indicator -->
                                    <x-tooltip text="Definir como principal" class="absolute! top-2 right-2 z-10" x-show="selectedIds.includes(tag.id) && !({{ $xDisablePrimary === 'false' ? 'false' : $xDisablePrimary }})">
                                        <button type="button" @click.stop="setPrimary(tag.id)"
                                             :aria-label="`Definir ${tag.name} como principal`"
                                             class="cursor-pointer rounded-full p-1 transition-colors"
                                             :class="primaryId === tag.id ? 'text-yellow-500 bg-yellow-100/80 shadow-xs' : 'text-neutral-400 hover:text-yellow-500 hover:bg-yellow-50/70'">
                                            <x-heroicon-s-star class="size-5" x-show="primaryId === tag.id" />
                                            <x-heroicon-o-star class="size-5" x-show="primaryId !== tag.id" />
                                        </button>
                                    </x-tooltip>
                                </div>
                            </template>
                        </div>

                        <div class="py-12 text-center" x-show="filteredOptions.length === 0">
                            <div class="mx-auto size-12 bg-neutral-100 text-neutral-400 rounded-full flex items-center justify-center mb-3">
                                <x-heroicon-o-tag class="size-6" />
                            </div>
                            <p class="text-neutral-500 text-sm">Nenhuma tag encontrada para "<span x-text="search" class="font-semibold text-neutral-700"></span>"</p>
                            <button type="button" class="mt-3 inline-flex items-center gap-1.5 text-sm font-medium text-accent hover:text-accent/80 cursor-pointer" @click="openCreateForm(search.trim())">
                                <x-heroicon-o-plus-circle class="size-4" />
                                <span>Criar tag "<span x-text="search.trim()"></span>"</span>
                            </button>
                        </div>
                    </div>

                    <!-- Inline Create Form -->
                    <div class="px-6 py-4 border-t border-neutral-100 bg-neutral-50/80 shrink-0" x-show="creatingTag" x-transition>
                        <div class="flex flex-col gap-3">
                            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                                <input
                                    type="text"
                                    x-ref="newTagNameInput"
                                    x-model="newTagName"
                                    @keydown.enter.prevent="createTag()"
                                    @keydown.escape.prevent.stop="cancelCreateForm()"
                                    placeholder="Nome da nova tag..."
                                    class="h-10 flex-1 rounded-lg border border-neutral-200 bg-white px-3 text-sm text-neutral-900 placeholder:text-neutral-400 focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/30"
                                >
                                <div class="flex items-center gap-1.5">
                                    <template x-for="color in presetColors" :key="color">
                                        <button
                                            type="button"
                                            class="size-6 rounded-full border-2 cursor-pointer transition-transform"
                                            :style="`background-color: ${color};`"
                                            :class="newTagColor === color ? 'border-neutral-900 scale-110' : 'border-transparent hover:scale-105'"
                                            :aria-label="`Selecionar cor ${color}`"
                                            @click="newTagColor = color"
                                        ></button>
                                    </template>
                                </div>
                            </div>
                            <p class="text-xs text-red-600" x-show="creatingError" x-text="creatingError"></p>
                            <div class="flex items-center justify-end gap-2">
                                <x-button type="button" color="outline" class="min-h-9! py-1.5! text-xs!" @click="cancelCreateForm()">
                                    Cancelar
                                </x-button>
                                <x-button type="button" class="min-h-9! py-1.5! text-xs!" ::disabled="creatingLoading" @click="createTag()">
                                    <span x-show="!creatingLoading">Salvar e selecionar</span>
                                    <span x-show="creatingLoading">Salvando...</span>
                                </x-button>
                            </div>
                        </div>
                    </div>

                    <!-- Footer -->
                    <div class="px-6 py-4 border-t border-neutral-100 bg-neutral-50 rounded-b-2xl flex flex-col sm:flex-row items-center justify-between gap-4 shrink-0">
                        <button type="button" class="text-sm text-accent hover:text-accent/80 font-medium inline-flex items-center gap-1.5 transition-colors cursor-pointer" x-show="!creatingTag" @click="openCreateForm()">
                            <x-heroicon-o-plus-circle class="size-5" />
                            Criar nova tag
                        </button>
                        <div x-show="creatingTag"></div>
                        <x-button type="button" @click="closeModal()" class="w-full sm:w-auto">
                            Concluir Seleção
                        </x-button>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>
