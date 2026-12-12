import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    // The app ships a light theme only (DESIGN.md). With the default "media" setting, dark: classes in
    // vendor views (Livewire, Laravel pagination) followed the OS setting and turned dark inside light pages.
    darkMode: 'class',

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        './config/navigation.php',
    ],

    theme: {
        extend: {
            colors: {
                ink: { DEFAULT: '#1f2d2a', soft: '#3a4a46' },
                // muted: 4.9:1 on paper, 5.4:1 on white (WCAG AA for small meta text).
                muted: '#5e6d67',
                paper: '#f6f4ef',
                line: '#e5e2da',
                // accent carries white button text: 5.1:1 (hover 6.5:1).
                accent: { DEFAULT: '#ae543d', hover: '#984632', soft: '#f8e9e4' },
                sage: { DEFAULT: '#365149', soft: '#e7ece8' },
                // Marketing site palette (playful wedding: rose buttons on warm cream, wine for the dark blocks).
                // Text pairs (WCAG AA): ink on cream 12:1, white on rose 5.9:1, white on wine 12:1, blush-text on wine 9:1.
                mk: {
                    ink: '#3a2a2e',
                    soft: '#5a464a',
                    cream: '#fbf6ef',
                    blush: '#fbe3df',
                    line: '#ecc9c2',
                    petal: '#e58a8f',
                    rose: '#b04a57',
                    'rose-dark': '#8e3a46',
                    wine: '#4a2b33',
                    'blush-text': '#f6c9c4',
                    sage: '#e7ecdf',
                    'sage-ink': '#4d5c3f',
                    leaf: '#5f7050',
                    butter: '#f3ebdd',
                },
                // Earlier marketing palette (botanical olive on cream); only components/marketing/phone still uses it.
                olive: { DEFAULT: '#4a573f', dark: '#3a4532', soft: '#e8e5da', line: '#d9d4c7' },
                cream: { DEFAULT: '#f7f4ee', deep: '#efeae0' },
            },
            fontFamily: {
                sans: ['"DM Sans"', ...defaultTheme.fontFamily.sans],
                display: ['"Playfair Display"', ...defaultTheme.fontFamily.serif],
                // Marketing site: soft serif headings, rounded sans body, handwritten notes.
                'mk-display': ['Fraunces', 'Georgia', ...defaultTheme.fontFamily.serif],
                'mk-sans': ['Figtree', ...defaultTheme.fontFamily.sans],
                'mk-hand': ['Caveat', 'cursive'],
            },
            boxShadow: {
                soft: '0 1px 2px rgb(31 45 42 / 0.04), 0 4px 16px rgb(31 45 42 / 0.04)',
            },
            borderRadius: {
                xl: '0.875rem',
            },
        },
    },

    plugins: [forms],
};
