# Especificación de Requerimientos de Software (ERS)
## Sistema **Convoca** — Gestión de eventos multi-organización

| Campo | Dato |
|---|---|
| **Proyecto** | Convoca — Plataforma multi-organización de gestión de eventos |
| **Autor** | Victor Eduardo Molina Alvarado — Cuenta 20232330060 |
| **Asignatura** | Programación Web (ISC305) — UNAH |
| **Versión del documento** | 1.0 |
| **Fecha** | 6 de diciembre de 2026 |
| **Base de datos de referencia** | `convoca_db` v2.0 (tercera forma normal) |
| **Estándar seguido** | IEEE 830 / ISO-IEC-IEEE 29148 (adaptado) |

---

## Tabla de contenido

1. [Introducción](#1-introducción)
2. [Descripción general](#2-descripción-general)
3. [Requerimientos funcionales](#3-requerimientos-funcionales)
4. [Requerimientos no funcionales](#4-requerimientos-no-funcionales)
5. [Reglas de negocio](#5-reglas-de-negocio)
6. [Mapa técnico por módulo](#6-mapa-técnico-por-módulo)
7. [Matriz de trazabilidad](#7-matriz-de-trazabilidad)
8. [Anexos](#8-anexos)

---

# 1. Introducción

## 1.1 Propósito

Este documento especifica los requerimientos funcionales y no funcionales del sistema **Convoca**, una aplicación web multi-organización (multi-tenant) para la gestión completa del ciclo de vida de un evento: creación y publicación del evento, inscripción de participantes, cobro y registro manual de pagos, emisión de gafetes con código QR, control de asistencia mediante escaneo, organización del equipo de trabajo en comités con tareas, y generación de informes.

Está dirigido al docente evaluador de la asignatura, al desarrollador responsable de la implementación y a cualquier persona que deba entender, verificar o dar mantenimiento al sistema.

## 1.2 Alcance

**Nombre del producto:** Convoca.

El sistema permitirá que **varias organizaciones independientes** (iglesias, ministerios, academias, ONG, empresas de capacitación) administren sus propios eventos dentro de una sola instalación y una sola base de datos, con separación estricta de datos entre organizaciones.

**Está dentro del alcance:**

- Administración de la plataforma: planes, tarifas y organizaciones (Superadministrador).
- Módulo 1: eventos, tipos de evento, sedes y agenda de actividades.
- Módulo 2: participantes y contactos de emergencia.
- Módulo 3: inscripciones y pagos registrados manualmente con comprobante.
- Módulo 4: control de asistencia por escaneo de código QR.
- Módulo 5: comités del evento, miembros y tareas.
- Portal público de inscripción por organización (acceso por *slug*).
- Generación e impresión de gafetes con código QR en PDF.
- Dashboards y exportación de informes (PDF y Excel).
- Autenticación, roles y permisos, borrado suave y auditoría de usuarios.

**Queda fuera del alcance (versión 1.0):**

- Pasarelas de pago en línea (tarjeta, PayPal, transferencias automáticas). Todo pago se registra manualmente.
- Facturación electrónica o emisión de documentos fiscales.
- Aplicación móvil nativa (el escáner de QR funciona desde el navegador del teléfono).
- Envío masivo de campañas de correo o SMS.
- Transmisión en vivo, streaming o contenido multimedia del evento.
- Integración con el sistema **Membresía Jóvenes FIHNEC** (prevista como trabajo futuro mediante su API).

## 1.3 Definiciones, acrónimos y abreviaturas

| Término | Definición |
|---|---|
| **Organización** | Entidad inquilina (*tenant*) del sistema. Dueña de sus propios eventos, sedes y participantes. |
| **Multi-tenant** | Arquitectura en la que varias organizaciones comparten una instalación y una base de datos, con aislamiento lógico de datos. |
| **Participante** | Persona registrada por una organización, que puede inscribirse en sus eventos. |
| **Inscripción** | Relación única entre un participante y un evento; genera el token QR del gafete. |
| **Gafete** | Credencial impresa o digital con los datos del participante y su código QR. |
| **Slug** | Identificador corto y único de la organización usado en la URL pública (ej. `/org/fihnec`, RN-34). |
| **SSR** | *Server-Side Rendering*. Vistas renderizadas en el servidor con Blade. |
| **API** | Interfaz de programación de aplicaciones expuesta en JSON y protegida con Sanctum. |
| **Sanctum** | Paquete oficial de Laravel para autenticación por tokens. |
| **Spatie** | Paquete `spatie/laravel-permission` para roles y permisos, con la opción *teams*. |
| **Global Scope** | Filtro automático de Eloquent que restringe las consultas a la organización activa. |
| **Borrado suave** | *SoftDeletes*: el registro se marca con `deleted_at` en lugar de eliminarse. |
| **3FN** | Tercera forma normal. |
| **RF / RNF** | Requerimiento funcional / Requerimiento no funcional. |
| **RN** | Regla de negocio. |

## 1.4 Referencias

1. Script de base de datos `convoca_db_v2.sql` (versión 2.0, tercera forma normal) — documento del proyecto.
2. Guía docente «Borrado suave y auditoría de usuarios en Laravel» (SoftDeletes, `created_by` / `updated_by` / `deleted_by` vía `ModelBase`, Sanctum).
3. Rúbrica del proyecto final de la asignatura ISC305 — Programación Web.
4. Documentación oficial de Laravel 11, Laravel Sanctum y `spatie/laravel-permission`.
5. IEEE Std 830-1998, *Recommended Practice for Software Requirements Specifications*.

## 1.5 Visión general del documento

La sección 2 describe el producto, sus usuarios y sus restricciones. La sección 3 detalla los requerimientos funcionales agrupados por módulo, cada uno con identificador, prioridad y criterios de aceptación. La sección 4 contiene los requerimientos no funcionales; la sección 5 las reglas de negocio que el sistema debe hacer cumplir. La sección 6 traduce cada módulo a su implementación en Laravel (modelos, validaciones, políticas, rutas y endpoints). La sección 7 vincula requerimientos con tablas de la base de datos y la sección 8 reúne los catálogos y vistas de apoyo.

---

# 2. Descripción general

## 2.1 Perspectiva del producto

Convoca es un producto nuevo y autocontenido, no el reemplazo de un sistema existente. Se desarrolla como **aplicación monolítica Laravel con dos frentes de consumo sobre el mismo dominio de negocio**:

```
┌───────────────────────────────────────────────────────────────┐
│                      Navegador del usuario                    │
│  ┌──────────────────┐  ┌──────────────────┐  ┌─────────────┐  │
│  │ Panel interno    │  │ Portal público   │  │ Escáner QR  │  │
│  │ (Blade SSR)      │  │ (Blade SSR)      │  │ (móvil)     │  │
│  └────────┬─────────┘  └────────┬─────────┘  └──────┬──────┘  │
└───────────┼─────────────────────┼───────────────────┼─────────┘
            │  sesión web         │  anónimo          │  token Sanctum
┌───────────▼─────────────────────▼───────────────────▼─────────┐
│                      Laravel 11 (PHP 8.2+)                     │
│  Controladores · Form Requests · Policies · Global Scope org   │
│  Spatie (roles con teams) · Sanctum · ActivityLog · ModelBase  │
└────────────────────────────┬───────────────────────────────────┘
                             │  Eloquent
┌────────────────────────────▼───────────────────────────────────┐
│                   MariaDB 10.11 — convoca_db                   │
│  Catálogos · Planes y tarifas · Organizaciones · Eventos ·     │
│  Participantes · Inscripciones y pagos · Asistencias ·         │
│  Comités y tareas · 3 vistas de consulta                       │
└────────────────────────────────────────────────────────────────┘
```

Todas las organizaciones comparten la base de datos `convoca_db`. El aislamiento se consigue con la columna `id_organizacion` en las tablas propias de la organización (`sedes`, `catalogo_tipos_evento`, `eventos`, `participantes`, `users`), llaves foráneas compuestas que impiden mezclar datos entre organizaciones, y un Global Scope de Eloquent que filtra automáticamente toda consulta.

## 2.2 Funciones principales del producto

| # | Función | Módulo |
|---|---|---|
| F1 | Administrar planes, tarifas y organizaciones inquilinas | M0 |
| F2 | Crear y publicar eventos con sede, tipo, cupo, costo y agenda | M1 |
| F3 | Mantener el padrón de participantes y sus contactos de emergencia | M2 |
| F4 | Inscribir participantes y gestionar cupo y lista de espera | M3 |
| F5 | Registrar pagos manuales con comprobante y calcular saldos | M3 |
| F6 | Emitir gafetes con código QR en PDF | M7 |
| F7 | Registrar la asistencia escaneando el QR del gafete | M4 |
| F8 | Organizar el equipo en comités y asignar tareas con fecha límite | M5 |
| F9 | Permitir la inscripción pública desde el enlace del evento | M6 |
| F10 | Mostrar dashboards y exportar informes a PDF y Excel | M8 |
| F11 | Autenticar usuarios, asignar roles y auditar toda operación | MT |

## 2.3 Características de los usuarios

| Rol (Spatie) | Perfil | Alcance de datos | Capacidades principales |
|---|---|---|---|
| **Superadministrador** | Dueño de la plataforma. Conocimiento técnico alto. `users.id_organizacion = NULL`. | Todas las organizaciones | Planes, tarifas, creación y suspensión de organizaciones, usuarios administradores, auditoría global. |
| **Administrador de organización** | Responsable del sistema dentro de su entidad. Conocimiento medio. | Solo su organización | Todo lo de su organización: sedes, tipos de evento, usuarios, eventos, participantes, inscripciones, pagos, comités, informes. |
| **Organizador** | Coordinador de uno o varios eventos. Usuario final sin perfil técnico. | Solo su organización | Eventos, agenda, participantes, inscripciones, pagos, comités y tareas. No administra usuarios ni la configuración de la organización. |
| **Registro de entrada** | Personal en la puerta del evento. Usa el teléfono. | Solo su organización | Escanear QR, registrar y consultar asistencia. Sin acceso a pagos ni a configuración. |
| **Participante** | Persona inscrita, con cuenta propia (`users.id_participante`). | Solo sus propios datos | Ver eventos abiertos, inscribirse, consultar su saldo, descargar su gafete, ver sus tareas de comité. |
| **Visitante anónimo** | Cualquier persona con el enlace público. Sin cuenta. | Solo eventos publicados | Ver la cartelera pública de la organización e inscribirse en un evento abierto. |

## 2.4 Restricciones de diseño e implementación

| Id | Restricción |
|---|---|
| RD-01 | Backend en **Laravel 13.46**, la versión instalada en el proyecto, sobre la versión de PHP que ese framework exige (confirmar con `php -v` y anotarla acá). El frontend usa **Tailwind 4** con `@tailwindcss/vite`; no hay `tailwind.config.js`. |
| RD-02 | Interfaz interna y portal público en **Blade con renderizado del lado del servidor (SSR)**. |
| RD-03 | **API REST en JSON** autenticada con **Laravel Sanctum** por tokens personales. |
| RD-04 | Motor de base de datos **MariaDB 10.11** con `utf8mb4_unicode_ci`; la compatibilidad con **MySQL 8** se verifica antes de la entrega. El esquema está en **tercera forma normal**. |
| RD-05 | Roles y permisos con **`spatie/laravel-permission`** usando la opción *teams* vinculada a `id_organizacion`. |
| RD-06 | Historial de cambios con **`spatie/laravel-activitylog`**. |
| RD-07 | **Todas** las tablas del sistema implementan borrado suave y auditoría (`created_by`, `updated_by`, `deleted_by`, `created_at`, `updated_at`, `deleted_at`) mediante una clase base `ModelBase` que llena los campos con `Auth::id()`. |
| RD-08 | **No se integra ninguna pasarela de pago.** Los pagos se registran manualmente y se respalda con la imagen o el PDF del comprobante. |
| RD-09 | Una sola base de datos para todas las organizaciones. Prohibido crear bases o esquemas por organización. |
| RD-10 | Autenticación por **`username`**, no por correo electrónico (la tabla `users` ya existe con esa estructura). |
| RD-11 | Los valores de dominio cerrado viven en **tablas de catálogo**, no en `ENUM`. |
| RD-12 | Los datos derivados **no se almacenan**: el estado de pago y los cupos disponibles se calculan en vistas SQL. |
| RD-13 | Idioma de la interfaz: **español**. Moneda: **lempira (HNL)**. Zona horaria: **America/Tegucigalpa**. |
| RD-14 | Los archivos se guardan en disco y la base de datos almacena únicamente la ruta. **Los logos van en el disco `public`; los comprobantes de pago, en el disco privado `local`**, que se nombra explícitamente en el código y no depende de `FILESYSTEM_DISK`. Se sirven solo por una ruta que verifica la policy y la organización (RNF-12). La razón: un comprobante suele ser la foto de una transferencia, con nombres, números de cuenta y montos, y un enlace público se filtra solo (historial, registros del servidor, un reenvío). |
| RD-15 | **`users.password_changed_at`** (`TIMESTAMP NULL`) para el cambio de contraseña obligatorio (RN-33, RF-MT-16). Forma parte del esquema (`docs/convoca_db_v2.sql`, incorporada el 12 de diciembre de 2026). Va en el `create` de `users` (sin `add_*`). Como `users` no hereda de `ModelBase`, la columna no lleva auditoría. |

## 2.5 Suposiciones y dependencias

- El servidor cuenta con PHP 8.2+, Composer, MariaDB 10.11 y la extensión GD o Imagick para generar los códigos QR y los PDF.
- Las organizaciones son creadas por el Superadministrador tras un acuerdo externo al sistema; el cobro del plan a la organización se gestiona fuera de Convoca.
- Los precios de los planes quedan por definir según el costo del hosting; el esquema admite `precio NULL`.
- El personal de registro de entrada dispone de un teléfono con cámara y conexión a internet durante el evento.
- Los participantes pueden carecer de correo electrónico o número de identidad; esos campos son opcionales.
- La misma persona física puede existir como participante en dos organizaciones distintas: la identidad y el correo son únicos solo dentro de cada organización.

## 2.6 Requerimientos futuros (no comprometidos en v1.0)

- Integración con la API del sistema Membresía Jóvenes FIHNEC para importar jóvenes como participantes.
- Pasarela de pago en línea y conciliación automática.
- Certificados de participación generados a partir de la asistencia.
- Registro de salida y asistencia por actividad de la agenda, no solo la entrada al evento.

## 2.7 Alcance agregado a v1.0: notificación por correo

Aprobado por Victor el 13 de diciembre de 2026; deja de ser un requerimiento futuro. **Todavía no se implementa.**

- Va **después del módulo 7**, en su propio bloque: el correo lleva el enlace del gafete, y el gafete nace ahí.
- Envío por **SMTP de Gmail con una contraseña de aplicación**, que vive solo en el `.env` de Victor. `.env.example` conserva marcadores.
- Durante el desarrollo, `MAIL_MAILER=log`.
- Si el envío va en cola o sincrónico se decide al empezar el bloque, y ahí se numeran sus requisitos. Vale RNF-23: una falla de envío no impide la operación principal.

---

# 3. Requerimientos funcionales

**Convenciones.** `Mx` identifica el módulo. La prioridad es **Alta** (indispensable para la entrega), **Media** (importante) o **Baja** (deseable). Cada requerimiento indica los roles autorizados.

## 3.0 Módulo 0 — Administración de la plataforma

| Id | Requerimiento | Prioridad | Roles |
|---|---|---|---|
| RF-M0-01 | El sistema permitirá al Superadministrador registrar, consultar, editar y dar de baja **planes de servicio** con nombre único, máximo de eventos, máximo de participantes e indicadores de si incluye gafetes e informes. Un límite nulo significa «sin límite». | Alta | Superadmin |
| RF-M0-02 | El sistema permitirá definir, para cada plan, una **tarifa por modalidad de cobro** (Gratuito, Mensual, Anual, Por evento), con un único precio por combinación plan–modalidad. El precio podrá quedar sin definir. | Alta | Superadmin |
| RF-M0-03 | El sistema permitirá crear una **organización** con nombre, slug único, correo de contacto, teléfono, logo, plan, modalidad de cobro y fecha de vencimiento. La organización se crea **junto con su primer Administrador de organización**, en la misma transacción (RN-29). El slug lo escribe el Superadministrador (RN-30); del administrador se pide el nombre completo, y su nombre de usuario se propone a partir del slug y se puede editar (RN-31); su contraseña no se escribe: el sistema la genera y se muestra una sola vez (RN-32). | Alta | Superadmin |
| RF-M0-04 | El sistema impedirá asignar a una organización una combinación plan–modalidad que no exista como tarifa.  El formulario no ofrece combinaciones que no existen: presenta un solo selector alimentado de las tarifas (el par plan–modalidad), con el precio cuando está definido y «por definir» cuando no; la regla se vuelve a validar en el servidor. | Alta | Superadmin |
| RF-M0-05 | El sistema permitirá **activar o desactivar** una organización. Una organización inactiva no permitirá el acceso de sus usuarios ni mostrará su portal público. | Alta | Superadmin |
| RF-M0-06 | El sistema mostrará al Superadministrador un listado de organizaciones con su plan, estado, fecha de vencimiento, cantidad de eventos y cantidad de participantes, y señalará las que superan los límites de su plan o están próximas a vencer. | Media | Superadmin |
| RF-M0-07 | El sistema permitirá crear usuarios y asignarles uno o varios roles. El Superadministrador puede crear usuarios de cualquier organización; el Administrador de organización, solo de la suya. | Alta | Superadmin, Admin org |
| RF-M0-08 | El sistema permitirá vincular opcionalmente un usuario a un participante (`users.id_participante`), de modo que ese participante pueda autogestionar sus inscripciones. La relación será uno a uno. | Alta | Superadmin, Admin org |
| RF-M0-09 | El sistema permitirá a cada organización administrar su **catálogo de tipos de evento** (retiro, capacitación, convención, etc.), con nombre único dentro de la organización. | Alta | Admin org |
| RF-M0-10 | El sistema permitirá al Administrador de organización editar los datos y el logo de su propia organización, sin poder cambiar su plan ni su estado. | Media | Admin org |

**Criterios de aceptación del módulo.** Al intentar guardar una organización con un slug ya usado, el sistema rechaza la operación y muestra el error en el campo correspondiente. Al crear un evento número 3 en una organización con plan Gratuito (`max_eventos = 2`), el sistema lo impide e informa el límite alcanzado.

## 3.1 Módulo 1 — Gestión de eventos

| Id | Requerimiento | Prioridad | Roles |
|---|---|---|---|
| RF-M1-01 | El sistema permitirá registrar, consultar, editar y eliminar (borrado suave) **sedes** de la organización, con nombre único, dirección y coordenadas de latitud y longitud opcionales. | Alta | Admin org, Organizador |
| RF-M1-02 | El sistema validará que las coordenadas se ingresen completas (ambas o ninguna) y dentro de los rangos válidos (latitud −90 a 90, longitud −180 a 180). | Alta | — |
| RF-M1-03 | El sistema mostrará la ubicación de la sede en un **mapa** cuando tenga coordenadas registradas. | Baja | Todos |
| RF-M1-04 | El sistema permitirá crear un **evento** con nombre, descripción, tipo de evento, sede, fecha y hora de inicio y fin, cupo, costo y logo. | Alta | Admin org, Organizador |
| RF-M1-05 | El sistema validará que la fecha de fin no sea anterior a la de inicio, que el cupo sea mayor que cero si se especifica y que el costo no sea negativo. | Alta | — |
| RF-M1-06 | El sistema admitirá eventos **sin límite de cupo** (cupo nulo), **gratuitos** (costo cero) y **sin sede definida** todavía (sede nula). | Alta | — |
| RF-M1-07 | El sistema solo permitirá seleccionar sedes y tipos de evento pertenecientes a la misma organización del evento. | Alta | — |
| RF-M1-08 | El sistema gestionará el **estado del evento** en el ciclo: *Borrador → Abierto → Cerrado → Finalizado*, con *Cancelado* alcanzable desde cualquier estado previo a Finalizado. Todo evento nace en Borrador. | Alta | Admin org, Organizador |
| RF-M1-09 | El sistema solo aceptará inscripciones en eventos en estado **Abierto**. | Alta | — |
| RF-M1-10 | El sistema solo publicará en el portal público los eventos en estado **Abierto**. | Alta | — |
| RF-M1-11 | El sistema permitirá registrar la **agenda de actividades** del evento (título, expositor, lugar, fecha y hora de inicio y fin), ordenada cronológicamente. | Media | Admin org, Organizador |
| RF-M1-12 | El sistema validará que la hora de fin de una actividad no sea anterior a su hora de inicio y advertirá si la actividad queda fuera del rango de fechas del evento. | Media | — |
| RF-M1-13 | El sistema permitirá filtrar y buscar eventos por nombre, tipo, estado y rango de fechas, con resultados paginados. | Media | Todos los internos |
| RF-M1-14 | El sistema permitirá **duplicar un evento** con su agenda y sus comités, generándolo en estado Borrador y sin inscripciones. | Baja | Admin org, Organizador |

**Listado de eventos (RF-M1-13): decisiones.**

- **Rango de fechas:** entran los eventos que **se solapan** con el rango, no solo los que empiezan dentro: un campamento del 28 de marzo al 3 de abril aparece al filtrar abril. Difiere a propósito de los demás listados, que filtran por fecha de creación: un evento es algo que ocurre durante un lapso y se busca por cuándo pasa. En la papelera el rango mide la fecha de eliminación, como en las otras entidades.
- **Orden:** por fecha de inicio, del más reciente al más antiguo, con el id de desempate.

**Criterios de aceptación del módulo.** Un evento en Borrador no aparece en el portal público ni acepta inscripciones. Al cambiar un evento a Cerrado, el formulario público devuelve un mensaje de inscripciones cerradas. Al seleccionar la sede en el formulario de evento, la lista solo contiene sedes de la organización del usuario autenticado.

## 3.2 Módulo 2 — Gestión de participantes

| Id | Requerimiento | Prioridad | Roles |
|---|---|---|---|
| RF-M2-01 | El sistema permitirá registrar, consultar, editar y eliminar (borrado suave) **participantes** con nombres, apellidos, número de identidad, correo electrónico, teléfono, fecha de nacimiento y sexo. | Alta | Admin org, Organizador |
| RF-M2-02 | El sistema exigirá únicamente nombres, apellidos y sexo; la identidad, el correo, el teléfono y la fecha de nacimiento serán opcionales. | Alta | — |
| RF-M2-03 | El sistema impedirá registrar dos participantes con la misma identidad o el mismo correo **dentro de la misma organización**, y permitirá que la misma persona exista en organizaciones distintas. | Alta | — |
| RF-M2-04 | El sistema permitirá registrar **varios contactos de emergencia** por participante, con nombre, parentesco y teléfono (el teléfono es obligatorio). | Media | Admin org, Organizador |
| RF-M2-05 | El sistema permitirá buscar participantes por nombres, apellidos, identidad o correo, con resultados paginados y ordenados por apellidos. | Alta | Admin org, Organizador, Registro |
| RF-M2-06 | El sistema mostrará el **historial de eventos** de un participante: eventos en los que está inscrito, estado de cada inscripción, saldo y asistencia. | Media | Admin org, Organizador |
| RF-M2-07 | El sistema calculará y mostrará la **edad** del participante a partir de su fecha de nacimiento, sin almacenarla. | Baja | — |
| RF-M2-08 | El sistema permitirá **importar participantes** desde un archivo CSV o Excel, con informe de filas aceptadas y rechazadas. | Baja | Admin org |
| RF-M2-09 | El sistema impedirá eliminar un participante que tenga inscripciones activas (RN-47). La baja en cascada no se ofrece: las inscripciones se cancelan o se eliminan primero. | Media | Admin org |

**Criterios de aceptación del módulo.** Al guardar un participante cuya identidad ya existe en la organización, el sistema muestra el error en ese campo y no crea el registro. El mismo número de identidad puede guardarse sin error en otra organización.

## 3.3 Módulo 3 — Inscripciones y pagos

### 3.3.1 Inscripciones

| Id | Requerimiento | Prioridad | Roles |
|---|---|---|---|
| RF-M3-01 | El sistema permitirá inscribir a un participante en un evento, generando una **inscripción única** por par evento–participante. | Alta | Admin org, Organizador, Participante, Público |
| RF-M3-02 | El sistema generará automáticamente, al crear la inscripción, un **token QR aleatorio e irrepetible** de hasta 64 caracteres, distinto del identificador interno y no deducible a partir de él. | Alta | — |
| RF-M3-03 | El sistema copiará el **costo vigente del evento** al campo `monto` de la inscripción, de modo que un cambio posterior en el costo del evento no altere lo ya cobrado. | Alta | — |
| RF-M3-04 | El sistema permitirá **exonerar** una inscripción fijando su monto en cero, con una observación que justifique la exoneración. | Media | Admin org, Organizador |
| RF-M3-05 | El sistema gestionará el **estado de la inscripción**: *Pendiente*, *Confirmada*, *Lista de espera* y *Cancelada*. Toda inscripción nace Pendiente, salvo con el cupo lleno (RN-37). | Alta | Admin org, Organizador |
| RF-M3-06 | El sistema contará contra el cupo del evento **solo las inscripciones Confirmadas**. | Alta | — |
| RF-M3-07 | El sistema impedirá confirmar una inscripción cuando el cupo del evento esté lleno, y ofrecerá colocarla en **Lista de espera**. | Alta | — |
| RF-M3-08 | El sistema permitirá **promover** una inscripción de Lista de espera a Confirmada cuando se libere un cupo, y mostrará la lista de espera en orden de fecha de inscripción. | Media | Admin org, Organizador |
| RF-M3-09 | El sistema impedirá inscribir participantes de una organización distinta a la del evento. | Alta | — |
| RF-M3-10 | El sistema permitirá cancelar una inscripción (estado Cancelada) conservando su historial de pagos, y liberará el cupo ocupado. | Alta | Admin org, Organizador |
| RF-M3-11 | El sistema permitirá listar las inscripciones de un evento con filtros por estado de inscripción, estado de pago y asistencia, y búsqueda por nombre del participante. | Alta | Admin org, Organizador, Registro |
| RF-M3-12 | El sistema registrará la **fecha de inscripción** (por omisión, la fecha actual) y admitirá observaciones de hasta 255 caracteres. | Alta | — |
| RF-M3-13 | El sistema permitirá al rol Participante inscribirse por sí mismo en los eventos Abiertos de su organización y consultar sus propias inscripciones. | Alta | Participante |

### 3.3.2 Pagos

| Id | Requerimiento | Prioridad | Roles |
|---|---|---|---|
| RF-M3-14 | El sistema permitirá registrar **pagos manuales** sobre una inscripción, con monto, fecha, método de pago, referencia y archivo de comprobante. | Alta | Admin org, Organizador |
| RF-M3-15 | El sistema admitirá **varios pagos (abonos) por inscripción** y exigirá que cada monto sea mayor que cero. | Alta | — |
| RF-M3-16 | El sistema impedirá que la suma de los pagos registrados supere el monto de la inscripción. | Alta | — |
| RF-M3-17 | El sistema calculará, sin almacenarlo, el **total pagado**, el **saldo** y el **estado de pago** de cada inscripción: *Sin costo*, *Pagado*, *Parcial* o *Pendiente*. | Alta | — |
| RF-M3-18 | El sistema aceptará comprobantes en formato JPG, PNG o PDF, con un tamaño máximo de 4 MB, y permitirá visualizarlos y descargarlos. | Media | Admin org, Organizador |
| RF-M3-19 | El sistema permitirá anular un pago (borrado suave), con lo que el saldo se recalculará automáticamente. | Alta | Admin org |
| RF-M3-20 | El sistema emitirá un **recibo imprimible** de cada pago, con los datos de la organización, el evento, el participante, el monto, el método y el saldo resultante. | Media | Admin org, Organizador |
| RF-M3-21 | El sistema mostrará al participante su propio estado de cuenta: monto, pagos aplicados y saldo pendiente. | Media | Participante |

**Criterios de aceptación del módulo.** Si una inscripción tiene monto 500 y un pago de 200, el estado de pago es *Parcial* y el saldo 300. Al intentar registrar un segundo pago de 400, el sistema lo rechaza por exceder el monto. Al anular el pago de 200, el estado vuelve a *Pendiente* y el saldo a 500.

## 3.4 Módulo 4 — Control de asistencia

| Id | Requerimiento | Prioridad | Roles |
|---|---|---|---|
| RF-M4-01 | El sistema ofrecerá una pantalla de **registro de entrada** que lea el código QR del gafete con la cámara del dispositivo y permita además ingresarlo manualmente. | Alta | Registro, Organizador, Admin org |
| RF-M4-02 | El sistema registrará la asistencia con la **fecha y hora exactas** del escaneo y el **usuario que la registró**. | Alta | — |
| RF-M4-03 | El sistema registrará **una sola entrada por inscripción**. Un segundo escaneo del mismo código no duplicará el registro: mostrará que el participante ya ingresó, con la hora de su entrada. | Alta | — |
| RF-M4-04 | El sistema solo permitirá registrar la entrada de inscripciones en estado **Confirmada**, y rechazará las Pendientes, en Lista de espera o Canceladas con un mensaje que indique el motivo. | Alta | — |
| RF-M4-05 | El sistema mostrará, al escanear, el nombre completo del participante, el evento, el estado de pago y el saldo pendiente, para que el personal de puerta pueda actuar en consecuencia. | Alta | Registro |
| RF-M4-06 | El sistema advertirá —sin bloquear el ingreso— cuando el participante tenga saldo pendiente, y registrará esa advertencia en la auditoría. | Media | Registro |
| RF-M4-07 | El sistema rechazará con un mensaje claro un código QR inexistente, perteneciente a otro evento o de otra organización. | Alta | — |
| RF-M4-08 | El sistema permitirá **anular una asistencia** registrada por error (borrado suave) y, si el mismo código se escanea de nuevo, **restaurará** ese registro en lugar de crear uno nuevo. | Media | Admin org, Organizador |
| RF-M4-09 | El sistema mostrará el listado de asistencia del evento marcando cada inscripción confirmada como *Presente* o *Ausente*, con filtros y totales. | Alta | Admin org, Organizador, Registro |
| RF-M4-10 | El sistema mostrará un contador en vivo de ingresos registrados frente al total de inscripciones confirmadas. | Media | Registro, Organizador |
| RF-M4-11 | El sistema permitirá buscar a un participante por nombre o identidad desde la pantalla de registro de entrada, para los casos en que el gafete se haya extraviado. | Media | Registro |

**Criterios de aceptación del módulo.** Al escanear por primera vez un QR válido de una inscripción confirmada, el sistema muestra «Bienvenido» con los datos del participante y guarda la hora. Al escanearlo otra vez, muestra «Ya registrado» con la hora original y no crea un segundo registro.

## 3.5 Módulo 5 — Comités y tareas

| Id | Requerimiento | Prioridad | Roles |
|---|---|---|---|
| RF-M5-01 | El sistema permitirá crear **comités** dentro de un evento, con nombre único en ese evento y descripción. | Alta | Admin org, Organizador |
| RF-M5-02 | El sistema permitirá agregar **miembros** a un comité, seleccionando participantes de la misma organización del evento, con un rol de comité (*Coordinador* o *Miembro*). | Alta | Admin org, Organizador |
| RF-M5-03 | El sistema impedirá agregar dos veces al mismo participante en un mismo comité. | Alta | — |
| RF-M5-04 | El sistema permitirá que un mismo participante pertenezca a varios comités del mismo evento. | Media | — |
| RF-M5-05 | El sistema permitirá registrar **tareas** del comité con título, descripción, fecha límite, responsable y estado. | Alta | Admin org, Organizador |
| RF-M5-06 | El sistema solo permitirá asignar como responsable de una tarea a un **miembro de ese mismo comité**, y admitirá tareas **sin asignar**. | Alta | — |
| RF-M5-07 | El sistema gestionará el estado de la tarea: *Pendiente*, *En proceso*, *Completada* y *Cancelada*. | Alta | Admin org, Organizador, Participante responsable |
| RF-M5-08 | El sistema permitirá al participante responsable actualizar el estado de sus propias tareas. | Media | Participante |
| RF-M5-09 | El sistema mostrará un tablero de tareas por comité agrupadas por estado, y destacará las tareas **vencidas** (fecha límite pasada y estado distinto de Completada o Cancelada). | Media | Admin org, Organizador |
| RF-M5-10 | El sistema mostrará, por evento, el avance de cada comité: tareas totales, completadas, pendientes y vencidas. | Media | Admin org, Organizador |
| RF-M5-11 | El sistema permitirá reasignar una tarea a otro miembro del comité, conservando el registro de auditoría del cambio. | Baja | Admin org, Organizador |

**Criterios de aceptación del módulo.** El selector de responsable de una tarea solo lista a los miembros del comité al que pertenece la tarea. Si se elimina a un miembro que tiene tareas asignadas, el sistema lo impide o deja las tareas sin asignar, según la confirmación del usuario.

## 3.6 Módulo 6 — Portal público de inscripción

| Id | Requerimiento | Prioridad | Roles |
|---|---|---|---|
| RF-M6-01 | El sistema ofrecerá una **página pública por organización**, accesible por su slug, que muestre su nombre, logo y la cartelera de eventos Abiertos. | Alta | Público |
| RF-M6-02 | El sistema mostrará la página pública de detalle de un evento con su descripción, tipo, fechas, sede (con mapa si tiene coordenadas), costo, cupos disponibles y agenda. | Alta | Público |
| RF-M6-03 | El sistema ofrecerá un **formulario público de inscripción** que recoja nombres, apellidos, sexo, identidad, correo, teléfono, fecha de nacimiento y un contacto de emergencia. | Alta | Público |
| RF-M6-04 | El sistema, al recibir el formulario, **buscará al participante** por identidad o correo dentro de la organización; si existe, reutilizará su registro y actualizará los datos faltantes; si no existe, lo creará. | Alta | — |
| RF-M6-05 | El sistema creará la inscripción resultante en estado **Pendiente**, a la espera de la confirmación del organizador. | Alta | — |
| RF-M6-06 | El sistema impedirá una segunda inscripción pública del mismo participante en el mismo evento e informará que ya está inscrito. | Alta | — |
| RF-M6-07 | El sistema mostrará, al terminar la inscripción pública, una **página de confirmación** con el código de la inscripción, el monto a pagar y las instrucciones de pago de la organización. | Alta | Público |
| RF-M6-08 | El sistema cerrará el formulario público cuando el evento no esté Abierto o cuando el cupo esté lleno; en este último caso ofrecerá inscribirse en **Lista de espera** si la organización lo habilita. | Alta | — |
| RF-M6-09 | El sistema protegerá el formulario público contra envíos automatizados mediante limitación de intentos por dirección IP y un campo trampa (*honeypot*) o captcha. | Alta | — |
| RF-M6-10 | El sistema entregará al inscrito un **enlace de consulta** basado en su código QR, donde pueda ver el estado de su inscripción, su saldo y descargar su gafete una vez confirmada. | Media | Público |
| RF-M6-11 | El sistema no mostrará en el portal público ningún dato de otros participantes ni información interna de la organización. | Alta | — |
| RF-M6-12 | El portal público no estará disponible para organizaciones inactivas o vencidas. | Alta | — |

**Criterios de aceptación del módulo.** Con el evento en Abierto y cupo disponible, un visitante completa el formulario y obtiene una inscripción Pendiente con su código. Al repetir el envío con la misma identidad, el sistema informa que ya existe la inscripción y no crea otra.

## 3.7 Módulo 7 — Gafetes con código QR

| Id | Requerimiento | Prioridad | Roles |
|---|---|---|---|
| RF-M7-01 | El sistema generará el **gafete en PDF** de una inscripción, con el logo de la organización, el logo y nombre del evento, el nombre completo del participante y el código QR de la inscripción. | Alta | Admin org, Organizador, Participante |
| RF-M7-02 | El código QR impreso codificará el token de la inscripción, no su identificador interno. | Alta | — |
| RF-M7-03 | El sistema permitirá la **generación masiva** de gafetes de un evento en un solo PDF, con varios gafetes por página para su impresión. | Alta | Admin org, Organizador |
| RF-M7-04 | El sistema permitirá filtrar qué gafetes se generan (todas las inscripciones, solo Confirmadas, solo las que no tienen saldo pendiente). | Media | Admin org, Organizador |
| RF-M7-05 | El sistema solo habilitará la generación de gafetes para organizaciones cuyo plan incluya esa característica (`planes.incluye_gafetes`). | Alta | — |
| RF-M7-06 | El sistema permitirá al participante descargar su propio gafete desde su panel o desde el enlace público de consulta. | Media | Participante, Público |
| RF-M7-07 | El sistema permitirá **regenerar el token QR** de una inscripción cuando el gafete se haya perdido o filtrado, invalidando el anterior y dejando constancia en la auditoría. | Media | Admin org |
| RF-M7-08 | El sistema permitirá elegir el tamaño del gafete entre al menos dos formatos predefinidos (por ejemplo, credencial de 10×14 cm y media carta). | Baja | Admin org, Organizador |
| RF-M7-09 | El sistema **enviará por correo** el gafete con QR (la «entrada») cuando la inscripción quede Confirmada, y permitirá reenviarlo. La persona lo muestra en recepción. Una falla de envío no impide la confirmación. | Alta | Admin org, Organizador |
| RF-M7-10 | El sistema imprimirá un **gafete de recepción**, sin QR, con organización, evento, nombre y los comités de la persona, **nueve por hoja carta vertical**; en el lote van los inscritos y los miembros de comités del evento. | Alta | Admin org, Organizador |

**Criterios de aceptación del módulo.** El PDF masivo de un evento con 50 inscripciones confirmadas contiene 50 gafetes, cada uno con un QR distinto, y cada QR escaneado en el módulo 4 identifica a su participante correcto.

## 3.8 Módulo 8 — Dashboards e informes

| Id | Requerimiento | Prioridad | Roles |
|---|---|---|---|
| RF-M8-01 | El sistema mostrará un **dashboard de la organización** con totales de eventos por estado, eventos próximos, participantes registrados, inscripciones del periodo y monto total recaudado. | Alta | Admin org, Organizador |
| RF-M8-02 | El sistema mostrará un **dashboard por evento** con el cupo, las inscripciones confirmadas, los cupos disponibles, el total pagado, el saldo por cobrar y el porcentaje de asistencia. | Alta | Admin org, Organizador |
| RF-M8-03 | El sistema mostrará gráficas de inscripciones por fecha, distribución por sexo y rango de edad, y comparación de asistencia frente a inscripciones confirmadas. | Media | Admin org, Organizador |
| RF-M8-04 | El sistema generará el **informe de inscripciones** de un evento con datos del participante, estado, monto, total pagado, saldo y estado de pago. | Alta | Admin org, Organizador |
| RF-M8-05 | El sistema generará el **informe de asistencia** de un evento, marcando presentes y ausentes, con la hora de entrada y el usuario que la registró. | Alta | Admin org, Organizador |
| RF-M8-06 | El sistema generará el **informe de pagos** por evento y por rango de fechas, totalizado por método de pago. | Alta | Admin org |
| RF-M8-07 | El sistema generará el **informe de tareas** por comité, con responsable, fecha límite y estado. | Media | Admin org, Organizador |
| RF-M8-08 | El sistema exportará todo informe a **PDF** y a **Excel (XLSX)**, conservando los filtros aplicados en pantalla. | Alta | Admin org, Organizador |
| RF-M8-09 | Cada informe exportado incluirá el nombre y logo de la organización, el título, los filtros aplicados, la fecha de generación y el usuario que lo generó. | Media | — |
| RF-M8-10 | El sistema solo habilitará los informes exportables para organizaciones cuyo plan incluya esa característica (`planes.incluye_informes`). | Alta | — |
| RF-M8-11 | El sistema mostrará al Superadministrador un dashboard global con el número de organizaciones activas, eventos y participantes por organización, y las organizaciones próximas a vencer. | Media | Superadmin |

**Criterios de aceptación del módulo.** El informe de asistencia exportado a Excel de un evento con 50 confirmados y 38 escaneos contiene 50 filas, 38 marcadas como *Presente* con su hora de entrada y 12 como *Ausente*.

## 3.9 Módulo transversal — Seguridad, acceso y auditoría

| Id | Requerimiento | Prioridad | Roles |
|---|---|---|---|
| RF-MT-01 | El sistema autenticará a los usuarios internos con **nombre de usuario y contraseña**, con sesión web para el panel Blade y **token Sanctum** para la API. | Alta | Todos |
| RF-MT-02 | El sistema almacenará las contraseñas cifradas con el algoritmo de *hashing* de Laravel; nunca en texto claro. | Alta | — |
| RF-MT-03 | El sistema limitará los intentos de inicio de sesión fallidos por usuario y por dirección IP. | Alta | — |
| RF-MT-04 | El sistema asignará permisos mediante **roles de Spatie con la opción *teams* vinculada a la organización**, de modo que un rol otorgado en una organización no otorgue permisos en otra. | Alta | — |
| RF-MT-05 | El sistema restringirá automáticamente toda consulta de datos a la organización del usuario autenticado mediante un **Global Scope**; el Superadministrador podrá consultar todas las organizaciones. | Alta | — |
| RF-MT-06 | El sistema negará el acceso a los usuarios de organizaciones inactivas o con fecha de vencimiento superada. **Web y API no se comportan igual a propósito:** en la web se cierra la sesión; en la API el token no se revoca, queda inerte (403 con el motivo) y vuelve a servir apenas la organización se reactive. Así una suspensión por falta de pago no obliga a todos a iniciar sesión de nuevo al regularizarse. El login de la API sí niega la entrega de un token nuevo. | Alta | — |
| RF-MT-07 | El sistema aplicará **borrado suave** en todas las tablas de negocio; ningún registro se eliminará físicamente desde la aplicación. **Excepción:** `users` y las tablas de Laravel y de paquetes (`password_reset_tokens`, `sessions`, `personal_access_tokens`, las de Spatie) quedan fuera, como dice el esquema: a un usuario se le da de baja quitándole el rol. | Alta | — |
| RF-MT-08 | El sistema registrará automáticamente en cada registro el usuario que lo creó, el que lo modificó por última vez y el que lo eliminó, junto con las marcas de tiempo correspondientes. | Alta | — |
| RF-MT-09 | El sistema mantendrá un **historial de cambios** (modelo, acción, usuario, fecha, valores anteriores y nuevos) consultable y filtrable. | Alta | Admin org, Superadmin |
| RF-MT-10 | El sistema ofrecerá una **bandeja de registros eliminados** que permita restaurarlos, con registro de quién los restauró. | Media | Admin org |
| RF-MT-11 | El sistema validará todos los datos de entrada en el servidor mediante **Form Requests**, con mensajes de error en español asociados a cada campo. | Alta | — |
| RF-MT-12 | El sistema protegerá los formularios con token CSRF y escapará toda salida para prevenir inyección de scripts. | Alta | — |
| RF-MT-13 | El sistema expondrá la API bajo el prefijo `/api/v1`, con respuestas JSON de estructura uniforme y códigos de estado HTTP correctos (200, 201, 204, 401, 403, 404, 409, 422, 429). El **409 Conflicto** responde a una petición válida y con permiso que no se puede atender porque falta un contexto que el servidor no acepta de la petición: hoy, un Superadministrador que llama a una ruta de datos de una organización sin haber entrado a ninguna (en la API no hay sesión desde la que «actuar como», y la organización nunca se toma de un header ni de un parámetro). Un 403 diría «te falta permiso», que es falso y despista a quien depura; un 404, que el recurso no existe. | Alta | — |
| RF-MT-15 | Al actuar dentro de una organización, el menú de navegación cambia de contexto: se ocultan las secciones de la plataforma (planes y organizaciones) y aparecen las de esa organización, con el aviso permanente y la salida. **Cambia el menú, no la autoridad**: el Superadministrador sigue pudiendo abrir una ruta de plataforma mientras actúa, porque sigue siendo el dueño de la plataforma y a veces necesita arreglar un plan mientras investiga. Responder 403 ahí sería un error, no una corrección de seguridad. | Media | Superadmin |
| RF-MT-14 | El sistema permitirá a cada usuario cambiar su propia contraseña y al administrador restablecer la de los usuarios de su organización. | Media | Todos |
| RF-MT-16 | **Cambio de contraseña obligatorio al primer ingreso.** Un usuario cuya contraseña no ha cambiado él mismo (la generó el sistema al crear su organización o se la restableció un administrador) debe cambiarla antes de usar el sistema: en la web se le lleva a la pantalla de cambio de contraseña, y solo esa pantalla y cerrar sesión le responden; en la API, 403 con el motivo (RN-33). | Alta | Todos |

---

# 4. Requerimientos no funcionales

## 4.1 Rendimiento

| Id | Requerimiento | Métrica |
|---|---|---|
| RNF-01 | Las pantallas de listado deberán responder en un tiempo aceptable con el volumen esperado. | ≤ 2 s con 5 000 participantes y 10 000 inscripciones por organización |
| RNF-02 | El escaneo de un código QR deberá resolverse de forma inmediata para no formar filas en la puerta. | ≤ 1 s entre la lectura y la respuesta en pantalla |
| RNF-03 | Todo listado de más de 25 filas deberá entregarse paginado. | Paginación obligatoria |
| RNF-04 | Las consultas de listados deberán evitar el problema de las N+1 consultas mediante carga anticipada de relaciones. | Sin consultas N+1 en listados |
| RNF-05 | La generación masiva de gafetes deberá completarse en un tiempo razonable y ejecutarse en segundo plano cuando el volumen sea alto. | ≤ 60 s para 300 gafetes; cola de trabajos si excede |

## 4.2 Seguridad

| Id | Requerimiento |
|---|---|
| RNF-06 | Toda comunicación en producción deberá realizarse sobre HTTPS. |
| RNF-07 | Los tokens QR deberán generarse con un generador criptográficamente seguro y ser imposibles de deducir a partir de identificadores secuenciales. |
| RNF-08 | Ningún usuario deberá poder acceder, ni por manipulación de la URL ni por la API, a datos de una organización distinta de la suya. Esta condición deberá verificarse con pruebas explícitas. |
| RNF-09 | Las rutas del portal público y del escaneo deberán tener limitación de peticiones por dirección IP. |
| RNF-10 | Los archivos subidos (logos y comprobantes) deberán validarse por tipo MIME y tamaño, y almacenarse con nombre generado por el sistema, nunca con el nombre original. |
| RNF-11 | Las credenciales y claves de la aplicación deberán residir en variables de entorno, fuera del control de versiones. |
| RNF-12 | Los comprobantes de pago solo deberán ser accesibles a usuarios autorizados de la organización propietaria. |

## 4.3 Usabilidad

| Id | Requerimiento |
|---|---|
| RNF-13 | La interfaz deberá ser **responsiva** y utilizable desde teléfono, tableta y computadora; la pantalla de registro de entrada deberá estar optimizada para teléfono. |
| RNF-14 | Toda la interfaz, los mensajes de validación y los informes deberán estar en **español**. |
| RNF-15 | Los montos deberán mostrarse en lempiras con dos decimales y separador de miles; las fechas en formato `dd/mm/aaaa` y las horas en formato de 12 horas. |
| RNF-16 | Toda acción destructiva deberá requerir confirmación explícita del usuario. |
| RNF-17 | El sistema deberá retroalimentar cada operación con un mensaje de éxito o de error claro, sin exponer detalles técnicos. |
| RNF-18 | Un usuario del rol Registro de entrada deberá poder operar la pantalla de escaneo sin capacitación previa de más de cinco minutos. |

## 4.4 Confiabilidad y disponibilidad

| Id | Requerimiento |
|---|---|
| RNF-19 | Las operaciones que afecten varias tablas (inscripción con creación de participante, registro de pago) deberán ejecutarse dentro de una **transacción**. |
| RNF-20 | El sistema deberá conservar la integridad referencial mediante llaves foráneas y restricciones `CHECK` en la base de datos, además de las validaciones de la aplicación. |
| RNF-21 | Deberá existir un procedimiento documentado de respaldo diario de la base de datos y de los archivos subidos. |
| RNF-22 | El sistema deberá registrar los errores no controlados en un archivo de registro con nivel de severidad, sin mostrar trazas al usuario final. |
| RNF-23 | Una falla en el envío de un gafete o informe no deberá impedir la operación principal (inscripción, pago, asistencia). |

## 4.5 Mantenibilidad y portabilidad

| Id | Requerimiento |
|---|---|
| RNF-24 | El esquema de base de datos deberá mantenerse en **tercera forma normal**; los valores de dominio cerrado en tablas de catálogo y los datos derivados en vistas. |
| RNF-25 | El código deberá seguir las convenciones de Laravel y el estándar PSR-12, con nombres en español para el dominio y en inglés para la estructura del framework. |
| RNF-26 | Toda la estructura de la base de datos deberá crearse mediante **migraciones**, y los datos maestros mediante **seeders** que reproduzcan los catálogos del script de referencia. |
| RNF-27 | La lógica de negocio deberá residir en controladores, servicios, Form Requests y Policies, no en las vistas Blade. |
| RNF-28 | El sistema deberá poder instalarse en cualquier servidor con PHP 8.2+ y MariaDB 10.11 (MySQL 8 como objetivo de compatibilidad por verificar), sin dependencias de sistema operativo. |
| RNF-29 | Deberán existir pruebas automatizadas de las reglas críticas: aislamiento entre organizaciones, control de cupo, límite de pagos frente al monto, unicidad de la asistencia y límites del plan. |

## 4.6 Restricciones legales y de datos

| Id | Requerimiento |
|---|---|
| RNF-30 | El sistema deberá recolectar únicamente los datos personales necesarios para la gestión del evento y mostrar en el portal público un aviso del uso que se dará a esos datos. |
| RNF-31 | Los datos de una organización no deberán ser visibles para ninguna otra organización, ni siquiera de forma agregada. |
| RNF-32 | Los contactos de emergencia solo deberán ser visibles para los roles Administrador de organización y Organizador. |

---

# 5. Reglas de negocio

| Id | Regla | Dónde se hace cumplir |
|---|---|---|
| RN-01 | Un evento solo puede usar sedes y tipos de evento de su propia organización. | Llave foránea compuesta `(id_organizacion, id_sede)` y `(id_organizacion, id_tipo_evento)` + validación |
| RN-02 | El participante de una inscripción, de un miembro de comité o de una tarea debe pertenecer a la misma organización que el evento. | Form Request (comparación `eventos.id_organizacion` vs `participantes.id_organizacion`) |
| RN-03 | No se puede confirmar una inscripción por encima del cupo del evento; el excedente pasa a Lista de espera. | Form Request + servicio de inscripción |
| RN-04 | Solo las inscripciones Confirmadas ocupan cupo. | Vista `vista_eventos_resumen` + servicio |
| RN-05 | La suma de los pagos de una inscripción no puede superar su monto. | `PagoService`, con el evento bloqueado |
| RN-06 | `inscripciones.monto` es el precio acordado al inscribirse, no un dato derivado del costo actual del evento. | Servicio de inscripción (copia al crear) |
| RN-07 | El estado de pago no se almacena: se calcula como *Sin costo*, *Pagado*, *Parcial* o *Pendiente*. | Vista `vista_inscripciones_saldo` |
| RN-08 | Una organización no puede exceder `max_eventos` ni `max_participantes` de su plan; un límite nulo significa sin límite. Para `max_eventos` cuentan todos los eventos fuera de la papelera, en cualquier estado; para `max_participantes`, todos los participantes fuera de la papelera. No se restaura uno que no quepa. | Form Request + servicio de plan |
| RN-09 | Una organización no puede tener un plan en una modalidad de cobro para la que no exista tarifa. | Llave foránea compuesta a `plan_tarifas` |
| RN-10 | `users.id_organizacion` debe coincidir con la organización del participante vinculado, si lo hay. | Form Request |
| RN-11 | Un usuario con `id_organizacion` nulo es Superadministrador. | Lógica de autorización |
| RN-12 | Una inscripción es única por par evento–participante. | Restricción `UNIQUE` en la base de datos |
| RN-13 | Existe una sola asistencia por inscripción; un reescaneo tras una anulación restaura el registro existente. | Restricción `UNIQUE` + servicio de asistencia |
| RN-14 | Solo se registra asistencia de inscripciones Confirmadas. | Servicio de asistencia |
| RN-15 | El responsable de una tarea debe ser miembro del comité al que pertenece la tarea. | Llave foránea compuesta `(id_comite, id_miembro)` |
| RN-16 | Solo se admiten inscripciones en eventos en estado Abierto. | Form Request + Policy |
| RN-17 | Las coordenadas de una sede se registran completas o no se registran. | Restricción `CHECK` + validación |
| RN-18 | La fecha de fin de un evento o actividad no puede ser anterior a su fecha de inicio. | Restricción `CHECK` + validación |
| RN-19 | Ningún registro de negocio se elimina físicamente; todo borrado es suave y queda atribuido a un usuario. **Excepción:** `users` y las tablas de Laravel y de paquetes no heredan de `ModelBase` ni llevan `deleted_at` (`convoca_db_v2.sql`); un usuario no se elimina, se le quita el rol. | `ModelBase` con SoftDeletes y `deleted_by`, en las tablas de negocio |
| RN-20 | Las características de gafetes e informes solo están disponibles si el plan de la organización las incluye. | Policy / *gate* por plan |
| RN-21 | El estado mostrado de una organización se resuelve en este orden: **Inactiva** si `activa` es falso, cualquiera sea su vencimiento; después **Vencida** si `fecha_vencimiento` ya pasó; después **Plan por vencer** si faltan menos días que el umbral de su modalidad, incluido el día de vencimiento; y si no, **Activa**. Una organización que vence hoy cuenta como Por vencer y no como Vencida, porque `fecha_vencimiento` es una fecha y el día entero es válido. | Método `estado()` de `Organizacion`; umbral por modalidad en `config/convoca.php` |
| RN-22 | No se puede eliminar un plan mientras alguna organización lo use, contando las activas y las inactivas. Las organizaciones en la papelera no cuentan. | `PlanService` (excepción `ReglaDeNegocio`: 422 en la API, aviso en la web) |
| RN-23 | No se puede eliminar una tarifa mientras alguna organización use su par plan–modalidad (consecuencia de RN-09). Las organizaciones en la papelera no cuentan. | `PlanTarifaService` (excepción `ReglaDeNegocio`) |
| RN-24 | El slug de una organización no se cambia ni se libera: es la URL pública, y su `UNIQUE` cuenta también las organizaciones en la papelera, para que ninguna organización herede los enlaces de otra. | `UNIQUE` en la base; el Form Request de edición ignora el slug; mensaje de validación que lo explica |
| RN-25 | Una organización no se restaura de la papelera si su plan está en la papelera o si ese plan ya no ofrece su modalidad (su tarifa está en la papelera). Es una regla derivada de RN-09 y de RN-22/RN-23. | `OrganizacionService::restaurar` (excepción `ReglaDeNegocio`) |
| RN-26 | Ninguna organización se queda sin Administrador de organización: no se le quita el rol al último, y nadie se quita a sí mismo el suyo. El mensaje cuenta cuántos hay. Como `users` no se elimina (RN-19), la baja de un usuario es quitarle el rol. | `UserService` (excepción `ReglaDeNegocio`) |
| RN-27 | Nadie otorga un rol por encima del suyo, y el rol Superadministrador no se otorga a un usuario de una organización (RN-11). El rol se otorga en la organización del usuario destino, no en el contexto de quien lo otorga. | `UserService`, `StoreUsuarioRequest` y `UpdateUsuarioRequest` |
| RN-28 | Solo se gestionan los usuarios de la organización en la que se actúa. Un Superadministrador nunca es alcanzable por la gestión de usuarios ni por el restablecimiento de contraseña (RF-MT-14), ni siquiera por otro Superadministrador. | Binding de la ruta `usuario`, `UserPolicy` y `UserService` |
| RN-29 | Una organización nace con su primer Administrador de organización, creado en la misma transacción: si falla el usuario no queda la organización. Su `id_organizacion` lo asigna el servicio desde la organización nueva, nunca la petición; el rol se otorga dentro de ella; el nombre de usuario sigue siendo único en toda la plataforma. Solo al crear: editar no pide administrador y restaurar de la papelera no recrea usuarios. | `OrganizacionService::crear` (transacción) |
| RN-30 | **El slug se escribe a mano; no se deriva del nombre.** Se evaluó derivarlo y se descartó: los nombres reales producen direcciones inservibles («Fraternidad Internacional de Hombres del Evangelio Completo (Jovenes o Damas o Hombres)» da un slug de 85 caracteres que ni cabe en la columna, de 80, y «Hondureñas» pierde la eñe), y lo que la gente quiere es una sigla, que la máquina no puede adivinar. Además tres organizaciones distintas pueden compartir sigla: la primera se queda `fihnec` y las otras eligen `fihnec-tech`, `fihnec-capital`. Se mantiene el comportamiento de RN-24: único (cuenta también la papelera), 422 si está tomado y nunca un sufijo `-2` automático. El formulario muestra bajo el campo la dirección pública completa que va a quedar, para que se vea que es permanente. | `StoreOrganizacionRequest`, vista |
| RN-31 | **El usuario del primer administrador se deriva del slug:** `fihnec` → `fihnec-admin`. Se prellena y se puede editar: con JS se escribe mientras se teclea el slug y deja de hacerlo en cuanto el campo se toca; sin JS, si llega vacío el servidor lo deriva del slug enviado. La parte del slug se recorta a 44 caracteres para que con `-admin` quepa en los 50 de `users.username`. Si choca, sale el mensaje de usuario repetido de siempre (el nombre es único en toda la plataforma). El **nombre completo** del administrador sigue siendo obligatorio y a mano: es el nombre de una persona. | `OrganizacionService::crear`, `StoreOrganizacionRequest` |
| RN-32 | **La contraseña del primer administrador se genera, no se escribe.** Una al azar por organización, sin caracteres ambiguos (0/O, 1/l/I), mostrada **una sola vez** al crear. No se envía por correo (no hay correo configurado) y no se guarda en claro en ningún lado; si se pierde, el Superadministrador la restablece (RF-MT-14). **Se descartó una contraseña genérica compartida:** el slug es público y de él se deriva el usuario (RN-31), de modo que una contraseña igual para todas las organizaciones nuevas dejaría la cuenta de administrador de cada una abierta a cualquiera que conozca la convención, hasta que su dueño entre por primera vez. | `OrganizacionService::crear`, panel de credenciales |
| RN-33 | **Primer ingreso: cambio de contraseña obligatorio.** `users.password_changed_at` nula significa «nunca la cambió»: se deja nula al crear el usuario y cuando un administrador restablece su contraseña (única excepción: el Superadministrador sembrado cuya contraseña eligió quien opera, en `SEED_ADMIN_PASSWORD`, nace con ella llena), y se llena cuando el propio usuario la cambia. Mientras sea nula, un middleware lleva a la web a `perfil/password` y solo deja pasar esa ruta (y su envío) y cerrar sesión; en la API responde 403 con el motivo. Misma forma que el de organización inactiva (RF-MT-06). Es una **columna que el esquema `convoca_db_v2.sql` no tiene**: desvío anotado en RD-15 y en CLAUDE.md. | middleware, `UserService` |
| RN-34 | **La dirección pública de una organización en la web es `/org/{slug}`, con prefijo; no `/{slug}`.** El prefijo es `org` y no `o`: esa dirección se dicta por teléfono y se imprime en un gafete, y una letra sola no se entiende al leerla. **Por qué:** en la raíz, los slugs compiten con las rutas de la aplicación (`login`, `planes`, `perfil`…), y cada ruta de primer nivel que se agregara podría chocar con un slug ya entregado, que no se cambia ni se libera (RN-24). El problema no se resolvía una vez: volvía con cada ruta nueva. Con el prefijo, los slugs viven en su propio espacio: **no hace falta reservar ningún nombre**, no hay lista que mantener ni prueba que la vigile, y las rutas de los ocho módulos que faltan quedan libres para siempre. **No proponer una lista de palabras reservadas:** se evaluó (derivada de las rutas registradas) y el prefijo la hace innecesaria. La API pública ya iba aparte, en `/publico/{slug}`. | Rutas web del portal público (módulos 6 y 7) |
| RN-35 | Un evento **Finalizado** o **Cancelado** es de solo lectura: no se editan sus datos, su estado ni su agenda. Se puede ver y mandar a la papelera. Vale también para el Superadministrador. | `EventoService` (excepción `ReglaDeNegocio`) |
| RN-36 | No se elimina una **sede** ni un **tipo de evento** mientras los use un evento **sin terminar** (Borrador, Abierto o Cerrado) fuera de la papelera. Los Finalizados y Cancelados **no bloquean**: como son de solo lectura (RN-35) no se pueden reapuntar, y bloquear por ellos haría imposible dar de baja un local que se dejó de usar. El historial no se pierde, porque el borrado es suave: el evento terminado sigue nombrando su sede y su tipo, marcados como eliminados. Un evento sin terminar no se restaura si su sede o su tipo están en la papelera; uno terminado, sí. (Corregida el 13 dic 2026: antes bloqueaba cualquier evento.) | `SedeService`, `TipoEventoService` y `EventoService` (excepción `ReglaDeNegocio`) |
| RN-37 | **Cupo al inscribir.** Ocupan cupo solo las inscripciones Confirmadas (RN-04). Si las Confirmadas ya lo llenan, la inscripción nace en **Lista de espera**; si no, Pendiente. Es la excepción a RF-M3-05. Un evento sin cupo no tiene límite. | `InscripcionService` |
| RN-38 | **Confirmar es lo que asigna el lugar.** Por eso puede haber más Pendientes que cupo, y no es un defecto. Al intentar confirmar una Pendiente que ya no cabe, pasa a Lista de espera **y se le dice a quien lo intentó por qué**: nunca en silencio. Promover desde Lista de espera sin lugar la deja donde está, también con el motivo. | `InscripcionService` |
| RN-39 | **Reactivar una Cancelada.** Es la misma inscripción (RN-12), no una nueva. Vuelve a Pendiente si las Confirmadas no llenan el cupo, y a Lista de espera si lo llenan: reactivar no salta la regla del cupo. Si está en la papelera no se crea otra: se restaura, y una que era Confirmada y ya no cabe vuelve en Lista de espera. | `InscripcionService` |
| RN-40 | **El precio queda congelado desde la primera inscripción**, aunque el costo del evento haya cambiado cuando se reactiva o se restaura (amplía RN-06). La razón: es el mismo registro y tiene sus pagos colgando; recalcular el monto cambiaría saldos de cobros ya hechos. | `InscripcionService` |
| RN-41 | **Según el estado del evento.** Se inscribe solo en Abierto (RN-16). Confirmar, promover, cancelar, reactivar, exonerar, eliminar y restaurar inscripciones: en Abierto y Cerrado. En Finalizado y Cancelado las inscripciones no cambian. **Pagos:** se registran en Abierto, Cerrado y **Finalizado** (alguien asistió y todavía debe); en **Cancelado no**, porque un cobro contra un evento cancelado no tiene a qué corresponder y el esquema no tiene reembolsos. Sus deudas quedan incobrables, que es lo correcto. Anular un pago mal registrado se puede en cualquier estado; restaurarlo cuenta como registrarlo. | `InscripcionService`, `PagoService` |
| RN-42 | **Con pagos registrados** (sin contar los anulados) una inscripción no se exonera ni se elimina: se cancela. Eliminar, ver la papelera y restaurar inscripciones son del Administrador de organización. | `InscripcionService`, `InscripcionPolicy` |
| RN-43 | El cupo de un evento no se puede bajar por debajo de sus inscripciones Confirmadas. | `EventoService` |
| RN-44 | **Anular un pago** es borrarlo de forma suave, atribuido a quien lo anula (`deleted_by`); solo el Administrador. Un pago anulado **no cuenta en ningún total**: ni en lo pagado, el saldo y el estado de pago (`vista_inscripciones_saldo`), ni en lo recaudado del evento (`vista_eventos_resumen`), ni en el tope de RN-05. Se ve en la papelera y se restaura solo si todavía cabe en el monto y RN-41 lo permite. | Vistas, `PagoService` |
| RN-45 | **El token del gafete es una credencial**: quien lo tenga puede registrar esa entrada o consultar esa inscripción. Sale de un generador criptográficamente seguro (`Str::random(64)`, sobre `random_bytes`): 64 caracteres alfanuméricos, único en toda la plataforma (`UNIQUE` sobre `codigo_qr`). No se deriva del id, la fecha ni dato alguno, no se acorta ni se reemplaza por un formato legible, no se acepta del cliente y no sale en listados ni en la API: solo en el gafete y en su enlace de consulta (RF-M6-10). Regenerarlo (RF-M7-07) usa el mismo generador (RNF-07). | `Inscripcion`, `QrService` |
| RN-46 | **Cuándo se registra un pago:** solo si **a la vez** el evento no está Cancelado **y** la inscripción está Pendiente o Confirmada. En un evento Finalizado se sigue cobrando deuda, con esos mismos dos estados. En Lista de espera no hay lugar y no existen reembolsos; una Cancelada no se cobra. Los pagos que la inscripción ya tuviera se conservan. Restaurar un pago anulado cuenta como registrarlo. | `PagoService` |
| RN-47 | **Participante con inscripciones activas.** Activa es la que no está Cancelada ni en la papelera, en un evento sin terminar (Borrador, Abierto o Cerrado) fuera de la papelera. Con alguna, no se elimina al participante. Y uno eliminado no vuelve a quedar activo: no se le inscribe, no se le restaura ni reactiva una inscripción, ni se restaura un evento sin terminar donde la tenga. | `ParticipanteService`, `InscripcionService`, `EstadoInscripcionService`, `EventoService`, con el participante bloqueado |

---

# 6. Mapa técnico por módulo

## 6.1 Estructura transversal

**Clase base de auditoría — `App\Models\ModelBase`**
Extiende `Model`, usa `SoftDeletes` y, en los eventos `creating`, `updating` y `deleting`, asigna `created_by`, `updated_by` y `deleted_by` con `Auth::id()`. Todos los modelos del sistema la extienden (excepto `User`).

**Aislamiento por organización — `App\Models\Scopes\OrganizacionScope`**
Global Scope aplicado a los modelos con `id_organizacion` propio (`Sede`, `TipoEvento`, `Evento`, `Participante`). En los modelos hijos (`Inscripcion`, `Pago`, `Asistencia`, `Comite`, `ComiteMiembro`, `TareaComite`, `ContactoEmergencia`) el filtro se aplica con `whereHas` sobre la relación que lleva al evento o al participante. Se omite para el Superadministrador.

**Middleware**
`auth`, `auth:sanctum`, `role:` (Spatie), `organizacion.activa` (bloquea organizaciones inactivas o vencidas), `throttle` (login, escaneo y portal público), `tenant.context` (fija el *team* de Spatie y la organización activa).

**Paquetes**
`laravel/sanctum`, `spatie/laravel-permission` (con *teams*), `spatie/laravel-activitylog`, una librería de generación de QR, una de PDF y `maatwebsite/excel` para las exportaciones.

**Prefijo de la API:** `/api/v1`. Autenticación por token Sanctum en el encabezado `Authorization: Bearer`.

---

## 6.2 Módulo 0 — Administración de la plataforma

| Elemento | Detalle |
|---|---|
| **Modelos** | `Plan`, `PlanTarifa`, `Organizacion`, `TipoEvento`, `User`, catálogos (`Sexo`, `ModalidadCobro`, `EstadoEvento`, `EstadoInscripcion`, `MetodoPago`, `RolComite`, `EstadoTarea`) |
| **Controladores** | `PlanController`, `PlanTarifaController`, `OrganizacionController`, `TipoEventoController`, `UsuarioController`, `CatalogoController` |
| **Form Requests** | `StorePlanRequest`, `StorePlanTarifaRequest`, `StoreOrganizacionRequest` (slug único, par plan–modalidad existente), `StoreUsuarioRequest` (coherencia organización–participante), `UpdateOrganizacionRequest` |
| **Policies** | `PlanPolicy`, `OrganizacionPolicy` (solo Superadmin), `UsuarioPolicy` (Admin org limitado a su organización) |
| **Servicios** | `PlanLimiteService` (verifica `max_eventos` y `max_participantes` antes de crear), `OrganizacionVigenciaService` |
| **Rutas Blade** | `/planes`, `/planes/{plan}/tarifas`, `/organizaciones`, `/organizaciones/{organizacion}`, `/configuracion/organizacion`, `/configuracion/tipos-evento`, `/usuarios` |
| **Endpoints API** | `GET\|POST /planes` · `GET\|PUT\|DELETE /planes/{id}` · `GET\|POST /planes/{id}/tarifas` · `GET\|POST /organizaciones` · `GET\|PUT\|DELETE /organizaciones/{id}` · `PATCH /organizaciones/{id}/estado` · `GET\|POST /tipos-evento` · `GET\|PUT\|DELETE /tipos-evento/{id}` · `GET\|POST /usuarios` · `GET /catalogos/{catalogo}` |

## 6.3 Módulo 1 — Gestión de eventos

| Elemento | Detalle |
|---|---|
| **Modelos** | `Sede`, `Evento`, `ActividadEvento`, `TipoEvento` |
| **Controladores** | `SedeController`, `EventoController`, `EventoEstadoController`, `ActividadEventoController`, `EventoDuplicadoController` |
| **Form Requests** | `StoreSedeRequest` (coordenadas completas y en rango), `StoreEventoRequest` / `UpdateEventoRequest` (fechas coherentes, cupo > 0, costo ≥ 0, sede y tipo de la misma organización, límite del plan), `CambiarEstadoEventoRequest` (transición válida), `StoreActividadRequest` |
| **Policies** | `SedePolicy`, `EventoPolicy` (`view`, `create`, `update`, `delete`, `cambiarEstado`, `publicar`), `ActividadEventoPolicy` |
| **Servicios** | `EventoEstadoService` (máquina de estados Borrador → Abierto → Cerrado → Finalizado / Cancelado), `EventoDuplicadoService` |
| **Vistas SQL usadas** | `vista_eventos_resumen` |
| **Rutas Blade** | `/sedes`, `/eventos`, `/eventos/crear`, `/eventos/{evento}`, `/eventos/{evento}/editar`, `/eventos/{evento}/agenda` |
| **Endpoints API** | `GET\|POST /sedes` · `GET\|PUT\|DELETE /sedes/{id}` · `GET\|POST /eventos` · `GET\|PUT\|DELETE /eventos/{id}` · `PATCH /eventos/{id}/estado` · `GET /eventos/{id}/resumen` · `POST /eventos/{id}/duplicar` · `GET\|POST /eventos/{id}/actividades` · `GET\|PUT\|DELETE /actividades/{id}` |

## 6.4 Módulo 2 — Gestión de participantes

| Elemento | Detalle |
|---|---|
| **Modelos** | `Participante`, `ContactoEmergencia`, `Sexo` |
| **Controladores** | `ParticipanteController`, `ContactoEmergenciaController`, `ParticipanteHistorialController`, `ParticipanteImportController` |
| **Form Requests** | `StoreParticipanteRequest` / `UpdateParticipanteRequest` (unicidad de identidad y correo *por organización* con regla `Rule::unique(...)->where('id_organizacion', ...)`, límite `max_participantes` del plan), `StoreContactoEmergenciaRequest` |
| **Policies** | `ParticipantePolicy` (el rol Participante solo accede a su propio registro), `ContactoEmergenciaPolicy` |
| **Servicios** | `ParticipanteBuscadorService` (búsqueda y deduplicación por identidad o correo, reutilizado por el portal público), `ParticipanteImportService` |
| **Rutas Blade** | `/participantes`, `/participantes/crear`, `/participantes/{participante}`, `/participantes/{participante}/contactos`, `/participantes/importar`, `/mi-perfil` |
| **Endpoints API** | `GET\|POST /participantes` · `GET\|PUT\|DELETE /participantes/{id}` · `GET /participantes/buscar?q=` · `GET /participantes/{id}/historial` · `GET\|POST /participantes/{id}/contactos` · `PUT\|DELETE /contactos/{id}` · `POST /participantes/importar` |

## 6.5 Módulo 3 — Inscripciones y pagos

| Elemento | Detalle |
|---|---|
| **Modelos** | `Inscripcion`, `Pago`, `EstadoInscripcion`, `MetodoPago` |
| **Controladores** | `InscripcionController`, `InscripcionEstadoController`, `ListaEsperaController`, `PagoController`, `ReciboPagoController`, `EstadoCuentaController` |
| **Form Requests** | `StoreInscripcionRequest` (evento Abierto, misma organización, no duplicada, cupo disponible o Lista de espera), `CambiarEstadoInscripcionRequest`, `StorePagoRequest` (monto > 0, suma de pagos ≤ `inscripciones.monto`, comprobante JPG/PNG/PDF ≤ 4 MB), `ExonerarInscripcionRequest` |
| **Policies** | `InscripcionPolicy` (`viewAny`, `create`, `cambiarEstado`, `exonerar`; el Participante solo sus propias inscripciones), `PagoPolicy` (`create`, `delete` restringido a Admin org) |
| **Servicios** | `InscripcionService` (genera el token QR con `Str::random(64)` verificado como único, copia el costo al monto, resuelve cupo y Lista de espera, todo en transacción), `PagoService` (valida el tope y recalcula el saldo), `CupoService` |
| **Vistas SQL usadas** | `vista_inscripciones_saldo`, `vista_eventos_resumen` |
| **Rutas Blade** | `/eventos/{evento}/inscripciones`, `/eventos/{evento}/inscripciones/crear`, `/inscripciones/{inscripcion}`, `/inscripciones/{inscripcion}/pagos`, `/pagos/{pago}/recibo`, `/eventos/{evento}/lista-espera`, `/mis-inscripciones` |
| **Endpoints API** | `GET /eventos/{id}/inscripciones` · `POST /inscripciones` · `GET\|DELETE /inscripciones/{id}` · `PATCH /inscripciones/{id}/estado` · `POST /inscripciones/{id}/exonerar` · `GET /inscripciones/{id}/saldo` · `GET /eventos/{id}/lista-espera` · `POST /inscripciones/{id}/promover` · `GET\|POST /inscripciones/{id}/pagos` · `GET\|DELETE /pagos/{id}` · `GET /pagos/{id}/recibo` · `GET /mis-inscripciones` |

## 6.6 Módulo 4 — Control de asistencia

| Elemento | Detalle |
|---|---|
| **Modelos** | `AsistenciaEvento` |
| **Controladores** | `RegistroEntradaController` (pantalla del escáner), `AsistenciaController`, `AsistenciaEventoController` (listado y totales) |
| **Form Requests** | `EscanearQrRequest` (código presente, longitud válida, existente, de la organización del usuario, inscripción Confirmada) |
| **Policies** | `AsistenciaPolicy` (`registrar` para Registro de entrada, Organizador y Admin org; `delete` solo Organizador y Admin org) |
| **Servicios** | `AsistenciaService`: busca la inscripción por `codigo_qr`; si no hay asistencia, la crea con `id_registrador = Auth::id()`; si existe activa, devuelve «ya registrado» con su hora; si existe con borrado suave, la **restaura**. Todo en transacción. |
| **Vistas SQL usadas** | `vista_asistencia_evento` |
| **Rutas Blade** | `/registro-entrada`, `/registro-entrada/{evento}`, `/eventos/{evento}/asistencia` |
| **Endpoints API** | `POST /asistencias/escanear` (cuerpo: `codigo_qr`) · `GET /eventos/{id}/asistencia` · `GET /eventos/{id}/asistencia/totales` · `DELETE /asistencias/{id}` · `GET /inscripciones/buscar?q=` |
| **Respuesta del escaneo** | JSON con `resultado` (`ok`, `ya_registrado`, `no_confirmada`, `no_encontrado`, `otra_organizacion`), datos del participante, evento, estado de pago, saldo y hora de entrada. |

## 6.7 Módulo 5 — Comités y tareas

| Elemento | Detalle |
|---|---|
| **Modelos** | `ComiteEvento`, `ComiteMiembro`, `TareaComite`, `RolComite`, `EstadoTarea` |
| **Controladores** | `ComiteController`, `ComiteMiembroController`, `TareaComiteController`, `TareaEstadoController`, `TableroComiteController` |
| **Form Requests** | `StoreComiteRequest` (nombre único en el evento), `StoreComiteMiembroRequest` (participante de la misma organización, no duplicado en el comité), `StoreTareaRequest` (responsable miembro del mismo comité o nulo), `CambiarEstadoTareaRequest` |
| **Policies** | `ComitePolicy`, `ComiteMiembroPolicy`, `TareaComitePolicy` (el Participante solo cambia el estado de las tareas de las que es responsable) |
| **Servicios** | `ComiteAvanceService` (totales por estado y detección de tareas vencidas) |
| **Rutas Blade** | `/eventos/{evento}/comites`, `/comites/{comite}`, `/comites/{comite}/miembros`, `/comites/{comite}/tareas`, `/eventos/{evento}/comites/avance`, `/mis-tareas` |
| **Endpoints API** | `GET\|POST /eventos/{id}/comites` · `GET\|PUT\|DELETE /comites/{id}` · `GET\|POST /comites/{id}/miembros` · `PUT\|DELETE /miembros/{id}` · `GET\|POST /comites/{id}/tareas` · `GET\|PUT\|DELETE /tareas/{id}` · `PATCH /tareas/{id}/estado` · `GET /eventos/{id}/comites/avance` · `GET /mis-tareas` |

## 6.8 Módulo 6 — Portal público de inscripción

| Elemento | Detalle |
|---|---|
| **Controladores** | `PublicoOrganizacionController`, `PublicoEventoController`, `PublicoInscripcionController`, `PublicoConsultaController` |
| **Form Requests** | `InscripcionPublicaRequest` (datos del participante, contacto de emergencia, honeypot/captcha, evento Abierto y con cupo o Lista de espera habilitada) |
| **Middleware** | `organizacion.activa` por slug, `throttle:inscripcion-publica` (por IP) |
| **Servicios** | `InscripcionPublicaService`: resuelve el participante con `ParticipanteBuscadorService` (reutiliza o crea), crea la inscripción Pendiente con `InscripcionService` y devuelve el código de consulta. Todo en una transacción. |
| **Rutas Blade (sin autenticación)** | `GET /org/{slug}` (cartelera) · `GET /org/{slug}/eventos/{evento}` (detalle) · `GET /org/{slug}/eventos/{evento}/inscribirse` (formulario) · `POST /org/{slug}/eventos/{evento}/inscribirse` · `GET /org/{slug}/inscripcion/{codigo}` (confirmación y consulta) · `GET /org/{slug}/inscripcion/{codigo}/gafete` — todas bajo `/org/` (RN-34) |
| **Endpoints API públicos** | `GET /publico/{slug}/eventos` · `GET /publico/{slug}/eventos/{id}` · `POST /publico/{slug}/eventos/{id}/inscripcion` · `GET /publico/inscripcion/{codigo}` |
| **Consideraciones** | El Global Scope de organización se fija a partir del slug de la URL, no del usuario autenticado. La respuesta pública nunca incluye datos de otros participantes ni información interna. |

## 6.9 Módulo 7 — Gafetes con código QR

| Elemento | Detalle |
|---|---|
| **Controladores** | `GafeteController` (individual), `GafeteLoteController` (masivo), `QrTokenController` (regeneración) |
| **Form Requests** | `GenerarGafetesRequest` (evento, filtro de inscripciones, formato), `RegenerarQrRequest` |
| **Policies / Gates** | `GafetePolicy` + *gate* `plan.gafetes` que consulta `planes.incluye_gafetes` de la organización |
| **Servicios** | `QrService` (genera la imagen del QR a partir de `inscripciones.codigo_qr`), `GafetePdfService` (compone el PDF con logo de organización y evento, nombre del participante y QR; formatos credencial y media carta; varios por página en el lote), despacho a cola cuando el lote excede el umbral |
| **Rutas Blade** | `/inscripciones/{inscripcion}/gafete`, `/eventos/{evento}/gafetes`, `/eventos/{evento}/gafetes/descargar`, `/org/{slug}/inscripcion/{codigo}/gafete` |
| **Endpoints API** | `GET /inscripciones/{id}/gafete` (PDF) · `POST /eventos/{id}/gafetes` (lote, devuelve el archivo o el identificador del trabajo en cola) · `POST /inscripciones/{id}/regenerar-qr` |

## 6.10 Módulo 8 — Dashboards e informes

| Elemento | Detalle |
|---|---|
| **Controladores** | `DashboardController` (organización), `DashboardEventoController`, `DashboardPlataformaController` (Superadmin), `InformeInscripcionesController`, `InformeAsistenciaController`, `InformePagosController`, `InformeTareasController` |
| **Form Requests** | `FiltroInformeRequest` (evento, rango de fechas, estados, formato `pdf` o `xlsx`) |
| **Policies / Gates** | `InformePolicy` + *gate* `plan.informes` que consulta `planes.incluye_informes` |
| **Servicios** | `DashboardService` (consume `vista_eventos_resumen`, `vista_inscripciones_saldo` y `vista_asistencia_evento`), `InformeExportService` (PDF y XLSX con encabezado de organización, filtros aplicados, fecha y usuario) |
| **Vistas SQL usadas** | Las tres vistas del esquema |
| **Rutas Blade** | `/dashboard`, `/eventos/{evento}/dashboard`, `/plataforma/dashboard`, `/informes/inscripciones`, `/informes/asistencia`, `/informes/pagos`, `/informes/tareas` |
| **Endpoints API** | `GET /dashboard` · `GET /eventos/{id}/dashboard` · `GET /plataforma/dashboard` · `GET /informes/inscripciones` · `GET /informes/asistencia` · `GET /informes/pagos` · `GET /informes/tareas` (todos admiten `?formato=pdf\|xlsx` y los filtros de pantalla) |

## 6.11 Módulo transversal — Autenticación y auditoría

| Elemento | Detalle |
|---|---|
| **Controladores** | `AuthController` (login web y API, logout), `PerfilController` (cambio de contraseña), `AuditoriaController` (historial), `PapeleraController` (restauración) |
| **Form Requests** | `LoginRequest` (username y contraseña), `CambiarPasswordRequest`, `FiltroAuditoriaRequest` |
| **Policies** | `AuditoriaPolicy` (Admin org en su organización, Superadmin global), `PapeleraPolicy` |
| **Servicios** | `ModelBase` (auditoría de campos), `activitylog` (historial de valores), `RestauracionService` |
| **Rutas Blade** | `/login`, `/logout`, `/perfil`, `/auditoria`, `/papelera` |
| **Endpoints API** | `POST /login` · `POST /logout` · `GET /me` · `PUT /perfil/password` · `GET /auditoria` · `GET /papelera` · `POST /papelera/{modelo}/{id}/restaurar` |

---

# 7. Matriz de trazabilidad

| Módulo | Requerimientos | Tablas y vistas de la base de datos |
|---|---|---|
| M0 — Plataforma | RF-M0-01 … RF-M0-10 | `planes`, `plan_tarifas`, `catalogo_modalidades_cobro`, `organizaciones`, `catalogo_tipos_evento`, `users` |
| M1 — Eventos | RF-M1-01 … RF-M1-14 | `sedes`, `eventos`, `actividades_evento`, `catalogo_tipos_evento`, `catalogo_estados_evento`, `vista_eventos_resumen` |
| M2 — Participantes | RF-M2-01 … RF-M2-09 | `participantes`, `contactos_emergencia`, `catalogo_sexo` |
| M3 — Inscripciones y pagos | RF-M3-01 … RF-M3-21 | `inscripciones`, `pagos`, `catalogo_estados_inscripcion`, `catalogo_metodos_pago`, `vista_inscripciones_saldo` |
| M4 — Asistencia | RF-M4-01 … RF-M4-11 | `asistencias_evento`, `inscripciones`, `users`, `vista_asistencia_evento` |
| M5 — Comités y tareas | RF-M5-01 … RF-M5-11 | `comites_evento`, `comite_miembros`, `tareas_comite`, `catalogo_roles_comite`, `catalogo_estados_tarea` |
| M6 — Portal público | RF-M6-01 … RF-M6-12 | `organizaciones`, `eventos`, `participantes`, `contactos_emergencia`, `inscripciones` |
| M7 — Gafetes | RF-M7-01 … RF-M7-08 | `inscripciones` (`codigo_qr`), `eventos`, `organizaciones`, `planes` |
| M8 — Informes | RF-M8-01 … RF-M8-11 | Las tres vistas, `pagos`, `tareas_comite`, `planes` |
| MT — Transversal | RF-MT-01 … RF-MT-16 | Todas (`created_by`, `updated_by`, `deleted_by`, `deleted_at`), `users`, tablas de Spatie y `activity_log` |

---

# 8. Anexos

## 8.1 Catálogos y datos maestros iniciales

| Catálogo | Valores |
|---|---|
| `catalogo_sexo` | Masculino, Femenino |
| `catalogo_modalidades_cobro` | Gratuito, Mensual, Anual, Por evento |
| `catalogo_estados_evento` | Borrador, Abierto, Cerrado, Finalizado, Cancelado |
| `catalogo_estados_inscripcion` | Pendiente, Confirmada, Lista de espera, Cancelada |
| `catalogo_metodos_pago` | Efectivo, Transferencia, Depósito, Otro |
| `catalogo_roles_comite` | Coordinador, Miembro |
| `catalogo_estados_tarea` | Pendiente, En proceso, Completada, Cancelada |
| `planes` | Gratuito (2 eventos / 100 participantes, sin gafetes ni informes) · Estándar (12 / 1 000, con gafetes e informes) · Por evento (1 / 500, con gafetes e informes) |
| `plan_tarifas` | Gratuito–Gratuito: 0 · Estándar–Mensual: por definir · Estándar–Anual: por definir · Por evento–Por evento: por definir |

> Los *seeders* de Laravel deben reproducir estos datos. Debe crearse primero el usuario Superadministrador y autenticarlo con `Auth::setUser($admin)`, pues de lo contrario `Auth::id()` es nulo y falla la restricción `NOT NULL` de `created_by`.

## 8.2 Vistas de consulta del esquema

| Vista | Qué entrega | Requerimientos que la usan |
|---|---|---|
| `vista_inscripciones_saldo` | Monto, total pagado, saldo y estado de pago calculado de cada inscripción | RF-M3-17, RF-M3-21, RF-M4-05, RF-M8-04 |
| `vista_eventos_resumen` | Cupo, inscritos confirmados, cupos disponibles y total pagado por evento | RF-M1-13, RF-M3-07, RF-M8-01, RF-M8-02 |
| `vista_asistencia_evento` | Presente o ausente por inscripción confirmada, con hora y registrador | RF-M4-09, RF-M8-05 |

## 8.3 Estados y transiciones

**Evento:** `Borrador → Abierto → Cerrado → Finalizado`; `Cancelado` alcanzable desde Borrador, Abierto o Cerrado. Finalizado y Cancelado son terminales.

**Inscripción:** `Pendiente → Confirmada`; `Pendiente ↔ Lista de espera`; `Lista de espera → Confirmada` (al liberarse cupo); cualquiera `→ Cancelada`; `Cancelada → Pendiente` o `→ Lista de espera` (reactivación, RN-39).

**Tarea de comité:** `Pendiente → En proceso → Completada`; cualquiera `→ Cancelada`.

## 8.4 Matriz de permisos por rol

| Acción | Superadmin | Admin org | Organizador | Registro | Participante | Público |
|---|:--:|:--:|:--:|:--:|:--:|:--:|
| Planes y tarifas | ✓ | — | — | — | — | — |
| Crear / suspender organizaciones | ✓ | — | — | — | — | — |
| Configurar su organización | ✓ | ✓ | — | — | — | — |
| Usuarios y roles | ✓ | ✓ | — | — | — | — |
| Sedes y tipos de evento | ✓ | ✓ | ✓¹ | — | — | — |
| Eventos y agenda | ✓ | ✓ | ✓ | — | — | ver² |
| Participantes | ✓ | ✓ | ✓¹ | buscar | propio | — |
| Contactos de emergencia | ✓ | ✓ | ✓ | — | propio | crear² |
| Inscripciones | ✓ | ✓ | ✓¹ | ver | propias | crear² |
| Pagos | ✓ | ✓ | ✓³ | — | ver propios | — |
| Asistencia (escanear) | ✓ | ✓ | ✓ | ✓ | — | — |
| Comités y tareas | ✓ | ✓ | ✓ | — | propias⁴ | — |
| Gafetes | ✓ | ✓ | ✓ | — | propio | propio² |
| Informes y dashboards | ✓ | ✓ | ✓ | — | — | — |
| Auditoría y papelera | ✓ | ✓ | — | — | — | — |

¹ Crear y editar; la eliminación queda reservada al Administrador de organización.
² Solo para eventos en estado Abierto y mediante el portal público.
³ Registrar pagos; la anulación queda reservada al Administrador de organización.
⁴ Solo el cambio de estado de las tareas de las que es responsable.

**Aclaración a la fila «Participantes» (13 dic 2026).** La nota ¹ se le aplica también: eliminar, ver la papelera y restaurar un participante son del Administrador de organización. Un participante pesa más que un catálogo, porque arrastra inscripciones, asistencia y pagos.

**Aclaración a la fila «Contactos de emergencia» (13 dic 2026).** El Organizador **sí** elimina contactos; la papelera y restaurar son del Administrador. La diferencia con «Participantes» es deliberada: un contacto es un dato subordinado, que no arrastra inscripciones ni pagos, y corregirlo es parte de mantener el padrón.

---

**Fin del documento.**
