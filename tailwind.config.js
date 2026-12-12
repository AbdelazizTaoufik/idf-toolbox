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
        // brand/wine are driven by CSS custom properties (see resources/css/app.css),
        // which hold a single fixed vivid-red palette (the "Hyper-Saturated Fluid"
        // design system, docs/design-system.md) - kept as CSS vars rather than
        // hardcoded here mainly so the ~330 existing `bg-brand-*`/`border-wine-*`
        // call sites across the app didn't need renaming to pick it up.
        brand: {
          50: 'rgb(var(--color-brand-50) / <alpha-value>)',
          100: 'rgb(var(--color-brand-100) / <alpha-value>)',
          200: 'rgb(var(--color-brand-200) / <alpha-value>)',
          300: 'rgb(var(--color-brand-300) / <alpha-value>)',
          400: 'rgb(var(--color-brand-400) / <alpha-value>)',
          500: 'rgb(var(--color-brand-500) / <alpha-value>)',
          600: 'rgb(var(--color-brand-600) / <alpha-value>)',
          700: 'rgb(var(--color-brand-700) / <alpha-value>)',
          800: 'rgb(var(--color-brand-800) / <alpha-value>)',
          900: 'rgb(var(--color-brand-900) / <alpha-value>)',
          950: 'rgb(var(--color-brand-950) / <alpha-value>)',
        },
        // Muted dark-mode-only red accent (deep wine) - replaces `brand` wherever
        // the vivid light-mode red would feel too intense against a dark page.
        wine: {
          200: 'rgb(var(--color-wine-200) / <alpha-value>)',
          300: 'rgb(var(--color-wine-300) / <alpha-value>)',
          400: 'rgb(var(--color-wine-400) / <alpha-value>)',
          500: 'rgb(var(--color-wine-500) / <alpha-value>)',
          600: 'rgb(var(--color-wine-600) / <alpha-value>)',
          700: 'rgb(var(--color-wine-700) / <alpha-value>)',
          800: 'rgb(var(--color-wine-800) / <alpha-value>)',
          900: 'rgb(var(--color-wine-900) / <alpha-value>)',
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
        warm: '0 10px 30px -12px rgba(69, 10, 10, 0.25)',
        'warm-lg': '0 25px 50px -12px rgba(69, 10, 10, 0.3)',
      },
    },
  },
  plugins: [
    require('flowbite/plugin')
  ],
}
