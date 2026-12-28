const number = new Intl.NumberFormat('id-ID');
const compact = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 });

export const rupiah = (amount) => `Rp\u00a0${number.format(amount || 0)}`;

/** 12500000 menjadi "12,5 jt"; dipakai di sumbu grafik dan ruang sempit. */
export const ringkas = (amount) => {
    if (amount >= 1e9) return `${compact.format(amount / 1e9)} M`;
    if (amount >= 1e6) return `${compact.format(amount / 1e6)} jt`;
    if (amount >= 1e3) return `${compact.format(amount / 1e3)} rb`;

    return number.format(amount || 0);
};

export const parseMoney = (text) => Number(String(text ?? '').replace(/\D/g, '')) || 0;

export const formatMoney = (text) => {
    const digits = String(text ?? '').replace(/\D/g, '').slice(0, 12);

    return digits ? number.format(Number(digits)) : '';
};

/** Titik ribuan muncul saat mengetik, tanpa memindahkan posisi kursor. */
export const maskMoney = (input) => {
    const digitsAfterCaret = input.value.slice(input.selectionStart).replace(/\D/g, '').length;
    input.value = formatMoney(input.value);

    let caret = input.value.length;
    for (let left = digitsAfterCaret; caret > 0 && left > 0; caret--) {
        if (/\d/.test(input.value[caret - 1])) left--;
    }
    input.setSelectionRange(caret, caret);
};
