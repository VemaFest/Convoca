# Plan de commits — Convoca

Proyecto: Convoca (gestión de eventos multi-organización)
Asignatura: Programación Web ISC305 — UNAH
Convención: Conventional Commits en español
Patrón: desarrollo por módulo, cada módulo por funcionalidad, cada funcionalidad en su propio commit
Autorización: cada commit lo revisa y autoriza el estudiante (ver sección 6)

---

## 1. Convención de mensajes

```
<tipo>(<alcance>): <descripción en infinitivo o imperativo, minúscula inicial>
```

**Tipos permitidos**

| Tipo | Cuándo se usa |
|---|---|
| `feat` | Funcionalidad nueva visible para el usuario o la API |
| `fix` | Corrección de un defecto |
| `refactor` | Cambio interno sin alterar el comportamiento |
| `test` | Pruebas nuevas o modificadas |
| `docs` | README, colección Postman, documentación |
| `chore` | Dependencias, configuración, `.env.example`, scripts |
| `style` | Formato, Tailwind, ajustes visuales sin lógica |

**Alcances** (uno por entidad o área, siempre en plural y en español)

`base`, `auth`, `planes`, `tarifas`, `organizaciones`, `tipos-evento`, `usuarios`, `sedes`, `eventos`, `actividades`, `participantes`, `contactos`, `inscripciones`, `pagos`, `asistencias`, `comites`, `miembros`, `tareas`, `portal`, `gafetes`, `informes`

La forma es siempre `tipo(alcance)`: el tipo va fuera del paréntesis y el alcance dentro. `fix` es un **tipo**, no un alcance: `fix(inscripciones): …` es correcto y `docs(fix): …` no lo es. En el historial quedaron dos commits malformados con `docs(fix)` (`f090aa3` y `b75593f`); no se reescriben, pero no se repiten.

**Reglas**

1. Descripción en una línea, máximo 72 caracteres, sin punto final.
2. Un commit = una funcionalidad. Nunca agrupar el CRUD completo en un solo commit.
3. Cada commit debe dejar el proyecto ejecutable; si algo queda pendiente, va en el cuerpo del mensaje.
4. Cuerpo opcional, separado por una línea en blanco, para explicar el *por qué* o listar comandos pendientes.
5. `BREAKING CHANGE:` en el cuerpo cuando se cambie el contrato de un endpoint ya consumido.
6. **Nunca `git push` sin autorización expresa.** El agente prepara los commits; el push lo hace el estudiante.
7. Nunca incluir `.env`, credenciales ni tokens reales en un commit.

**Ejemplos**

```
feat(eventos): agregar búsqueda, filtro por estado y paginación
fix(inscripciones): impedir que la suma de pagos supere el monto
test(asistencias): verificar que el reescaneo no duplica la entrada
docs(pagos): documentar endpoints de pagos en la colección Postman
refactor(eventos): extraer la consulta de listado a EventoQuery
```

**Ramas (opcional pero recomendado)**

Una rama por módulo, fusionada a `main` al cerrar el módulo:
`modulo/00-base`, `modulo/01-eventos`, `modulo/02-participantes`, …

---

## 2. Patrón de 7 commits por entidad

Es el orden que pide la skill `isc305`. Se repite igual en cada entidad, lo que hace el historial predecible y fácil de revisar.

| # | Commit | Contenido |
|---|---|---|
| 1 | `feat(<alcance>): crear migración y modelo con auditoría` | Migración `create` original con campos, FK, `created_by`/`updated_by`/`deleted_by`, timestamps y `softDeletes`. Modelo heredando `ModelBase` |
| 2 | `feat(<alcance>): definir relaciones y cardinalidades` | `belongsTo`, `hasMany`, `belongsToMany`, llaves compuestas, `with()` para evitar N+1 |
| 3 | `feat(<alcance>): agregar creación con validación` | `StoreXRequest`, `XService::crear()`, vista `create`, `_form`, ruta `store` |
| 4 | `feat(<alcance>): agregar listado con búsqueda, filtro y paginación` | `IndexXRequest`, `XQuery`, vistas `index`, `_tabla`, `show`, estado vacío, `listado-dinamico.js` |
| 5 | `feat(<alcance>): agregar edición` | `UpdateXRequest`, `XService::actualizar()`, vista `edit`, ruta `update` |
| 6 | `feat(<alcance>): agregar borrado suave y papelera` | `destroy`, `restore`, vista de papelera con su propia búsqueda, filtro y paginación |
| 7 | `feat(<alcance>): exponer API protegida y documentar en Postman` | Controlador API, `XResource`, rutas bajo `auth:sanctum`, carpeta en la colección Postman |

Entidades de apoyo (catálogos, sub-entidades como contactos de emergencia o tarifas) usan una versión reducida: commits 1, 3+4 juntos y 7.

---

## 3. Orden de desarrollo

El orden respeta las dependencias de llaves foráneas. No se puede adelantar un módulo sin su predecesor.

```
Fase 0 — Base
   └─ Módulo 0 — Plataforma (planes → tarifas → organizaciones → tipos de evento → usuarios)
         ├─ Módulo 1 — Eventos (sedes → eventos → actividades)
         └─ Módulo 2 — Participantes (participantes → contactos)
               └─ Módulo 3 — Inscripciones y pagos
                     ├─ Módulo 4 — Asistencia
                     ├─ Módulo 5 — Comités y tareas
                     ├─ Módulo 6 — Portal público
                     └─ Módulo 7 — Gafetes
                           └─ Módulo 8 — Dashboards e informes
```

---

## 4. Commits por módulo

### Fase 0 — Código base (9 commits)

```
chore(base): configurar proyecto, .env.example y dependencias
feat(base): agregar ModelBase con SoftDeletes y auditoría automática
feat(auth): habilitar Sanctum y registrar rutas de API
feat(auth): agregar login API con token de dos horas y límite de intentos
feat(auth): agregar login y logout web con sesión y CSRF
test(auth): cubrir login válido, inválido, límite, me y logout
feat(base): crear las migraciones de los siete catálogos del sistema
feat(base): sembrar los catálogos del sistema con actor autenticado
docs(base): documentar la sección Base ISC305 en el README
```

> Los catálogos se siembran acá y no al final del módulo 0: `eventos.id_estado_evento` e `inscripciones.id_estado_inscripcion` tienen valor por omisión 1, así que ninguna tabla de negocio puede existir antes que su catálogo.

### Fase 0.5 — Capa de interfaz (9 commits)

Tiene que estar **antes de la primera vista**, porque el módulo 0 ya genera pantallas. Sale de `docs/diseno.md` v0.4 (Tailwind 4).

> El primer commit incluye correr `npm run build` y pasar las cuatro comprobaciones de la sección 10 de `docs/diseno.md`. El puerto a Tailwind 4 no se ha compilado todavía: si una utilidad con nombre (`min-h-control`, `max-w-page`, `text-meta`, `grid-cols-agenda`…) no se genera, la falla es silenciosa y aparece repartida en 50 pantallas.

```
chore(ui): instalar @tailwindcss/forms e Inter y quitar tailwind.config.js
feat(ui): agregar tokens y componentes base en app.css con @theme de Tailwind 4
feat(ui): agregar layout con riel de navegación contraíble y menú móvil
feat(ui): agregar componentes Blade de campo, badge, logo, flash y resumen de errores
feat(ui): agregar vista de paginación propia y registrarla en AppServiceProvider
feat(ui): definir en PHP el tono semántico de cada estado de catálogo
feat(ui): agregar las plantillas base de los moldes L1 y F1
test(ui): verificar los moldes sin JS, con teclado y a 375 px
feat(ui): cambiar el menú al actuar dentro de una organización
fix(ui): anclar el riel a la izquierda y alinear el aviso de contexto con la columna de contenido
fix(ui): centrar la columna de contenido en el espacio que deja el riel
fix(ui): quitar el tope de ancho de la columna de contenido
```

> **Armazón del layout (`fix(ui)`, revisión de Victor).** Tres cambios en el molde, con `docs/diseno.md` §3, §4.7, §5 y §9 en el mismo commit para que documento y código no se separen. (1) El aviso de «actuando como» sigue en el layout y en todas las pantallas, pero se ancla a la columna de contenido, no sobre el riel, y conserva el `sticky`. (2) El armazón ocupa el ancho completo con el riel a la izquierda; el ancho máximo (`max-w-shell`) pasa a la columna de contenido, alineada a la izquierda tras el riel. (3) Entrar a una organización ya no muestra el mensaje verde: el aviso permanente lo confirma; salir conserva el suyo. Añade `.alert-pegado` (fondo opaco bajo el tono) porque los avisos son translúcidos y pegados dejarían ver el texto que pasa por debajo.
> **Columna centrada (`fix(ui)`, segunda revisión de Victor).** En pantalla ancha el riel se queda a la izquierda y la columna de contenido se centra en el espacio sobrante. El `lg:mx-auto` va en la columna, nunca en el armazón (volvería a correr el riel); lleva `lg:` porque en una columna flex vertical (teléfono) `mx-auto` la encogería. La prueba de que el armazón no está centrado se conserva. `docs/diseno.md` §3 y los moldes L1/L2/L3 en el mismo commit.
> **Ancho sin tope (`fix(ui)`, tercera revisión de Victor).** Sustituye al centrado anterior: ya no hay espacio sobrante que centrar. La columna de contenido pierde `max-w-shell` y `lg:mx-auto` y ocupa todo el ancho a la derecha del riel; los listados (L1, L2, L3) se estiran; los formularios (F1, F2) conservan `max-w-form`. El armazón sigue sin centrarse. `docs/diseno.md` se reescribió para describir el estado final (§3, moldes, §9), no el camino.
> **Tarjeta de formulario centrada (`fix(ui)`).** Complemento del ancho sin tope: sin él la tarjeta quedaba pegada a la izquierda con toda la pantalla vacía a la derecha, peor que el punto de partida. Los dos cambios son un solo estado final y debían llegar juntos; el commit del estirado ya estaba hecho y no se reescribe la historia, así que este va inmediatamente después. `mx-auto` en la tarjeta de los diez formularios (F1 y F2); la tarjeta de detalle de `planes/show` (D1) no es un formulario y no se toca. Una prueba recorre las vistas y exige `mx-auto` en toda tarjeta `max-w-form` o `max-w-xl`.
> **Menú por contexto (RF-MT-15).** El último commit de la fase se agrega después de la revisión de pantallas: al actuar dentro de una organización se ocultan Planes y Organizaciones y aparecen las secciones de la organización. Cambia el menú, no la autoridad: una prueba fija que la ruta de un plan sigue respondiendo 200 al Superadministrador mientras actúa, para que nadie la «arregle» a 403 creyendo que es una fuga.

> La preferencia de riel contraído se guarda en sesión o en `users` y se cambia con un `POST`, así que si se elige `users` esa columna entra en el commit de instalación de tokens, no después.

### Módulo 0 — Administración de la plataforma (42 commits)

```
feat(planes): crear migración y modelo con auditoría
feat(planes): sembrar los planes del esquema
feat(planes): agregar creación con validación
feat(planes): agregar listado con búsqueda, filtro y paginación
feat(planes): agregar edición
feat(planes): agregar borrado suave y papelera
feat(planes): exponer API protegida y documentar en Postman

chore(ui): quitar el andamio de los moldes, ya cubierto por el listado de planes

feat(tarifas): crear migración y modelo con auditoría
feat(tarifas): sembrar las tarifas del esquema
feat(tarifas): definir relación con planes y modalidades de cobro
feat(tarifas): agregar gestión de tarifas por plan y modalidad
feat(tarifas): validar unicidad de la combinación plan y modalidad
feat(tarifas): agregar borrado y papelera
feat(tarifas): exponer API protegida y documentar en Postman

feat(organizaciones): crear migración y modelo con auditoría
feat(organizaciones): definir relaciones y llave foránea compuesta a tarifas
feat(organizaciones): agregar creación con slug único y validación de plan
feat(organizaciones): agregar listado con búsqueda, filtro y paginación
feat(organizaciones): agregar edición
feat(organizaciones): agregar activación y suspensión
feat(organizaciones): agregar borrado suave y papelera
feat(organizaciones): exponer API protegida y documentar en Postman

refactor(base): extraer la clase base de los IndexXRequest
docs(ers): agregar la regla del estado mostrado de una organización

feat(usuarios): agregar id_organizacion a users con su llave foránea
refactor(base): plegar el ALTER de users en su migración create y alinear users.id con el esquema
docs(base): registrar la excepción de users, el equipo 0 de Spatie y actuar como en CLAUDE.md y el ERS

feat(tipos-evento): crear migración y modelo con llave compuesta
feat(base): agregar global scope de organización y contexto de inquilino, aplicado a TipoEvento
test(base): verificar aislamiento de datos entre organizaciones

feat(usuarios): instalar Spatie con teams y definir los cinco roles
feat(usuarios): agregar gestión de usuarios y asignación de roles
feat(usuarios): exponer API protegida y documentar en Postman
docs(base): registrar el 409 en el ERS, los requisitos de la revisión de pantallas y la condición del rol en el equipo del actor
fix(organizaciones): ofrecer el par plan–modalidad en un solo selector
feat(auth): negar el acceso a usuarios de organizaciones inactivas o vencidas
feat(auth): limitar los intentos de inicio de sesión por usuario y por IP
fix(auth): devolver un piso por IP a las rutas de inicio de sesión
feat(perfil): permitir al usuario cambiar su propia contraseña
fix(usuarios): medir el largo de la contraseña en bytes, no en caracteres
chore(base): fijar BCRYPT_LIMIT=72 en .env.example
feat(organizaciones): crear la organización junto con su primer administrador

feat(tipos-evento): agregar gestión con búsqueda y paginación
feat(tipos-evento): exponer API protegida y documentar en Postman
test(tipos-evento): cubrir el update contra el cambio de organización
refactor(base): unificar el conjunto de métodos de toda policy
test(base): guardar el arnés de rupturas deliberadas en el repositorio
test(usuarios): fijar que el middleware inquilino corre antes del binding de usuario
fix(postman): hacer la colección ejecutable tal como se entrega
fix(base): hacer que los mensajes de validación concuerden con «campo» y no con el atributo
docs(base): afinar la regla de rupturas deliberadas
```

**Fase 05 · Interfaz** (rama `fase/05-interfaz`, sale del módulo 0 ya integrado en `main`):

```
refactor(ui): llenar la columna con la tarjeta y poner los campos en una rejilla con tope
feat(ui): molde propio para el campo de archivo
fix(ui): que la tarjeta del formulario mida lo de su contenido
feat(ui): servir las pantallas de formulario como fragmento para el diálogo (planes)
feat(ui): diálogo nativo con su JS: abrir, enviar, cerrar y refrescar la región (planes)
refactor(ui): llevar tipos de evento, tarifas, organizaciones y usuarios al diálogo
feat(ui): confirmaciones de Eliminar y Suspender en el diálogo
```

> **Commit fuera de secuencia, pedido por Victor tras probar el diálogo: `fix(ui): no cancelar el envío del diálogo si se va a descartar`.** `alEnviar` llamaba a `preventDefault()` y después descartaba el envío en silencio cuando el `action` del formulario era de otro origen (`APP_URL` distinto de la dirección por la que se navega: `http://localhost` contra `http://127.0.0.1:8000`, lo que `php artisan serve` anuncia): el navegador tampoco enviaba y el botón quedaba muerto, sin nada en la consola. `preventDefault()` pasa después de las guardas, con un comentario que explica el orden; el descarte lo hace el navegador de forma nativa (una recarga completa, el respaldo que promete el bloque). `abrir()` se revisó: su guarda de origen cae en `irALaPagina`, que degrada bien, y no cancela nada antes. El README explica que `APP_URL` debe coincidir con la dirección por la que se abre, y la lista de comprobaciones manuales gana el punto 11.

> **Commit fuera de secuencia, pedido por Victor: `fix(ui): dibujar el fragmento del 422 con el host de la petición`.** `Dialogo::responderValidacion` creaba la petición interna con `Request::create($url, 'GET', …)` y una ruta relativa, que toma `http://localhost` como host: el fragmento del 422 salía con el `action` del formulario apuntando al puerto 80, el JS lo descartaba por origen distinto y el botón quedaba sin efecto (el diagnóstico anterior, `APP_URL` y el orden de `preventDefault`, tapaba el síntoma). La petición interna hereda ahora esquema y host de la real; el emparejado de ruta (`rutaDeConfianza`) también, por consistencia. La prueba fuerza un host distinto, que es lo que la suite nunca hacía (ver la limitación anotada junto a las comprobaciones manuales).

> **Commit fuera de secuencia, pedido por Victor tras probar el diálogo: `fix(ui): avisar junto al campo que las contraseñas se vacían al volver con errores`.** El 422 devuelve los campos de contraseña vacíos (`NO_REFLEJAR`, correcto) pero nada lo decía: quien corrige lo que ve y guarda choca otra vez con la contraseña, con el formulario redibujado igual, y parece un botón que no responde. Tres cosas: `<x-ui.field>` pone «Por seguridad este campo se vació. Volvé a escribirlo.» (`.field-aviso`) junto a cada campo de contraseña que venía escrito (con y sin diálogo; lo registra el manejador de `ValidationException` en un flash que el fragmento consume); `enfocarPrimero()` centra el primer campo inválido con `scrollIntoView`; y la prueba que faltaba (un 422 en la creación de organización devuelve las contraseñas vacías **y** con su aviso). Anotado en la sección «Formularios en diálogo» de `docs/diseno.md`.

> **Commit fuera de secuencia, pedido por Victor: `feat(seeders): organizaciones de demostración (aparte, no corre solo)`.** Un seeder propio, `OrganizacionesDemoSeeder`, con dos organizaciones para ver la aplicación con algo dentro. No va en `DatabaseSeeder`: se corre con `--class` y está documentado en el README (que antes decía «no se siembran datos de prueba»). Reglas: (1) **se niega a correr en producción** con un `throw`, no con un `if` silencioso; (2) **idempotente**: busca por slug, contando la papelera (el slug sigue reservado, RN-24); si existe continúa, y nunca actualiza ni revive; (3) **siembra por `OrganizacionService::crear`**, el camino de la aplicación, de modo que cada una nace con su primer administrador (RN-29) y si ese camino se rompe el seeder lo avisa; (4) sirven para ver cosas distintas: `demo-gratuita` (Gratuito, sin vencimiento) y `demo-estandar` (Estándar mensual con vencimiento a 3 días, dentro del umbral de 7: se ve «Plan por vencer»), las dos **activas**, porque una suspendida solo serviría para que su administrador no pudiera entrar; (5) las contraseñas salen de `SEED_DEMO_PASSWORD`, igual que `SEED_ADMIN_PASSWORD`: vacía, se genera una por organización y se imprime una sola vez. No toca nada del bloque del diálogo. Cuando llegue el bloque «Creación de organizaciones», este seeder sigue pasando por `crear`, así que se adapta a la contraseña generada sin cambiar de camino.

> **Cierre de `tipos-evento` (dos commits fuera de secuencia, pedidos en la revisión).**
> - `test(tipos-evento)`: la mutación «`id_organizacion` asignable en masa» había sobrevivido porque la corrida solo incluía `tests/Feature/TiposEvento`; la prueba que la atrapa (`TipoEventoModeloTest`) cubría la creación y no el `update`. El commit agrega las pruebas del `update` (modelo, web y API) y deja documentadas las tres capas que impiden mover un registro a otra organización: `validated()` en el Form Request, el `#[Fillable]` del modelo y el guard `updating` de `PerteneceAOrganizacion`. Las siete rupturas (cada capa sola y combinadas) están en el reporte; solo la capa de la petición sola sobrevive, y es defensa en profundidad, no un hueco.
> - `refactor(base)`: las cinco policies existentes tenían tres formas distintas de decir lo mismo (`viewTrash` solo en `TipoEvento`; `view` ausente ahí; `delete`/`restore` ausentes en `User`). Se fija el conjunto de siete métodos (CLAUDE.md §3.8), se alinean las cinco, las acciones `papelera` de planes, tarifas y organizaciones pasan a autorizar `viewTrash` (antes `viewAny`) y se agrega la prueba estructural `PoliticasTest`.
>
> **Arnés de rupturas en el repositorio (`test(base)`).** El arnés vivía en `/tmp` y se perdía entre sesiones, y su primera versión (respaldo en una ruta fija, sin lock) casi cuesta trabajo real al correrse dos veces a la vez. Pasa a `tests/mutaciones/mutlib.sh`: lock atómico, respaldo propio por corrida, restauración garantizada (también tras `kill -9`), comprobación de hash, suite completa por omisión y un veredicto que siempre declara contra qué se midió. No es una testsuite: `phpunit.xml` solo lee `tests/Unit` y `tests/Feature`.
>
> **Colección Postman ejecutable (`fix(postman)`) y el orden del binding (`test(usuarios)`).** La corrida de cierre del módulo 0 (servidor y base propios, sin tocar `.env` ni `convoca_db`) midió la colección en dos vueltas: cada ejemplo guardado como escenario (código y claves del JSON) y la colección entera en orden, literal, empezando con `token` vacío. Tal como estaba coincidían 12 de 32 requests con ejemplo: el `Login` traía la contraseña vacía sin decir de dónde sale, los ids estaban escritos a mano (`planes/4`, `usuarios/7`…) y chocaban con lo sembrado, `Crear plan` y `Crear tarifa` repetían un nombre y una pareja sembrados, Usuarios y Tipos de evento (12 requests) eran inalcanzables para quien solo tiene el Superadministrador (409) sin que nada lo dijera, `Logout` en tercer lugar revocaba el token para todo lo demás, «Activar o suspender» dejaba la organización suspendida (el administrador no podía iniciar sesión) y los listados traían un `meta` incompleto. El commit agrega variables y scripts que guardan los ids, reordena cada carpeta con el `Crear` primero, agrega `Login como administrador de la organización` y `Reactivar organización`, mueve `Cambiar mi contraseña` y `Logout` a una carpeta final con el token del administrador (así la corrida no cambia la contraseña del Superadministrador), completa `meta` y agrega los ejemplos que faltaban (Login, Me, Logout, papeleras). Resultado: 40 de 40 requests en orden y 85 de 85 escenarios con el código del ejemplo. Victor la corrió además en Postman, con los scripts que guardan los ids, y funciona tal cual se entrega: la corrida de Postman del módulo 0 queda **cerrada**. `test(usuarios)` fija el orden de middlewares que sostiene la segunda barrera del binding de `usuario` (ver el reporte de rupturas).
>
> **Género en los mensajes de validación (`fix(base)`).** 22 mensajes de `lang/es/validation.php` llevaban un adjetivo que concordaba con `:Attribute`, y como cada atributo tiene su género, fallaban con la mitad de los campos («La contraseña es obligatorio»; mañana «La organización es requerido»). La regla: el adjetivo concuerda con un sustantivo que ponemos nosotros. Los mensajes dicen «El campo :attribute es obligatorio», «El valor elegido para el campo :attribute no es válido», «El formato del campo :attribute no es válido»; y los participios sobre `:other` y `:values` («está aceptado», «están presentes») concuerdan con «el campo» / «los campos». Consecuencia: los nombres del arreglo `attributes` van **sin artículo** («contraseña», no «la contraseña»), así que un atributo nuevo no necesita saber su género. Los mensajes propios de los Form Requests no se tocan: pisan al genérico. `MensajesEnEspanolTest` fija mensajes con atributo femenino y masculino, y vigila que ningún atributo lleve artículo ni ningún mensaje empiece con `:Attribute`. Una prueba de `organizaciones` dependía del mensaje genérico viejo y se actualizó.
>
> **Orden del Global Scope.** Ninguna tabla del módulo 0 tiene `id_organizacion` propio salvo `catalogo_tipos_evento`: `planes` y `plan_tarifas` son catálogos globales y `organizaciones` es el inquilino. Por eso el primer commit de `tipos-evento` (migración y modelo) va **antes** del Global Scope: así el scope nace con un sujeto real, `TipoEvento`, y la prueba de aislamiento tiene contra qué probar. La gestión de tipos de evento y su API van después, escritas una sola vez con el aislamiento ya en vigor.
>
> **Prueba de aislamiento.** Dos organizaciones, un usuario de cada una, y sin acceso cruzado ni por URL ni por API.
>
> **Revisión de pantallas (Victor).** Tres cambios con su requisito en el ERS antes de codificar. (1) `fix(organizaciones)`: un solo selector alimentado de `plan_tarifas`; el valor codifica el par y `prepareForValidation()` lo parte en `id_plan` e `id_modalidad`, así no cambian las reglas, las columnas ni la FK compuesta. «Gratuito · Gratuito» se lee «Gratuito»; la edición sigue ofreciendo el par actual aunque su tarifa esté en la papelera (RF-M0-04). (2) El menú por contexto va en la Fase 0.5 (RF-MT-15). (3) `feat(organizaciones)`: la organización se crea con su primer administrador en la misma transacción (RN-29), solo al crear. Reabren `organizaciones`, que ya estaba cerrada, y está bien.
>
> **Piso de disponibilidad del login (`fix(auth)`).** Al pasar el límite a `LoginRequest`, las rutas de login quedaron sin `throttle` de ruta: una petición con el cuerpo malformado recibe 422 antes de que el controlador llame a `asegurarSinLimite()` y nunca toca el contador, y `/api/login` no tiene CSRF que lo cubra. No es un hueco de credenciales (los intentos reales siguen limitados) sino de disponibilidad. El commit devuelve `throttle:30,1` a las dos rutas, que cuenta toda petición, válida o no. La lógica fina sigue fuera de `authorize()`: contar un intento sin usuario bajo la clave de usuario sería peor. Con prueba de que 30 cuerpos inválidos agotan el piso y de que no se mezcla con los contadores de usuario.
> **RF-MT-03 por usuario y por IP.** El `throttle:6,1` de los dos logins cuenta solo por IP. El commit `feat(auth): limitar los intentos…` agrega un `RateLimiter` con clave compuesta de nombre de usuario e IP (como la de Breeze), además del tope por IP, con pruebas de los dos lados: agotar los intentos de un usuario no bloquea a otro desde la misma IP, y cambiar de IP no reinicia el contador de ese usuario.
>
> **Contraseña medida en bytes (`fix(usuarios)`).** bcrypt admite 72 *bytes* y `BcryptHasher::make()` lanza `InvalidArgumentException` con más; `max:72` del validador cuenta *caracteres*. En español, cada vocal acentuada y cada «ñ» pesan dos bytes: 37 caracteres acentuados pasan la validación y revientan al hashear (500, no 422). Afecta a los tres Form Requests que guardan una contraseña (`StoreUsuarioRequest`, `RestablecerPasswordRequest`, `Perfil/CambiarPasswordRequest`). El commit crea `App\Rules\PasswordCabeEnBcrypt` (mide con `strlen()`; el mensaje habla de caracteres, no de bytes) y la usa en los tres, para que el día que cambie el límite se toque un solo archivo. `LoginRequest` no se toca: el login compara, no hashea. La prueba usa una contraseña de 73 bytes hecha con caracteres acentuados: con ASCII los dos contadores coinciden y no probaría nada.
> **RF-MT-14, cambio de contraseña propia.** `feat(perfil)`, en `PerfilController` (no es gestión de usuarios: lo usa cualquier usuario sobre sí mismo). Exige la contraseña actual, conserva la sesión desde la que se hace el cambio y revoca las demás sesiones y los demás tokens de ese usuario: lo contrario del restablecimiento por un administrador, donde se revoca todo.
>
> **Primera prueba unitaria.** `Organizacion::estado()` es una función pura de (`activa`, `fecha_vencimiento`, modalidad, hoy) y en el commit de RF-MT-06 gana su segundo consumidor (el badge del listado y el middleware). Ese commit estrena `tests/Unit` con las pruebas de sus casos de borde, sin HTTP ni base de datos. `tests/Unit` se conserva con un `.gitkeep` para que el testsuite `Unit` de `phpunit.xml` exista.
>
> **RF-MT-06 (`feat(auth): negar el acceso…`).** El middleware tiene que llamar al **mismo método** que resuelve el estado mostrado de una organización (`Organizacion::estado()`, RN-21): Inactiva y Vencida niegan el acceso; Activa y Plan por vencer lo permiten. Si reimplementara la comparación de fechas por su cuenta, el badge diría «Plan por vencer» mientras el middleware ya cerró la puerta. Misma regla, una sola implementación. Cubre web y API.

> **Pasada de diseño (fase 05, dos puntos).** El punto 3 de la lista de abajo (diálogos de confirmación) pasó al bloque del modal: es el mismo mecanismo. Quedan dos. **Punto 1 (`refactor(ui)`):** Victor decidió, viendo los tres moldes juntos, que los formularios toman la forma de los listados: el encabezado se queda a la izquierda y la tarjeta (F1, F2 y D1) pierde `mx-auto` y `max-w-*` y llena la columna; dentro, los campos van en una rejilla `.field-grid` (dos columnas desde `sm`, una en teléfono) con su propio tope `max-w-form` y a la izquierda, de modo que lo que se ensancha es la tarjeta y el campo nunca. Regla del molde: los campos llenan las columnas en orden y un campo de otra idea empieza fila nueva. El hueco de `perfil/password` es deliberado y está escrito en el molde y en la vista. Sustituye a «Tarjeta de formulario centrada» (arriba), cuya prueba (`mx-auto` obligatorio) pasa a exigir lo contrario. **Corrección tras la primera revisión visual (`fix(ui)`):** la tarjeta que llenaba la columna dejaba, a 1920 px, un vacío blanco de unos 800 px dentro de ella porque la rejilla estaba topada en 768 px, y blanco sobre blanco se lee como error, no como margen. La tarjeta recupera `max-w-form` (el mismo tope que la rejilla), se queda a la izquierda con su encabezado y nunca se centra; los listados no cambian. El logo de organizaciones pasa a `.field-wide` (dejaba un hueco en medio del formulario y le quitaba espacio al control de archivo, que cortaba el nombre a mitad de palabra). La prueba de tarjetas exige ahora `max-w-form` y prohíbe `mx-auto`. La solución de fondo para el ancho sobrante es el diálogo del bloque del modal, que lleva su propio ancho. **Punto 2 (`feat(ui)`):** `.input-file`, una clase para el `<input type="file">` real (variante `file:`, sin ocultar el input ni agregar JavaScript), con la caja de un `.input` y el botón con el aspecto de `.btn-secondary`; lo usa `organizaciones.logo_path` y lo usarán `eventos.logo_path` y `pagos.comprobante_path`.
>
> **Bloque del modal (fase 05, después de la pasada de diseño y antes del módulo 1).** Los formularios F1/F2 y las confirmaciones de Eliminar y Suspender se abren en un `<dialog>` nativo sobre el listado; **la página sigue existiendo y es el respaldo sin JavaScript** (todo funciona sin JS, CLAUDE.md §7). El diálogo lleva su propio ancho (del orden de `max-w-form`) y se centra sobre el listado: ahí desaparece la pregunta del espacio sobrante. Mecanismo, para fijarlo antes de escribirlo:
>
> - **Un enlace, dos destinos.** El enlace «Nuevo»/«Editar»/«Eliminar» sigue apuntando a la página (`href` real). Con JS, `resources/js/dialogo.js` (archivo propio, junto a `listado-dinamico.js`; este no se toca) intercepta los enlaces `[data-dialogo]`, pide el `href` con la cabecera `X-Dialogo` y pone lo que vuelva dentro de un `<dialog>`. Sin JS, o si el fragmento no vuelve, se navega al `href`.
> - **La parcial se escribe una vez.** Cada pantalla de formulario tiene una parcial `_formulario` (la etiqueta `<form>`, `_form` con los campos y la barra de acciones) que renderizan igual la página (dentro de su tarjeta `max-w-form`) y el fragmento del diálogo. Con la cabecera `X-Dialogo`, la vista extiende `layouts.dialogo` (solo `@yield('dialogo')`) en lugar de `layouts.app`; una pantalla sin sección `dialogo` responde vacío y el JS navega a la página.
> - **422.** Con `X-Dialogo`, una validación fallida devuelve el **mismo fragmento con sus errores** (HTML, código 422), no una redirección: el JS de `isc305` toma toda redirección por una sesión expirada. Se resuelve en un solo lugar (el manejador de excepciones), no en cada Form Request.
> - **Éxito.** Con `X-Dialogo`, guardar responde 204 con el mensaje en una cabecera; el JS cierra el diálogo, vuelve a pedir la región del listado con su URL actual (`aria-busy` y `[data-list-status]` como ya hace `isc305`) y anuncia el resultado. Sin la cabecera, la redirección con mensaje flash de siempre.
> - **Accesibilidad.** `<dialog>` con `showModal()` (foco atrapado, Esc cierra, inerte el resto), `aria-labelledby` al título, foco al primer campo con error o al primero del formulario, y al cerrar el foco vuelve al enlace que lo abrió.
> - **La URL acompaña al diálogo.** Al abrirlo, el JS empuja a la barra de direcciones la ruta real que ya existe (`/organizaciones/create`) con `history.pushState` y la devuelve al cerrar. Recargar deja al usuario en el formulario de verdad (la página de respaldo), el enlace se puede compartir y «atrás» cierra el diálogo en lugar de sacar del listado. Se escribe una vez en `dialogo.js` y sirve a todas las entidades.
> - **Se ve que guardó.** Con JS, el 204 cierra el diálogo y refresca la región; el mensaje de éxito (el mismo texto del flash de siempre, que el servidor manda en la cabecera) se anuncia en `[data-list-status]` y se muestra como aviso `alert-success` encima de la región, para que el guardado no se sienta como que no pasó. Sin JS, la página con su mensaje flash, como hoy.
> - **El clic en el fondo no cierra el diálogo.** Un formulario largo a medio llenar no se pierde por un clic al lado. Esc sí cierra (lo espera la gente) y «Cancelar» también.
> - **Pruebas.** El contrato del servidor (fragmento sin layout, 422 con el fragmento, 204 de éxito, sin cabecera todo igual que hoy, aislamiento entre organizaciones intacto) se prueba con Pest. **El JS no tiene prueba automática** (no hay navegador ni se instala un runner): se verifica a mano y Victor lo revisa en pantalla.
> - **Qué comprueba Victor a mano** (el JS no tiene prueba automática; esta lista es la prueba): (1) con JS, «Nuevo» abre el diálogo centrado sobre el listado y la barra de direcciones muestra la ruta de la página; (2) recargar con esa URL muestra la página de formulario completa, sana; (3) «atrás» cierra el diálogo y deja el listado; (4) Esc cierra; un clic en el fondo **no** cierra; (5) enviar vacío muestra los errores dentro del diálogo, con los valores escritos conservados y el foco en el primer error; (6) enviar bien cierra, refresca la tabla y muestra el mensaje de guardado; (7) con el foco, Tab no sale del diálogo y al cerrar el foco vuelve al enlace que lo abrió; (8) a 375 px el diálogo cabe, con scroll interno si el formulario es largo; (9) **con JavaScript desactivado**, el mismo enlace navega a la página y todo funciona; (10) con la sesión vencida, el diálogo no queda colgado: se navega a la página de inicio de sesión; (11) **con `APP_URL` mal puesto a propósito** (p. ej. `http://localhost:8000` en `.env` abriendo la aplicación por `http://127.0.0.1:8000`), el formulario del diálogo tiene que enviarse igual, recargando la página.
> - **Limitación de la suite: lo que depende del host es invisible.** El cliente de pruebas de Laravel usa `localhost` como host y la petición interna del 422 (`Dialogo::responderValidacion`) también lo tomaba: coincidían, y un `action` con el host equivocado pasó 990 pruebas. Cualquier cosa que dependa del host (esquema, host, puerto, URL absolutas, dominios de ruta) es invisible para la suite mientras cliente y petición interna compartan `localhost`. Una prueba de esa clase **tiene que forzar un host distinto** (`withServerVariables(['HTTP_HOST' => '127.0.0.1:8000'])`) y afirmar contra él; la que lo hace para el 422 está en `DialogoEntidadesTest` y cae si la petición interna vuelve a usar una ruta relativa.
> - **Sección en `docs/diseno.md`.** Al cerrar el bloque se escribe una sección corta que explica el mecanismo para quien lea el repositorio sin haber estado en la conversación: sin librería, `<dialog>` nativo con `fetch`, una parcial de Blade que alimenta la página y el diálogo mediante `X-Dialogo`, validación del servidor que vuelve como 422 con el fragmento ya dibujado, 204 que cierra y refresca, URL que se empuja y se devuelve, y sin JavaScript el mismo enlace navega a la página. Es el patrón de mejora progresiva que `isc305` ya usa en los listados, no un invento aparte.
> - **Documentos.** `docs/diseno.md` §6 gana la fila «Formularios y confirmaciones» (sin JS: página; con JS: `<dialog>`), y los moldes F1/F2 describen la tarjeta de la página como respaldo.
>
> Orden: planes primero (fija el patrón y se revisa), después las demás entidades, después las confirmaciones.
>
> **Pasada de diseño al cerrar el módulo 0 (diseño congelado).** Victor congeló el diseño para avanzar con lo funcional; los retoques se hacen todos juntos al cerrar el módulo 0, no uno por uno. Pendientes, ya decididos en su intención:
>
> 1. **Alinear el encabezado con la tarjeta en F1 y F2.** Hoy el `h1`, las migas y el resumen de errores quedan a la izquierda de la columna y la tarjeta del formulario está centrada (`mx-auto`); el espacio de los lados se lee como descuido. Hay que alinearlos para que se lea como margen. Es una clase, no un rediseño. Incluye la tarjeta de detalle de `planes/show` (molde D1), que sigue a la izquierda por no ser un formulario; se decide en la misma pasada.
> 2. **Molde propio para el campo de archivo.** Hoy `<input type="file">` se ve como el control nativo del navegador. Aplica a `organizaciones.logo_path`, `eventos.logo_path` y `pagos.comprobante_path`. Sigue siendo un `<input type="file">` real: todo funciona sin JavaScript.
> 3. **Evaluar los diálogos cortos de confirmación como modales** (Eliminar, Suspender), **con la página como respaldo obligatorio** por la regla de que todo funciona sin JavaScript. Los formularios largos no son candidatos; eso ya está decidido. Es una evaluación, no un compromiso: puede terminar en «se quedan como páginas».
>
> Mientras tanto, nada de esto bloquea: no se hacen cambios de diseño fuera de esa pasada salvo defectos que impidan usar la pantalla.

> **Notas de alcance del módulo 0**
>
> - **Sin commit de relaciones en `planes`.** Sus relaciones (`hasMany` a tarifas y a organizaciones) se declaran en los bloques de `tarifas` y `organizaciones`, cuando existen los modelos destino. El patrón de siete commits es una guía, no una cuota.
> - **Siembra.** Los tres planes y las cuatro tarifas son los de la fase 7 de `docs/convoca_db_v2.sql`, con sus ids, límites y banderas. Solo la tarifa del plan Gratuito lleva precio (0); las otras tres quedan en `NULL` porque los precios se fijan según el costo del hosting (decisión de negocio pendiente). Sin estas filas no se puede crear una organización: la llave foránea compuesta a `plan_tarifas` lo impide.
> - **Prueba de denegación pendiente.** En `feat(usuarios): agregar id_organizacion a users con su llave foránea` entra la prueba de denegación que cubre `planes`, `plan_tarifas` y `organizaciones` con usuarios de ambos tipos (Superadministrador y de organización). Antes de este commit, cualquier usuario creado por `UserFactory` cuenta como Superadministrador, porque ninguno tiene `id_organizacion`. En el entorno real eso no es problema, porque el único usuario sembrado es el Superadministrador. En pruebas significa que no hay forma de construir un sujeto a quien denegar, y por eso la prueba de denegación se difiere hasta acá. Se rompe a propósito (policy permisiva) y se confirma que falla.
> - **`UserFactory` en ese mismo commit.** Tiene que fijar `id_organizacion` por omisión, apuntando a una organización real, con un estado explícito `->superadministrador()` para el caso `NULL`. Si no, al agregar la columna todos los usuarios de prueba siguen siendo Superadministradores y las pruebas de autorización y de aislamiento de las 25 entidades pasan sin probar nada: el mismo peligro del `NULL` por omisión, pero del lado de las pruebas, que es donde no se ve.
> - **Seeders que eligen al Superadministrador por heurística.** `CatalogosSeeder`, `PlanesSeeder` y el de tarifas toman `User::orderBy('id')->first()` como actor: «el usuario con el id más bajo» no es lo mismo que «el Superadministrador». Funciona porque corren justo después de `SuperadministradorSeeder` sobre una base nueva. Cuando exista la columna, en ese mismo commit los tres pasan a `User::whereNull('id_organizacion')->first()`. Es el mismo hilo del `NULL`.
> - **Peligro de `NULL` = Superadministrador.** Es un valor por omisión peligroso: quien cree un usuario sin fijar `id_organizacion` queda como Superadministrador en silencio. En `StoreUsuarioRequest`, `id_organizacion` es obligatorio salvo que se declare de forma explícita que se crea un Superadministrador. Nullable en la base, nunca opcional en la validación. Se prueba y se rompe a propósito.
> - **Las tarifas de un plan borrado: sin cascada lógica.** Borrar un plan (borrado suave) no toca sus tarifas; restaurarlo no las toca tampoco. Las tarifas se alcanzan **siempre a través de su plan**: viven en el detalle del plan, no en un listado global. Un plan en la papelera no es alcanzable, así que sus tarifas tampoco, y restaurar el plan devuelve todo sin llevar la cuenta de cuáles tarifas ya estaban borradas de antes. La entidad `tarifas` **no crea un listado global**: su gestión cuelga de `planes/{plan}`.
> - **Las tarifas llevan borrado y papelera** (CLAUDE.md §3.4), anidada en `/planes/{plan}/tarifas/papelera`: no hay listado global. No es un adorno: el UNIQUE `(id_plan, id_modalidad)` cuenta las filas borradas, así que sin restaurar, borrar una tarifa dejaría esa pareja quemada para siempre. Tarifas son siete commits, no seis.
> - **Filtros en un listado de cuatro filas.** El listado de tarifas lleva búsqueda, filtro y paginación aunque tenga como máximo cuatro filas por plan. Acá la regla del curso (ninguna tabla de datos sin filtro, búsqueda ni paginación) y la buena experiencia de uso no coinciden, y se sigue la del curso a propósito: veinticinco tablas con la misma forma son en sí una propiedad de uso.
> - **Baja de una tarifa que una organización usa.** Igual que la del plan: no hay regla en el ERS y se decide en el bloque de `organizaciones`, cuando haya contra qué validar.
> - **Baja de un plan con organizaciones asignadas.** No hay regla en el ERS. Se decide en el bloque de `organizaciones`, cuando haya contra qué validar.

### Bloque «Creación de organizaciones» (fase 05, después del bloque del diálogo y antes del módulo 1)

Tres commits, en este orden. **No se codifica hasta que cierre el bloque del diálogo y Victor dé su visto bueno.** Los requisitos nuevos ya están en el ERS: RN-30 a RN-33, RF-MT-16 y RD-15 (se escribieron antes que el código, como se pidió).

```
feat(organizaciones): derivar el usuario del primer administrador del slug
feat(organizaciones): generar la contraseña del primer administrador y mostrarla en un panel de credenciales
feat(usuarios): cambio de contraseña obligatorio al primer ingreso (users.password_changed_at)
```

> **Commit 1 — el usuario derivado (RN-30, RN-31).**
> - **El slug se queda a mano, y la razón queda escrita porque es de las que alguien vuelve a proponer.** Victor evaluó derivarlo del nombre y lo descartó: los nombres reales producen direcciones inservibles (un nombre de 85 caracteres no cabe en la columna de 80; «Hondureñas» pierde la eñe) y lo que la gente quiere es una sigla, que la máquina no puede adivinar; además tres organizaciones pueden compartir sigla (`fihnec`, `fihnec-tech`, `fihnec-capital`). No cambia nada del comportamiento actual: único, 422 si está tomado, nunca un `-2` automático. Opcional, si sale barato: mostrar bajo el campo la dirección pública completa que va a quedar.
> - **Usuario del administrador = slug + `-admin`**, prellenado y editable. Con JS se escribe mientras se teclea el slug y deja de hacerlo cuando el campo se toca; sin JS, si llega vacío lo deriva el servidor del slug enviado. Recorte de la parte del slug a 44 caracteres (50 − 6). Si choca, el mensaje de usuario repetido que ya existe. El nombre completo sigue obligatorio y a mano.
> - Pruebas: derivación en el servicio (vacío, relleno, slug largo, choque), el slug no se deriva del nombre, aislamiento intacto. El JS va a la lista de comprobaciones manuales de Victor.

> **Commit fuera de secuencia, pedido por Victor tras el commit 1: `fix(organizaciones): reflejar el usuario del administrador tal como se envió`.** Regla: al volver con errores se refleja lo que la persona envió. Lo escrito vuelve escrito, haya chocado o no; lo vacío vuelve vacío y se deriva otra vez. Si el que choca es el derivado, el mensaje lo nombra en lugar de escribirlo en el campo.

> **Commit 2 — la contraseña generada y el panel de credenciales (RN-32).**
> - Los dos campos de contraseña del administrador desaparecen del formulario. Se genera una por organización, al azar, **sin caracteres ambiguos** (0/O, 1/l/I), y se muestra **una sola vez**. No se envía por correo y no se guarda en claro en ningún lado (ni en sesión persistente, ni en log, ni en la auditoría). **Se comprueba dónde podría quedar registrada:** `activity_log`, el log de la aplicación y cualquier cosa que registre cuerpos de respuesta. La contraseña generada viaja **en la respuesta, no en la petición**, así que `NO_REFLEJAR` (que protege lo que vuelve de la petición al formulario) no la alcanza: hay que comprobar que nada registre cuerpos de respuesta, además de los dos primeros. Si se pierde, el Superadministrador la restablece (RF-MT-14).
> - **Descartado: una contraseña genérica compartida.** El slug es público y de él se deriva el usuario, así que una contraseña igual para todas las organizaciones nuevas deja la cuenta de administrador de cada una abierta a cualquiera que conozca la convención, hasta que su dueño entre por primera vez.
> - **Excepción explícita al contrato del 204 del diálogo.** Hoy el éxito con `X-Dialogo` responde 204, cierra y refresca; ahí no hay dónde mostrar una contraseña. Para la **creación de organización**, el servidor responde con el **fragmento de un panel de credenciales** (código 200, no 204) en lugar del 204: el diálogo lo muestra y el usuario lo cierra cuando ya la copió; al cerrarlo, el listado se refresca como tras cualquier éxito. Sin JS, la página de éxito muestra lo mismo. Se documenta junto al contrato del 204 en este plan y en `docs/diseno.md` («Formularios en diálogo»). El panel no puede quedar en el historial del navegador ni recargarse con la contraseña: se sirve en la respuesta del propio envío, no se guarda para mostrarla otra vez. `Dialogo`/`ResponderEnDialogo` necesitan un modo «el éxito trae panel», que es el que se prueba (200 con panel, sin flash pendiente, contraseña ausente de la sesión y del log).
> - Pruebas: la contraseña cumple el alfabeto sin ambiguos y su longitud, es distinta entre organizaciones, el administrador entra con ella, no aparece en ninguna parte guardada, y el hash es el de siempre.
> - **La API (decidido al implementarlo; la especificación no la cubría).** `POST /api/organizaciones` tampoco pide contraseña: dos comportamientos serían dos caminos y dos reglas. El 201 la devuelve, con tres condiciones: (1) **solo en el 201 de la creación**, ninguna otra ruta la da, ahora ni después; si se pierde, RF-MT-14; (2) con `Cache-Control: no-store` y en un bloque `credenciales` propio de esa respuesta, **fuera de todo recurso**, para que no pueda aparecer en un listado; (3) el ejemplo guardado en Postman lleva un relleno («(se muestra una sola vez)»), nunca una contraseña real: la colección está versionada. Nada puede registrar cuerpos de respuesta, ni en la web ni en la API.

> **Commit 3 — cambio obligatorio al primer ingreso (RF-MT-16, RN-33, RD-15).**
> - **Requisito nuevo, no la implementación de uno existente:** ya está escrito en el ERS antes de codificar.
> - **Columna nueva `users.password_changed_at`** (`TIMESTAMP NULL`) que `convoca_db_v2.sql` no tenía: se anotó como desvío en CLAUDE.md y en el ERS (RD-15), y desde el 12 dic 2026 está en el `.sql`. Va editando el `create` de `users`, no con un `add_*`. Nula = «nunca la cambió»; se deja nula al crear el usuario **y** cuando un administrador restablece su contraseña; se llena cuando el propio usuario la cambia (`perfil/password`). Esto exige **autorización expresa de Victor para editar el `create` de `users`** y para rehacer la base de desarrollo (`migrate:fresh --seed`, que no ejecuto yo).
> - Middleware: en la web manda a `perfil/password` a quien la tenga nula, dejando pasar solo esa ruta (GET y su envío) y cerrar sesión; en la API, 403 con el motivo. Misma forma que `organizacion.activa`, y su orden respecto de los demás middlewares se fija con una prueba (como `inquilino` antes del binding).
> - Pruebas: nula al crear y al restablecer, llena al cambiar, redirección en la web, 403 en la API, rutas permitidas, el Superadministrador sin organización también, y `UserFactory` con un estado explícito para los usuarios de prueba que ya cambiaron su contraseña (si no, la suite entera cae en la redirección). **Es la misma trampa que `id_organizacion = NULL`** (véase «Peligro de `NULL` = Superadministrador» en las notas de alcance del módulo 0): un valor por omisión que hace que todas las pruebas ejerciten el caso raro sin que nadie lo note. Aquí el riesgo es el inverso y más silencioso: si la factory deja `password_changed_at` nula por omisión, todas las pruebas de web y API chocan con la redirección; si la deja llena por omisión, ninguna ejercita el primer ingreso salvo las que lo piden. Por omisión, llena (el caso común); el caso «nunca la cambió» es un estado con nombre (`->sinCambiarPassword()`) y lo usan solo las pruebas de este requisito. El patrón se va a repetir con cualquier columna cuyo valor nulo cambie el comportamiento.
> - Ruptura deliberada: quitar el middleware, dejar pasar otra ruta, no anular al restablecer.
> - **El Superadministrador sembrado (regla decidida tras la primera versión).** `SuperadministradorSeeder` llena la columna cuando la contraseña vino de `SEED_ADMIN_PASSWORD` (la eligió quien opera: no hay nada que forzar) y la deja nula cuando la generó él. Sin esto, la colección Postman le cambiaba la contraseña al Superadministrador y quien la corriera se quedaba sin poder entrar con la que había puesto.
> - **Lo que van a ver al probar, y no es un defecto.** Con `SEED_ADMIN_PASSWORD` vacía, el Superadministrador tiene que cambiar la generada la primera vez. Los dos administradores de `OrganizacionesDemoSeeder` también lo piden siempre. Es RN-33 funcionando.
> - **Es una página, no un diálogo, a propósito.** Un diálogo se puede cerrar, y la idea es que no haya salida hasta cambiar la contraseña (salvo cerrar sesión). Vale también para «Mi contraseña» desde el menú: `perfil/password` no lleva `data-dialogo`.
> - **Orden de middlewares:** organización activa, cambio de contraseña, inquilino, binding. Las rutas exentas lo declaran con `withoutMiddleware` en `routes/`, así que una ruta nueva nace cubierta (lo vigila una prueba sobre la tabla de rutas).
> - **La colección Postman** lleva el paso de cambio de contraseña solo después del login del administrador de organización que ella misma crea (contraseña generada, cuenta desechable). No toca la del Superadministrador; por eso presupone `SEED_ADMIN_PASSWORD` definida, o que la generada ya se haya cambiado por la web.

> **Commit propio antes del módulo 1, pedido por Victor: `fix(organizaciones): poner la dirección pública de las organizaciones bajo /o/{slug}`.** Al anotar el módulo 6 apareció que `/{slug}` (ERS §6) deja a las organizaciones en la raíz del espacio de nombres: un slug como `login` o `planes` chocaba con la aplicación, y el slug no se cambia. Se descartó reservar nombres (incluso derivándolos de las rutas registradas): el choque volvía con cada ruta nueva. Cambia el ERS (glosario, §6 módulos 6 y 7, RN-34 con la razón) y la dirección que muestra el formulario de organización; las rutas del portal no existen todavía. `docs/diseno.md` se revisó y no traía la forma vieja.

> **Ajuste, pedido por Victor: `fix(organizaciones): usar /org/{slug} como prefijo público en lugar de /o/{slug}`.** Cambia solo cuál es el prefijo, no el porqué: la `o` sola no se entiende al leerla y la dirección se va a dictar por teléfono o imprimir en un gafete. Mismo alcance que la entrada anterior.

> **Ajuste, pedido por Victor: `fix(usuarios): ir al Panel tras el cambio de contraseña obligatorio`.** Solo cuando era obligatorio (`password_changed_at` nula antes de guardar): quien acaba de entrar por primera vez no quiere quedarse en la pantalla de la contraseña. Quien entra a `perfil/password` por su cuenta se queda ahí con su mensaje. La API no cambia (204).

### Módulo 1 — Eventos (21 commits)

```
feat(sedes): crear migración y modelo con auditoría
feat(sedes): definir relación con organizaciones y llave compuesta
feat(sedes): agregar creación con validación de coordenadas
feat(sedes): agregar listado con búsqueda, filtro y paginación
feat(sedes): agregar edición
feat(sedes): agregar borrado suave y papelera
feat(sedes): exponer API protegida y documentar en Postman

feat(eventos): crear migración y modelo con auditoría
feat(eventos): definir relaciones con sede, tipo y estado
feat(eventos): agregar creación con validación de fechas, cupo y costo
feat(eventos): agregar listado con búsqueda, filtro por estado y paginación
feat(eventos): agregar edición
feat(eventos): agregar máquina de estados del evento
feat(eventos): agregar borrado suave y papelera
feat(eventos): validar límite de eventos del plan
feat(eventos): exponer API protegida y documentar en Postman

feat(actividades): crear migración y modelo con auditoría
feat(actividades): agregar agenda del evento con validación de horarios
feat(actividades): agregar listado cronológico con búsqueda y paginación
feat(actividades): agregar edición y borrado suave
feat(actividades): exponer API protegida y documentar en Postman
```

> **RF-M1-03 (ubicación de la sede en un mapa, prioridad Baja).** No tiene commit propio: entra en
> `feat(sedes): agregar listado…`, en el detalle de la sede. Las coordenadas se muestran como texto, para poder
> copiarlas, con un enlace «Ver en el mapa» a OpenStreetMap con marcador, en pestaña nueva con `rel="noopener"`. El
> enlace aparece solo si están las dos coordenadas. Funciona sin JavaScript, sin dependencias y sin cargar un
> servicio externo dentro del panel: un requisito de prioridad baja no justifica ninguna de las dos cosas, y
> Leaflet no está en las dependencias aprobadas (CLAUDE.md §3.5).
> **El mapa incrustado se difiere al módulo 6**, que también lo pide (RF-M6-02) y es donde vive la superficie
> pública: se decide una vez, con el portal delante, en vez de dos veces y después hacerlas coincidir. Es el mismo
> criterio con el que se difirieron la presentación y el login.

> **Campo de pegado de coordenadas (fuera de secuencia, pedido por Victor).** Nadie va a teclear `14.0818`: el
> formulario de sede gana «Pegá las coordenadas o el enlace de Google Maps». Es un auxiliar de entrada, **no una
> columna**: no se guarda ni toca el esquema. El servidor lo parte al enviar; con JavaScript llena latitud y
> longitud mientras se pega y deja de hacerlo si se tocan a mano (el patrón del slug y el usuario). Los dos campos
> siguen visibles y editables. Lo escrito a mano manda sobre lo pegado; «a mano» es un valor distinto del guardado,
> para que al editar sin JavaScript las coordenadas que ya estaban no tapen lo pegado.
> Acepta el par `14.0818, -87.2068` y los enlaces completos de Google Maps (`/maps/@…`, `?q=…`,
> `/maps/place/…/@…`). **En un enlace de lugar manda el marcador (`!3d…!4d…`) y `@` es el respaldo**, porque `@` es
> el centro de la vista. Los enlaces cortos (`maps.app.goo.gl`, `goo.gl/maps`) se rechazan diciendo qué hacer:
> resolverlos exigiría pedírselos a Google en medio de guardar una sede. La API no tiene este campo. Rangos y
> ambas-o-ninguna no cambian.
> Comprobación manual (el JavaScript no tiene prueba automática): pegar llena los campos en la página y en el
> diálogo; tocar un campo corta el seguimiento; pegar un enlace corto deja los campos como estaban y al guardar
> sale el mensaje; en un enlace de lugar queda el marcador.
> **El selector con mapa y marcador se difiere al módulo 6**, junto con el mapa incrustado y por la misma razón.

> **Barrido de los `CHECK` del `.sql` (12 dic 2026), pedido por Victor al aparecer el agujero de `sedes`.**
> La clase de error: en SQL un `CHECK` solo rechaza cuando da FALSE; si da NULL, la fila pasa. Falla todo `CHECK`
> con un `OR` entre ramas donde una columna nullable puede dejar una rama en NULL y las otras en FALSE.
>
> | Restricción | Columnas | ¿Nullables? | Veredicto |
> |---|---|---|---|
> | `chk_plan_limites` | `max_eventos`, `max_participantes` | sí | Bien: cada `OR` es `X IS NULL OR condición(X)` sobre la misma columna, nunca da NULL |
> | `chk_tarifa_precio` | `precio` | sí | Bien: la misma forma |
> | `chk_sede_coordenadas` | `latitud`, `longitud` | sí | **Roto** (el `OR` cruza dos columnas). Corregido |
> | `chk_evento_fechas` | `fecha_inicio`, `fecha_fin` | no | Bien |
> | `chk_evento_cupo` | `cupo` | sí | Bien: `cupo IS NULL OR cupo > 0` |
> | `chk_evento_costo` | `costo` | no | Bien |
> | `chk_actividad_horas` | `fecha_hora_inicio`, `fecha_hora_fin` | no | Bien |
> | `chk_inscripcion_monto` | `monto` | no | Bien |
> | `chk_pago_monto` | `monto` | no | Bien |
>
> Resultado: 1 de 9, sin arreglos pendientes. El módulo 3 (montos) queda cubierto por sus `NOT NULL`, y
> `asistencias_evento` (módulo 4) no tiene ningún `CHECK`. Las dos condiciones que lo mantienen: un `CHECK` nuevo, o
> una columna de esta tabla que pase a ser nullable, se revisa con esta misma regla.

> **Corrida de Postman: la hace la suite** (13 dic 2026, commit propio `test(base): correr la colección Postman en la suite`).
> `tests/Feature/Base/ColeccionPostmanTest.php` siembra una base limpia, corre `docs/postman/coleccion.json` en orden con
> sus variables y afirma que cada petición devuelve el código de su ejemplo de éxito. Ya no se corre a mano.
> **Lo único que queda manual**, porque depende de Postman: que sus scripts (JavaScript) corran en la aplicación (la
> prueba entiende solo las formas que la colección usa hoy y falla ante otra) y adjuntar un archivo de logo. Los
> ejemplos de 422, 403 y 404 son documentación: los cubren las pruebas de API, no esta corrida.

### Módulo 2 — Participantes (14 commits)

```
feat(participantes): crear migración y modelo con auditoría
feat(participantes): definir relaciones con organización y sexo
feat(participantes): agregar creación con unicidad por organización
feat(participantes): agregar listado con búsqueda, filtro y paginación
feat(participantes): agregar edición
feat(participantes): agregar borrado suave y papelera
feat(participantes): validar límite de participantes del plan
feat(participantes): exponer API protegida y documentar en Postman

feat(organizaciones): completar el listado con los conteos de eventos y participantes del plan

feat(usuarios): vincular usuario con participante

feat(contactos): crear migración y modelo con auditoría
feat(contactos): agregar gestión de contactos de emergencia
feat(contactos): exponer API protegida y documentar en Postman

test(actividades): cubrir permisos y aislamiento en la API
```

> **`test(actividades)`** (13 dic 2026) es del módulo 1 y entra en esta rama: la API de actividades no probaba quién ve
> la papelera y restaura, ni que la actividad de otro evento dé 404. Tres huecos de autorización y aislamiento ya en
> `main`, hallados al romper las reglas a propósito.

> **Anotado, sin hacer:** el selector «Participante vinculado» del formulario de usuarios es un `<select>` sin búsqueda.
> Con muchos participantes va a ser incómodo. La pantalla se usa poco y resolverlo bien sin JavaScript no es barato:
> se hace cuando moleste.

> **RF-M0-06 quedó cerrado con ese commit** (13 dic 2026). Lo que se anotó mientras estaba abierto: El listado de organizaciones (módulo 0) muestra plan, estado y vencimiento, pero no los conteos de eventos y participantes ni señala las que superan los límites del plan: esas tablas no existen hasta los módulos 1 y 2. El commit `feat(organizaciones): completar el listado…`, que va tras el bloque de participantes, agrega los conteos, la marca de «supera el límite» (`max_eventos`, `max_participantes`; `NULL` = sin límite) y sus pruebas. No se cierra el módulo 2 sin él.

> **Movido fuera del módulo 2** (decidido el 13 dic 2026):
> - **Historial de eventos del participante (RF-M2-06) y el bloqueo de borrado con inscripciones activas (RF-M2-09)** van al
>   módulo 3: dependen de `inscripciones` y de `vista_inscripciones_saldo`, que no existen todavía.
> - **Importar participantes (RF-M2-08)** va al módulo 8, donde entra `maatwebsite/excel` y cubre CSV y Excel de una vez.

### Módulo 3 — Inscripciones y pagos (24 commits)

```
feat(inscripciones): crear migración y modelo con auditoría
feat(inscripciones): definir relaciones con evento, participante y estado
feat(inscripciones): generar token QR único al inscribir
docs(inscripciones): escribir en el ERS las reglas de inscripciones y pagos

feat(pagos): crear migración y modelo con auditoría
feat(pagos): definir relaciones con inscripción y método de pago
feat(pagos): crear las vistas de saldo y de resumen de eventos

feat(inscripciones): agregar inscripción con copia del costo del evento
feat(inscripciones): validar cupo y derivar a lista de espera
feat(inscripciones): agregar listado con filtros de estado y pago
feat(inscripciones): agregar cambio de estado y promoción desde lista de espera
feat(inscripciones): agregar exoneración de monto con observación
feat(inscripciones): agregar borrado suave y papelera
feat(inscripciones): exponer API protegida y documentar en Postman

feat(pagos): agregar registro de pago con comprobante
feat(pagos): validar que la suma de pagos no supere el monto
feat(pagos): mostrar saldo y estado de pago desde vista_inscripciones_saldo
feat(pagos): agregar anulación de pagos y papelera
feat(pagos): emitir recibo imprimible
feat(pagos): exponer API protegida y documentar en Postman

feat(participantes): agregar historial de eventos del participante
feat(participantes): impedir borrar con inscripciones activas
docs(base): actualizar README con módulos, endpoints y comandos
chore(base): revisar que no haya secretos ni datos de prueba en el repositorio
```

> **Reordenado** (13 dic 2026): los pagos (tabla y vistas) van antes del listado de inscripciones, que filtra por estado de
> pago, y del cupo, que se lee de `vista_eventos_resumen`. `vista_asistencia_evento` necesita `asistencias_evento`: se
> crea en el módulo 4, **y con ella el filtro por asistencia del listado (RF-M3-11)**.

> **Historial sin asistencia** (13 dic 2026): el historial de RF-M2-06 muestra evento, estado y saldo; la asistencia se
> agrega en el módulo 4, con `vista_asistencia_evento`.

> **Autoservicio del participante diferido al módulo 7** (13 dic 2026): RF-M3-13 (inscribirse solo), RF-M3-21 (estado de
> cuenta) y `/mis-inscripciones` van con `/mi-perfil`. La superficie del participante es **un bloque único** y su contenido
> principal es el gafete, que llega en ese módulo.

### Módulo 4 — Asistencia (7 commits)

```
feat(asistencias): crear migración y modelo con auditoría
feat(asistencias): definir relación con inscripción y registrador
feat(asistencias): agregar pantalla de registro de entrada con escaneo QR
feat(asistencias): registrar entrada única y restaurar en reescaneo
feat(asistencias): validar inscripción confirmada y organización del código
feat(asistencias): agregar listado de presentes y ausentes con filtros
feat(asistencias): exponer API de escaneo protegida y documentar en Postman
```

> **Pendiente de UI/UX (Victor, 13 dic 2026, tras probar el módulo 4).** Es engorroso: para hacer una acción hay que ir pasando entre pantallas. Se revisa en la pasada de interfaz, mirando los recorridos completos (inscribir, confirmar, cobrar y registrar la entrada) y no pantalla por pantalla.

### Módulo 5 — Comités y tareas (19 commits)

```
feat(comites): crear migración y modelo con auditoría
feat(comites): definir relación con evento y nombre único
feat(comites): agregar gestión de comités con búsqueda y paginación
feat(comites): agregar edición y borrado suave
feat(comites): agregar avance por comité
feat(comites): exponer API protegida y documentar en Postman

feat(miembros): crear migración y modelo con llave compuesta
feat(miembros): validar participante de la misma organización
feat(miembros): agregar gestión de miembros y roles de comité
feat(miembros): agregar borrado suave y papelera
feat(miembros): exponer API protegida y documentar en Postman

feat(tareas): crear migración y modelo con auditoría
feat(tareas): definir llave compuesta que obliga responsable del comité
feat(tareas): agregar creación de tareas con fecha límite
feat(tareas): agregar tablero por estado y marcado de vencidas
feat(tareas): agregar cambio de estado por el responsable
feat(tareas): agregar borrado suave y papelera
feat(tareas): exponer API protegida y documentar en Postman

feat(eventos): duplicar un evento con su agenda y sus comités
```

> **Decisiones del módulo 5 (Victor, 13 dic 2026).** En un evento Finalizado o Cancelado, comités, miembros y tareas
> son de solo lectura (como RN-35). No se elimina un participante que es miembro de un comité de un evento sin terminar:
> primero se lo saca, y al sacarlo sus tareas quedan sin responsable. Duplicar copia agenda, comités, miembros y tareas;
> las tareas nacen Pendientes y sin fecha límite. `feat(comites): agregar avance por comité` va **después de las
> tareas**, porque cuenta tareas que todavía no existen.
>
> Se evaluó diferir RF-M5-08 y «mis tareas» y **se descartó**: dejaba RF-M5-08 sin poder implementarse y el rol
> «Participante» sin uso. Los asistentes no reciben cuenta; los miembros de comité sí (RF-M0-08, ya entregado en el
> módulo 2).

> **RF-M1-14 (duplicar un evento, prioridad Baja) se hace acá y no en el módulo 1** (decidido el 13 dic 2026): copia la
> agenda **y los comités**, que no existen hasta este módulo. Se implementa completo una sola vez: el duplicado nace en
> Borrador y sin inscripciones, por la web y la API, y respeta el límite del plan (RN-08).

### Módulo 6 — Portal público (7 commits)

```
feat(portal): agregar cartelera pública por slug de organización
feat(portal): agregar detalle público del evento con agenda y mapa
feat(portal): agregar formulario público de inscripción
feat(portal): reutilizar o crear participante al recibir el formulario
feat(portal): agregar límite por IP y campo trampa contra envíos automáticos
feat(portal): agregar página de confirmación y consulta por código
feat(portal): exponer API pública limitada y documentar en Postman
```

> **Anotado para este módulo, sin implementar (pedido por Victor).**
> - **Página de presentación del proyecto en `/`**, con su enlace al inicio de sesión (hoy `/` redirige a `/inicio`), y **rediseño de la pantalla de login**.
> - **Por qué acá y no antes:** el portal público es la única superficie abierta a internet y ya está marcado para revisión a fondo (§6). La presentación y el login son esa misma superficie: diseñarlos ahora sería inventar dos veces el lenguaje visual público. Además, con el portal habrá eventos públicos reales que mostrar en la presentación en lugar de una descripción abstracta del sistema.
> - Victor quiere apoyarse en la skill **impeccable**. Hoy **no está** en `.claude/skills/` del proyecto.
> - **El mapa incrustado de la sede se decide acá** (RF-M6-02 y RF-M1-03, diferido desde el módulo 1). En el panel
>   la sede muestra las coordenadas y un enlace a OpenStreetMap.
> - **Y con él, el selector de ubicación con mapa y marcador** en el formulario de sede: se decide una vez, con el
>   portal delante. Hoy se pegan las coordenadas o el enlace de Google Maps.
> - **Hecho (13 dic 2026):** el detalle público lleva el mapa incrustado de OpenStreetMap, sin dependencias, y el formulario de sede el selector con Leaflet (`feat(sedes): agregar selector de ubicación en el mapa`, fuera de la secuencia, autorizado por Victor). Leaflet se carga solo al abrirlo y el JavaScript se comprueba a mano.
> - **Buscador de lugares (13 dic 2026, pedido por Victor):** el selector busca por nombre con Nominatim (OpenStreetMap), solo con Enter o el botón porque sus reglas prohíben sugerir al escribir, y llena dirección, punto y el nombre si está vacío. La portada, el login y el resto del rediseño esperan a una fase de UX posterior a los módulos 7 y 8.
> - **La cartelera va en `/org/{slug}` (RN-34, ya decidido):** ninguna ruta del portal cuelga de la raíz, así que no se reservan slugs.

### Módulo 7 — Gafetes (6 commits)

```
feat(gafetes): agregar generación del código QR de la inscripción
feat(gafetes): agregar gafete individual en PDF
feat(gafetes): agregar generación masiva por evento con filtros
feat(gafetes): restringir la función al plan que la incluye
feat(gafetes): agregar regeneración del token QR con registro en auditoría
feat(gafetes): exponer API de gafetes y documentar en Postman
```

> **Lotes grandes (RNF-05, 13 dic 2026):** sin cola. `dompdf` tarda 47 s y 108 MB con 300 gafetes; el lote se parte en archivos de 100 (unos 16 s cada uno). Pendiente de visto bueno: el ERS §6.9 habla de despachar a cola.
>
> **Notificación por correo (ERS §2.7):** bloque propio **después de este módulo**; SMTP de Gmail con contraseña de
> aplicación solo en el `.env` de Victor, `MAIL_MAILER=log` en desarrollo, y cola o sincrónico se decide al empezarlo.
>
> **`/mi-perfil`, el panel del participante, se difiere acá** (13 dic 2026): commit
> `feat(participantes): agregar panel propio del participante`, al cerrar el módulo 7, junto con el autoservicio del
> módulo 3 (RF-M3-13, RF-M3-21, `/mis-inscripciones`). La razón: la superficie del participante es un bloque único y su
> contenido principal es el gafete, que llega en este módulo. El ERS lo nombra en las rutas (§6), en el rol
> Participante y como «propio» en §8.4, sin número de requisito.

### Módulo 8 — Dashboards e informes (9 commits)

> El panel usa el molde **P1** de `docs/diseno.md` §4.10 y §5. El gráfico de línea es un SVG calculado en PHP, sin librería: llega dibujado y funciona sin JS.

```
feat(informes): agregar dashboard de la organización
feat(informes): agregar dashboard por evento con cupo, pagos y asistencia
feat(informes): agregar gráficas como mejora progresiva sobre Blade
feat(informes): agregar informe de inscripciones exportable
feat(informes): agregar informe de asistencia exportable
feat(informes): agregar informe de pagos por método y rango de fechas
feat(informes): agregar informe de tareas por comité
feat(informes): restringir informes al plan que los incluye
docs(informes): documentar endpoints de informes en Postman
feat(participantes): importar participantes desde CSV o Excel
```

---

## 5. Cierre

```
test(base): cubrir reglas críticas de cupo, pagos, asistencia y plan
docs(base): actualizar README con módulos, endpoints y comandos
chore(base): revisar que no haya secretos ni datos de prueba en el repositorio
```

**Compatibilidad con MySQL 8 (antes de entregar).** El desarrollo y las pruebas corren en MariaDB 10.11 (`CLAUDE.md` §3.6). Una vez, al final: crear en un MySQL 8 una base vacía aparte, correr ahí las migraciones, los seeders y la suite completa, y revisar en particular las tres vistas y los `CHECK`, que es donde los dos motores se separan. Se anota el resultado, pase o no. No se instala MySQL 8 antes para desarrollar en dos motores.

**Total aproximado: 161 commits** repartidos en 11 fases.

---

## 6. Protocolo de revisión y autorización

El estudiante revisa y autoriza. El agente prepara, commitea lo planificado y reporta.

### Principio: la revisión vale más donde un error se propaga

La arquitectura se repite 25 veces. Un error de patrón detectado en una entidad se ahorra en las siguientes; el mismo error detectado tarde ya está replicado en decenas de commits. Por eso se revisa por **entidad completa**, no por commit, y se para al cerrar cada una antes de abrir la siguiente.

### Modelo de revisión

**Por entidad (por omisión).**
- Dentro de una entidad, el agente commitea los siete sin pedir autorización uno por uno, con el orden y los mensajes de este plan.
- Al cerrar la entidad, **para y reporta** qué commiteó. No arranca la siguiente hasta tener el visto bueno.

**Módulo 0.**
- El módulo 0 también va por entidad: `planes` fijó el patrón y no hace falta parar en cada commit para repetirlo.
- **Dos excepciones siguen commit a commit**, porque un error ahí no es un commit mal escrito: el **Global Scope con su prueba de aislamiento**, y el **`ALTER` de `users` con `UserFactory` y los tres seeders** (hecha: `users` ya no tiene ALTER, ver el refactor que lo plegó en su `create`). En esos dos se muestra mensaje y alcance antes de commitear y se espera el «sí».

**Qué se reporta, y cuándo se para.**
- Dentro de una entidad el alcance de cada commit ya está en este plan: no se vuelve a proponer.
- Se para solo ante algo que el plan no previó (el cast de dinero, las pestañas sin clases, la factory de un catálogo) y se pregunta antes de decidir.
- Un solo reporte al cerrar la entidad, no uno por commit: los commits con sus hashes, lo inesperado y cómo se resolvió, el número de pruebas, un resumen de las rupturas deliberadas y lo que necesite una decisión.

**Rupturas deliberadas: contra qué se miden.**
- El arnés vive en `tests/mutaciones/mutlib.sh` (su cabecera explica el lock, el respaldo por corrida, la restauración y la comprobación de hash). **Por omisión se recorta a las pruebas de la entidad que se está tocando** (`mut_iniciar tests/Feature/Eventos`), y lo que sobreviva a la recortada el arnés lo vuelve a medir solo contra la suite completa. La suite completa se corre además una vez al cerrar la entidad.
- **Un `CAE` vale con la suite recortada; un `SOBREVIVE`, no.** «Cayó» solo afirma que *alguna* prueba la atrapa, y eso es cierto aunque se haya medido contra una carpeta. «Sobrevivió» afirma que *ninguna* la atrapa, y eso solo se sostiene contra la **suite completa**. Por eso se puede iterar con `mut_iniciar tests/Feature/Area` y dar por buenos los `CAE`; pero **«sobrevivió, es equivalente» solo se escribe con un veredicto de suite completa** («ninguna prueba del proyecto la atrapa»). Si la corrida se recortó, el arnés imprime `SOBREVIVE (NO CONCLUYENTE)` y el reporte debe decir contra qué conjunto se midió: una mutación que sobrevive a una carpeta puede caer en otra, y por eso el arnés la repite contra todo. Pasó con `id_organizacion` asignable en masa: la prueba que la atrapa estaba en `Base/`, fuera de la carpeta medida.
- **Dónde se usan.** Las rupturas se reservan para **lógica**: autorización, aislamiento por organización, bordes de fecha, orden de capas. No para tablas de cadenas ni archivos de idioma, donde la prueba que cae se ve leyendo y cada mutación cuesta una corrida completa. Cuando una prueba **estructural** hace cumplir una convención (p. ej. que ningún mensaje empiece con `:Attribute`), cubre la clase de error y no hace falta enumerar instancias: cien aserciones de redacción cubrirían cien casos y ninguna clase.
- Todo veredicto «equivalente» del reporte trae su razón (qué otra capa la cubre), no solo el hecho de que sobrevivió.
- Nunca dos corridas a la vez ni una corrida con otra suite en marcha: comparten `convoca_test` y el árbol de trabajo.

**Modo apretado** (por presupuesto, pedido por Victor el 13 dic 2026).
- **Reportes cortos:** commits, estado de la suite y número de rupturas, y nada más. Se extienden solo cuando hay algo que lo pida: una autorización, autorización o aislamiento entre organizaciones, el esquema, una mutación que sobrevive o algo que sorprendió.
- **Preguntas agrupadas**, una sola vez por bloque, no una tarjeta por decisión.
- **No se propone alcance nuevo.** Lo que valdría la pena se anota en este plan en una línea y se sigue.
- La revisión no cambia: entidad por entidad, con su reporte al cerrar.

**Límites conocidos de la suite** (lo que ninguna prueba cubre, aceptado):
- ~~Altas simultáneas y los bloqueos de fila~~ **cubierto** (13 dic 2026): `tests/Concurrencia` usa dos conexiones reales a MariaDB; «otra petición» confirma justo después de la primera consulta de la transacción. Cae si se quita el `lockForUpdate` del cupo, del límite del plan o del último administrador, o si algo se lee antes de bloquear. **Todo contar-decidir-escribir nuevo lleva su caso ahí.**
- **El JavaScript** no tiene prueba automática: se comprueba a mano con las listas de cada pantalla.
- **Lo que depende del host** es invisible: el cliente de pruebas usa `localhost`.

**Pruebas de concurrencia (`tests/Concurrencia`).** Para toda regla de `CLAUDE.md` §3.1.1.
- **Primero en rojo**, antes de tocar el código. Si no se puede reproducir, se dice y no se arregla a ciegas: puede que el invariante lo sostenga otra cosa.
- No usan `RefreshDatabase`: los datos se confirman de verdad para que la segunda conexión los vea. `tests/Pest.php` prepara la conexión `otra` y hace reconstruir la base después.
- `mientrasOtraPeticion($otra, $accion, $tras)` (`tests/Concurrencia/Ayuda.php`) corre `$otra` en la segunda conexión, con los servicios de verdad, a mitad de `$accion`: después de la primera consulta de su transacción, o de la primera que contenga `$tras`. Que `$otra` quede esperando el bloqueo (1 s) es el resultado correcto. Se afirma **cómo quedó la base**.
- Los dos órdenes: la otra borra mientras esta usa, y la otra usa mientras esta borra. En «usar», además, que la otra entre **después de la comprobación y antes de guardar** (`$tras` = `from `tabla``): sin ese caso, quitar el bloqueo de `vigente()` no hacía caer nada.
- Aparte, sin carrera: el dato cambia entre la validación del formulario y la escritura.
- **Trampa:** un modelo creado en la primera conexión la conserva. Dentro de `$otra` se carga por id (`Plan::findOrFail($id)`), nunca por la relación de un modelo ya cargado: el bloqueo correría en la propia transacción y no esperaría a nadie.

**Fuera de la secuencia.**
- Cualquier commit que no esté en este plan (un `fix`, un `chore`, algo improvisado) **necesita autorización antes de commitear**. La libertad es para los siete planificados, no para lo que surja.

### Reglas

1. **Nunca `git push`, merge a `main`, `rebase`, `amend` ni `reset`.** El push lo hace el estudiante, después de revisar. Mientras nada salga de la laptop, todo se deshace.
2. **No activar aprobación automática para comandos `git`.** Claude Code pide permiso por cada comando de consola; para `git` conviene dejarlo así todo el proyecto.
3. **Toda migración se revisa, sin excepción y en cualquier modelo de revisión.** Es donde un error cuesta datos.
4. Si un commit mezcla dos funcionalidades, se devuelve y se divide. El historial es parte de la entrega.

### Puntos que se revisan a fondo

El resto es repetición mecánica del patrón; estos puntos no, y se revisan con detenimiento aunque la entidad esté en el modelo por entidad:

- El **Global Scope** y la **prueba de aislamiento** entre organizaciones (módulo 0): commit a commit.
- El **`ALTER` de `users`** (hecho; hoy es la `create` de `users`): el peligro del `NULL`, `UserFactory` y los tres seeders con la heurística del primer usuario (módulo 0): commit a commit.
- La **máquina de estados del evento** (módulo 1).
- **Inscripciones** (módulo 3): cupo, lista de espera, monto copiado y token QR.
- **Pagos** (módulo 3): que la suma no supere el monto.
- El **registro de entrada** (módulo 4): se mira en un teléfono real.
- El **portal público** (módulo 6): única superficie abierta a internet.
- Los **gafetes** (módulo 7): se mira el PDF y se imprime uno.
- El **panel** (módulo 8): es visual.
- La **primera pantalla de cada molde nuevo**: el detalle D1 y el panel P1.

### Cómo revisar en la práctica

```bash
git log --oneline -7                        # la secuencia coincide con el plan
git show --stat <hash>                      # qué archivos tocó
git show <hash> -- database/migrations      # lo crítico
git diff main..modulo/01-eventos --stat     # el módulo completo antes de fusionar
php artisan route:list --path=api -v        # ninguna ruta pública duplicada
```

### Ramas como red de seguridad

Una rama por módulo. `main` solo recibe lo que ya fue revisado y fusionado. Si un módulo sale mal, se descarta la rama sin tocar lo bueno.

---

## 7. Checklist antes de cada commit

- [ ] La entidad hereda `ModelBase` y su migración lleva los tres campos de auditoría más `softDeletes`
- [ ] Ningún campo de auditoría es `fillable` ni entra por la petición del cliente
- [ ] El listado tiene paginación de servidor, búsqueda y al menos un filtro útil
- [ ] Cambiar búsqueda o filtro regresa a la página 1 y los parámetros se conservan al paginar
- [ ] La ruta web está bajo `auth` y la de API bajo `auth:sanctum` con `throttle`
- [ ] El global scope de organización está aplicado y probado
- [ ] La colección Postman está actualizada y sin tokens reales
- [ ] `php artisan route:list --path=api -v` no muestra rutas públicas duplicadas
- [ ] La pantalla usa un molde de `docs/diseno.md` §5 y pasó su lista de revisión de la §10
- [ ] Sin estilos en línea ni valores arbitrarios; badges con la clase escrita completa
- [ ] No hay `.env` ni credenciales en el commit
- [ ] El commit va encadenado a la suite, para que una en rojo lo impida: `set -o pipefail; php artisan test --compact | tail -1 && git add … && git commit …`. Sin `pipefail` el `tail` devuelve 0 y el commit pasa igual
- [ ] Una prueba que depende del límite del plan lo fija ella misma; no lo hereda del valor que sortee la fábrica
- [ ] `git add` con **rutas explícitas**, nunca `-A` ni `.`: con ellos entra lo que esté en el árbol, incluido lo que nadie está mirando. Después, `git show --name-status HEAD`
- [ ] Ningún archivo se saca del árbol para acotar una corrida. Se le pasa la ruta al corredor (`php artisan test <archivo>`, `mut_iniciar <archivo>`) o se excluye con `--exclude-filter`
