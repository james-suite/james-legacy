import Alpine from 'alpinejs';
import nfceImport from './nfce-import';
import jamesSelect from './select';
import jamesCommandPalette from './command-palette';
import jamesDatePicker from './date-picker';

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
    cropperLoader ??= Promise.all([
        import('cropperjs'),
        import('cropperjs/dist/cropper.css'),
    ]).then(([module]) => module.default);

    return cropperLoader;
};

window.Alpine = Alpine;

Alpine.data('nfceImport', nfceImport);
Alpine.data('jamesSelect', jamesSelect);
Alpine.data('jamesCommandPalette', jamesCommandPalette);
Alpine.data('jamesDatePicker', jamesDatePicker);

Alpine.start();
