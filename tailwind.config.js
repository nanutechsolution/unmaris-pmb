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
            // 🎨 PALET WARNA KHUSUS UNMARIS - REFAKTOR TAHAP 1
            // Satu warna aksen: Indigo Tua (calem, kontras baik di atas putih)
            // Kuning HANYA untuk status "Menuggu", tidak untuk asek general
            colors: {
                unmaris: {
                    // Indigo Tua sebagai warna aksen utama - kalem & profesional
                    indigo: '#1e3a8a', // Base (serupa Blue-900 tapi namanya indigo)
                    'indigo-light': '#3b82f6', // Aksen terang (huntun untuk hover/focus)
                    'indigo-dark': '#1e40af', // Aksen gelap (untuk aktif/active)
                    
                    // Kuning hanya untuk status Menunggu/pending
                    yellow: '#facc15', // HANYA untuk status "Menunggu"
                    'yellow-light': '#fef08a', // Untuk background status Menunggu
                    'yellow-dark': '#eab308', // Untuk hover state status Menunggu
                    
                    // Hijau untuk status Valid/Lulus
                    green: '#16a34a',
                    
                    // Abu-abu netral
                    gray: '#6b7280',
                    'gray-light': '#f3f4f6',
                    
                    // Putih & Hitam Mutlak
                    white: '#FFFFFF',
                    black: '#111827',
                }
            },

            // 🌑 SHADOW STYLE: HANYA border tipis, tidak ada shadow neo-brutalist
            // Semua bayangan dihapus, hanya border tipis yang digunakan
            boxShadow: {
                // Semua neo-shadow DIBUANG - gunakan border tipis saja
                'none': 'none',
                'inner': 'inset 0 2px 4px rgba(0, 0, 0, 0.05)',
                'focus': '0 0 0 2px var(--unmaris-indigo-light)',
            },

            // 🔠 TYPOGRAPHY
            fontFamily: {
                // Figtree tetap digunakan tapi tanpa animasi ekstrem
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
                display: ['Figtree', 'sans-serif'], 
            },

            // ✨ ANIMASI: HANYA fade-in, tidak ada bounce
            animation: {
                'fade-in-down': 'fadeInDown 0.5s ease-out',
                'fade-in-up': 'fadeInUp 0.5s ease-out',
                // 'bounce-slight' DIBUANG - tidak digunakan lagi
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
                // keyframes bounceSlight DIBUANG
            },
        },
    },

    plugins: [require('@tailwindcss/forms')],
};