import forms from '@tailwindcss/forms';

/**
 * Convoca — configuración de Tailwind 3.4 (Laravel 11 + Vite).
 * Los valores viven como variables CSS en resources/css/app.css (:root).
 * Este archivo solo traduce esas variables a nombres de clase.
 * Fuente de verdad: docs/diseno.md
 */
const c = (name) => `rgb(var(--c-${name}) / <alpha-value>)`;

/** @type {import('tailwindcss').Config} */
export default {
  content: [
    './resources/views/**/*.blade.php',
    './resources/js/**/*.js',
    // Las clases de badge (badge-success, …) salen de PHP: enums/config que
    // asignan un tono a cada estado de catálogo. Sin estas rutas Tailwind las purga.
    './app/**/*.php',
    './config/convoca.php',
  ],

  theme: {
    // Escala tipográfica cerrada: reemplaza la de Tailwind. Ver diseno.md §2.3.
    fontSize: {
      xs:   ['0.75rem',   { lineHeight: '1rem' }],     // 12 badges, ayudas, encabezados de tabla
      meta: ['0.8125rem', { lineHeight: '1.125rem' }], // 13 etiquetas, metadatos, paginación
      sm:   ['0.875rem',  { lineHeight: '1.25rem' }],  // 14 cuerpo de la app, celdas, inputs
      base: ['1rem',      { lineHeight: '1.5rem' }],   // 16 títulos de tarjeta, portal público
      lg:   ['1.125rem',  { lineHeight: '1.75rem' }],  // 18 título de sección
      xl:   ['1.375rem',  { lineHeight: '1.75rem' }],  // 22 cifras de KPI
      '2xl': ['1.75rem',  { lineHeight: '2.125rem', letterSpacing: '-0.01em' }], // 28 h1 de página
      '3xl': ['2.25rem',  { lineHeight: '2.5rem', letterSpacing: '-0.02em' }],   // 36 portada del portal público
    },

    extend: {
      fontFamily: {
        sans: 'var(--font-sans)',
      },

      colors: {
        canvas: c('canvas'),
        surface: {
          DEFAULT: c('surface'),
          muted: c('surface-muted'),
          sunken: c('surface-sunken'),
        },
        border: {
          DEFAULT: c('border'),
          control: c('border-control'),
        },
        ink: {
          DEFAULT: c('ink'),
          muted: c('ink-muted'),
          subtle: c('ink-subtle'),
        },
        primary: {
          DEFAULT: c('primary'),
          hover: c('primary-hover'),
        },
        'on-primary': c('on-primary'),
        accent: { DEFAULT: c('accent'), soft: c('accent-soft'), strong: c('accent-strong') },
        focus: c('focus'),
        success: { bg: c('success-bg'), fg: c('success-fg'), border: c('success-border') },
        warning: { bg: c('warning-bg'), fg: c('warning-fg'), border: c('warning-border') },
        danger:  { bg: c('danger-bg'),  fg: c('danger-fg'),  border: c('danger-border'), solid: c('danger-solid') },
        info:    { bg: c('info-bg'),    fg: c('info-fg'),    border: c('info-border') },
        neutral: { bg: c('neutral-bg'), fg: c('neutral-fg'), border: c('neutral-border') },
      },

      borderRadius: {
        control: 'var(--radius-control)',
        card: 'var(--radius-card)',
      },

      minHeight: {
        control: 'var(--control-h)',
      },
      height: {
        control: 'var(--control-h)',
      },

      maxWidth: {
        page: '72rem',   // 1152px contenido de listados
        form: '48rem',   // 768px columna de formulario
        shell: '90rem',  // 1440px ancho máximo de la aplicación completa
      },

      width: {
        aside: '21.25rem', // 340px columna derecha del panel (agenda / tareas)
      },

      gridTemplateColumns: {
        agenda: '3rem minmax(0, 1fr)', // hora + bloque en la agenda del panel
      },

      boxShadow: {
        // Solo para elementos que flotan (menú de usuario, <dialog>). Las tarjetas usan borde.
        overlay: '0 10px 30px -10px rgb(0 0 0 / 0.20), 0 0 0 1px rgb(0 0 0 / 0.05)',
      },
    },
  },

  plugins: [
    // strategy 'class': no reestiliza todos los inputs; .input/.select/.textarea lo aplican.
    forms({ strategy: 'class' }),
  ],
};
