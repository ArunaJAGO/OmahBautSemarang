/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        './app/Http/Controllers/**/*.php',
    ],
    theme: {
        extend: {
            colors: {
                maroon: {
                    DEFAULT: '#8B1A1A',
                    dark: '#6E1414',
                    deep: '#500E0E',
                    light: '#B22222',
                    soft: '#FEE2E2',
                },
                charcoal: {
                    DEFAULT: '#1C1C1C',
                    dark: '#121212',
                    light: '#2E2E2E',
                    muted: '#4A5568',
                },
                cream: {
                    DEFAULT: '#FDF8D8',
                    light: '#FFFBE6',
                    warm: '#F7EEB8',
                },
                wagreen: {
                    DEFAULT: '#25D366',
                    dark: '#128C7E',
                    hover: '#1EBE5D',
                },
                brandyellow: {
                    DEFAULT: '#FFE600',
                    bright: '#FFF04D',
                    dark: '#E6CF00',
                },
            },
            fontFamily: {
                oswald: ['Oswald', 'Impact', 'sans-serif'],
                sans: ['Plus Jakarta Sans', 'system-ui', 'sans-serif'],
            },
            boxShadow: {
                industrial: '0 4px 20px -2px rgba(28, 28, 28, 0.12), 0 2px 6px -1px rgba(28, 28, 28, 0.08)',
                hard: '4px 4px 0px 0px #1C1C1C',
                'hard-maroon': '4px 4px 0px 0px #8B1A1A',
                'hard-yellow': '4px 4px 0px 0px #FFE600',
            },
        },
    },
    plugins: [],
};
