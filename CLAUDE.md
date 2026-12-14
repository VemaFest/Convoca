# Convoca — instrucciones del repositorio

Sistema web de gestión de eventos **multi-organización** (multi-tenant): una sola instalación y una sola base de datos, varias organizaciones con sus propios eventos, participantes e inscripciones. Laravel con Blade SSR + API Sanctum. Proyecto de la asignatura **Programación Web ISC305 — UNAH**.

Leé este archivo completo antes de tocar código, en cada sesión.

---

## 1. Precedencia de fuentes

Cuando dos fuentes se contradigan, gana la de arriba:

1. **Instrucciones explícitas del usuario en el chat.**
2. **`docs/convoca_db_v2.sql`** — el esquema: tablas, campos, tipos, llaves foráneas, restricciones, vistas y catálogos. **Es la fuente del esquema, no el ERS.**
3. **`docs/ers_convoca.md`** — alcance, reglas de negocio, endpoints y criterios de aceptación. 105 requerimientos numerados por módulo.
4. **`.claude/skills/isc305/`** — arquitectura, estructura de archivos, contrato de listados y estilo del curso.
5. **`docs/diseno.md`** — tokens visuales y componentes.

Si la skill y el ERS se contradicen en algo que no esté resuelto en la sección 3, **preguntá antes de decidir**.

### El `.sql` es un documento vivo

`docs/convoca_db_v2.sql` sigue siendo la autoridad del esquema, pero **es un documento vivo, no congelado**. Cuando contiene un defecto o se queda atrás, **se corrige ahí** en vez de acumular notas de desvío en otros archivos.

Con una guarda, porque sin ella la autoridad se vuelve circular: **un cambio al `.sql` lo autoriza Victor y lleva su razón escrita** (en la lista «Cambios posteriores» de su encabezado, con fecha y motivo). **Nunca se edita para que pase una prueba ni para que cuadre con lo que el código ya hace.** El archivo no se renombra: está referenciado desde los demás documentos.

### Cómo leer el ERS

Son casi 10 000 palabras. **Nunca lo leas completo.** Leé la sección del módulo en que estás trabajando (3.0 a 3.9), más la sección 5 (reglas de negocio) y la 6 (mapa técnico) del módulo correspondiente.

---

## 2. Orden de trabajo

Por módulo, en este orden. Dentro de cada módulo, por funcionalidad. Dentro de cada funcionalidad, los 7 commits de `docs/plan-commits.md`.

```
Fase 0 Base → M0 Plataforma → M1 Eventos → M2 Participantes → M3 Inscripciones y pagos
  → M4 Asistencia · M5 Comités · M6 Portal público · M7 Gafetes → M8 Informes
```

No adelantes un módulo sin su predecesor: las llaves foráneas lo impiden.

### Orden de migraciones

```
catálogos (sexo, modalidades_cobro, estados_evento, estados_inscripcion,
           metodos_pago, roles_comite, estados_tarea)
  → planes → plan_tarifas → organizaciones
  → users (create propia; id_organizacion con su FK adentro)
  → catalogo_tipos_evento → sedes → eventos → actividades_evento
  → participantes → contactos_emergencia
  → users (se edita su create: agregar la columna id_participante, UNIQUE; la FK se declara DENTRO del create de participantes)
  → inscripciones → pagos → asistencias_evento
  → comites_evento → comite_miembros → tareas_comite
```

La regla de §6 prohíbe un `add_*` que parche una tabla creada antes; no prohíbe declarar una llave foránea donde ambas tablas ya existen. `users` no se mueve (es la tabla de autenticación y renumerarla otra vez no vale la pena). El costo es que quien lea `create_users_table` no ve la restricción: por eso **los dos archivos llevan un comentario que apunta al otro**.

---

## 3. Puntos de alineación — decididos, no reabrir

Cinco cosas en que la skill del curso, por omisión, haría lo contrario de lo que este sistema necesita.

### 3.1 El aislamiento entre organizaciones es obligatorio

La skill dice que «si no hay reglas de roles, todos los autenticados comparten acceso». **Acá no.** Es el requisito más crítico del sistema (RNF-08, RN-01, RN-02).

- Global Scope por `id_organizacion` en los modelos que la tienen propia: `Sede`, `TipoEvento`, `Evento`, `Participante`.
- En los modelos hijos (`Inscripcion`, `Pago`, `AsistenciaEvento`, `ComiteEvento`, `ComiteMiembro`, `TareaComite`, `ContactoEmergencia`) el filtro va con `whereHas` sobre la relación que llega al evento o al participante.
- `spatie/laravel-permission` con la opción **teams** ligada a `id_organizacion`.
- `users.id_organizacion = NULL` es el Superadministrador. **El scope no se omite para él: se «actúa como».** El Superadministrador entra a una organización desde su listado, eso queda en la sesión y `App\Support\Inquilino` lo resuelve; así toda pantalla con dueño funciona sin ramas por rol. Un aviso permanente en el layout dice en qué organización está actuando, y entrar y salir quedan en el canal de log `auditoria`. La vista entre organizaciones vive solo en el listado de organizaciones y en el panel de la plataforma, que no llevan scope, y en `Inquilino::entreOrganizaciones()`, que solo abre un Superadministrador.
- **`Inquilino` es la única fuente del inquilino**, para el Global Scope y para Spatie por igual. Se resuelve: el fijado con `Inquilino::como($organizacion, fn …)` (portal público, trabajos, pruebas y asignación de roles), luego la organización del usuario, luego la de la sesión si es Superadministrador. Nunca sale de la petición. Sin inquilino el scope **falla cerrado** (`1 = 0`) y deja un aviso en el log.
- **Equipo de Spatie = inquilino.** `App\Support\EquipoDePermisos` lee `Inquilino::id()`, nunca la columna `users.id_organizacion`. `model_has_roles` no admite NULL en el equipo, así que el equipo **0 es la plataforma**: ahí vive el rol del Superadministrador. El equipo no se fija con `setPermissionsTeamId()` (lanza excepción): se fija con `Inquilino::como()`.
- **`Gate::before` concede todo al Superadministrador** (`esSuperadministrador()`), dentro de cualquier organización en la que actúe, porque su rol vive en el equipo 0 y `hasRole('Superadministrador')` da falso dentro de una organización. No se usa `role:Superadministrador` como middleware.
- **Condición abierta: «otorgar el rol en el equipo del actor».** En `UserService::asignarRoles`, el `Inquilino::como((int) $usuario->id_organizacion, …)` hoy es una segunda barrera sin prueba que la rompa, porque el equipo del actor y el de la organización del usuario destino coinciden siempre: toda entrada exige inquilino, y en la API un Superadministrador no tiene (recibe 409). **Si algún día un Superadministrador llega a tener inquilino en la API** (por ejemplo, un token ligado a una organización), esa coincidencia deja de estar garantizada y la ruptura de esa línea deja de ser equivalente: hay que volver a romperla y agregar la prueba que la cubra antes de aceptar el cambio.
- **`User` NO lleva el Global Scope, por razón y no por olvido.** `Inquilino::id()` lee `Auth::user()`, así que durante la autenticación todavía no hay contexto: el scope fallaría cerrado y nadie podría iniciar sesión. El listado de usuarios filtra explícito con `Inquilino::id()` en `UserQuery` y excluye a quien tiene `id_organizacion` nulo, para que el Superadministrador no aparezca en el listado de ninguna organización. Su prueba de aislamiento es propia, no la del helper.
- **`users.id_organizacion` no es asignable en masa** (NULL es el Superadministrador: una columna asignable sería un ascenso a dueño de la plataforma en una petición). La asigna el servicio desde `Inquilino::id()`, nunca la petición.
- Roles: Superadministrador, Administrador de organización, Organizador, Registro de entrada, Participante.
- Cada entidad nueva lleva su prueba de aislamiento. Ningún usuario puede ver datos de otra organización ni por URL ni por API.

### 3.1.1 Verificar, decidir y escribir: el bloqueo va antes de leer

**Toda regla de la forma «contar o verificar algo relacionado, decidir, escribir» toma el bloqueo antes de leer, y la verificación va dentro del mismo bloqueo.** Cupo, límites del plan, saldo, «no se borra si está en uso», «no se edita si está terminado», «no se asigna si está borrado».

**Excepción:** cuando un `UNIQUE` respalda la comprobación, la base es la garantía y no hace falta.

- **Se hace con `App\Support\Bloqueo`**, no a mano: `sobre([$fila], fn …)` cuando la fila ya se tiene (la que se borra, el evento que se cambia), `vigente($consulta)` cuando llega un id y hay que ver que siga sirviendo, y `tomar($fila)` dentro de una transacción ya abierta. `tomar()` vuelve a cargar el modelo: va antes de `fill()`.
- **Quien borra y quien usa bloquean la misma fila.** Bloquear solo al que borra no alcanza.
- **La validación del Form Request no cuenta:** corre antes del bloqueo. El servicio vuelve a comprobar.
- **El conteo va después del bloqueo.** Con REPEATABLE READ, la primera lectura sin bloqueo fija lo que se ve en toda la transacción.
- **Orden, para no trabarse:** organización → evento → tipo → sede → participante, y plan → tarifa.
- El cupo, el saldo, el límite del plan y el último administrador ya cumplían la regla con su propio `lockForUpdate`.
- **Cada regla nueva lleva su caso en `tests/Concurrencia`** (cómo se escribe: `docs/plan-commits.md` §6).

### 3.2 Los datos derivados no se recalculan

El esquema trae tres vistas y son la fuente:

| Vista | Entrega |
|---|---|
| `vista_inscripciones_saldo` | monto, total pagado, saldo y estado de pago (Sin costo / Pagado / Parcial / Pendiente) |
| `vista_eventos_resumen` | cupo, inscritos confirmados, cupos disponibles, total pagado |
| `vista_asistencia_evento` | presente o ausente por inscripción confirmada |

Las clases de consulta (`app/Queries/`) **leen las vistas**. No reimplementes el cálculo en Eloquent ni guardes el estado de pago en una columna.

### 3.3 Llaves foráneas compuestas

El esquema las usa para impedir que un evento tome una sede o un tipo de otra organización:

```php
$table->foreign(['id_organizacion', 'id_sede'])
      ->references(['id_organizacion', 'id_sede'])->on('sedes');
```

El `UNIQUE` compuesto tiene que existir en la tabla padre **antes** de crear la FK en la hija. Mismo caso en `tareas_comite` con `(id_comite, id_miembro)`, que es lo que obliga a que el responsable de una tarea sea miembro de ese comité.

**Tipo de las llaves.** El `.sql` y las migraciones usan `INT UNSIGNED` en todas las llaves primarias y foráneas (el `.sql` decía `INT` a secas hasta el 12 dic 2026, cuando dejó de estar congelado). Mezclar tipos hace fallar las llaves foráneas compuestas con un error que no explica la causa:

- Toda llave primaria de negocio es `increments('id_x')` (`INT UNSIGNED`), como ya son los siete catálogos.
- Toda columna que sea llave foránea es `unsignedInteger('id_x')`. **Nunca `foreignId()`**, que crea `BIGINT UNSIGNED` y no coincide. Incluye `users.id_organizacion` e `users.id_participante`. `users.id` es también `increments('id')` (`INT UNSIGNED`), como dice el `.sql`: `asistencias.id_registrador` lo referencia y una llave foránea entre `INT` y `BIGINT` no compila. Las columnas que guardan un id de usuario sin llave foránea (`sessions.user_id`, el `tokenable_id` de Sanctum, el `model_id` de Spatie) son `BIGINT` y comparan bien contra él.
- `created_by`, `updated_by` y `deleted_by` son `integer` sin llave foránea, como en los catálogos.

**Diferencia deliberada con el `.sql`, que no se «arregla» en ninguno de los dos lados:** el `.sql` pone `DEFAULT CURRENT_TIMESTAMP` (y `ON UPDATE`) en `created_at` y `updated_at`, y las migraciones no. Laravel pone las marcas de tiempo desde PHP; el `.sql` tiene que poder correrse solo.

### 3.4 Papelera por entidad

La skill exige que toda tabla de datos, papelera incluida, tenga paginación de servidor, búsqueda con debounce y al menos un filtro. Eso vale acá: son ~25 pantallas de papelera además de los 25 listados. No las omitas ni las dejes sin filtro.

**`users.password_changed_at`** (`TIMESTAMP NULL`, en el `.sql` desde el 12 dic 2026) sostiene el cambio de contraseña obligatorio al primer ingreso (ERS RF-MT-16, RN-33, RD-15). Va en el `create` de `users`, nunca en un `add_*`, y sin auditoría (la tabla no hereda de `ModelBase`).

**Excepción: `users` no tiene papelera ni borrado suave, y no se le agregan.** `docs/convoca_db_v2.sql` (la autoridad del esquema, §1) define `users` sin auditoría ni `deleted_at`, dice «no hereda de ModelBase» y deja fuera del esquema las tablas de Laravel y de paquetes. Que el ERS diga «todas las tablas» (RF-MT-07, RN-19) no lo cambia: la excepción está escrita ahí. A un usuario se le da de baja **quitándole el rol**; la pantalla de usuarios no lleva botón Eliminar ni papelera. No se le agregan columnas de auditoría ni de borrado suave. Tampoco a `password_reset_tokens`, `sessions`, `personal_access_tokens` ni a las tablas de Spatie.

### 3.5 Versiones — RESUELTO

El proyecto es **Laravel 13.46 con Tailwind 4**, `@tailwindcss/vite` y Vite 8. Esa es la versión que manda y **no se cambia**. El ERS decía Laravel 11 porque se escribió antes de que el proyecto existiera; ya está corregido (RD-01).

**El puerto del frontend a Tailwind 4 ya está aplicado y verificado.** Entró junto al commit de documentos (`f090aa3`), fuera del orden del plan, por un error en los comandos de ese momento. Estado real del repositorio:

- **No existe `tailwind.config.js`** y no hay que crearlo: toda la configuración vive en los bloques `@theme` de `resources/css/app.css`. Si reaparece, se borra.
- `resources/css/app.css` está en la **v0.4**, portada a Tailwind 4. El Anexo A de `docs/diseno.md` tiene la tabla de equivalencias v3 → v4 para depurar.
- `@tailwindcss/forms` está instalado.
- `npm run build` compila, y las cuatro comprobaciones de la sección 10 de `docs/diseno.md` pasaron el 11 de diciembre de 2026: el plugin de formularios carga, las doce utilidades con nombre se generan, `text-4xl` no genera nada, y los modificadores de opacidad resuelven con `color-mix()`. **Eso verificó que el CSS se genera, no cómo se ve en pantalla.**

Por lo tanto el primer commit de la Fase 0.5 se reduce a Inter y a las plantillas; la instalación y el puerto ya están hechos.

Reglas que valen desde ahora:

- `vite.config.js` no se toca: el scaffold de Laravel 13 ya usa `@tailwindcss/vite`.
- Ninguna versión se actualiza ni se baja «por costumbre». Se trabaja con el `composer.lock` y el `package-lock.json` que están.

**Dependencias ya aprobadas** (sacadas del ERS; se instalan sin volver a preguntar, cuando llega el commit que las necesita):

| Dependencia | Origen | Para qué |
|---|---|---|
| `laravel/sanctum` | RD-03 | API con tokens. Ya instalada |
| `spatie/laravel-permission` | RD-05 | Roles con *teams* ligados a `id_organizacion`. Ya instalada |
| `spatie/laravel-activitylog` | RD-06 | Historial de cambios (RF-MT-09) |
| Una librería de códigos QR | módulo 7 | Token del gafete |
| Una librería de PDF | módulos 3 y 7 | Recibos de pago y gafetes |
| `maatwebsite/excel` | ERS §6.10, módulo 8 | Exportación de informes |
| `@tailwindcss/forms` | diseño | Estilos de formulario. Ya instalada |
| `leaflet` | RF-M1-03, RF-M6-02 | Selector de ubicación de la sede. Ya instalada |

Cualquier otra dependencia se pregunta antes de instalarla. La versión se fija al instalar y no se actualiza después.

Instalar una dependencia puede correr `boost:update`, que reescribe las guías de Laravel Boost al final de este archivo. Se revisa el diff de `CLAUDE.md` y se descarta lo que no se pidió.

### 3.6 Base de datos: MariaDB 10.11, nunca SQLite

El motor de desarrollo es **MariaDB 10.11**, que es lo que de verdad corre (lo habitual con XAMPP). **MySQL 8 es un objetivo de compatibilidad**: se verifica una vez antes de entregar (`docs/plan-commits.md` §5) y mientras tanto no se afirma que el sistema corra en él. SQLite no sirve, porque el esquema de `docs/convoca_db_v2.sql` usa cosas que no soporta:

- **Llaves foráneas compuestas** como `(id_organizacion, id_sede)`, que son lo que impide que un evento tome la sede de otra organización (RN-01).
- **Restricciones `CHECK`** con nombre (`chk_evento_fechas`, `chk_pago_monto`, `chk_sede_coordenadas`).
- La distinción entre `TIMESTAMP` y `DATETIME`, que SQLite no hace.
- Las tres vistas (`vista_inscripciones_saldo`, `vista_eventos_resumen`, `vista_asistencia_evento`).

En `.env`: `DB_CONNECTION=mariadb` (el controlador propio de Laravel, no `mysql`; `phpunit.xml` usa el mismo), `DB_DATABASE=convoca_db`. Y **las pruebas también corren contra MariaDB**, en una base de pruebas aparte, nunca contra SQLite en memoria: sobre SQLite pasarían pruebas que en producción fallan.

### 3.7 Plantilla de los listados

`App\Queries\PlanQuery` es la plantilla de las otras 24 consultas de listado. Lo que fija:

- **Texto de búsqueda:** `filled()`, nunca evaluación por verdad. Con `->when($filtros['q'] ?? null, …)` buscar «0» no filtra, porque `'0'` es falso en PHP, y buscar «0» en un número de identidad o en un monto es normal.
- **Filtros booleanos:** `!== null`, para distinguir el `0` del «sin filtro».
- **Comodines del `LIKE`:** se escapan `\`, `%` y `_`; el texto del usuario se toma literal.
- **Orden:** un `orderBy` por id, salvo que la entidad sea una cosa con fecha (eventos: `fecha_inicio` descendente con el id de desempate; actividades: cronológico). Se comprueba inspeccionando el SQL, porque MySQL devuelve las filas en orden de llave primaria y una prueba sobre el resultado pasa igual sin él.

**Mensajes de validación.** `lang/es/validation.php` trae todos los mensajes por omisión en español (RNF-14) y los nombres de los campos en `attributes`: cada entidad agrega los suyos ahí. Desde `tarifas`, `messages()` de un Form Request lleva **solo los mensajes con redacción propia**, los que dicen qué hacer («restauralo en vez de renombrar este»), y no una línea por cada regla. Los de `planes` quedan como están.

**Rutas de archivo.** Ninguna ruta de archivo es asignable en masa: no va en el `#[Fillable]` del modelo. El servicio la asigna directamente (`$modelo->logo_path = $ruta;`) después de guardar el archivo, nunca con `forceFill()`, que desactiva toda la protección de asignación masiva. Vale para las tres del esquema: `organizaciones.logo_path`, `eventos.logo_path` y `pagos.comprobante_path`; la de pagos es la que más importa, porque un comprobante apuntando a una ruta arbitraria es un problema serio. Cada una lleva su prueba de que `create()` y `update()` con esa clave no la guardan.

**Dinero.** Todo monto es `DECIMAL(10,2)` y el cast es `decimal:2`, por decisión del proyecto: Laravel lo devuelve como **string** (`"0.00"`, no `0`), que es lo correcto, porque evita el error de redondeo de los flotantes. Las pruebas afirman el valor tal como vuelve. La regla que importa desde el módulo 3, donde `inscripciones.monto` y `pagos.monto` tienen aritmética (RN-05: la suma de los pagos no puede superar el monto): **toda aritmética de dinero se hace en SQL con `SUM()` o con bcmath, nunca con `+` ni `<=` de PHP sobre valores casteados.** Con floats, tres pagos que suman exactamente el monto pueden ser rechazados por una diferencia en el decimoquinto decimal. Un precio `NULL` es «por definir», no cero: se muestra como «Por definir» y no como vacío ni como `0`.

**Listados: clase base.** Los `IndexXRequest` extienden `App\Http\Requests\IndexRequest`, que lleva `POR_PAGINA`, `porPagina()` y el override de `failedValidation` que responde 422, y no una redirección, cuando la petición es AJAX: el JS de `isc305` toma toda redirección por una sesión expirada. Cada hijo declara solo su `authorize()`, sus `rules()` y sus `filtros()`. Se extrajo al tercer caso (`organizaciones`), no antes.

### 3.8 Policies: el conjunto de métodos

**Toda policy declara los mismos siete métodos, en este orden, aunque la entidad no use alguno:** `viewAny`, `view`, `create`, `update`, `delete`, `viewTrash`, `restore`. Se agregan después los verbos propios del dominio (`cambiarEstado`, `entrar`, `restablecerPassword`…), nunca en lugar de los siete.

- **`viewAny`** autoriza el listado y los `IndexXRequest`. **`view`** autoriza el detalle (`show`, web y API). **`viewTrash`** autoriza la papelera: cada acción `papelera` llama `Gate::authorize('viewTrash', Modelo::class)`, además de pasar por su `IndexXRequest` (que autoriza `viewAny`). Una acción no pide prestado el método de otra (la papelera con `viewAny`, el detalle con `update`): si el permiso es el mismo, la policy lo dice delegando (`return $this->viewAny($user)`), y así el día que difieran se cambia un solo lugar.
- **Una entidad sin papelera o sin borrado** (hoy solo `users`, §3.4) declara igual `delete`, `viewTrash` y `restore` y devuelve `false` explícito, con el comentario que lo explica. Ojo: `Gate::before` concede todo al Superadministrador, así que ese `false` vale para el resto de roles; lo que impide eliminar de verdad es que no exista la ruta.
- `viewTrash` recibe solo al usuario (no hay modelo concreto); los demás métodos de instancia reciben usuario y modelo.
- `tests/Feature/Base/PoliticasTest.php` recorre `app/Policies` y exige los siete en la propia clase: una policy nueva que no los lleve falla ahí. Cada policy nueva queda cubierta sin tocar la prueba.

---

## 4. Decisiones de negocio ya tomadas

- **`users.username` es único en toda la plataforma**, no por organización (`UNIQUE` del `.sql`, que no se cambia). Dos organizaciones no pueden compartir un nombre de usuario, y el mensaje de validación le revela a un administrador de X que ese nombre ya existe en Y. Es una decisión conocida, no un olvido: no se «arregla» con un índice compuesto.
- **`inscripciones.monto` es el precio acordado al inscribirse**, copiado del costo del evento. No es derivado: el costo del evento puede cambiar después sin alterar lo ya cobrado.
- **Solo las inscripciones Confirmadas ocupan cupo.** Al llenarse el cupo se ofrece Lista de espera.
- **La inscripción del portal público nace Pendiente**, nunca Confirmada. La confirma el organizador.
- **El portal público reutiliza al participante** si la identidad o el correo ya existen en esa organización, y actualiza los datos faltantes. No crea duplicados.
  **Excepción:** si el correo es de alguien que ya tiene **otra identidad**, no se inscribe a nadie y se le pide escribir a la organización (reutilizar ahí inscribiría a una persona en lugar de otra). Aprobada el 13 dic 2026.
- **El token QR se genera aleatorio** (`Str::random(64)`, verificado único), nunca derivado del id. Se puede **regenerar** si el gafete se pierde o se filtra, dejando registro en auditoría.
- **Una sola asistencia por inscripción.** Un reescaneo muestra la hora original; si la asistencia fue anulada, el reescaneo **restaura** el registro en lugar de crear otro.
- **Solo se registra asistencia de inscripciones Confirmadas.**
- **Los pagos se registran manualmente** con comprobante. Varios abonos por inscripción; la suma nunca puede superar el monto.
- **Organización suspendida o vencida (RF-MT-06):** en la web se cierra la sesión; en la API el token **no se revoca**, responde 403 y vuelve a servir al reactivarse la organización. La asimetría es deliberada, no un olvido.
- **Login por `username`**, no por correo. Token Sanctum de dos horas; login limitado a 6 fallos por minuto **por usuario** (sin importar la IP) y 20 **por IP** (RF-MT-03; el de IP es más alto a propósito, para que un usuario agotado no bloquee a los demás de su red); `me` y `logout` bajo `auth:sanctum` con `throttle:60,1`.
- **Gafetes e informes** solo se habilitan si el plan de la organización los incluye (`planes.incluye_gafetes`, `planes.incluye_informes`).
- **Límites del plan**: `max_eventos` y `max_participantes` se validan antes de crear. `NULL` significa sin límite.

---

## 5. Commits y autorización

Detalle completo en **`docs/plan-commits.md`**. Lo esencial:

- Conventional Commits **en español**: `feat(eventos): agregar búsqueda, filtro y paginación`.
- Siete commits por entidad: migración y modelo · relaciones · crear · listar y buscar · actualizar · borrar y papelera · API y Postman.
- Una rama por módulo (`modulo/01-eventos`). `main` solo recibe lo revisado.

**Revisión entidad por entidad:**

- Dentro de una entidad, se commitean los siete **sin pedir autorización uno por uno**, siguiendo el orden y los mensajes del plan.
- **Al cerrar cada entidad se para y se reporta** qué se commiteó. No se arranca la siguiente hasta tener el visto bueno: ahí un error de patrón deja de propagarse, porque la entidad siguiente todavía no lo copió.
- **El módulo 0 también va por entidad**: `planes` fijó el patrón. **Dos excepciones siguen commit a commit**, porque un error ahí no es un commit mal escrito: el **Global Scope con su prueba de aislamiento**, y el **`ALTER` de `users` con `UserFactory` y los tres seeders** (este ya se hizo: `users` no tiene ALTER, su `id_organizacion` vive en su `create`). En el Global Scope se muestra mensaje y alcance antes de commitear y se espera el «sí».
- **No se vuelve a proponer el alcance de cada commit**: dentro de una entidad ya está escrito en el plan. Se para solo ante algo que el plan no previó (un cast de dinero, una pestaña sin clases, la factory de un catálogo), y ahí se pregunta antes de decidir.
- **Un solo reporte al cerrar la entidad**, no uno por commit: los commits con sus hashes, lo inesperado y cómo se resolvió, el número de pruebas, un resumen de las rupturas deliberadas y lo que necesite una decisión.
- **Cualquier commit fuera de la secuencia del plan** (un `fix`, un `chore`, algo improvisado) **necesita autorización antes de commitear**. La libertad es para los siete planificados, no para lo que surja.
- **Ruptura deliberada de cada prueba.** Después de que una prueba pasa, se rompe a propósito lo que esa prueba dice cubrir (se quita la regla, el scope, el `orderBy`, el `created_by`…), se confirma que **falla**, se restaura, y el reporte cuenta qué se rompió y qué prueba cayó. Una prueba que nunca ha fallado no demuestra nada: la del `orderBy` del listado pasaba igual sin el `orderBy`, y solo esta práctica lo descubrió. Si romperlo no hace caer ninguna prueba, el hueco se dice en el reporte. Se usa `tests/mutaciones/mutlib.sh`, **recortado por omisión a las pruebas de la entidad**; lo que sobreviva lo repite el arnés contra la suite completa. **Un `CAE` vale con la suite recortada; «equivalente» solo se afirma con un `SOBREVIVE` de suite completa** y con su razón. Se reservan para lógica (autorización, aislamiento, bordes de fecha, orden de capas), no para archivos de idioma ni tablas de cadenas (docs/plan-commits.md §6).
- **Modo apretado** (por presupuesto): reportes cortos (commits, suite y número de rupturas; más solo ante autorización, aislamiento, esquema, una mutación que sobrevive o una sorpresa), las preguntas agrupadas una vez por bloque y ningún alcance nuevo propuesto: lo que valga la pena se anota en el plan en una línea. La revisión sigue siendo por entidad.
- Los puntos que se revisan a fondo, aunque la entidad esté en el modelo nuevo, están en `docs/plan-commits.md` §6.

**Nunca:** `git push`, merge a `main`, `rebase`, `amend` ni `reset`. El push lo hace el estudiante y es la red de seguridad real: mientras nada salga de la laptop, todo se deshace.

---

## 6. Prohibido

- `migrate:fresh`, `migrate:reset`, `migrate:rollback` o cualquier borrado de datos **sin autorización expresa en el chat**. Mostrá el comando y su impacto; no lo ejecutes.
- `git push`, o un commit sin haber mostrado el diff.
- Crear tablas de negocio sin el esquema: viene de `docs/convoca_db_v2.sql` o de datos que dé el usuario. **No inventes campos ni relaciones.**
- Migraciones incrementales `add_*` para tablas que ya tienen su `create` original. Se edita la original (y eso exige acordar la estrategia de base antes de aplicarla). **Sin excepciones, `users` incluida:** su `create` está en su propio archivo, fechado justo después de `organizaciones`, y `id_participante` se agrega editándolo en el módulo 2. `password_reset_tokens` y `sessions` quedan aparte, en el tramo `0001_01_01`.
- SPA, React, Angular o Vue. Blade SSR con mejora progresiva; todo tiene que funcionar sin JS.
- Pasarela de pago en línea. Los pagos son manuales, por decisión de alcance.
- Aceptar `created_by`, `updated_by`, `deleted_by` o `usuario_id` desde el cliente para atribuir acciones. El actor sale de `Auth::id()` después del middleware.
- `.env`, credenciales, tokens reales o datos de prueba con contraseñas en el repositorio.
- Declarar que algo funciona sin haberlo ejecutado. Distinguí validación estática, pruebas de aplicación y prueba real de interfaz.

---

## 7. Diseño

La fuente de verdad es **`docs/diseno.md` v0.4** y **`resources/css/app.css`**. Manda sobre el mockup del canvas; su sección 9 explica cada diferencia y el Anexo A, el puerto a Tailwind 4. No lo resumas acá ni inventes un sistema paralelo.

**Antes de la primera vista**, corré `npm run build` y pasá las cuatro comprobaciones de la sección 10 de `docs/diseno.md`: el puerto a Tailwind 4 todavía no se ha compilado, y si una utilidad con nombre no se genera, la pantalla se rompe en silencio.

Lo que no se negocia al escribir una vista:

- **Elegí un molde de la sección 5** de ese documento: L1 listado, L2 listado anidado, L3 solo lectura, F1 formulario, F2 formulario de catálogo, D1 detalle, P1 panel. No inventes uno.
- **Sin estilos en línea y sin valores arbitrarios** (`text-[15px]`, `p-[13px]`, `#hex`). Si falta un token, se agrega a `:root` en `app.css`; nunca se escribe el valor en la vista.
- **Las clases de badge se escriben completas** (`badge-success`), nunca armadas (`badge-{$tono}`): Tailwind purga lo que no encuentra escrito. El tono sale de PHP, no de la vista.
- **El contrato de listado de `isc305` es estructura, no estilo.** El diseño solo agrega clases: no renombrar, mover ni envolver `[data-list-form]`, `[data-list-region]` ni `_tabla.blade.php`.
- **Tema «Horario de andén»** (14 dic 2026, toda la interfaz): primario azul marino `#0B2A4A`, enlaces `#1B4F8A`, barra lateral marino, letra Barlow servida desde `resources/fonts/`. El amarillo `#FFCC00` señala solo lo actual o lo que viene. El naranja `#C2410C` (`btn-cta`) es solo para la acción pública de inscribirse. Un solo KPI destacado por pantalla.
- **`--control-h` no baja de 44 px**, aunque una referencia sea más compacta: el registro de entrada se usa en teléfono.
- **Todo funciona sin JS**: filtrar, paginar, guardar, borrar, contraer el riel y registrar entrada escribiendo el código.
- Antes de dar por terminada una pantalla, pasá la lista de revisión de la **sección 10** de `docs/diseno.md`.

### Puntos abiertos del diseño

Tres cosas que el documento deja marcadas para resolver contra la skill, no por cuenta propia:

1. **~~El contador `[data-list-status]`~~ — RESUELTO contra el código de la skill.** `docs/diseno.md` §4.1 y §9 proponen meterlo dentro del pie de `_tabla.blade.php`; **eso rompe la mejora progresiva y no se hace.** `listado-dinamico.js` guarda la referencia al elemento en el arranque y después hace `region.innerHTML = html`, así que si el elemento vive dentro de la región queda huérfano y los avisos se escriben en un nodo desconectado. Además la skill le sobreescribe el texto («Esperando búsqueda…», «Resultados actualizados.», el error), así que ahí no puede vivir el conteo. Van **dos elementos distintos**:
   - `[data-list-status]` con `aria-live="polite"`, **fuera** de `[data-list-region]` y dentro de `form.parentElement` (la skill lo busca con `querySelector` desde ahí). Es el canal de avisos de la skill: no se le escribe contenido propio. Si falta, el JS hace `return` y el listado se queda sin mejora progresiva, en silencio.
   - El conteo «Mostrando 1–15 de 42» en **otro** elemento, dentro del pie de `_tabla`, sin `data-list-status`: el servidor lo vuelve a dibujar en cada reemplazo de la región.
2. **Dos listas en una misma página** chocarían en `q` y `page`. La regla es una lista por pestaña. Si algún caso necesita dos, se resuelve en `isc305`.
3. **Íconos del riel.** El diseño pide trazo de 1.8 px y 20 px, pero no dice de dónde salen. Decidilo antes del layout: SVG en línea dentro de un componente Blade propio, o un paquete. `isc305` pide no instalar paquetes innecesarios, así que por omisión van en línea.

Confirmado del mismo archivo, sin cambios necesarios: `data-region` tiene que ser igual al `id` de la región; la skill pone y quita `aria-busy` ella misma; cambiar cualquier filtro recarga de inmediato y vuelve a la página 1 (descarta el parámetro `page` y los valores vacíos); el debounce es de 300 ms y usa `AbortController` con contador de secuencia.

---

## 8. Dónde está cada cosa

| Ruta | Qué es |
|---|---|
| `docs/convoca_db_v2.sql` | Esquema de referencia. **No se ejecuta**: se traduce a migraciones |
| `docs/ers_convoca.md` | ERS completa, por módulo. Leé solo la sección que estés trabajando |
| `docs/plan-commits.md` | la secuencia de commits y el protocolo de revisión |
| `docs/diseno.md` | Tokens y componentes (pendiente) |
| `docs/postman/coleccion.json` | Colección Postman v2.1. Obligatoria para el curso |
| `.claude/skills/isc305/` | Skill del curso: arquitectura y contrato de listados |
| `README.md` | Sección «Base ISC305»: versión, configuración y pruebas |

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.5. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
