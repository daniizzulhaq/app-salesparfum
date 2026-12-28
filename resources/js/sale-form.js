import { formatMoney, parseMoney } from './format';

/** Formulir penjualan dua langkah: pilih parfum, lalu keranjang dan pembayaran. */
export default ({ catalog, cart, discount, method }) => ({
    catalog,
    cart,
    method,
    discount: formatMoney(discount),
    picking: cart.length === 0,
    search: '',
    category: '',
    openId: null,
    variantId: null,
    qty: 1,

    get categories() {
        return [...new Map(this.catalog.map((product) => [product.category, product.category_label])).entries()];
    },

    get results() {
        const words = this.search.toLowerCase().split(/\s+/).filter(Boolean);

        return this.catalog.filter(
            (product) =>
                (!this.category || product.category === this.category) &&
                words.every((word) => `${product.name} ${product.category_label}`.toLowerCase().includes(word)),
        );
    },

    get subtotal() {
        return this.cart.reduce((sum, line) => sum + line.price * line.qty, 0);
    },

    get bottles() {
        return this.cart.reduce((sum, line) => sum + line.qty, 0);
    },

    get discountTooBig() {
        return parseMoney(this.discount) > this.subtotal;
    },

    get discountValue() {
        return parseMoney(this.discount);
    },

    get total() {
        return Math.max(0, this.subtotal - parseMoney(this.discount));
    },

    toggle(product) {
        this.openId = this.openId === product.id ? null : product.id;
        this.variantId = product.variants[0].id;
        this.qty = 1;
    },

    selected(product) {
        return product.variants.find((variant) => variant.id === this.variantId) ?? product.variants[0];
    },

    add(product) {
        const variant = this.selected(product);
        const line = this.cart.find((item) => item.variant === variant.id);

        if (line) {
            line.qty = Math.min(999, line.qty + this.qty);
        } else {
            this.cart.push({ variant: variant.id, name: product.name, size: variant.size, price: variant.price, qty: this.qty });
        }

        this.openId = null;
        this.search = '';
        this.show(false);
    },

    remove(index) {
        this.cart.splice(index, 1);

        if (this.cart.length === 0) {
            this.show(true);
        }
    },

    show(picking) {
        this.picking = picking;
        if (!window.matchMedia('(min-width: 1024px)').matches) {
            window.scrollTo({ top: 0 });
        }
    },
});
