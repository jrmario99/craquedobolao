import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Barlow Condensed', ...defaultTheme.fontFamily.sans],
                display: ['Archivo Black', 'Barlow Condensed', ...defaultTheme.fontFamily.sans],
            },

            colors: {
                // Identidade Visual — Craque do Bolão (identidade-visual.md)
                petroleo: {
                    DEFAULT: '#1B4332',
                    50:  '#E8F5EE',
                    100: '#C5E4D2',
                    200: '#9DCFB1',
                    300: '#6CB88A',
                    400: '#3FA069',
                    500: '#1B4332',
                    600: '#163825',
                    700: '#112C1C',
                    800: '#0C2014',
                    900: '#07140C',
                },
                canario: {
                    DEFAULT: '#FFD600',
                    50:  '#FFFDE7',
                    100: '#FFF9C4',
                    200: '#FFF176',
                    300: '#FFEE58',
                    400: '#FFCA28',
                    500: '#FFD600',
                    600: '#F9A825',
                    700: '#F57F17',
                    800: '#E65100',
                    900: '#BF360C',
                },
                royal: {
                    DEFAULT: '#1E40AF',
                    50:  '#EFF6FF',
                    100: '#DBEAFE',
                    200: '#BFDBFE',
                    300: '#93C5FD',
                    400: '#60A5FA',
                    500: '#3B82F6',
                    600: '#2563EB',
                    700: '#1D4ED8',
                    800: '#1E40AF',
                    900: '#1E3A8A',
                },
            },
        },
    },

    plugins: [forms],
};
