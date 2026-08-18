/** @type {import('tailwindcss').Config} */
export default {
  content: [
    './resources/**/*.blade.php',
    './resources/**/*.js',
    './resources/**/*.ts',
    './resources/**/*.jsx',
    './resources/**/*.tsx',
  ],
  theme: {
    extend: {
      colors: {
        ember: {
          50: '#fff6ed',
          100: '#ffe8cf',
          200: '#ffd09f',
          300: '#ffb26b',
          400: '#ff8c36',
          500: '#ff6b1c',
          600: '#e6520d',
          700: '#bc3d0c',
          800: '#953210',
          900: '#772c10',
        },
        slatefire: '#101826',
        night: '#0a1220',
        dawn: '#f6efe6',
        mint: '#7dd3c7',
      },
      fontFamily: {
        sans: ['Manrope', 'Segoe UI', 'sans-serif'],
        display: ['Fraunces', 'Georgia', 'serif'],
      },
      boxShadow: {
        panel: '0 24px 80px rgba(10, 18, 32, 0.16)',
      },
      backgroundImage: {
        'dashboard-glow':
          'radial-gradient(circle at top left, rgba(255, 107, 28, 0.18), transparent 32%), radial-gradient(circle at top right, rgba(125, 211, 199, 0.16), transparent 28%)',
      },
    },
  },
  plugins: [],
}
