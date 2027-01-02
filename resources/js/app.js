import Alpine from 'alpinejs';
import nfceImport from './nfce-import';
import jamesSelect from './select';
import jamesCommandPalette from './command-palette';
import jamesDatePicker from './date-picker';
import { registerSheetDragDirective } from './sheet-drag';
import initUnsavedChangesGuard from './unsaved-changes';
import initScrollFades from './scroll-fade';

let echartsLoader;
let easyMdeLoader;
let cropperLoader;

window.loadEcharts = () => {
    echartsLoader ??= import('echarts').then((module) => {
        window.echarts = module;

        return module;
    });

    return echartsLoader;
};

window.loadEasyMDE = () => {
    easyMdeLoader ??= Promise.all([
        import('easymde'),
        import('easymde/dist/easymde.min.css'),
    ]).then(([module]) => module.default);

    return easyMdeLoader;
};

window.loadCropper = () => {
    cropperLoader ??= import('cropperjs')
        .then((module) => module.default)
        .catch((error) => {
            cropperLoader = null;

            throw error;
        });

    return cropperLoader;
};

const scrollLockTokens = new Set();

const syncScrollLock = () => {
    document.documentElement.classList.toggle('t-scroll-lock', scrollLockTokens.size > 0);
};

window.lockAppScroll = (token) => {
    if (!token) {
        return;
    }
    scrollLockTokens.add(token);
    syncScrollLock();
};

window.unlockAppScroll = (token) => {
    if (!token) {
        return;
    }
    scrollLockTokens.delete(token);
    syncScrollLock();
};

window.Alpine = Alpine;

registerSheetDragDirective(Alpine);

Alpine.data('nfceImport', nfceImport);
Alpine.data('jamesSelect', jamesSelect);
Alpine.data('jamesCommandPalette', jamesCommandPalette);
Alpine.data('jamesDatePicker', jamesDatePicker);

Alpine.start();
initUnsavedChangesGuard();
initScrollFades();
