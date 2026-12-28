import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: ['./resources/views/**/*.blade.php', './resources/js/**/*.js', './app/Enums/**/*.php'],

    theme: {
        extend: {
            colors: {
                porcelain: { DEFAULT: '#F6F8F7', deep: '#E8EEEB' },
                ink: { DEFAULT: '#21352E', soft: '#78857E' },
                plum: { DEFAULT: '#24634D', deep: '#173F32', soft: '#EAF3ED' },
                amber: { DEFAULT: '#C49B55', deep: '#856329', soft: '#F8F1E5' },
                sage: { DEFAULT: '#3F7D5C', deep: '#2C5F44', soft: '#DDEDE4' },
                rose: { DEFAULT: '#B23A48', deep: '#8E2935', soft: '#F7E0E3' },
            },
            fontFamily: {
                sans: ['"Plus Jakarta Sans Variable"', ...defaultTheme.fontFamily.sans],
                display: ['"Plus Jakarta Sans Variable"', ...defaultTheme.fontFamily.sans],
            },
            minHeight: { tap: '2.75rem' },
            minWidth: { tap: '2.75rem' },
            boxShadow: {
                // Hanya untuk elemen yang benar-benar melayang: nav bawah, toast, dialog.
                float: '0 12px 35px -12px rgb(23 63 50 / 0.22)',
            },
        },
    },

    plugins: [forms({ strategy: 'class' })],
};
