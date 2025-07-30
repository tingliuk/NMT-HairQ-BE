import forms from '@tailwindcss/forms';
import defaultTheme from 'tailwindcss/defaultTheme';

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
                blueberry: '#6b7a8f',
                lemon: '#dcB239',
                apricot: '#f7882f',
                citrus: '#f7c331',
                beige: '#dcc7aa',
                charcoal: '#3c3c3c',
                indigo: '#c7d2fe',
            },
        },
    },

    plugins: [forms],
};
