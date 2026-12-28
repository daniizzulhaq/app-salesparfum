export default ({ variants, errors }) => ({
    variants: variants.map((variant, index) => ({ ...variant, key: index })),
    errors,
    nextKey: variants.length,

    add() {
        this.variants.push({ key: this.nextKey++, size_ml: '', price: '', is_active: true });
        this.$nextTick(() => this.$root.querySelector('[data-variant]:last-of-type input[data-size]')?.focus());
    },

    remove(index) {
        this.variants.splice(index, 1);
        this.errors = {};
    },

    error(index, field) {
        return this.errors[`variants.${index}.${field}`]?.[0] ?? '';
    },
});
