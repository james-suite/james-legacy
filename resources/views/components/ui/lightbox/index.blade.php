<div x-data="{
    lightboxOpen: false,
    imageUrl: '',
    fileName: '',
    lockToken: 'lightbox-' + Math.random().toString(36).slice(2, 10),
    openLightbox(url, name) {
        this.imageUrl = url;
        this.fileName = name;
        this.lightboxOpen = true;
        window.lockAppScroll?.(this.lockToken);
    },
    closeLightbox() {
        this.lightboxOpen = false;
        window.unlockAppScroll?.(this.lockToken);
    }
}" {{ $attributes }}>
    {{ $slot }}

    <!-- Lightbox Modal -->
    <template x-teleport="body">
        <div x-show="lightboxOpen" style="display: none; background-color: rgba(0,0,0,0.95);" class="fixed inset-0 z-50 flex flex-col p-4 md:p-8 touch-none overscroll-none" @click.self.stop.prevent="closeLightbox" @keydown.escape.window="closeLightbox">
            <!-- Top Bar / Actions -->
            <div class="flex justify-end gap-3 mb-4 shrink-0 z-50">
                <!-- Download Button -->
                <x-tooltip text="Baixar original" id="lightbox-download-tooltip" position="bottom" class="inline-flex">
                    <a :href="imageUrl" :download="fileName" style="background-color: rgba(0,0,0,0.5); color: white;" class="p-2.5 hover:bg-black transition-colors rounded-full flex items-center justify-center cursor-pointer" aria-label="Baixar original" aria-describedby="lightbox-download-tooltip">
                        <x-heroicon-o-arrow-down-tray class="size-6" />
                    </a>
                </x-tooltip>
                <!-- Close button -->
                <x-tooltip text="Fechar" id="lightbox-close-tooltip" position="bottom" class="inline-flex">
                    <button type="button" @click="closeLightbox" style="background-color: rgba(0,0,0,0.5); color: white;" class="p-2.5 hover:bg-black transition-colors rounded-full cursor-pointer" aria-label="Fechar" aria-describedby="lightbox-close-tooltip">
                        <x-heroicon-o-x-mark class="size-6" />
                    </button>
                </x-tooltip>
            </div>

            <!-- Image Container -->
            <div class="flex-1 min-h-0 flex items-center justify-center" @click.self.stop.prevent="closeLightbox">
                <img :src="imageUrl" :alt="fileName" class="max-w-full max-h-full object-contain rounded-md shadow-2xl" />
            </div>
        </div>
    </template>
</div>
