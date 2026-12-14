# Auditoría y propuesta: módulo de eventos

14 de diciembre de 2026. Eventos, agenda, sedes y tipos de evento. Auditoría hecha sobre el código antes de tocarlo. Las quince propuestas están aplicadas, aprobadas por Victor. El punto 6 se aplicó solo a eventos: sedes y tipos conservan «Eliminar» en la fila.

| # | Qué pasa | Qué se propone |
|---|---|---|
| 1 | Panel, Inscripciones, Agenda y Comités no comparten encabezado: se pierde de vista qué evento es y en qué estado está | Un encabezado común con nombre, estado y pestañas |
| 2 | Al crear un evento se vuelve al listado, aunque el paso siguiente es abrirlo | El alta continúa en el evento |
| 3 | El detalle no dice qué falta ni dónde comparten el enlace público | Banda «qué sigue»: en Borrador, abrirlo; abierto, el enlace para compartir |
| 4 | Editar desde el detalle devuelve al listado | Volver al detalle |
| 5 | El listado muestra el cupo pero no cuántos van | «7 / 20», leído de `vista_eventos_resumen` |
| 6 | «Eliminar» en cada fila, distinto de planes | El nombre abre el detalle; eliminar va al pie del detalle |
| 7 | La confirmación dice «restaurarl**a**» para un evento y no dice qué pasa con los inscritos | Corregir y decirlo |
| 8 | Sede o tipo en uso: el rechazo aparece después de confirmar | Decirlo antes, sin botón de eliminar |
| 9 | El formulario mezcla identidad, fechas, inscripción e imagen en una sola rejilla; el costo no lleva la «L» como en tarifas | Grupos con título y prefijo «L» |
| 10 | Con un solo tipo de evento hay que elegirlo igual | Preseleccionarlo |
| 11 | La agenda repite la fecha completa en inicio y fin | Agrupar por día y mostrar el horario |
| 12 | Cada actividad nueva obliga a escribir la fecha desde cero | Proponer el fin de la anterior, o el inicio del evento |
| 13 | La sede ofrece cuatro formas de dar la ubicación, todas a la vista | Latitud y longitud plegadas |
| 14 | «Con coordenadas» no sirve para nada | Enlace «Ver en el mapa» |
| 15 | Tipos de evento no dice cuántos eventos usan cada uno | Columna «Eventos» |

No cambian autorización, aislamiento, reglas de negocio ni la API.
