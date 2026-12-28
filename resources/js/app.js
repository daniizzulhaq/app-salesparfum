import Alpine from 'alpinejs';
import dashboard from './dashboard';
import { formatMoney, maskMoney, ringkas, rupiah } from './format';
import productForm from './product-form';
import saleForm from './sale-form';
import fieldReport from './field-report';

Object.assign(window, { formatMoney, ringkas, rupiah });

Alpine.data('dashboard', dashboard);
Alpine.data('productForm', productForm);
Alpine.data('saleForm', saleForm);
Alpine.data('fieldReport', fieldReport);

/** Toast: dari session flash (server) atau `$dispatch('toast', { message })`. */
Alpine.data('toaster', (initial = null) => ({
    message: '',
    type: 'success',
    open: false,
    timer: null,

    init() {
        if (initial) {
            this.show(initial);
        }
    },

    show({ message, type = 'success' }) {
        this.message = message;
        this.type = type;
        this.open = true;
        clearTimeout(this.timer);
        this.timer = setTimeout(() => (this.open = false), type === 'error' ? 7000 : 4000);
    },
}));

/** Stepper jumlah; hubungkan dengan x-model pada <x-stepper>. */
Alpine.data('stepper', ({ value, min, max }) => ({
    value,
    min,
    max,

    set(next) {
        const number = Number.parseInt(next, 10);
        this.value = Math.min(this.max, Math.max(this.min, Number.isNaN(number) ? this.min : number));
    },
}));

// Fase capture: nilai sudah berformat sebelum x-model membacanya.
document.addEventListener(
    'input',
    (event) => {
        if (event.target.matches('[data-money]')) {
            maskMoney(event.target);
        }
    },
    true,
);

const setLoading = (button, loading) => {
    button.toggleAttribute('data-loading', loading);
    button.disabled = loading;
};

// Cegah kirim ganda: tombol submit dikunci dan menampilkan spinner.
document.addEventListener('submit', (event) => {
    if (event.defaultPrevented || !event.submitter?.matches('[data-submit]')) {
        return;
    }

    // Ditunda agar name/value tombol tetap ikut terkirim.
    setTimeout(() => setLoading(event.submitter, true));
});

// Buka lagi tombol jika pengguna kembali lewat tombol back browser.
window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
        document.querySelectorAll('[data-submit][data-loading]').forEach((button) => setLoading(button, false));
    }
});

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
}

window.Alpine = Alpine;
Alpine.start();
