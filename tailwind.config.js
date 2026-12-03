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
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
                serif: ['"Playfair Display"', ...defaultTheme.fontFamily.serif],
            },
            colors: {
                // Warm brass/gold accent — used sparingly (buttons, focus
                // rings, active states) rather than as a dominant color.
                accent: {
                    50: '#FAF6ED',
                    100: '#F3EAD1',
                    200: '#E7D5A3',
                    300: '#D9BC6F',
                    400: '#CCA64A',
                    500: '#B8903A',
                    600: '#99742E',
                    700: '#7A5C27',
                    800: '#654B25',
                    900: '#553F22',
                },
            },
            boxShadow: {
                card: '0 2px 24px -8px rgba(28, 25, 23, 0.12)',
            },
        },
    },

    plugins: [forms],
};
