# Convoca — Sistema de diseño

| Campo | Valor |
|---|---|
| Versión | 0.5 «Horario de andén», **tema de toda la interfaz** desde el 14 de diciembre de 2026 |
| Fecha | 13 de diciembre de 2026 |
| Stack | Laravel 13 · Blade SSR · Tailwind 4 · `@tailwindcss/forms` · Vite 8 |
| Archivos | `resources/css/app.css` · `resources/fonts/` · sin `tailwind.config.js` |
| Superficie | Panel interno (modo *Operate*), portal público y acceso. PDF y correos conservan sus estilos propios |

> Los colores, radios y la letra base están en `:root` y `@theme` de `app.css`. En el portal, la acción de inscribirse sigue siendo naranja (`btn-cta`). Las secciones de componentes y formularios que aún citan colores de «Azul confianza» describen la forma; el color vigente es el de la sección 2.

---

## 1. Principios

La idea es la de un tablero de salidas: **primero lo que está pasando o viene, después todo lo demás en filas que se leen de un vistazo.**

1. **Una salida por pantalla.** La banda amarilla (`.salida`) dice qué pasa ahora o qué viene: evento en curso, próximo evento o plan por vencer. No se usa para nada más.
2. **El amarillo señala, no decora.** Solo lo actual o lo que viene: la banda, el ítem activo del riel, la pestaña actual y la selección de texto.
3. **Una acción primaria por pantalla**, en azul ferroviario. Si la banda la tiene, el botón del encabezado pasa a secundario.
4. **La cifra manda, la etiqueta acompaña.** Fechas, conteos y dinero en Barlow Semi Condensed y números tabulares.
5. **Lo que se va a hacer se dice antes.** A quién afecta un cambio, por qué no se puede borrar y qué hacer en su lugar, qué sigue después de guardar.
6. **No pedir lo que ya se sabe.** Con una sola modalidad libre, viene elegida.
7. **El contrato de `isc305` es estructura**, no estilo, y **sin JS todo funciona**.
8. **El color nunca es la única señal.** Contraste AA.

---

## 2. Tokens del tema

### 2.1 Paleta

| Token | Valor | Uso |
|---|---|---|
| `canvas` | `#EEF1F4` | Andén: fondo de página |
| `surface` | `#FFFFFF` | Tarjetas, tablas, formularios |
| `surface-muted` / `sunken` | `#F7F8FA` / `#E8ECF1` | Fila en hover, pie de lista / pistas |
| `border` / `border-control` | `#D5DBE3` / `#6B7789` | Decorativo / controles (3:1 o más) |
| `ink` / `muted` / `subtle` | `#0E1726` / `#3D4A5C` / `#566274` | Texto |
| `primary` (= riel) / hover | `#0B2A4A` / `#184674` | Riel, botón primario, serie diaria |
| `accent` / `accent-soft` | `#1B4F8A` / `#E3EBF5` | Enlaces / opción marcada |
| `señal` (`--c-senal`) | `#FFCC00` | Lo actual o lo que viene. Texto encima siempre en `#0E1726` |
| Semánticos | los de siempre | `badge-success`, `-warning`, `-danger`, `-info`, `-neutral` |

El foco es `accent`; sobre el riel, amarillo.

### 2.2 Series de gráficos

| Serie | Valor |
|---|---|
| Confirmadas | `#166534` |
| Pendientes | `#D97706` |
| Lista de espera | `#2563EB` |
| Serie diaria / hoy | `primary` / `#A67C00`, con la etiqueta «hoy» |

Las tres de estado van con leyenda y cantidad, y con un hueco entre tramos: ninguna depende del color. Validadas como conjunto (separación para daltonismo ΔE 14.7, contraste ≥ 3:1). El azul del riel no sirve de serie: se lee casi gris.

### 2.3 Tipografía

**Barlow** (400, 500, 600, 700) para todo y **Barlow Semi Condensed** (600, 700) para `h1`, fechas y cifras. Se sirven desde `resources/fonts/` con `@font-face` y `font-display: swap`.

| Clase o rol | Tamaño | Uso |
|---|---|---|
| Cuerpo | 15 / 22 | Texto de pantalla. En teléfono los campos van a 16 px |
| `h1` | 34 / 38 (26 / 30 en teléfono) | Uno por pantalla |
| `.hora` | 52 | La cifra grande: la salida, el dinero por cobrar, los límites de un plan |
| `.titulo-salida` | 28 (20 en teléfono) | Nombre de lo que viene |
| `.cifra` | 22 | Fechas en tablas y listas, totales |

La escala cerrada de Tailwind del proyecto sigue valiendo en las vistas.

### 2.4 Forma, densidad y movimiento

- Radios: 4 px en controles, 6 px en tarjetas. **Sin sombras**: separan el borde y el fondo.
- Encabezados de tabla y títulos de sección: línea de 2 px en `ink`, sin mayúsculas.
- `--control-h` 44 px. Espaciado y densidad como en el resto del sistema.
- Movimiento, y nada más que esto: el botón se hunde al tocarlo (`scale(0.97)`, 140 ms) y el diálogo entra con opacidad y escala (200 ms). El panel no anima: se mira muchas veces al día. `prefers-reduced-motion` anula las transiciones con la regla global.

---

## 3. Estructura de la aplicación

Riel de navegación oscuro y contraíble, más el contenido. Tomado de la segunda referencia (sección 8).

```
┌──────────────┐ ┌─────────────────────────────────────────────┐
│ [logo] Org   │ │ h1                            [Acción primaria] │
│              │ │ ┌ data-list-form ──────────────────────────┐ │
│ ⌂ Panel   ●  │ │ └──────────────────────────────────────────┘ │
│ ▦ Eventos    │ │ ┌ data-list-region ────────────────────────┐ │
│ ☺ Particip.  │ │ │ _tabla.blade.php                          │ │
│ …            │ │ └──────────────────────────────────────────┘ │
│              │ │                                               │
│ 🔔 Notific.  │ │                                               │
│ VM Usuario   │ │                                               │
│ «  Contraer  │ │                                               │
└──────────────┘ └─────────────────────────────────────────────┘
  240 px expandido · 88 px contraído        columna de contenido: todo el ancho que deja el riel
  (tinta, sticky, rounded-card)             sin tope ni centrado; los listados se estiran
  anclado a la izquierda del armazón        el armazón ocupa todo el ancho de la ventana
```

**Armazón.** Ocupa el **ancho completo** de la ventana (`p-4`, `lg:flex-row`), sin `mx-auto` ni ancho máximo: el riel queda fijo a la izquierda, con 1 rem de margen hasta el borde, y en pantallas anchas no se corre hacia el centro. Nada del armazón se centra.

**Columna de contenido.** Ocupa **todo el ancho que deja el riel**, sin tope y sin centrado (`flex-1 min-w-0`). Los **listados** (moldes L1, L2 y L3) llenan la columna completa: una tabla aguanta bien el ancho, las columnas solo quedan más holgadas. Los **formularios** (F1 y F2) y el **detalle** (D1) **no se estiran**: su **tarjeta mide lo que mide su contenido** (`max-w-form`, 768 px) y se queda **a la izquierda**, debajo del `h1`, las migas y el resumen de errores, que van en el mismo borde. Nunca se centra con `mx-auto`. La alternativa probada y descartada fue una tarjeta que llena la columna con la rejilla topada dentro: a 1920 px quedaba un vacío blanco de unos 800 px dentro de la tarjeta, y blanco sobre blanco no se lee como margen sino como error. Los listados sí llenan la columna: una tabla aprovecha el ancho (§4.1). Los formularios «de verdad» viven en un diálogo (§6), que lleva su propio ancho y se centra sobre el listado; la tarjeta de la página es su respaldo sin JavaScript. Contiene, en este orden: el aviso de «actuando como» (si aplica), la tarjeta del menú móvil (< `lg`) y `<main id="contenido">`. Los avisos flash y el aviso de contexto empiezan donde empieza esta columna, no sobre el riel.

**Aviso de «actuando como» (`partials/actuando-como`).** Vive en el **layout**, no en una vista: aparece en todas las pantallas mientras el Superadministrador actúa dentro de una organización, y se perdería si estuviera en una. Va **dentro de la columna de contenido**, anclado a su tope con `.alert-pegado` (`sticky top-4`, mismo margen que el riel). Los `alert` son translúcidos (`bg-…/50`); pegado, el texto que pasa por debajo se vería a través, así que `.alert-pegado` pone un fondo opaco debajo del tono. Lleva el botón «Salir de esta organización». **Entrar no muestra mensaje propio**: el aviso permanente es la confirmación. **Salir sí**, porque ahí el aviso desaparece y no queda nada que confirme la acción.

**Riel (`.rail`)**
- Fondo blanco con borde, `rounded-card`, fija con `sticky` y alto de pantalla menos 2 rem. Arriba, el logo de la organización en un `org-logo` de 44 px y su nombre, separados por una línea.
- Enlaces `.rail-link` con ícono (trazo de 1.8 px, 20 px) y nombre (`.rail-label`). Activo: `aria-current="page"`, fondo índigo y texto blanco.
- Abajo: notificaciones, usuario y el botón «Contraer menú».
- **Dos estados**, que decide el servidor con `data-collapsed="true|false"` en el `<nav>`:
  - *Expandido* (240 px, valor por defecto): ícono y nombre.
  - *Contraído* (88 px): solo íconos. El nombre queda en `.sr-only` (los lectores de pantalla lo siguen leyendo) y aparece como tooltip (`data-tip`) al pasar el mouse o al llegar con el teclado.
- **El botón de contraer es un formulario** `POST` a una ruta de preferencias (p. ej. `preferencias/menu`) que invierte el valor guardado en sesión o en `users` y redirige a la misma página. Con JS, el cambio es instantáneo y se guarda igual. Funciona sin JS.
- Por debajo de `lg`, el riel se oculta y aparece una tarjeta superior con logo y nombre que despliega el menú (`<details>` / `<summary>`, enlaces `.nav-link` en grilla de 2 columnas, activo en `accent-soft`). Funciona sin JS.
- No hay barra superior aparte: las migas van encima del `h1` en formularios y detalle.
- Contenido: la columna ocupa todo el ancho a la derecha del riel. Los listados la llenan; las tarjetas de formulario y de detalle miden `max-w-form` y se quedan a la izquierda (§4.5). Los tokens `max-w-page` (1152 px) y `max-w-shell` (1440 px) siguen en `app.css` pero ninguna vista los usa hoy.

## 4. Inventario de componentes

**Regla de implementación.** Dos capas, sin una tercera:
- **Clases CSS** (`@layer components` en `app.css`) para todo lo atómico que aparece en markup generado: botones, inputs, tabla, badges y paginación. `_tabla.blade.php` las usa directamente.
- **Componentes Blade anónimos** (`resources/views/components/ui/`) solo donde se repite cableado y no solo estilo: campo de formulario (etiqueta + error + ayuda + `aria-*`), logo con respaldo, aviso flash y resumen de errores.

| # | Componente | Implementación | Variantes / estados | Dónde |
|---|---|---|---|---|
| 1 | Botón | `.btn` + `.btn-primary` `.btn-secondary` `.btn-ghost` `.btn-danger`; tamaño `.btn-sm` | hover, foco, `disabled` | Todas |
| 2 | Acción de fila | `.btn-link` | hover, foco | Columna de acciones de `_tabla` |
| 3 | Input / select / textarea | `.input` `.select` `.textarea` | normal, foco, `aria-invalid="true"`, `disabled` | Filtros y formularios |
| 4 | Input con prefijo | `.input-group` + `.addon` | igual que input | Montos (`L`), cupo |
| 5 | Checkbox / radio | `.checkbox` `.radio` | marcado, foco, deshabilitado | Formularios |
| 6 | Campo de formulario | `<x-ui.field>` | con ayuda, con error, obligatorio | Los ~25 formularios |
| 7 | Formulario de filtros | `form[data-list-form].list-filters`; hijos `.filter-search`, `.filter-item`, `.filter-item-sm` | — | Los ~25 listados |
| 8 | Región de lista | `[data-list-region]` + `.card overflow-hidden` | `aria-busy="true"` → opacidad 60 % | Los ~25 listados |
| 9 | Tabla | `.table-wrap` > `.table` | fila en hover, celda vacía, numérica | Dentro de `_tabla` |
| 10 | Estado vacío | bloque dentro de `_tabla` | «sin resultados» vs «aún no hay registros» | Dentro de `_tabla` |
| 11 | Pie de lista + paginación | `.list-footer` + `.pagination` | actual, deshabilitada | Dentro de `_tabla` |
| 12 | Badge | `.badge` + tono | 5 tonos (sección 4.3) | Estados de catálogo |
| 13 | Tarjeta | `.card` `.card-body` `.section-title` | — | Formularios, detalle, panel |
| 14 | Aviso | `.alert` + tono; `<x-ui.flash>` | 4 tonos | Mensajes de sesión, límite del plan |
| 15 | Resumen de errores | `<x-ui.error-summary>` | — | Arriba de todo formulario |
| 16 | Logo de organización | `<x-ui.org-logo>` (`.org-logo`) | con imagen, sin imagen (iniciales); 32 / 40 / 64 / 96 px | Barra lateral, portal, evento, gafete |
| 17 | Riel de navegación | `.rail` `.rail-head` `.rail-org` `.rail-link` `.rail-label` `.rail-toggle` | expandido, contraído (tooltip), actual, hover | Layout (≥ `lg`) |
| 17b | Menú móvil | `<details>` + `.nav-link` | actual (`accent-soft`) | Layout (< `lg`) |
| 18 | Migas | `nav[aria-label="Migas"]`, `text-meta` | — | Encima del `h1` en formularios y detalle |
| 19 | Encabezado de página | `h1.text-2xl.font-bold` + estado + acción primaria | con o sin acción | Todas |
| 20 | Pestañas de detalle | `nav.tabs` > `a.tab`; la actual con `aria-current="page"` | actual, hover, foco | Detalle de plan, evento, participante y comité |
| 21 | Lista de definición | `<dl>` en grilla de 2 columnas | — | Páginas de detalle |
| 22 | KPI | `.card` (o `.card-featured`, uno por pantalla) con `.kpi-label`, `.kpi-value` y `.kpi-sub`, más `.progress` | normal, destacado | Panel |
| 24 | Barra de progreso | `.progress > span` (ancho en %) | sobre tarjeta, sobre KPI destacado | KPI, cupos, asistencia |
| 25 | Chip de fecha | `.date-chip` | actual (`aria-current="date"`) | Días del evento en la agenda |
| 26 | Bloque de agenda / tarea | `.slot` + `.slot-past` / `.slot-now` | pasado (tachado), en curso (borde índigo), normal | Columna derecha del panel |
| 27 | Gráfico de línea | SVG generado en el servidor | punto pico marcado, `<title>` por punto | Panel |
| 23 | Confirmación de borrado | página GET o `<dialog>` + `.btn-danger` | — | Eliminar, cancelar inscripción |

### 4.1 Listado: anatomía con el contrato de `isc305`

El orden y los atributos `data-*` son los de la skill. Solo se agregan clases.

```blade
{{-- index.blade.php --}}
<div class="mb-6 flex flex-wrap items-start justify-between gap-4">
  <div>
    <h1 class="text-2xl font-bold">Eventos</h1>
  </div>
  @can('create', App\Models\Evento::class)
    <a href="{{ route('eventos.create') }}" class="btn btn-primary">Nuevo evento</a>
  @endcan
</div>

<form data-list-form data-region="lista-eventos" method="get" class="list-filters">
  <div class="filter-search">
    <label for="q" class="label">Buscar</label>
    <input id="q" type="search" name="q" value="{{ request('q') }}" class="input"
           placeholder="Nombre del evento">
  </div>
  <div class="filter-item">
    <label for="id_estado_evento" class="label">Estado</label>
    <select id="id_estado_evento" name="id_estado_evento" class="select">…</select>
  </div>
  <div class="filter-item-sm">
    <label for="per_page" class="label">Por página</label>
    <select id="per_page" name="per_page" class="select">…</select>
  </div>
  <button type="submit" class="btn btn-primary">Aplicar</button>
  <a href="{{ route('eventos.index') }}" class="btn btn-secondary">Limpiar</a>
</form>

<div data-list-region id="lista-eventos" class="card overflow-hidden">
  @include('eventos._tabla')
</div>
```

**Reglas del formulario de filtros**
- Orden de controles: **Buscar** (siempre primero y el más ancho), filtros de catálogo, rango de fechas si aplica, **Por página**, **Aplicar**, **Limpiar**.
- «Aplicar» se queda visible aunque haya JS: es lo que usa quien no tiene JS y quien navega con teclado.
- «Limpiar» es un **enlace** a la ruta sin parámetros, no un `type="reset"`: `reset` solo vacía los campos y no vuelve a pedir la lista (el mockup usa `reset`; se corrige).
- Más de 4 filtros: los extras van en un `<details>` con `<summary>Más filtros</summary>` dentro del mismo formulario.

**`_tabla.blade.php`**

```blade
@if ($eventos->isEmpty())
  <div class="px-6 py-12 text-center">
    @if (request()->hasAny(['q', 'id_estado_evento', 'id_tipo_evento']))
      <p class="text-base font-semibold">Ningún evento coincide con la búsqueda</p>
      <p class="mt-1 text-ink-muted">Probá con otro texto o quitá los filtros.</p>
      <a href="{{ route('eventos.index') }}" class="btn btn-secondary mt-4">Limpiar filtros</a>
    @else
      <p class="text-base font-semibold">Todavía no hay eventos</p>
      <p class="mt-1 text-ink-muted">Creá el primero para abrir inscripciones.</p>
      <a href="{{ route('eventos.create') }}" class="btn btn-primary mt-4">Nuevo evento</a>
    @endif
  </div>
@else
  <div class="table-wrap">
    <table class="table">
      <caption class="sr-only">Eventos</caption>
      <thead>
        <tr>
          <th scope="col">Evento</th>
          <th scope="col" class="hidden md:table-cell">Sede</th>
          <th scope="col">Fechas</th>
          <th scope="col" class="num hidden lg:table-cell">Cupo</th>
          <th scope="col">Estado</th>
          <th scope="col" class="num">Recaudado</th>
          <th scope="col"><span class="sr-only">Acciones</span></th>
        </tr>
      </thead>
      <tbody>
        @foreach ($eventos as $evento)
          <tr>
            <td>
              <div class="cell-title">{{ $evento->nombre_evento }}</div>
              <div class="cell-sub">{{ $evento->tipo->nombre_tipo_evento }}</div>
            </td>
            <td class="hidden md:table-cell {{ $evento->sede ? '' : 'cell-empty' }}">
              {{ $evento->sede?->nombre_sede ?? 'Sede por definir' }}
            </td>
            …
            <td><x-ui.badge :estado="$evento->estado" /></td>
            <td class="num">…</td>
            <td class="cell-actions">
              <a href="{{ route('eventos.show', $evento) }}" class="btn-link">Ver</a>
              <a href="{{ route('eventos.edit', $evento) }}" class="btn-link">Editar</a>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  <div class="list-footer">
    <p data-list-status aria-live="polite" class="text-meta text-ink-muted">
      Mostrando {{ $eventos->firstItem() }}–{{ $eventos->lastItem() }} de {{ $eventos->total() }}
    </p>
    {{ $eventos->withQueryString()->links() }}
  </div>
@endif
```

> **A verificar con la skill.** En el mockup, el contador «Mostrando 1–5 de 42» está **fuera** de la región, debajo del `h1`. Si el JS de `isc305` solo reemplaza `[data-list-region]`, ese contador deja de actualizarse. Aquí va dentro del pie de la parcial. Si la skill ya actualiza `[data-list-status]` por su cuenta, se deja donde la skill lo ponga.

### 4.2 Tabla

- **Prioridad de columnas.** Cada columna tiene prioridad 1, 2 o 3. Las de prioridad 1 (identificador, estado, acciones) se ven siempre; las de prioridad 2 llevan `hidden md:table-cell` y las de prioridad 3, `hidden lg:table-cell`. Más allá de eso, scroll horizontal dentro de `.table-wrap`, nunca de la página.
- **Columna identificadora:** `cell-title` y, debajo, `cell-sub` con un dato de contexto (tipo, correo, evento). Es la única celda con dos líneas.
- **Valores ausentes:** texto en `cell-empty` («Sin límite», «Sede por definir», «—»). Nunca una celda vacía.
- **Numéricas:** `num` en `th` y `td` (incluye `white-space: nowrap`: «L 209,000.00» nunca se parte). Monto en cero: «Gratuito» o «Sin costo» en `cell-empty`.
- **Acciones de fila:** como máximo dos visibles (`Ver`, `Editar`). «Eliminar» no va en la fila; está en la página de detalle o de edición, para que nadie borre por error haciendo clic en la fila de al lado.
- **Fila borrada (papelera):** acción «Restaurar» en lugar de «Editar».
- Máximo **7 columnas** contando acciones. Si una entidad necesita más, sobra información para un listado.

### 4.3 Badges: tono por estado

**La clase se escribe completa** (`'badge-success'`), nunca armada (`"badge-$tono"`): Tailwind solo genera las clases que encuentra escritas en `content`, y una clase armada sale sin color. Se comprobó en la vista previa. El tono sale de un único lugar en PHP (por ejemplo, `config/convoca.php` o un método `tono()` en cada catálogo), **nunca escrito a mano en la vista**. `<x-ui.badge>` recibe el estado y pinta `badge badge-{tono}`.

| Catálogo | neutral | success | warning | info | danger |
|---|---|---|---|---|---|
| Estado de evento | Borrador | Abierto | Cerrado | Finalizado | Cancelado |
| Estado de inscripción | — | Confirmada | Pendiente | Lista de espera | Cancelada |
| Estado de pago (vista) | Sin costo | Pagado | Parcial | — | Pendiente |
| Estado de tarea | Pendiente | Completada | — | En proceso | Cancelada |
| Organización / usuario | Inactiva | Activa | Plan por vencer | — | Vencida |
| Asistencia | — | Presente | — | — | — |

### 4.4 Paginación

Vista propia en `resources/views/vendor/pagination/convoca.blade.php`, registrada con `Paginator::defaultView('vendor.pagination.convoca')` en `AppServiceProvider`. Marcado:

```blade
<nav class="pagination" aria-label="Paginación">
  {{-- Anterior deshabilitado --}}
  <span aria-disabled="true">Anterior</span>
  <span aria-current="page">1</span>
  <a href="{{ $url }}">2</a>
  …
  <a href="{{ $paginator->nextPageUrl() }}" rel="next">Siguiente</a>
</nav>
```

- Siempre `withQueryString()`: cambiar de página conserva búsqueda y filtros.
- En móvil (`< sm`) solo «Anterior · Página X de Y · Siguiente».
- La página actual es tinta (`primary`), no azul.

### 4.5 Formularios

**Anatomía de página**

```
Migas: Eventos / Nuevo evento
h1  Nuevo evento
┌ x-ui.error-summary (solo si hay errores) ────────────────┐
┌ form.card (max-w-form, a la izquierda; nunca mx-auto) ┐  ┌ aside ┐
│ ┌ .field-grid (2 col. desde sm, 1 en teléfono) ──────┐ │  │(opc.) │
│ │ campo           | campo                             │ │  └───────┘
│ │ campo (otra idea, fila nueva)                       │ │
│ │ bloque ancho (.field-wide: las dos columnas)        │ │
│ └─────────────────────────────────────────────────────┘ │
│ ─────────────────────────────────────────────────────── │
│                      Cancelar  [Secundario] [Primario]   │
└──────────────────────────────────────────────────────────┘
```

**Reglas**
- **La rejilla de campos (`.field-grid`).** Los campos no van estirados ni apilados a mano: van en una rejilla de dos columnas desde `sm` y de **una sola columna en teléfono** (a 375 px dos campos serían dos campos apretados). La regla del molde, en dos frases: **los campos llenan las columnas en orden, y un campo que pertenece a otra idea empieza fila nueva** (`.field-row`). Un bloque con su propia rejilla o texto largo ocupa las dos columnas (`.field-wide`). No se decide caso por caso: se aplica la regla.
- **Ancho: la tarjeta mide lo que su contenido.** La tarjeta lleva `max-w-form` (768 px, `--container-form`) y la rejilla de dentro lleva el mismo tope, así que a cualquier ancho de pantalla los campos no crecen y no queda un vacío blanco dentro de la tarjeta. Ambas se quedan a la izquierda, con el encabezado; ninguna se centra. Sin tope, dos columnas sobre una tarjeta de 2400 px medirían 1200 px por campo. Los bloques que necesitan aire (un logo con su control de archivo, un fieldset con su propia rejilla) ocupan las dos columnas con `.field-wide`.
- **La tarjeta de la página es el respaldo.** Con JavaScript, un formulario F1 o F2 que se abre desde un listado se muestra en un `<dialog>` (ancho propio, centrado sobre el listado, con la misma parcial de campos y la misma rejilla); la página con su tarjeta `max-w-form` es lo que ve quien llega sin JavaScript, quien recarga con la URL del formulario o quien comparte el enlace. Tiene que verse sana aunque casi nadie la vea. El mecanismo está en «Formularios en diálogo».
- **Los huecos son deliberados.** Una fila a medias (un campo solo, con el espacio de al lado vacío) es la regla funcionando, no un descuido. El caso a recordar es `perfil/password` («Cambiar mi contraseña»): «Contraseña actual» va **sola** en su fila, y «Nueva» con «Repetir» van emparejadas debajo, con un hueco arriba a la derecha. La alternativa, poner la contraseña actual al lado de la nueva, es el «arreglo» que **no** se hace: es el único formulario donde equivocarse de casilla cuesta caro.
- Secciones con `section-title` cuando el formulario pasa de 6 campos.
- **Barra de acciones** al final, alineada a la derecha, separada con `border-t border-border pt-5`: `Cancelar` (enlace `btn-ghost`) · secundario · **primario a la derecha**. Un solo primario por formulario.
- Las acciones destructivas no van en esta barra.
- Obligatorio: asterisco visible `*` en `text-danger-fg` con `aria-hidden="true"`, más el atributo `required`. Debajo del título va la leyenda «Los campos con * son obligatorios».
- Ayuda (`help`) debajo del control, en una sola línea («Vacío = sin límite de cupo»).
- `aside` solo para contexto que cambia la decisión: estado actual, límite del plan, ayuda del flujo. En formularios de catálogo (tipo de evento, método de pago) no hay `aside`; llevan la misma rejilla, con uno a tres campos.

**`<x-ui.field>`**: cablea etiqueta, ayuda, error y atributos ARIA:

```blade
@props(['name', 'label', 'help' => null, 'required' => false])
@php
  $id = $attributes->get('id', $name);
  $error = $errors->first($name);
  $describedBy = collect([$help ? "$id-ayuda" : null, $error ? "$id-error" : null])->filter()->join(' ');
@endphp
<div>
  <label for="{{ $id }}" class="label">
    {{ $label }} @if($required)<span class="text-danger-fg" aria-hidden="true">*</span>@endif
  </label>
  {{ $slot }}
  {{-- el control del slot lleva id, name, required, aria-invalid y aria-describedby (ver uso) --}}
  @if ($help)  <p id="{{ $id }}-ayuda" class="help">{{ $help }}</p> @endif
  @if ($error) <p id="{{ $id }}-error" class="field-error">{{ $error }}</p> @endif
</div>
```

Uso:

```blade
<x-ui.field name="cupo" label="Cupo" help="Vacío = sin límite de cupo.">
  <input id="cupo" name="cupo" type="number" min="1" value="{{ old('cupo', $evento->cupo) }}"
         class="input" @error('cupo') aria-invalid="true" aria-describedby="cupo-error" @enderror>
</x-ui.field>
```

**Errores de validación (sin JS = recarga completa)**
1. `<x-ui.error-summary>` arriba del formulario: `alert alert-danger` con `role="alert"`, título «Revisá N campos» y una lista de enlaces `#id-del-campo`.
2. Cada campo con error: `aria-invalid="true"`, borde `danger-solid` y mensaje `field-error`.
3. Todo campo conserva su valor con `old()`, incluidos los selects.
4. Archivo (logo, comprobante): si falla otra validación, el archivo se pierde. Lo dice la ayuda del campo («Si hay errores, volvé a seleccionar el archivo»).

**Logo y comprobante:** `<input type="file" class="input-file">`. Es el control nativo (todo funciona sin JavaScript y el nombre del archivo lo escribe el navegador), con la caja de un `.input` (44 px mínimo) y el botón «Seleccionar archivo» dentro, a la izquierda, con el aspecto de `.btn-secondary`; se estiliza con la variante `file:` de Tailwind 4, sin ocultar el input ni reemplazarlo. Con `aria-invalid` toma el borde de error como los demás controles. Se usa en `organizaciones.logo_path`, `eventos.logo_path` y `pagos.comprobante_path`. En edición, se muestra la imagen actual en un `org-logo` de 64 px a la izquierda del control, con un checkbox «Quitar logo».

### 4.6 Confirmación de borrado

Borrar es suave (papelera), pero igual se confirma.

- **Sin JS:** el botón «Eliminar» del detalle o la edición es un enlace a `GET /eventos/{evento}/eliminar`. Esa página es una tarjeta `max-w-md`: «¿Eliminar *Taller de Intercesión*? Pasa a la papelera y podés restaurarlo.», `Cancelar` (enlace) y un formulario `POST` con `@method('DELETE')` y `btn-danger`.
- **Con JS:** el mismo enlace abre un `<dialog>` con la misma tarjeta (`shadow-overlay`).
- Si `isc305` ya trae un patrón de borrado, se usa el de la skill. De aquí solo se toma el aspecto de la tarjeta.

### 4.7 Mensajes flash

`<x-ui.flash>` lee `session('ok')`, `session('error')` y `session('aviso')` y pinta un `alert` del tono correspondiente arriba del `h1`, con `role="status"` (ok y aviso) o `role="alert"` (error). Sin cierre automático por tiempo: se va con la siguiente navegación. Empieza donde empieza la columna de contenido (§3). **No se usa para confirmar un cambio de contexto que ya tiene aviso permanente**: entrar a una organización no lleva mensaje, porque el aviso de «actuando como» ya lo dice.

### 4.8 Logo de organización

```blade
@props(['path' => null, 'nombre', 'size' => 40])
<span class="org-logo {{ $path ? '' : 'org-logo-fallback' }}"
      style="width: {{ $size }}px; height: {{ $size }}px">
  @if ($path)
    <img src="{{ Storage::url($path) }}" alt="Logo de {{ $nombre }}">
  @else
    <span aria-hidden="true">{{ Str::of($nombre)->explode(' ')->take(2)->map(fn ($p) => Str::substr($p, 0, 1))->join('') }}</span>
    <span class="sr-only">{{ $nombre }}</span>
  @endif
</span>
```

- Caja siempre clara con borde y `object-contain`: un logo horizontal, cuadrado, oscuro o transparente se ve completo y sin recortes.
- Tamaños: 32 (tablas, menú móvil), 44 (riel, siempre con su fondo blanco), 64 (formularios, detalle), 96 (portal público, gafete).
- El logo nunca se usa para teñir la interfaz.

### 4.9 Detalle con pestañas

Evento, participante y comité tienen página de detalle con pestañas que son **enlaces a rutas** (`/eventos/5/inscripciones`, `/eventos/5/agenda`), no pestañas con JS. Cada pestaña que tiene lista usa el mismo contrato `data-list-form` / `data-list-region`, con su propio `data-region` e `id`.

> **A verificar con la skill.** Si una página tiene dos listas, sus parámetros (`q`, `page`) chocan. Lo normal es una lista por pestaña. Si algún caso necesita dos, se resuelve en `isc305`, no en el diseño.

**Clases de las pestañas.** `nav.tabs` con enlaces `.tab`; la pestaña actual lleva `aria-current="page"` y eso es lo que la subraya en índigo (no hay clase de «activa»). Son enlaces a rutas: sin JS. El encabezado completo del detalle (migas, `h1` con acciones y pestañas) está en `resources/views/planes/_encabezado.blade.php`; la pestaña que tiene lista (molde L2) va debajo, sin `h1` propio, con un `h2` y su acción primaria. Referencia: `planes/{plan}` (Datos) y `planes/{plan}/tarifas` (Tarifas). Las clases usan `flex-wrap` y no scroll horizontal, porque el scroll recortaría el subrayado.

### 4.10 Panel (dashboard)

Molde **P1**. Arriba el nombre (de la organización o «Plataforma») y la fecha; debajo la **salida**; después dos columnas (`minmax(0,1fr)` y 22 rem, desde `xl`).

| Bloque | Panel de la organización | Panel de la plataforma |
|---|---|---|
| Salida | Evento en curso: entradas registradas y **Registrar entradas**. Si no, próximo evento: fecha, sede, hora, confirmados/cupo. Si no, qué hacer | El plan más urgente: primero el que todavía se puede renovar a tiempo, después el vencido más reciente |
| Izquierda | Próximos eventos (tabla) con los estados de evento debajo; inscripciones de 30 días | Tabla por organización |
| Derecha | Resumen (por cobrar en grande), inscripciones por estado, agenda o tareas | Totales; planes por renovar (6 y el enlace al resto) |

- **La serie diaria son barras** (`x-grafica.dias`), una por día, con hoy resaltado. La línea (`x-grafica.linea`) queda en el panel de un evento.
- El SVG lo calcula PHP y llega dibujado, sin JS. Los textos del gráfico van en HTML para no encogerse en el teléfono, y una frase resume la serie.
- Un bloque vacío dice cómo se llena.
- **Nunca «entradas de hoy»** (una asistencia por inscripción) ni «pagos por revisar» (no existen).

### 4.11 Pantallas fuera del molde

| Pantalla | Diferencia |
|---|---|
| **Registro de entrada (QR)** | Pensada primero para teléfono, en una columna y con el menú plegado. En computadora (≥ lg) lleva el riel y dos columnas: a la izquierda el resultado, la cámara y el código; a la derecha la búsqueda por nombre (13 dic 2026: se usaba sin riel a cualquier ancho y en computadora quedaba como un teléfono). Resultado de la lectura en un bloque grande `alert` de ancho completo (`success` «Entrada registrada», `warning` «Ya registró entrada a las 8:12 a. m.», `danger` «Código no válido»), nombre en `text-2xl`. Siempre existe la entrada manual del código como formulario normal: la cámara es la mejora progresiva. |
| **Portal público** | Sin riel. Encabezado blanco con `org-logo` de 96 px y nombre de la organización. Cuerpo en `text-base`, `max-w-3xl`. Mismos componentes de formulario. |
| **Gafete PDF** | DomPDF no ejecuta Tailwind. Plantilla propia con CSS en línea que **copia los valores** de los tokens (tinta `#0F172A`, índigo `#4F46E5`, borde `#E2E8F0`, Inter o DejaVu Sans). Si cambia un token, se actualiza aquí a mano. |
| **Inicio de sesión** | El gafete (§4.12), con la marca de Convoca, no la de una organización. |
| **Auditoría** | Listado estándar de solo lectura: sin acción primaria ni acciones de fila, con el filtro de rango de fechas obligatorio. |

---

### 4.15 Pago

No hay pasarela (decisión de alcance): el pago se registra a mano. La lista de inscripciones ofrece «Registrar pago» en cada fila cobrable. En el enlace de consulta del portal hay una **simulación** (pedido de Victor, 14 dic 2026): tarjeta de muestra de solo lectura, sin formulario ni `name`, que no envía nada ni cambia el saldo, y se anuncia como demostración. Sin JS no aparece.

### 4.14 Gafetes e informes

La entrada con QR y el gafete de recepción repiten el gafete del acceso: cabecera `primary` con la ranura del cordón, franja amarilla, cuerpo blanco y talón punteado («Participante» o «Equipo»). Recepción muestra hasta dos comités y «y N más»; un nombre de más de 24 caracteres baja de tamaño. El informe en PDF lleva la misma cabecera, un resumen (filas y totales), la tabla con filas alternas, las cifras a la derecha y el pie con fecha, quién lo generó y número de página. En pantalla, el conteo, los totales y las descargas van en una barra arriba de la tabla.

### 4.13 Portal público

Barra fina `primary` con el logo y el nombre de la organización. La cartelera (`max-w-5xl`) es una tabla de salidas en filas: día y mes, nombre, datos, precio y «Inscribirme», que va directo al formulario; el nombre lleva a la presentación. La presentación del evento es de dos columnas desde `lg`: descripción y lugar a la izquierda, y la `salida` fija a la derecha con fecha, lugar, costo, cupo y el botón. **No muestra la agenda** (pedido de Victor, 14 dic 2026, sobre RF-M6-02); la API pública la sigue entregando. El enlace que se comparte desde el detalle interno del evento es el del formulario.

### 4.12 Acceso: el gafete

La pantalla de Iniciar sesión usa `layouts/acceso` (las páginas de error siguen en `layouts/minimal`). Fondo `primary`; a la izquierda, el sello, el titular y una línea que dice qué se hace en Convoca; a la derecha, el formulario como gafete: cinta amarilla con la ranura del cordón, cuerpo blanco y talón perforado. En menos de `lg` se apila. Es la única pantalla donde el amarillo identifica la marca en vez de señalar lo actual, y la única tarjeta con sombra además del diálogo. Clases `.acceso-*` y `.gafete*` en `app.css`.

## 5. Plantillas de pantalla

Las ~50 pantallas salen de 7 moldes. Una pantalla nueva **elige un molde**; no inventa uno.

| Molde | Contenido | Ejemplos |
|---|---|---|
| **L1 · Listado estándar** | encabezado + filtros + región; llena la columna de contenido completa, sin tope | Eventos, participantes, inscripciones, pagos, sedes, usuarios, organizaciones |
| **L2 · Listado anidado** | L1 dentro de una pestaña de detalle, sin `h1` propio; llena la columna completa, como L1 | Agenda de un evento, inscripciones de un evento, miembros y tareas de un comité, contactos de emergencia |
| **L3 · Listado de solo lectura** | L1 sin acción primaria ni edición; llena la columna completa, como L1 | Auditoría, papelera, asistencias |
| **F1 · Formulario estándar** | encabezado a la izquierda + tarjeta `max-w-form` a la izquierda (nunca `mx-auto`) con una `.field-grid` dentro (dos columnas desde `sm`, una en teléfono) + `aside` opcional. Los campos llenan las columnas en orden y un campo que pertenece a otra idea empieza fila nueva; un hueco a la derecha es deliberado (`perfil/password`) | Evento, participante, inscripción, pago, comité |
| **F2 · Formulario de catálogo** | igual que F1 (tarjeta `max-w-form`, `.field-grid` dentro), 1 a 3 campos, sin `aside` | Tipo de evento, método de pago, rol de comité |
| **D1 · Detalle** | encabezado a la izquierda con estado + pestañas + tarjeta `max-w-form` a la izquierda con el `dl` en una `.field-grid` (misma regla y mismo tope que F1) | Evento, participante, comité, organización |
| **P1 · Panel** | encabezado + salida + dos columnas (sección 4.10) | Panel de la organización |

**Implementación de referencia.** Los moldes L1 y F1 se copian de las pantallas reales de `planes`: `resources/views/planes/` (`index`, `_tabla`, `_filtros`, `create`, `edit`, `_form`) y su `PlanQuery`. L3 sale de la papelera de planes (`papelera`, `_tabla_papelera`). Quien construya sedes en el módulo 1 parte de ahí, no de este documento.

---

## 6. Mejora progresiva

| Interacción | Sin JS | Con JS |
|---|---|---|
| Búsqueda | Se escribe y se pulsa «Aplicar» (o Enter) | Debounce de `isc305`; reemplaza `[data-list-region]` |
| Filtros | «Aplicar» | Cambio inmediato al soltar el select (`isc305`) |
| Paginación | Enlaces con `?page=` | `isc305` intercepta y reemplaza la región |
| Carga en curso | — | `aria-busy="true"` en la región → opacidad 60 % (requiere que el JS ponga y quite el atributo) |
| Navegación móvil | `<details>` / `<summary>` | igual |
| Contraer el riel | Formulario `POST` que guarda la preferencia y recarga | Cambio instantáneo y se guarda igual |
| Tooltip del riel contraído | CSS (`:hover` y `:focus-visible`) | igual |
| Gráfico del panel | SVG calculado en el servidor, `<title>` por punto | igual |
| Crear y editar (F1, F2) | Página con su formulario (la tarjeta `max-w-form`) | El mismo formulario en un `<dialog>` sobre el listado; la URL real de la página queda en la barra de direcciones (§ «Formularios en diálogo») |
| Borrar y suspender | Página de confirmación | `<dialog>` con la misma tarjeta |
| Registro QR | Código escrito a mano | Lectura con cámara |
| «Más filtros» | `<details>` | igual |

El JS de diseño no agrega más que esto. El de listas es de `isc305` y no se duplica.

### Formularios en diálogo

Es el mismo patrón de mejora progresiva que la skill ya usa en los listados: **el servidor dibuja todo y el JS solo lo mueve de sitio.** Sin librería: un `<dialog>` nativo, `fetch` y `resources/js/dialogo.js` (unas 200 líneas). Sin JavaScript, el mismo enlace navega a la página de siempre, que sigue siendo el respaldo.

- **Una parcial alimenta página y diálogo.** Cada pantalla de formulario o de confirmación tiene su parcial (`_formulario`, `_eliminar`, `_suspender`) y dos secciones: `contenido` (la página, con migas, `h1` y tarjeta) y `dialogo` (el fragmento, con `<x-ui.dialogo>`). La vista extiende `App\Support\Dialogo::layout()`: `layouts.app` normalmente y `layouts.dialogo` (solo el fragmento) cuando llega la cabecera `X-Dialogo`, cuyo valor es la ruta de esa misma pantalla.
- **Abrir.** Un enlace con `data-dialogo` conserva su `href` real. El JS pide ese `href` con `X-Dialogo`, muestra el fragmento con `showModal()` (foco atrapado, Esc cierra, el resto inerte) y empuja la ruta real a la barra de direcciones con `history.pushState`: recargar muestra la página sana, el enlace se comparte y «atrás» cierra el diálogo. El clic en el fondo **no** cierra (un formulario a medio llenar no se pierde); Esc y «Cancelar» sí. Al cerrar, el foco vuelve al enlace que lo abrió.
- **Validación del servidor: 422 con el fragmento ya dibujado.** Un envío con errores no redirige (el JS de `isc305` toma toda redirección por una sesión expirada): el manejador de excepciones vuelve a ejecutar la acción `create`/`edit`/`password` del **mismo controlador y con el mismo middleware**, con los errores y los valores escritos, y responde ese fragmento con código 422. Los campos de contraseña nunca se devuelven escritos.
- **Éxito: 204.** Sin cuerpo; el mensaje viaja en `X-Dialogo-Mensaje` (con `X-Dialogo-Tipo`: `ok`, `aviso` o `error`) y se saca de la sesión para que no reaparezca. El JS cierra el diálogo, muestra el mensaje con las clases del aviso flash de siempre y refresca la región del listado pidiendo su URL actual (con su página y sus filtros): lo hace el propio listado de `isc305`, al que se le avisa con un `popstate`. Si el servidor rechaza una confirmación por una regla de negocio (borrar lo que algo usa), el mismo 204 lleva el mensaje en rojo.
- **Excepción al 204: el éxito que trae un panel.** Crear una organización muestra las credenciales de su primer administrador una sola vez (RN-32), y en un 204 no hay dónde. `Dialogo::panel()` responde **200** con el fragmento del panel (la vista es la respuesta del propio envío, con `Cache-Control: no-store`), marcado con `X-Dialogo-Panel` y con el mensaje en `X-Dialogo-Mensaje`. El JS lo pone en el diálogo ya abierto; el panel queda **retenido**: su única salida es «Ya la copié» (ni Esc, ni «atrás», ni el clic en el fondo), porque la contraseña no se puede volver a pedir; dentro dice cómo restablecerla si se pierde (RF-MT-14). Al cerrarlo refresca la lista como tras cualquier éxito. Sin JavaScript es la página que responde al envío, sin redirección ni flash. No hay ruta que vuelva a dar el panel: recargar reenvía el formulario, que falla por el slug ya usado.
- **Página sin lista.** Donde no hay región que refrescar (eliminar un plan desde su propio detalle) el JS lo avisa con `X-Dialogo-Sin-Lista`; el 204 trae entonces `X-Dialogo-Destino` y deja el mensaje en la sesión, y el JS navega allá: el aviso sale como siempre.
- **Lo que no se devuelve se avisa.** Los campos de contraseña nunca vuelven escritos (`NO_REFLEJAR`), y es correcto; pero si nada lo dice, quien corrige los campos que ve arriba y guarda de nuevo choca otra vez con la contraseña vacía, con el formulario redibujado igual: se ve como un botón que no responde. Por eso `<x-ui.field>` pone junto a cada campo vaciado «Por seguridad este campo se vació. Volvé a escribirlo.» (`.field-aviso`), además de la lista de errores. Es una consecuencia directa del contrato del 422 (y vale también sin diálogo, porque el formulario de la página tampoco refleja contraseñas): **cualquier formulario con contraseña lo hereda**, sin hacer nada, siempre que use `<x-ui.field>`. Para que el primer error se vea, el JS lleva el foco al primer campo con `aria-invalid` y lo centra en el diálogo (`scrollIntoView`).
- **La excepción: «Cambiar mi contraseña» es siempre una página.** `perfil/password` no se abre en diálogo ni su enlace lleva `data-dialogo`. Es la pantalla del cambio obligatorio (RF-MT-16): un diálogo se puede cerrar, y la idea es que no haya salida hasta cambiarla.
- **Cualquier otra respuesta** (redirección, 401, 419, error) se resuelve navegando a la página, que sabe qué hacer. Una pantalla sin sección `dialogo` también cae ahí.
- **Qué no tiene prueba automática.** El contrato del servidor se prueba con Pest (fragmento, 422, 204, aislamiento, orden de middleware). El JS no: no hay navegador ni se instaló un ejecutor de JavaScript. La lista de comprobaciones a mano está en `docs/plan-commits.md` (bloque del diálogo).

---

## 7. Accesibilidad (mínimos verificables)

- Todo control tiene `<label for>`. El placeholder no reemplaza la etiqueta.
- Encabezados de tabla con `scope="col"` y `<caption class="sr-only">`.
- Acciones de solo ícono: nombre accesible siempre. En el riel contraído, el nombre queda en `.sr-only` dentro del enlace y se repite como tooltip visible con mouse y con teclado.
- Contraste según la sección 2.1; bordes de control ≥ 3:1.
- Objetivos táctiles: 44 px en controles; 36 px (`min-h-9`) en acciones de fila y paginación, que van separadas por al menos 6 px.
- `lang="es"` en `<html>`; `aria-current="page"` en navegación, pestañas y paginación.
- Orden de tabulación = orden visual. No se usa `tabindex` positivo.

---

## 8. De dónde sale

Dirección elegida por Victor el 13 de diciembre de 2026 entre tres bocetos (`.impeccable/mocks/decision/`). La auditoría que la motivó está en `docs/auditoria-ux-etapa-1.md`. Para recalibrar: se editan los valores de `:root` en `app.css`, se recalculan los contrastes y se revisan un listado, un formulario y los dos paneles a 1920, 1280 y 375.

## 9. Cambios de flujo de la etapa 1

| Antes | Ahora |
|---|---|
| Crear un plan volvía al listado | Lleva a sus tarifas: sin precio no se puede asignar |
| El listado no mostraba precios ni uso | Precio por modalidad, organizaciones que lo usan y aviso «Sin tarifas» |
| Editar un plan o una tarifa no avisaba | Dice cuántas organizaciones lo reciben de inmediato |
| Borrado bloqueado sin salida | Lista las organizaciones con «Cambiar plan» |
| Gráfico de línea para 30 días | Barras, con hoy resaltado |

## 10. Archivos y verificación

**Instalación**

Laravel 13 ya trae Tailwind 4, `@tailwindcss/vite` y Vite 8. Solo falta el plugin de formularios:

```bash
npm i -D @tailwindcss/forms
npm i @fontsource/inter        # si se autohospeda la fuente
rm tailwind.config.js          # Tailwind 4 no lo lee
```

`vite.config.js` no se toca: el scaffold de Laravel 13 ya usa `@tailwindcss/vite`.

En `resources/js/app.js`: `import '@fontsource/inter/400.css'` (más 500, 600 y 700) si se usa fontsource.

**Rutas de escaneo:** `app.css` declara `@source '../../app/**/*.php'` y `@source '../../config/convoca.php'`, porque las clases de badge (`badge-success`, …) se arman en PHP. Si el tono vive en otro lugar, esa ruta se agrega como `@source`; si no, Tailwind purga la clase y el badge sale sin color.

**Verificado en la v0.3 (Tailwind 3.4), sigue vigente**
- Contrastes de la sección 2.1 calculados con la fórmula de WCAG 2.1. El puerto no cambió ningún valor de color.
- El panel P1 completo (riel en ambos estados, KPI, gráfico, columna condicional) se armó solo con estos tokens, sin valores arbitrarios, y se revisó a 1440, 1100 y 390 px sin desbordes ni errores de consola.
- Las reglas propias de `.input`, `.select` y `.textarea` quedan después de la normalización del plugin y la sobrescriben (borde, radio, relleno).
- Una clase de badge armada (`badge-${tono}`) salió sin color en la vista previa, y por eso existe la regla de la sección 4.3.

**Pendiente de verificar en la v0.4 — hacerlo en el primer commit de la Fase 0.5**

El puerto a Tailwind 4 **no se ha compilado todavía**. Antes de escribir la primera vista, correr `npm run build` y confirmar cuatro cosas, que son donde v4 se comporta distinto:

1. **El plugin de formularios carga** con `@plugin '@tailwindcss/forms' { strategy: class; }` y las clases `form-input`, `form-select`, `form-textarea`, `form-checkbox` y `form-radio` existen.
2. **Las utilidades con nombre se generan**: `min-h-control`, `h-control`, `w-aside`, `max-w-page`, `max-w-form`, `max-w-shell`, `text-meta`, `rounded-control`, `rounded-card`, `shadow-card`, `shadow-overlay`, `grid-cols-agenda`. Son las que cambiaron de espacio de nombre; si alguna no sale, la pantalla se rompe en silencio.
3. **La escala quedó cerrada**: `text-4xl` **no** debe generar nada.
4. **Los modificadores de opacidad funcionan** sobre los colores puenteados con `rgb(var(--c-*))`: `bg-danger-bg/40` y `bg-success-bg/50` deben resolverse con `color-mix()`.

Si algo de eso falla, se arregla en `app.css` y no en las vistas.

**Revisión al crear cada pantalla**
- [ ] Usa un molde de la sección 5.
- [ ] El contrato `data-list-form` / `data-list-region` / `_tabla` está intacto.
- [ ] Funciona con JS desactivado: filtrar, paginar, guardar y borrar.
- [ ] Sin estilos en línea ni valores arbitrarios (`text-[15px]`, `p-[13px]`, `#hex`).
- [ ] Badges con tono desde PHP, no escrito en la vista.
- [ ] Probado a 375 px de ancho.
- [ ] El índigo no pasa del 10 % de la pantalla y hay como mucho un KPI destacado.

---

## Anexo A. Qué cambió en el puerto a Tailwind 4

Ningún valor de diseño cambió: la paleta, la escala, los radios y la densidad son los de la v0.3. Lo que cambió es dónde se declaran y cómo se llaman los espacios de nombre. Esta tabla sirve para depurar si una utilidad no aparece.

| Tailwind 3.4 (`tailwind.config.js`) | Tailwind 4 (`app.css`) |
|---|---|
| `@tailwind base/components/utilities` | `@import 'tailwindcss'` |
| `plugins: [forms({ strategy: 'class' })]` | `@plugin '@tailwindcss/forms' { strategy: class; }` |
| `content: [...]` | `@source '...'` (más la detección automática de v4) |
| `theme.extend.colors.x` | `--color-x` en `@theme inline` |
| `theme.fontSize` (reemplazaba la escala) | `--text-*: initial` y luego `--text-x` + `--text-x--line-height` |
| `theme.extend.fontFamily.sans` | `--font-sans` |
| `theme.extend.borderRadius.x` | `--radius-x` |
| `theme.extend.boxShadow.x` | `--shadow-x` |
| `theme.extend.maxWidth.x` | `--container-x` |
| `theme.extend.minHeight.x` y `height.x` | `--spacing-x` (v4 no tiene espacio de nombre de `min-height`) |
| `theme.extend.width.x` | `--spacing-x` |
| `theme.extend.gridTemplateColumns.x` | `@utility grid-cols-x` (v4 no tiene ese espacio de nombre) |
| `rgb(var(--c-x) / <alpha-value>)` | `rgb(var(--c-x))`; la opacidad la resuelve `color-mix()` |
| `rounded` | `rounded-sm` (v4 corrió la escala de radios y de sombras) |
| `border` sin color usaba `gray-200` | usa `currentColor`: todo borde fija su color |

En v4, `@layer components` con `@apply` sigue funcionando. Las clases propias se declaran con `@utility` solo si deben aceptar variantes (`hover:`, `md:`); las de este archivo no las necesitan, salvo `grid-cols-agenda`.

### Si alguna vez hay que volver a Tailwind 3.4

El puente inverso, por si el proyecto se mueve a una versión anterior de Laravel:

```css
@import 'tailwindcss';
@plugin '@tailwindcss/forms' { strategy: class; }
@source '../../app/**/*.php';

@theme inline {
  --color-canvas: rgb(var(--c-canvas));
  --color-surface: rgb(var(--c-surface));
  --color-ink: rgb(var(--c-ink));
  --color-ink-muted: rgb(var(--c-ink-muted));
  /* … un --color-* por token de la sección 2.1 … */
  --radius-control: var(--radius-control);
  --radius-card: var(--radius-card);
  --text-meta: 0.8125rem;
  --text-meta--line-height: 1.125rem;
}
```

Esta versión del documento asume **Tailwind 4 con Laravel 13.46** (RD-01 de la ERS).

## Patrones agregados el 14 de diciembre de 2026

- **Tabla apilada** (`.table-apilada` más `data-label` en cada celda): en teléfono cada fila es un bloque. Para las tablas que no caben.
- **Filtros plegados** (`<x-ui.mas-filtros />` después de `.filter-search`): en teléfono quedan la búsqueda y el botón «Filtros».
- **Encabezado de evento** (`eventos/_encabezado`): nombre, estado y pestañas en todas las pantallas de un evento.
- **Confirmación bloqueada**: si la regla va a rechazar el borrado, la pantalla lo dice antes y ofrece solo «Entendido».
