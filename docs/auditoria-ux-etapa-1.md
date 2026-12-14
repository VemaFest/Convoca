# Auditoría de UX — etapa 1: `planes` y el panel

13 de diciembre de 2026 · rama `rediseno/ux` · hecha sobre las pantallas reales a 1920, 1280 y 375 px, antes de tocar código.

## Lo más grave

1. **Crear un plan no termina el trabajo, y nada lo dice.** Una organización se asigna a un par plan + modalidad (la tarifa). Un plan recién creado no tiene tarifas y no se puede asignar. Hoy «Guardar plan» vuelve al listado y hay que descubrir solo: Ver → Tarifas → Nueva tarifa.
2. **El listado de planes no muestra los precios**, que es lo primero que se quiere comparar, ni cuántas organizaciones usan cada plan.
3. **Editar un plan o un precio no avisa a quién afecta.** Los límites y las inclusiones se leen en vivo: bajar un máximo le aplica de inmediato a todas las organizaciones del plan.
4. **El borrado bloqueado es un callejón.** Pregunta «¿Eliminar?» cuando no se puede, no dice qué organizaciones lo usan ni lleva a ellas, y el botón «Eliminar» se ofrece igual.
5. **El panel no tiene jerarquía.** Cinco tarjetas del mismo peso; durante un evento en curso lo urgente (registrar entradas) no está, y la acción primaria es «Nuevo evento».

## Pasos que sobran o faltan

- Alta de plan → tarifas: tres pasos sin guía (punto 1).
- Detalle de plan: una pestaña entera para cuatro valores; no dice quién usa el plan.
- Alta de tarifa: pide elegir modalidad aunque quede una sola libre.
- Panel, plataforma: «Planes por vencer» lleva a una búsqueda, no a la organización para renovar; no dice cuántos días faltan.
- Panel, plataforma: las organizaciones **ya vencidas** no aparecen en ningún aviso, y son más urgentes que las que están por vencer.

## Etiquetas y textos

- «Máximo de eventos» no dice qué cuenta (todos los que no estén en la papelera, en cualquier estado).
- «Nada adicional», «Incluye / No incluye»: se entienden, pero obligan a leer fila por fila; no se comparan de un vistazo.
- «Lo usa 1 organización. Cambiales el plan»: singular y plural mezclados.
- «Inscritos del mes» tiene de subtítulo «cupo de eventos abiertos», que es otra cosa.
- El `h1` del panel es el saludo; lo que importa (evento en curso o próximo) va en letra chica.

## Dónde no dice qué va a pasar

- Editar plan y editar tarifa (punto 3).
- Eliminar: «Pasa a la papelera y podés restaurarlo» no dice que deja de poder asignarse.
- Estados vacíos del panel («Sin inscripciones todavía.», «No hay tareas abiertas.») sin siguiente paso. Una organización nueva ve un panel entero de ceros.

## Inconsistencias

- «Editar» abre diálogo desde el listado y página desde el detalle.
- En planes «Eliminar» está en el detalle; en tarifas, en la fila, pegado a «Editar» (a 375 px, apilados).
- Las migas de «Nuevo plan» no enlazan a «Planes»; las de «Editar» sí.
- Dos botones primarios por listado («Nuevo plan» y «Aplicar»).
- «Usuarios» y «Participantes» tienen el mismo ícono.

## Layout y gráficos

- A 375 px los filtros ocupan la primera pantalla antes del primer dato.
- A 1920 px el detalle y los formularios dejan dos tercios vacíos.
- La línea de 30 días con 29 ceros y un pico parece un error; no tiene escala vertical.
- La columna de agenda ocupa 320 px aunque esté vacía.
- «Eventos por estado» muestra tres ceros con el mismo peso que los datos.

## Lo que no cambia

El contrato de listados (`data-list-form`, `data-list-region`, `data-list-status`, `_tabla`), el funcionamiento sin JavaScript, los gráficos en SVG hechos por PHP, la autorización, el aislamiento y las reglas de negocio.
