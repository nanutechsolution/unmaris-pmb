import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './app/**/*.php',
    ],

    theme: {
        dark: 'class',
        extend: {
            colors: {
                /**
                 * Satu-satunya warna aksen portal camaba.
                 * 600/700 dipakai untuk tombol & link agar kontras >= 4.5:1 di atas putih.
                 */
                /**
                 * Royal blue untuk aksen portal publik. 700/800 dipakai pada
                 * tombol dan tautan agar kontras teks putih tetap >= 4.5:1.
                 */
                royal: {
                    50: '#eff6ff',
                    100: '#dbeafe',
                    200: '#bfdbfe',
                    300: '#93c5fd',
                    400: '#60a5fa',
                    500: '#3b82f6',
                    600: '#2563eb',
                    700: '#1d4ed8',
                    800: '#1e40af',
                    900: '#1e3a8a',
                },

                brand: {
                    50: '#eef2ff',
                    100: '#e0e7ff',
                    200: '#c7d2fe',
                    300: '#a5b4fc',
                    400: '#818cf8',
                    500: '#6366f1',
                    600: '#4f46e5',
                    700: '#4338ca',
                    800: '#3730a3',
                    900: '#312e81',
                },

                /**
                 * Nama lama dipertahankan agar view admin, landing, dan auth
                 * yang belum disentuh tidak kehilangan warna.
                 */
                unmaris: {
                    blue: '#1e3a8a',
                    'blue-light': '#3b82f6',
                    'blue-dark': '#172554',
                    indigo: '#1e3a8a',
                    'indigo-light': '#3b82f6',
                    'indigo-dark': '#1e40af',
                    yellow: '#facc15',
                    'yellow-light': '#fef08a',
                    'yellow-dark': '#eab308',
                    green: '#16a34a',
                    gray: '#6b7280',
                    'gray-light': '#f3f4f6',
                    white: '#FFFFFF',
                    black: '#111827',
                },
            },

            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
                display: ['Figtree', 'sans-serif'],
            },

            boxShadow: {
                // Bayangan tipis untuk kartu portal camaba.
                card: '0 1px 2px 0 rgb(15 23 42 / 0.06)',
                // Dipertahankan agar view lama (admin/landing) tidak berubah.
                neo: '4px 4px 0px 0px rgba(0, 0, 0, 1)',
                'neo-sm': '2px 2px 0px 0px rgba(0, 0, 0, 1)',
                'neo-lg': '6px 6px 0px 0px rgba(0, 0, 0, 1)',
            },

            animation: {
                'fade-in-down': 'fadeInDown 0.5s ease-out',
                'fade-in-up': 'fadeInUp 0.5s ease-out',
            },
            keyframes: {
                fadeInDown: {
                    '0%': { opacity: '0', transform: 'translateY(-20px)' },
                    '100%': { opacity: '1', transform: 'translateY(0)' },
                },
                fadeInUp: {
                    '0%': { opacity: '0', transform: 'translateY(20px)' },
                    '100%': { opacity: '1', transform: 'translateY(0)' },
                },
            },
        },
    },

    plugins: [forms],
};
