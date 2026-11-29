/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/**/*.antlers.html',
        './resources/**/*.antlers.php',
        './resources/**/*.blade.php',
        './resources/**/*.vue',
        './content/**/*.md',
    ],

    theme: {
        extend: {
            colors: {
              // Kleuren uit het logo. gob-blue is het oorspronkelijke teal en alleen
              // nog decoratief; tekst en vlakken met witte tekst gebruiken gob-teal.
              'gob-blue': '#59A4B7',
              'gob-teal': '#2F6F80',
              'gob-teal-dark': '#245A68',
              // Roze uit de oorspronkelijke huisstijl, in twee leesbare varianten:
              // gob-blush (licht, met donkergroene tekst) en gob-rose (oud roze, met witte tekst).
              'gob-blush': '#F9A8D4',
              'gob-blush-light': '#FCE8F0',
              'gob-rose': '#A84B69',
              'gob-rose-dark': '#8C3D57',
              'gob-cream': '#FFFDEB',
              'gob-sand': '#F5ECD7',
              'gob-brown':'#674636',
              'gob-bg':'#F9F9E3',
              'gob-green':'#16423C',
            },
            fontFamily: {
              serif: ['Lora', 'Georgia', 'Cambria', 'serif'],
            },
        },
    },

    plugins: [
        require('@tailwindcss/typography'),
    ],
};
