/**
 * SETEBAN-GO — Design tokens (Tailwind CSS v3)
 *
 * Referência: https://github.com/cbn-go/site-seteban-go/issues/6 (Sub-issue 2.1)
 * Fonte da marca: "SETEBAN-GO — Manual de Identidade Visual" v1.0 (nov/2026), §05 Cores e §06 Tipografia
 * Documentação: docs/design-tokens-seteban-go.md
 * Contraste:   node scripts/check-contrast.mjs
 *
 * As cores oficiais do manual são o tom 900 de `primary`, o 500 de `accent` e o 600 de `neutral`
 * (também expostas em `brand.*`). As demais tonalidades são derivadas para uso digital.
 *
 * Sem dependências: este arquivo não importa nada de `tailwindcss`, para poder
 * ser lido pelo script de contraste e pela página de preview sem node_modules.
 */

const colors = {
  // Cores oficiais do manual (§05) — valores exatos, não alterar
  brand: {
    red: '#E52421', // Vermelho Chama · Pantone 485 C
    navy: '#14254A', // Azul Profundo · Pantone 2767 C
    white: '#FFFFFF', // Branco
    gray: '#5B6573', // Cinza de Apoio · Pantone 431 C
  },
  // Azul Profundo — cor dominante (fundos e textos)
  primary: {
    50: '#F0F3F8',
    100: '#DDE3EE',
    200: '#BCC7DC',
    300: '#8D9EC0',
    400: '#5E75A0',
    500: '#405781',
    600: '#304468',
    700: '#253655',
    800: '#1B2D52',
    900: '#14254A',
    950: '#0C1730',
    DEFAULT: '#14254A',
  },
  // Vermelho Chama — cor de destaque (símbolo, "GO", chamadas/CTAs)
  accent: {
    50: '#FDEEEE',
    100: '#FBD5D4',
    200: '#F6ABA9',
    300: '#F07C78',
    400: '#EB4F4B',
    500: '#E52421',
    600: '#C21C19',
    700: '#A01714',
    800: '#7E1310',
    900: '#5C0E0C',
    950: '#3A0807',
    DEFAULT: '#E52421',
  },
  // Neutros frios — derivados do Cinza de Apoio (600)
  neutral: {
    0: '#FFFFFF',
    50: '#F5F6F8',
    100: '#EDEFF2',
    200: '#DFE2E7',
    300: '#C5CAD2',
    400: '#9BA2AE',
    500: '#747D8B',
    600: '#5B6573',
    700: '#474F5C',
    800: '#333A45',
    900: '#1F242C',
    950: '#12161B',
  },
  // Feedback (fora da marca; usar só em alertas, badges de status e formulários)
  success: {
    50: '#EEF7F1',
    100: '#D5EDDD',
    300: '#8CCBA2',
    500: '#3A9A5B',
    600: '#2F7D4A',
    700: '#256339',
    800: '#1D4D2D',
    DEFAULT: '#2F7D4A',
  },
  info: {
    50: '#EEF4FB',
    100: '#D6E5F5',
    300: '#93B9E3',
    600: '#2463A8',
    700: '#1D4F87',
    800: '#173F6B',
    DEFAULT: '#2463A8',
  },
  warning: {
    50: '#FDF6E7',
    100: '#FAE8BF',
    300: '#F0C468',
    600: '#A86A06',
    700: '#8A5604',
    800: '#6B4304',
    DEFAULT: '#A86A06',
  },
  // Erro: vermelho mais escuro que o Vermelho Chama, para não confundir com CTA
  danger: {
    50: '#FCEFEE',
    100: '#F7D6D3',
    300: '#E9958E',
    600: '#B42318',
    700: '#912018',
    800: '#7A1A13',
    DEFAULT: '#B42318',
  },
  // WhatsApp — verde da marca só como fundo/ícone; textos usam os tons escuros
  whatsapp: {
    DEFAULT: '#25D366',
    dark: '#128C7E',
    darker: '#075E54',
  },
};

module.exports = {
  content: [
    './resources/views/**/*.blade.php',
    './resources/js/**/*.js',
    './public/**/*.php',
  ],
  theme: {
    container: {
      center: true,
      padding: { DEFAULT: '1rem', sm: '1.5rem', lg: '2rem' },
      screens: { sm: '640px', md: '768px', lg: '1024px', xl: '1200px' },
    },
    extend: {
      colors,
      // Manual §06: Montserrat é a família oficial; Arial como alternativa
      fontFamily: {
        sans: ['Montserrat', 'Arial', '"Helvetica Neue"', 'Helvetica', 'sans-serif'],
      },
      // Pesos do manual: ExtraBold (títulos), Bold (subtítulos/destaques),
      // SemiBold (chamadas), Medium (apoio/legendas), Regular (texto corrido)
      fontWeight: {
        regular: '400',
      },
      // Escala tipográfica (mobile-first; usar md:text-* para ampliar)
      fontSize: {
        display: ['2.75rem', { lineHeight: '1.1', letterSpacing: '-0.01em', fontWeight: '800' }],
        h1: ['2.25rem', { lineHeight: '1.15', letterSpacing: '-0.005em', fontWeight: '800' }],
        h2: ['1.75rem', { lineHeight: '1.25', fontWeight: '800' }],
        h3: ['1.375rem', { lineHeight: '1.3', fontWeight: '700' }],
        h4: ['1.125rem', { lineHeight: '1.4', fontWeight: '700' }],
        'body-lg': ['1.125rem', { lineHeight: '1.75' }],
        body: ['1rem', { lineHeight: '1.7' }],
        small: ['0.875rem', { lineHeight: '1.5' }],
        caption: ['0.75rem', { lineHeight: '1.4', letterSpacing: '0.04em' }],
      },
      maxWidth: {
        prose: '68ch',
      },
      borderRadius: {
        btn: '0.5rem',
        card: '0.75rem',
        badge: '9999px',
      },
      boxShadow: {
        card: '0 1px 2px rgba(12, 23, 48, 0.06), 0 4px 12px rgba(12, 23, 48, 0.08)',
        'card-hover': '0 2px 4px rgba(12, 23, 48, 0.08), 0 12px 24px rgba(12, 23, 48, 0.12)',
        float: '0 6px 20px rgba(12, 23, 48, 0.25)',
      },
      // Foco: primary.600 em fundos claros; usar ring-white em fundos escuros/vermelhos
      ringColor: {
        DEFAULT: colors.primary[600],
      },
    },
  },
  plugins: [],
};
