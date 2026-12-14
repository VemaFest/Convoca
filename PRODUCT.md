# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

Personal de organizaciones que arman eventos (administradores, organizadores, registro de entrada) y el Superadministrador de la plataforma, que vende planes y da de alta organizaciones. Trabajan sobre todo en computadora, de día; en el teléfono registran entradas durante el evento, y todo tiene que funcionar a 375 px.

## Product Purpose

Gestión de eventos multi-organización: una instalación, varias organizaciones con sus eventos, participantes, inscripciones, pagos manuales, asistencia, comités, gafetes e informes. Sale bien si quien organiza sabe en qué está cada evento y qué le toca hacer, sin buscarlo.

## Operating Context

Alta de planes y tarifas, alta de organizaciones; preparar un evento, inscribir, cobrar, registrar la entrada el día del evento. Interfaz en español (voseo), montos en lempiras (`L 1,250.00`), fechas `dd/mm/aaaa`.

## Capabilities and Constraints

- Laravel con Blade SSR y Tailwind 4; sin SPA ni framework de frontend. Librerías nuevas solo con autorización.
- Todo funciona sin JavaScript; el JavaScript solo anima y agiliza. `prefers-reduced-motion` se respeta.
- Los listados siguen el contrato de la skill `isc305` (`data-list-form`, `data-list-region`, `data-list-status`, `_tabla`).
- Los gráficos los dibuja PHP como SVG en el servidor.
- Autorización, aislamiento por organización y reglas de negocio no se tocan.

## Brand Commitments

Nombre: Convoca. Cada organización tiene su logo, que la identifica dentro de la interfaz. El sistema de diseño vive en `docs/diseno.md` (no en DESIGN.md).

## Product Principles

- Una acción primaria por pantalla.
- No pedir lo que ya se sabe o se puede derivar.
- Lo destructivo dice qué va a pasar antes de pasar.
- Los estados vacíos dicen qué hacer.
- La consistencia entre pantallas vale más que una pantalla ingeniosa.

## Accessibility & Inclusion

Contraste AA, objetivos táctiles de 44 px, teclado y lector de pantalla, color nunca como única señal.
