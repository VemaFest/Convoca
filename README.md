# Convoca

Sistema web de gestión de eventos multi-organización. Laravel con Blade SSR y API protegida con Sanctum. Proyecto de Programación Web ISC305, UNAH.

## Base ISC305

Versión, configuración, módulos, API y pruebas. Las instrucciones del repositorio están en `CLAUDE.md` y el orden de trabajo en `docs/plan-commits.md`.

### Versiones

| Componente | Versión |
|---|---|
| PHP | 8.5 |
| Laravel | 13.46 |
| Laravel Sanctum | 4.5 |
| spatie/laravel-permission | 8.6 (roles por organización) |
| barryvdh/laravel-dompdf | 3.1 (recibos, gafetes e informes en PDF) |
| maatwebsite/excel | 4.0 (informes en Excel) |
| bacon/bacon-qr-code | 3.1 (códigos QR) |
| jsQR | 1.4 (lectura con la cámara) |
| Leaflet | 1.9 (ubicación de la sede en el mapa) |
| Pest | 5.4 |
| Tailwind CSS | 4 con `@tailwindcss/vite` y Vite 8 |
| Base de datos | MariaDB 10.11. Compatibilidad con MySQL 8.4 verificada (ver Pruebas) |

### Puesta en marcha

```bash
composer install
cp .env.example .env
php artisan key:generate
npm install
```

1. Crear las bases `convoca_db` y `convoca_test` (utf8mb4, `utf8mb4_unicode_ci`) y ajustar `DB_USERNAME` y `DB_PASSWORD` en `.env`.
2. Aplicar el esquema y sembrar los datos maestros:

```bash
php artisan migrate
php artisan db:seed
php artisan storage:link
```

`storage:link` crea el enlace `public/storage`: sin él, el logo de una organización se sube pero su URL da 404. Los archivos subidos viven en `storage/app/public` (disco `public`, `FILESYSTEM_DISK=public`) y no entran al repositorio: ese directorio conserva su `.gitignore`.

3. Compilar el frontend con `npm run build` (o `npm run dev` mientras se desarrolla).
4. Levantar el servidor con `php artisan serve` y **abrir la aplicación por la misma dirección que tiene `APP_URL`**. Ojo: `serve` anuncia `http://127.0.0.1:8000`, pero `.env.example` trae `APP_URL=http://localhost:8000`. Los formularios y los enlaces se generan con `APP_URL`, así que si abrís `127.0.0.1` con `localhost` en el `.env` (o al revés) los formularios del diálogo apuntan a otro origen y se envían recargando la página en vez de abrirse en el diálogo, y las URL absolutas (logos) no cargan. Poné en `.env` la dirección que vas a usar.

**Primer ingreso.** Toda contraseña que genera el sistema o restablece un administrador hay que cambiarla al entrar (RF-MT-16). Para el Superadministrador sembrado depende de dónde salió: si la definiste en `SEED_ADMIN_PASSWORD`, no se pide cambiarla; si quedó vacía y la generó el seeder, sí.

**El seeder no es opcional.** `php artisan db:seed` (o `migrate --seed`) crea los **cinco roles** (Superadministrador, Administrador de organización, Organizador, Registro de entrada y Participante), el Superadministrador, los siete catálogos y los planes con sus tarifas. Sin los roles, crear una organización falla con `RoleDoesNotExist`, porque nace con su primer Administrador de organización (RN-29) y no hay rol que otorgarle; tampoco se puede dar acceso a nadie. Corré el seeder en todo entorno nuevo, antes de usar la aplicación. La contraseña sale de `SEED_ADMIN_PASSWORD`; si queda vacía se genera una al azar y se muestra una sola vez en la consola. **Datos de demostración, aparte.** `db:seed` no siembra datos de prueba. Existe un seeder separado, `OrganizacionesDemoSeeder`, que **no corre solo**: se pide por su nombre con `php artisan db:seed --class=OrganizacionesDemoSeeder`, después de la siembra normal. Crea dos organizaciones activas con su primer administrador: `demo-gratuita` (plan Gratuito, sin vencimiento) y `demo-estandar` (plan Estándar mensual que vence en 3 días, para ver el distintivo «Plan por vencer»); los administradores son `demo-gratuita-admin` y `demo-estandar-admin`. Se niega a correr en producción (lanza una excepción) y es idempotente: busca por slug y, si existe, no lo toca ni lo revive de la papelera. La contraseña sale de `SEED_DEMO_PASSWORD`; si queda vacía se genera una por organización y se muestra una sola vez en la consola. Para tener todo de una vez, `php artisan db:seed --class=DemoSeeder` corre ese seeder, `InscripcionesDemoSeeder` y `ModulosDemoSeeder`; este último agrega a `demo-estandar` los usuarios `demo-organizador`, `demo-registro` y `demo-participante` (con la misma regla de contraseña), agenda, contactos de emergencia, comités con tareas y algunas entradas registradas.

La zona horaria es `America/Tegucigalpa` y se lee de `APP_TIMEZONE`. Un `.env` sin esa variable queda igual en esa zona.

### Módulos

| Módulo | Qué hay |
|---|---|
| Base | Login, roles por organización, aislamiento entre organizaciones, auditoría y borrado suave |
| 0. Plataforma | Planes, tarifas, organizaciones (con su primer administrador) y usuarios |
| 1. Eventos | Tipos de evento, sedes con mapa, eventos con su ciclo de estados, agenda y duplicado |
| 2. Participantes | Participantes, contactos de emergencia, historial e importación desde CSV o Excel |
| 3. Inscripciones y pagos | Cupo y lista de espera, estados, exoneración, pagos con comprobante, anulación y recibo en PDF |
| 4. Asistencia | Registro de entrada por código QR o por nombre, anulación, presentes y ausentes |
| 5. Comités | Comités, miembros, tareas, avance y «mis tareas» |
| 6. Portal público | Cartelera, detalle, inscripción sin cuenta y consulta por enlace, en `/org/{slug}` |
| 7. Gafetes | Entrada con QR (PDF y correo), gafete de recepción sin QR (9 por hoja) y regeneración del código |
| 8. Informes | Paneles con gráficas, informes en PDF y Excel (inscripciones, asistencia, pagos, tareas) |

Gafetes e informes solo están si el plan de la organización los incluye. Sin implementar: `/mi-perfil` y `/mis-inscripciones`.

- `ModelBase` da borrado suave y auditoría (`created_by`, `updated_by`, `deleted_by`). El actor sale de `Auth::id()`, nunca de la petición. `User` no hereda de ella.
- Cada organización ve solo lo suyo, por un Global Scope (`App\Support\Inquilino`). El Superadministrador «actúa como»: entra a una organización desde su listado.
- Toda regla de «contar o verificar, decidir, escribir» bloquea antes de leer (`App\Support\Bloqueo`, `CLAUDE.md` §3.1.1).
- Las pantallas funcionan sin JavaScript; los listados filtran y paginan en el servidor.

### API

Prefijo `/api`. Todo pide `Authorization: Bearer <token>` salvo `POST /login`, que recibe `username` y `password`; el token dura dos horas. Las rutas protegidas admiten 60 peticiones por minuto. El login admite 6 fallos por minuto por usuario y 20 por IP. La web usa sesión y CSRF, no tokens.

| Recurso | Rutas |
|---|---|
| Sesión | `POST /login` · `GET /me` · `POST /logout` · `PUT /perfil/password` |
| Planes y tarifas | CRUD en `/planes` y `/planes/{plan}/tarifas` |
| Organizaciones | CRUD en `/organizaciones` · `PATCH /organizaciones/{id}/estado` |
| Usuarios | listar, crear, ver y actualizar en `/usuarios` · `PATCH /usuarios/{id}/password` |
| Tipos de evento y sedes | CRUD en `/tipos-evento` y `/sedes` |
| Eventos | CRUD en `/eventos` · `PATCH /eventos/{id}/estado` |
| Actividades | CRUD en `/eventos/{evento}/actividades` |
| Participantes | CRUD en `/participantes` · `GET /participantes/buscar` · `GET /participantes/{id}/historial` · `POST /participantes/importar` |
| Contactos | `GET\|POST /participantes/{id}/contactos` · `GET\|PUT\|DELETE /contactos/{id}` |
| Inscripciones | `POST /inscripciones` · `GET\|DELETE /inscripciones/{id}` · `GET /eventos/{evento}/inscripciones` · `GET /eventos/{evento}/lista-espera` · `GET /inscripciones/{id}/saldo` · `PATCH /inscripciones/{id}/estado` · `POST /inscripciones/{id}/promover` · `POST /inscripciones/{id}/exonerar` |
| Pagos | `GET\|POST /inscripciones/{id}/pagos` · `GET\|DELETE /pagos/{id}` · `GET /pagos/{id}/comprobante` · `GET /pagos/{id}/recibo` |
| Asistencia | `POST /asistencias/escanear` · `GET /inscripciones/buscar?q=` · `GET /eventos/{id}/asistencia` · `GET /eventos/{id}/asistencia/totales` · `DELETE /asistencias/{id}` |
| Comités | `GET\|POST /eventos/{evento}/comites` · `GET /eventos/{evento}/comites/avance` · `GET\|PUT\|DELETE /comites/{id}` · `GET\|POST /comites/{id}/miembros` · `GET\|POST /comites/{id}/tareas` · `GET\|PUT\|DELETE /tareas/{id}` · `PATCH /tareas/{id}/estado` · `GET /mis-tareas` |
| Duplicar evento | `POST /eventos/{evento}/duplicar` |
| Gafetes | `GET /inscripciones/{id}/gafete` · `POST /eventos/{evento}/gafetes` · `GET /inscripciones/{id}/gafete-recepcion` · `POST /eventos/{evento}/gafetes-recepcion` · `POST /inscripciones/{id}/enviar-gafete` · `POST /inscripciones/{id}/regenerar-qr` |
| Paneles | `GET /dashboard` · `GET /eventos/{id}/dashboard` · `GET /plataforma/dashboard` (Superadministrador) |
| Informes | `GET /informes/{inscripciones\|asistencia\|pagos\|tareas}` (con `formato=pdf\|xlsx` devuelve el archivo) |
| Portal público (sin token) | `GET /publico/{slug}/eventos` · `GET /publico/{slug}/eventos/{evento}` · `POST /publico/{slug}/eventos/{evento}/inscripcion` · `GET /publico/inscripcion/{codigo}` |

En los recursos con papelera (todos menos usuarios) hay además `GET …/papelera` y `POST …/{id}/restaurar`. La lista exacta sale de `php artisan route:list --path=api`.

### Comandos

```bash
composer run dev                                 # servidor y Vite a la vez
npm run build                                    # compilar el frontend
php artisan route:list --path=api -v             # rutas y su protección
php artisan db:seed --class=DemoSeeder                # todo lo de demostración (los tres de abajo)
php artisan db:seed --class=OrganizacionesDemoSeeder   # dos organizaciones de demostración
php artisan db:seed --class=InscripcionesDemoSeeder    # eventos, inscripciones y pagos en demo-estandar
php artisan db:seed --class=ModulosDemoSeeder          # usuarios por rol, agenda, comités, tareas y entradas
php artisan convoca:qr-demo                      # solo local: QR de prueba para la cámara
vendor/bin/pint --dirty                          # formato de lo cambiado
```

### Pruebas

```bash
php artisan test                                 # todo, unos seis minutos
php artisan test tests/Feature/Inscripciones     # una carpeta o un archivo
php artisan test tests/Concurrencia              # dos conexiones a MariaDB a la vez
```

Las pruebas corren contra MariaDB, en la base aparte `convoca_test` definida en `phpunit.xml`. Nunca contra SQLite en memoria: el esquema usa llaves foráneas compuestas, restricciones `CHECK`, la diferencia entre `TIMESTAMP` y `DATETIME` y vistas que SQLite no respeta. La clave `APP_KEY` de `phpunit.xml` es solo para pruebas y no es un secreto.

**MySQL 8.** El 13 de diciembre de 2026 las migraciones, los seeders y la suite completa (2208 pruebas) pasaron en MySQL 8.4.9 sin cambiar código, con `DB_CONNECTION=mysql` como variable de entorno. Las tres vistas y los nueve `CHECK` se crean igual. El desarrollo sigue siendo en MariaDB.

**No corras la suite dos veces a la vez.** Todas las pruebas usan la misma base `convoca_test` y `RefreshDatabase` la reconstruye: dos corridas simultáneas (por ejemplo, una en segundo plano y otra en primer plano) se pisan y dan fallos que no son reales. Si una corrida falla de forma rara, esperá a que no haya otra en marcha y repetila antes de buscar el error en el código.

`tests/mutaciones/mutlib.sh` rompe a propósito lo que una prueba dice cubrir y comprueba que caiga; su cabecera explica cómo usarlo.

Prueba manual de interfaz (no automatizada): 12 de diciembre de 2026, Brave 1.101.63 (Chromium 159), a 1280 y 375 px. Se comprobó el aspecto de las dos pantallas de los moldes; el listado con JS actualizando la tabla sin recargar; el camino sin JS con «Aplicar» y la paginación; el riel plegado a 375 px con la tabla haciendo scroll dentro de su caja; el orden de tabulación con el salto al contenido; y el anillo de foco visible. Las pruebas automáticas (`ListadoSinJsTest`, `MarcadoAccesibleTest`) validan el HTML del servidor, no anchos ni foco. Las pantallas posteriores a esa fecha no tienen una prueba manual anotada.

### Registro de entrada

Se registra en eventos Abiertos o Cerrados y solo a inscripciones Confirmadas. El código se escribe o se escanea; sin gafete se busca por nombre o identidad.

**La cámara exige HTTPS o `localhost`**; abriendo la aplicación por una IP de la red no aparece. En Android se puede probar con el cable USB: en `chrome://inspect` de la computadora, reenviar el puerto 8000 y abrir `http://localhost:8000` en el teléfono. En iPhone hace falta un túnel HTTPS. Para probar sin imprimir gafetes, `php artisan convoca:qr-demo` genera en `storage/app/private/qr-demo.html` los QR de algunas inscripciones de demostración: se abre en la computadora y se escanea desde el teléfono. Los códigos son credenciales, así que el comando solo corre en local.

### Correo

Al confirmar una inscripción (y con el botón «Enviar entrada») se manda el PDF con el QR al correo del participante. `.env.example` trae `MAIL_MAILER=log`, que solo lo escribe en el log. Para enviar de verdad, en tu `.env`: `MAIL_MAILER=smtp`, `MAIL_HOST=smtp.gmail.com`, `MAIL_PORT=587`, `MAIL_USERNAME`, `MAIL_PASSWORD` (una contraseña de aplicación de Google) y `MAIL_FROM_ADDRESS`. Esos valores no se versionan.

### Comprobantes de pago

Se guardan en `storage/app/private/comprobantes` (nunca en `public`) y se ven solo por la aplicación. PHP trae `upload_max_filesize = 2M`: para admitir los 4 MB de RF-M3-18 hay que poner en `php.ini` `upload_max_filesize = 4M` (y `post_max_size` de 8M o más) y reiniciar el servidor. Mientras no se cambie, un archivo mayor se rechaza diciendo que es muy grande.

### Postman

Importar `docs/postman/coleccion.json` y correrla **en orden, una vez, sobre una base recién sembrada** (`php artisan migrate --seed`).

1. Antes de sembrar, definí `SEED_ADMIN_PASSWORD` en `.env`. En las variables de la colección, poné esa contraseña en `password` y revisá `base_url`. `username` ya trae `superadmin`.
2. `Login` guarda el token en `token`; las demás peticiones lo envían como Bearer. La colección **no cambia la contraseña del Superadministrador**. Sí cambia la del administrador de organización que ella misma crea (es generada, y el sistema obliga a cambiarla antes de usarla): esa cuenta es desechable. Si `SEED_ADMIN_PASSWORD` quedó vacía, antes de correrla entrá una vez por la web, cambiá la contraseña generada y poné la nueva en `password`.
3. Los `Crear…` guardan el id que crean (`plan_id`, `tarifa_id`, `organizacion_id`, `usuario_id`, `tipo_evento_id`, `sede_id`, `evento_id`, `actividad_id`, `participante_id`, `contacto_id`, `inscripcion_id`, `pagador_id`, `pago_inscripcion_id`, `pago_id`, `asistencia_id`) y las demás lo usan: no hay ids que escribir.
4. De Usuarios a Asistencia, las carpetas las atiende solo el administrador de una organización (el Superadministrador recibe 409): la carpeta Usuarios abre con `Login como administrador de la organización`, que usa el administrador que creó `Crear organización`: su contraseña la genera el sistema, llega una sola vez en el bloque `credenciales` del 201 y el script la guarda en `admin_password`.
5. `Logout` va al final a propósito: revoca el token.

Para correrla entera con el Runner, poné un **Delay de 1100 ms**: la API admite 60 peticiones por minuto por usuario y sin pausa responde 429.

La colección no guarda tokens ni contraseñas reales: `password` y `admin_password` vienen vacías, y el ejemplo guardado del 201 lleva «(se muestra una sola vez)» en lugar de una contraseña. Al regenerar ejemplos, no guardar la respuesta real de `Crear organización`. Cada petición trae un ejemplo por escenario (éxito, validación, permiso, otra organización); su código y su forma se comprobaron contra el servidor real. Los de Sedes y Eventos se generaron ejecutando cada escenario contra la aplicación desde una prueba. La suite corre la colección entera en cada ejecución (`tests/Feature/Base/ColeccionPostmanTest.php`), así que no hace falta recorrerla a mano.

### Historial

La configuración inicial del proyecto (`.env.example` y metadatos de `composer.json`) quedó dentro del commit `f090aa3`, junto a los documentos, y no tiene un commit propio.

