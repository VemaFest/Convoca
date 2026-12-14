# Auditoría de la interfaz con el tema «Horario de andén»

14 de diciembre de 2026. Los hallazgos 1 a 7 se corrigieron el mismo día, después de medir; siguen abiertos el 8 y el 9. El puntaje es el de antes de corregir.

**Cómo se midió:** Edge sin ventana contra una copia de la base, a 1280 y 375 px, con Superadministrador, Administrador de organización y visitante (220 capturas en `.impeccable/review/sistema/`), más el detector de `impeccable` sobre vistas y CSS. Contraste medido solo en texto sobre fondo liso (no en los gráficos SVG). No se probó en un teléfono físico, con lector de pantalla ni con los demás roles.

## Puntaje

| Dimensión | 0–4 | Hallazgo principal |
|---|---|---|
| Accesibilidad | 3 | Sin fallos de contraste ni controles sin nombre; las páginas de error están en inglés |
| Rendimiento | 3 | CSS 102 kB y JS propio 20 kB sin comprimir; se compilan fuentes que ya no se usan |
| Tema | 3 | Un solo juego de colores; PDF y correos siguen con el azul anterior |
| Teléfono | 2 | Tablas recortadas y acciones de 36 px |
| Integridad | 3 | El detector no marcó problemas reales en la interfaz |
| **Total** | **14 / 20** | **Bien, con trabajo pendiente en teléfono** |

El detector marcó `border-b-2` del encabezado de tabla (intencional), Arial en el correo del gafete (normal en correo) y la animación de `welcome.blade.php` (plantilla de Laravel sin usar). Solo leyó código, así que puede haber más.

## Hallazgos

### P1

1. **Tablas recortadas a 375 px.** `/organizaciones` (las acciones quedan cortadas), `/usuarios`, `/informes/pagos` (3 columnas fuera), inscripciones de un evento e historial de un participante. Se pueden desplazar de lado, pero nada lo indica.
2. **Páginas de error en inglés.** Se ve «404 Not Found». Solo existen vistas propias para 413 y 429, así que 403, 404, 419 y 500 usan las de Laravel. Incumple RNF-14.

### P2

3. **Dos botones primarios en los listados.** «Aplicar» (filtros) pesa igual que «Nuevo…». El patrón está en 20 vistas.
4. **Acciones de fila de 36 px** (`.btn-link`, `min-h-9`): «Ver», «Editar», «Eliminar», «Anular». El proyecto fija 44 px.
5. **Detalle de evento:** diez botones seguidos casi del mismo peso, incluido «Cancelar evento» junto a los de navegación.
6. **Panel de un evento:** si todas las inscripciones son del mismo día, «Inscripciones por fecha» es un punto suelto en un recuadro vacío.
7. **Filtros en teléfono:** ocupan casi toda la primera pantalla y los resultados quedan debajo.

### P3

8. PDF (gafetes, recibos, informes) y correo del gafete siguen con `#2563EB`.
9. `vite.config.js` todavía compila Plus Jakarta Sans, que ya no carga ninguna pantalla. Quitarlo exige tocar ese archivo, cosa que hoy no está permitida.

## Lo que está bien

Contraste AA en todo el texto medido; foco visible; enlace «Saltar al contenido»; `prefers-reduced-motion` respetado; errores de formulario enlazados con su campo; 45 diálogos y 26 casillas recorridos sin fallos.

## Orden sugerido

1. `adapt`: hallazgos 1, 4 y 7.
2. `harden`: hallazgo 2.
3. `layout`: hallazgos 3, 5 y 6.
