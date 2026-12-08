const defaultTheme = require('tailwindcss/defaultTheme')

/** @type {import('tailwindcss').Config} */
module.exports = {
  darkMode: 'class',
  content: [
    "./resources/**/*.blade.php",
    "./resources/**/*.js",
    "./resources/**/*.vue",
    "./node_modules/flowbite/**/*.js"
  ],
  theme: {
    extend: {
      fontFamily: {
        sans: ['Nunito', ...defaultTheme.fontFamily.sans],
      },
      colors: {
        brand: {
          50: '#fceeee',
          100: '#f7dbd9',
          200: '#edb8b6',
          300: '#df8c86',
          400: '#cd5951',
          500: '#b53930',
          600: '#972d26',
          700: '#78221c',
          800: '#5a1b16',
          900: '#3f1512',
          950: '#260e0d',
        },
        // Muted dark-mode-only red accent (deep wine) - replaces `brand` wherever
        // the vivid light-mode red would feel too intense against a dark page.
        wine: {
          200: '#d9a8a1',
          300: '#c68b82',
          400: '#b5726a',
          500: '#95564d',
          600: '#6b2b26',
          700: '#5a1b16',
          800: '#4a1612',
          900: '#32100d',
        },
        // Neutral near-black dark-mode surfaces - replaces `stone` card/page
        // backgrounds in dark mode so they read as black, not warm brown-grey.
        night: {
          600: '#424242',
          700: '#333333',
          800: '#262626',
          900: '#1e1e1e',
          950: '#0c0c0c',
        },
      },
      boxShadow: {
        warm: '0 10px 30px -12px rgba(38, 14, 13, 0.25)',
        'warm-lg': '0 25px 50px -12px rgba(38, 14, 13, 0.3)',
      },
    },
  },
  plugins: [
    require('flowbite/plugin')
  ],
}
