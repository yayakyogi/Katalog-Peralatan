import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                canvas: '#f8f7fc',
                brand: {
                    50: '#f5f0fd',
                    100: '#ede5fa',
                    200: '#ddcdf6',
                    300: '#b893ef',
                    400: '#a37ae9',
                    500: '#9061e3',
                    600: '#7c4ddb',
                    700: '#6834c8',
                    800: '#552aa6',
                },
            },
        },
    },

    plugins: [forms],
};
