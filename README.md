# Convoca

Sistema web de gestión de eventos multi-organización. Laravel con Blade SSR y API protegida con Sanctum. Proyecto de Programación Web ISC305, UNAH.

## Base ISC305

Código base de la Fase 0. Las instrucciones del repositorio están en `CLAUDE.md` y el orden de trabajo en `docs/plan-commits.md`.

### Versiones

| Componente | Versión |
|---|---|
| PHP | 8.5 |
| Laravel | 13.46 |
| Laravel Sanctum | 4.5 |
| Pest | 5.4 |
| Tailwind CSS | 4 con `@tailwindcss/vite` y Vite 8 |
| Base de datos | MariaDB 10.11 (compatibilidad con MySQL 8 por verificar antes de la entrega) |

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

**El seeder no es opcional.** `php artisan db:seed` (o `migrate --seed`) crea los **cinco roles** (Superadministrador, Administrador de organización, Organizador, Registro de entrada y Participante), el Superadministrador, los siete catálogos y los planes con sus tarifas. Sin los roles, crear una organización falla con `RoleDoesNotExist`, porque nace con su primer Administrador de organización (RN-29) y no hay rol que otorgarle; tampoco se puede dar acceso a nadie. Corré el seeder en todo entorno nuevo, antes de usar la aplicación. La contraseña sale de `SEED_ADMIN_PASSWORD`; si queda vacía se genera una al azar y se muestra una sola vez en la consola. **Datos de demostración, aparte.** `db:seed` no siembra datos de prueba. Existe un seeder separado, `OrganizacionesDemoSeeder`, que **no corre solo**: se pide por su nombre con `php artisan db:seed --class=OrganizacionesDemoSeeder`, después de la siembra normal. Crea dos organizaciones activas con su primer administrador: `demo-gratuita` (plan Gratuito, sin vencimiento) y `demo-estandar` (plan Estándar mensual que vence en 3 días, para ver el distintivo «Plan por vencer»); los administradores son `demo-gratuita-admin` y `demo-estandar-admin`. Se niega a correr en producción (lanza una excepción) y es idempotente: busca por slug y, si existe, no lo toca ni lo revive de la papelera. La contraseña sale de `SEED_DEMO_PASSWORD`; si queda vacía se genera una por organización y se muestra una sola vez en la consola.

La zona horaria es `America/Tegucigalpa` y se lee de `APP_TIMEZONE`. Un `.env` sin esa variable queda igual en esa zona.

### Qué incluye

- `ModelBase`: borrado suave y auditoría automática (`created_by`, `updated_by`, `deleted_by`). El actor sale de `Auth::id()`, nunca de la petición. `User` no hereda de ella.
- Login web con sesión y CSRF (`/login`, `/logout`), límite de 6 intentos fallidos por minuto por usuario y 20 por IP. El área privada está bajo `auth`.
- API con Sanctum, bajo el prefijo `/api`:

| Método | Ruta | Protección |
|---|---|---|
| `POST` | `/api/login` | Pública, 6 por minuto |
| `GET` | `/api/me` | `auth:sanctum`, 60 por minuto |
| `POST` | `/api/logout` | `auth:sanctum`, revoca solo el token actual |

El token es de tipo Bearer y dura dos horas. Un usuario inicia sesión con `username`, no con correo.

- Siete catálogos globales con sus migraciones y modelos: sexo, modalidades de cobro, estados de evento, estados de inscripción, métodos de pago, roles de comité y estados de tarea.

### Pruebas

```bash
php artisan test
```

Las pruebas corren contra MariaDB, en la base aparte `convoca_test` definida en `phpunit.xml`. Nunca contra SQLite en memoria: el esquema usa llaves foráneas compuestas, restricciones `CHECK`, la diferencia entre `TIMESTAMP` y `DATETIME` y vistas que SQLite no respeta. La clave `APP_KEY` de `phpunit.xml` es solo para pruebas y no es un secreto.

**No corras la suite dos veces a la vez.** Todas las pruebas usan la misma base `convoca_test` y `RefreshDatabase` la reconstruye: dos corridas simultáneas (por ejemplo, una en segundo plano y otra en primer plano) se pisan y dan fallos que no son reales. Si una corrida falla de forma rara, esperá a que no haya otra en marcha y repetila antes de buscar el error en el código.

Prueba manual de interfaz (no automatizada): 12 de diciembre de 2026, Brave 1.101.63 (Chromium 159), a 1280 y 375 px. Se comprobó el aspecto de las dos pantallas de los moldes; el listado con JS actualizando la tabla sin recargar; el camino sin JS con «Aplicar» y la paginación; el riel plegado a 375 px con la tabla haciendo scroll dentro de su caja; el orden de tabulación con el salto al contenido; y el anillo de foco visible. Las pruebas automáticas (`ListadoSinJsTest`, `MarcadoAccesibleTest`) validan el HTML del servidor, no anchos ni foco.

### Comprobantes de pago

Se guardan en `storage/app/private/comprobantes` (nunca en `public`) y se ven solo por la aplicación. PHP trae `upload_max_filesize = 2M`: para admitir los 4 MB de RF-M3-18 hay que poner en `php.ini` `upload_max_filesize = 4M` (y `post_max_size` de 8M o más) y reiniciar el servidor. Mientras no se cambie, un archivo mayor se rechaza diciendo que es muy grande.

### Postman

Importar `docs/postman/coleccion.json` y correrla **en orden, una vez, sobre una base recién sembrada** (`php artisan migrate --seed`).

1. Antes de sembrar, definí `SEED_ADMIN_PASSWORD` en `.env`. En las variables de la colección, poné esa contraseña en `password` y revisá `base_url`. `username` ya trae `superadmin`.
2. `Login` guarda el token en `token`; las demás peticiones lo envían como Bearer. La colección **no cambia la contraseña del Superadministrador**. Sí cambia la del administrador de organización que ella misma crea (es generada, y el sistema obliga a cambiarla antes de usarla): esa cuenta es desechable. Si `SEED_ADMIN_PASSWORD` quedó vacía, antes de correrla entrá una vez por la web, cambiá la contraseña generada y poné la nueva en `password`.
3. Los `Crear…` guardan el id que crean (`plan_id`, `tarifa_id`, `organizacion_id`, `usuario_id`, `tipo_evento_id`, `sede_id`, `evento_id`, `actividad_id`, `participante_id`) y las demás lo usan: no hay ids que escribir.
4. Usuarios, Tipos de evento, Sedes, Eventos, Actividades y Participantes los atiende solo el administrador de una organización (el Superadministrador recibe 409): la carpeta Usuarios abre con `Login como administrador de la organización`, que usa el administrador que creó `Crear organización`: su contraseña la genera el sistema, llega una sola vez en el bloque `credenciales` del 201 y el script la guarda en `admin_password`.
5. `Logout` va al final a propósito: revoca el token.

Para correrla entera con el Runner, poné un **Delay de 1100 ms**: la API admite 60 peticiones por minuto por usuario y sin pausa responde 429.

La colección no guarda tokens ni contraseñas reales: `password` y `admin_password` vienen vacías, y el ejemplo guardado del 201 lleva «(se muestra una sola vez)» en lugar de una contraseña. Al regenerar ejemplos, no guardar la respuesta real de `Crear organización`. Cada petición trae un ejemplo por escenario (éxito, validación, permiso, otra organización); su código y su forma se comprobaron contra el servidor real. Los de Sedes y Eventos se generaron ejecutando cada escenario contra la aplicación desde una prueba. La suite corre la colección entera en cada ejecución (`tests/Feature/Base/ColeccionPostmanTest.php`), así que no hace falta recorrerla a mano.

### Historial

La configuración inicial del proyecto (`.env.example` y metadatos de `composer.json`) quedó dentro del commit `f090aa3`, junto a los documentos, y no tiene un commit propio.

---

<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
