import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                'blueberry': '#6B7A8F',
                'lemon': '#DCB239',
                'apricot': '#F7882F',
                'citrus': '#F7C331',
                'beige': '#DCC7AA',
                'charcoal': '3C3C3C'
            }
        },
    },

    plugins: [forms],
};
