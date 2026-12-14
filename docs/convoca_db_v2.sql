-- ==============================================================================
-- SCRIPT DE BASE DE DATOS - CONVOCA (Versión 2.0, tercera forma normal)
-- Gestión de eventos multi-organización: eventos, participantes, inscripciones y
-- pagos, asistencia con QR, comités y tareas (Laravel Blade SSR + API Sanctum)
--
-- MOTOR: MariaDB 10.11 (el de desarrollo). MySQL 8 es un objetivo de compatibilidad
-- que se verifica antes de entregar; las vistas y los CHECK son donde pueden diferir.
--
-- v2.0: rediseño para cumplir la 3FN. Cambios respecto a v1.0:
--   * 1FN: planes.precio_mensual / precio_anual / precio_por_evento eran columnas
--     repetidas. Ahora hay catalogo_modalidades_cobro y plan_tarifas (un precio por
--     plan y modalidad). Se quitan las columnas de precio de "planes".
--   * 3FN: la sede (nombre, dirección, coordenadas) dependía de la sede y no del
--     evento. Pasa a la tabla "sedes", que varios eventos pueden reutilizar.
--   * 3FN: inscripciones.estado_pago era un dato derivado de la suma de pagos. Se
--     elimina; se calcula en vista_inscripciones_saldo.
--   * 3FN: id_organizacion se repetía en las tablas hijas (inscripciones, pagos,
--     asistencias, comités, miembros y tareas), pero se obtiene por el evento o el
--     participante. Se queda solo donde es dato propio: sedes, catalogo_tipos_evento,
--     eventos, participantes y users.
--   * Los ENUM pasan a tablas de catálogo (estados, métodos de pago, roles de comité,
--     modalidades de cobro), para que cada valor viva en un solo lugar.
--   * organizaciones.estado (ENUM) pasa a organizaciones.activa (BOOLEAN).
--   * Tablas nuevas: catalogo_tipos_evento, sedes y actividades_evento (módulo 1);
--     catalogo_sexo y contactos_emergencia (módulo 2).
--   * tareas_comite: la llave compuesta (id_comite, id_miembro) garantiza en la base
--     que el responsable pertenece al comité de la tarea.
--
-- Cambios posteriores a v2.0:
--   * 2026-12-12, sedes.chk_sede_coordenadas: la segunda rama exige las dos coordenadas
--     con IS NOT NULL. Motivo: con una NULL la expresión daba NULL, no FALSE, y MySQL
--     acepta la fila; el CHECK no hacía cumplir «ambas o ninguna» (RN-17).
--   * 2026-12-12, users.password_changed_at: columna nueva (TIMESTAMP NULL). Motivo: el
--     cambio de contraseña obligatorio al primer ingreso (RF-MT-16, RN-33, RD-15). Ya
--     estaba en la base; el archivo se había quedado atrás.
--   * 2026-12-12, llaves: todas las primarias y foráneas pasan de INT a INT UNSIGNED.
--     Motivo: es lo que usan las migraciones, y una llave foránea (más aún una compuesta)
--     exige el mismo tipo en los dos lados.
--   * 2026-12-12, comentario de "users": ya no dice que se le agreguen columnas con
--     ALTER TABLE. Motivo: contradecía la regla de no parchear una tabla creada.
--   * 2026-12-12, motor: se declara MariaDB 10.11 (antes MySQL 8). Motivo: es donde
--     se desarrolla y se prueba.
--   * 2026-12-13, created_by / updated_by: el valor 0 significa «el portal público», donde
--     no hay usuario. Sin cambios de tipo ni de columnas. Motivo: RF-M6-04 y 05 crean
--     participantes, contactos e inscripciones sin sesión.
--
-- DIFERENCIA DELIBERADA CON LAS MIGRACIONES (no «arreglarla» en ninguno de los dos lados):
-- acá created_at y updated_at llevan DEFAULT CURRENT_TIMESTAMP (y ON UPDATE) y en las
-- migraciones no. Laravel pone las marcas de tiempo desde PHP; este archivo tiene que
-- poder correrse solo, así que las necesita en la base.
--
-- MULTI-ORGANIZACIÓN: una sola base de datos. Tienen id_organizacion las tablas que
-- son propias de una organización: sedes, catalogo_tipos_evento, eventos, participantes
-- (y users). Las demás tablas la heredan por su evento o participante. Las llaves
-- compuestas (id_organizacion, id_xxx) impiden que un evento use una sede o un tipo
-- de otra organización. En Laravel: un Global Scope por id_organizacion (en las tablas
-- hijas, con whereHas sobre el evento) y, en Spatie, la opción "teams".
--
-- Roles (Spatie): Superadministrador (users.id_organizacion = NULL), Administrador
-- de organización, Organizador, Registro de entrada y Participante.
--
-- Pagos: se registran MANUALMENTE con su comprobante (sin pasarela en línea).
--
-- Reglas que se validan en la aplicación (Form Request), no en la base de datos:
--   * El participante de una inscripción, de un miembro de comité o de una tarea debe
--     ser de la misma organización que el evento (comparar eventos.id_organizacion
--     con participantes.id_organizacion).
--   * No inscribir por encima del cupo del evento (o pasar a 'Lista de espera').
--   * Respetar planes.max_eventos y planes.max_participantes de la organización.
--   * La suma de pagos no debe superar inscripciones.monto.
--   * users.id_organizacion debe coincidir con la del participante ligado (si hay).
--   * inscripciones.monto es el precio acordado al inscribirse (copia de eventos.costo
--     o 0 si se exonera). No es dato derivado: el costo del evento puede cambiar
--     después sin alterar lo que ya se cobró.
--
-- Auditoría (guía "Borrado suave y auditoría de usuarios"): todas las tablas llevan
-- created_by, updated_by, deleted_by + created_at, updated_at, deleted_at, que llena
-- ModelBase con Auth::id(). Más el historial con spatie/laravel-activitylog.
--
-- NOTA: las tablas de Laravel y paquetes (personal_access_tokens, roles y permisos
-- de Spatie, activity_log, sessions, password_reset_tokens) las crean sus
-- migraciones; no se incluyen aquí.
-- ==============================================================================

CREATE DATABASE IF NOT EXISTS convoca_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE convoca_db;

-- ==============================================================================
-- REINICIO: ¡DESTRUCTIVO! Elimina y recrea las tablas del sistema (no toca "users").
-- ==============================================================================

SET FOREIGN_KEY_CHECKS = 0;

DROP VIEW IF EXISTS vista_asistencia_evento;
DROP VIEW IF EXISTS vista_eventos_resumen;
DROP VIEW IF EXISTS vista_inscripciones_saldo;

DROP TABLE IF EXISTS tareas_comite;
DROP TABLE IF EXISTS comite_miembros;
DROP TABLE IF EXISTS comites_evento;
DROP TABLE IF EXISTS asistencias_evento;
DROP TABLE IF EXISTS pagos;
DROP TABLE IF EXISTS inscripciones;
DROP TABLE IF EXISTS contactos_emergencia;
DROP TABLE IF EXISTS participantes;
DROP TABLE IF EXISTS actividades_evento;
DROP TABLE IF EXISTS eventos;
DROP TABLE IF EXISTS sedes;
DROP TABLE IF EXISTS catalogo_tipos_evento;
DROP TABLE IF EXISTS organizaciones;
DROP TABLE IF EXISTS plan_tarifas;
DROP TABLE IF EXISTS planes;
DROP TABLE IF EXISTS catalogo_estados_tarea;
DROP TABLE IF EXISTS catalogo_roles_comite;
DROP TABLE IF EXISTS catalogo_metodos_pago;
DROP TABLE IF EXISTS catalogo_estados_inscripcion;
DROP TABLE IF EXISTS catalogo_estados_evento;
DROP TABLE IF EXISTS catalogo_modalidades_cobro;
DROP TABLE IF EXISTS catalogo_sexo;

SET FOREIGN_KEY_CHECKS = 1;

-- Usuario de la aplicación (ejecutar una sola vez, con un usuario administrador).
-- CREATE USER IF NOT EXISTS 'convoca_api'@'localhost' IDENTIFIED BY 'CAMBIAR_ESTA_CLAVE';
-- GRANT SELECT, INSERT, UPDATE, DELETE ON convoca_db.* TO 'convoca_api'@'localhost';
-- FLUSH PRIVILEGES;

-- ==============================================================================
-- FASE 1: CATÁLOGOS GLOBALES (apoyo; no cuentan como módulo)
-- ==============================================================================

CREATE TABLE catalogo_sexo (
    id_sexo INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre_sexo VARCHAR(30) NOT NULL UNIQUE,
    created_by INT NOT NULL,
    updated_by INT NULL,
    deleted_by INT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL
);

CREATE TABLE catalogo_modalidades_cobro (
    id_modalidad INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre_modalidad VARCHAR(30) NOT NULL UNIQUE,
    created_by INT NOT NULL,
    updated_by INT NULL,
    deleted_by INT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL
);

CREATE TABLE catalogo_estados_evento (
    id_estado_evento INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre_estado_evento VARCHAR(30) NOT NULL UNIQUE,
    created_by INT NOT NULL,
    updated_by INT NULL,
    deleted_by INT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL
);

CREATE TABLE catalogo_estados_inscripcion (
    id_estado_inscripcion INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre_estado_inscripcion VARCHAR(30) NOT NULL UNIQUE,
    created_by INT NOT NULL,
    updated_by INT NULL,
    deleted_by INT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL
);

CREATE TABLE catalogo_metodos_pago (
    id_metodo_pago INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre_metodo_pago VARCHAR(30) NOT NULL UNIQUE,
    created_by INT NOT NULL,
    updated_by INT NULL,
    deleted_by INT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL
);

CREATE TABLE catalogo_roles_comite (
    id_rol_comite INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre_rol_comite VARCHAR(30) NOT NULL UNIQUE,
    created_by INT NOT NULL,
    updated_by INT NULL,
    deleted_by INT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL
);

CREATE TABLE catalogo_estados_tarea (
    id_estado_tarea INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre_estado_tarea VARCHAR(30) NOT NULL UNIQUE,
    created_by INT NOT NULL,
    updated_by INT NULL,
    deleted_by INT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL
);

-- ==============================================================================
-- FASE 2: PLANES, TARIFAS Y ORGANIZACIONES (apoyo; solo Superadministrador)
-- ==============================================================================

-- Catálogo global de planes. NULL en un límite = sin límite.
CREATE TABLE planes (
    id_plan INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre_plan VARCHAR(60) NOT NULL UNIQUE,
    max_eventos INT NULL,
    max_participantes INT NULL,
    incluye_gafetes BOOLEAN NOT NULL DEFAULT FALSE,
    incluye_informes BOOLEAN NOT NULL DEFAULT FALSE,
    created_by INT NOT NULL,
    updated_by INT NULL,
    deleted_by INT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    CONSTRAINT chk_plan_limites CHECK (
        (max_eventos IS NULL OR max_eventos > 0)
        AND (max_participantes IS NULL OR max_participantes > 0)
    )
);

-- Precio de un plan en cada modalidad de cobro en que se ofrece. precio NULL = por
-- definir (los precios se fijan según el costo del hosting).
CREATE TABLE plan_tarifas (
    id_tarifa INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_plan INT UNSIGNED NOT NULL,
    id_modalidad INT UNSIGNED NOT NULL,
    precio DECIMAL(10,2) NULL,
    created_by INT NOT NULL,
    updated_by INT NULL,
    deleted_by INT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (id_plan) REFERENCES planes(id_plan),
    FOREIGN KEY (id_modalidad) REFERENCES catalogo_modalidades_cobro(id_modalidad),
    UNIQUE KEY uq_tarifa_plan_modalidad (id_plan, id_modalidad),
    CONSTRAINT chk_tarifa_precio CHECK (precio IS NULL OR precio >= 0)
);

-- El inquilino. El par (id_plan, id_modalidad) debe existir en plan_tarifas: no se
-- puede cobrar un plan en una modalidad que no ofrece.
CREATE TABLE organizaciones (
    id_organizacion INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre_organizacion VARCHAR(150) NOT NULL,
    slug VARCHAR(80) NOT NULL UNIQUE,
    correo_contacto VARCHAR(100) NULL,
    telefono VARCHAR(20) NULL,
    logo_path VARCHAR(255) NULL,
    id_plan INT UNSIGNED NOT NULL,
    id_modalidad INT UNSIGNED NOT NULL,
    activa BOOLEAN NOT NULL DEFAULT TRUE,
    fecha_vencimiento DATE NULL,
    created_by INT NOT NULL,
    updated_by INT NULL,
    deleted_by INT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (id_plan, id_modalidad) REFERENCES plan_tarifas(id_plan, id_modalidad),
    INDEX idx_organizaciones_activa (activa)
);

-- ==============================================================================
-- FASE 3: EVENTOS Y PARTICIPANTES (MÓDULOS 1 y 2)
-- ==============================================================================

-- Tipos de evento de cada organización (retiro, capacitación, convención...).
CREATE TABLE catalogo_tipos_evento (
    id_tipo_evento INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_organizacion INT UNSIGNED NOT NULL,
    nombre_tipo_evento VARCHAR(80) NOT NULL,
    created_by INT NOT NULL,
    updated_by INT NULL,
    deleted_by INT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (id_organizacion) REFERENCES organizaciones(id_organizacion),
    UNIQUE KEY uq_tipo_evento_org (id_organizacion, id_tipo_evento),
    UNIQUE KEY uq_tipo_evento_nombre (id_organizacion, nombre_tipo_evento)
);

-- MÓDULO 1: sedes. Un lugar que varios eventos pueden reutilizar.
CREATE TABLE sedes (
    id_sede INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_organizacion INT UNSIGNED NOT NULL,
    nombre_sede VARCHAR(150) NOT NULL,
    direccion VARCHAR(255) NULL,
    latitud DECIMAL(9,6) NULL,
    longitud DECIMAL(9,6) NULL,
    created_by INT NOT NULL,
    updated_by INT NULL,
    deleted_by INT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (id_organizacion) REFERENCES organizaciones(id_organizacion),
    UNIQUE KEY uq_sede_org (id_organizacion, id_sede),
    UNIQUE KEY uq_sede_nombre (id_organizacion, nombre_sede),
    CONSTRAINT chk_sede_coordenadas CHECK (
        (latitud IS NULL AND longitud IS NULL)
        OR (latitud IS NOT NULL AND longitud IS NOT NULL
            AND latitud BETWEEN -90 AND 90 AND longitud BETWEEN -180 AND 180)
    )
);

-- MÓDULO 1: EVENTOS. cupo NULL = sin límite. costo 0 = evento gratuito. id_sede NULL =
-- sede por definir. La sede y el tipo deben ser de la misma organización del evento.
CREATE TABLE eventos (
    id_evento INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_organizacion INT UNSIGNED NOT NULL,
    id_tipo_evento INT UNSIGNED NOT NULL,
    id_sede INT UNSIGNED NULL,
    id_estado_evento INT UNSIGNED NOT NULL DEFAULT 1,
    nombre_evento VARCHAR(150) NOT NULL,
    descripcion TEXT NULL,
    fecha_inicio DATETIME NOT NULL,
    fecha_fin DATETIME NOT NULL,
    cupo INT NULL,
    costo DECIMAL(10,2) NOT NULL DEFAULT 0,
    logo_path VARCHAR(255) NULL,
    created_by INT NOT NULL,
    updated_by INT NULL,
    deleted_by INT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (id_organizacion) REFERENCES organizaciones(id_organizacion),
    FOREIGN KEY (id_organizacion, id_tipo_evento) REFERENCES catalogo_tipos_evento(id_organizacion, id_tipo_evento),
    FOREIGN KEY (id_organizacion, id_sede) REFERENCES sedes(id_organizacion, id_sede),
    FOREIGN KEY (id_estado_evento) REFERENCES catalogo_estados_evento(id_estado_evento),
    INDEX idx_eventos_estado (id_organizacion, id_estado_evento),
    INDEX idx_eventos_fechas (id_organizacion, fecha_inicio, fecha_fin),
    CONSTRAINT chk_evento_fechas CHECK (fecha_fin >= fecha_inicio),
    CONSTRAINT chk_evento_cupo CHECK (cupo IS NULL OR cupo > 0),
    CONSTRAINT chk_evento_costo CHECK (costo >= 0)
);

-- MÓDULO 1: agenda del evento (programa de actividades).
CREATE TABLE actividades_evento (
    id_actividad INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_evento INT UNSIGNED NOT NULL,
    titulo VARCHAR(150) NOT NULL,
    expositor VARCHAR(150) NULL,
    lugar VARCHAR(100) NULL,
    fecha_hora_inicio DATETIME NOT NULL,
    fecha_hora_fin DATETIME NOT NULL,
    created_by INT NOT NULL,
    updated_by INT NULL,
    deleted_by INT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (id_evento) REFERENCES eventos(id_evento),
    INDEX idx_actividades_evento (id_evento, fecha_hora_inicio),
    CONSTRAINT chk_actividad_horas CHECK (fecha_hora_fin >= fecha_hora_inicio)
);

-- MÓDULO 2: PARTICIPANTES. Pertenecen a una organización; la misma persona puede
-- existir en dos organizaciones (la identidad es única solo dentro de cada una).
CREATE TABLE participantes (
    id_participante INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_organizacion INT UNSIGNED NOT NULL,
    nombres VARCHAR(100) NOT NULL,
    apellidos VARCHAR(100) NOT NULL,
    identidad VARCHAR(20) NULL,
    correo_electronico VARCHAR(100) NULL,
    telefono VARCHAR(20) NULL,
    fecha_nacimiento DATE NULL,
    id_sexo INT UNSIGNED NOT NULL,
    created_by INT NOT NULL,
    updated_by INT NULL,
    deleted_by INT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (id_organizacion) REFERENCES organizaciones(id_organizacion),
    FOREIGN KEY (id_sexo) REFERENCES catalogo_sexo(id_sexo),
    UNIQUE KEY uq_participante_identidad (id_organizacion, identidad),
    UNIQUE KEY uq_participante_correo (id_organizacion, correo_electronico),
    INDEX idx_participantes_nombre (id_organizacion, apellidos, nombres)
);

-- MÓDULO 2: contactos de emergencia. Un participante puede tener varios.
CREATE TABLE contactos_emergencia (
    id_contacto INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_participante INT UNSIGNED NOT NULL,
    nombre_contacto VARCHAR(150) NOT NULL,
    parentesco VARCHAR(50) NULL,
    telefono VARCHAR(20) NOT NULL,
    created_by INT NOT NULL,
    updated_by INT NULL,
    deleted_by INT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (id_participante) REFERENCES participantes(id_participante),
    INDEX idx_contactos_participante (id_participante)
);

-- Usuarios del sistema (login con username + Sanctum). No hereda de ModelBase.
-- id_organizacion NULL = Superadministrador. En las migraciones tiene un solo create
-- propio: una columna nueva se agrega editándolo, nunca parchando la tabla después.
-- Roles y permisos: Spatie (laravel-permission) con teams = id_organizacion.
CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_organizacion INT UNSIGNED NULL,
    id_participante INT UNSIGNED NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    password_changed_at TIMESTAMP NULL,      -- NULL = todavía tiene que cambiarla (RN-33)
    remember_token VARCHAR(100) NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_organizacion) REFERENCES organizaciones(id_organizacion),
    FOREIGN KEY (id_participante) REFERENCES participantes(id_participante)
);

-- ==============================================================================
-- FASE 4: INSCRIPCIONES Y PAGOS (MÓDULO 3)
-- ==============================================================================

-- Un participante, un evento. codigo_qr es el token único del gafete (se genera
-- aleatorio, no es el id). monto = precio acordado al inscribirse (0 si se exonera).
-- El estado del pago NO se guarda: se calcula en vista_inscripciones_saldo.
CREATE TABLE inscripciones (
    id_inscripcion INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_evento INT UNSIGNED NOT NULL,
    id_participante INT UNSIGNED NOT NULL,
    id_estado_inscripcion INT UNSIGNED NOT NULL DEFAULT 1,
    monto DECIMAL(10,2) NOT NULL DEFAULT 0,
    codigo_qr VARCHAR(64) NOT NULL UNIQUE,
    fecha_inscripcion DATE NOT NULL DEFAULT (CURRENT_DATE),
    observaciones VARCHAR(255) NULL,
    created_by INT NOT NULL,
    updated_by INT NULL,
    deleted_by INT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (id_evento) REFERENCES eventos(id_evento),
    FOREIGN KEY (id_participante) REFERENCES participantes(id_participante),
    FOREIGN KEY (id_estado_inscripcion) REFERENCES catalogo_estados_inscripcion(id_estado_inscripcion),
    UNIQUE KEY uq_inscripcion_evento_participante (id_evento, id_participante),
    INDEX idx_inscripciones_filtros (id_evento, id_estado_inscripcion),
    INDEX idx_inscripciones_participante (id_participante),
    CONSTRAINT chk_inscripcion_monto CHECK (monto >= 0)
);

-- Pagos registrados manualmente; una inscripción puede tener varios (abonos).
CREATE TABLE pagos (
    id_pago INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_inscripcion INT UNSIGNED NOT NULL,
    id_metodo_pago INT UNSIGNED NOT NULL DEFAULT 1,
    monto DECIMAL(10,2) NOT NULL,
    fecha_pago DATE NOT NULL,
    referencia VARCHAR(80) NULL,
    comprobante_path VARCHAR(255) NULL,
    created_by INT NOT NULL,
    updated_by INT NULL,
    deleted_by INT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (id_inscripcion) REFERENCES inscripciones(id_inscripcion),
    FOREIGN KEY (id_metodo_pago) REFERENCES catalogo_metodos_pago(id_metodo_pago),
    INDEX idx_pagos_inscripcion (id_inscripcion),
    CONSTRAINT chk_pago_monto CHECK (monto > 0)
);

-- ==============================================================================
-- FASE 5: ASISTENCIA AL EVENTO (MÓDULO 4)
-- ==============================================================================

-- Una entrada por inscripción (se escanea el QR del gafete). Quien la registró es el
-- usuario de Registro de entrada. Si se borra y se vuelve a escanear, se RESTAURA
-- el registro (el UNIQUE sigue reservando la inscripción).
CREATE TABLE asistencias_evento (
    id_asistencia INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_inscripcion INT UNSIGNED NOT NULL,
    fecha_hora_entrada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_registrador INT UNSIGNED NOT NULL,
    created_by INT NOT NULL,
    updated_by INT NULL,
    deleted_by INT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (id_inscripcion) REFERENCES inscripciones(id_inscripcion),
    FOREIGN KEY (id_registrador) REFERENCES users(id),
    UNIQUE KEY uq_asistencia_inscripcion (id_inscripcion),
    INDEX idx_asistencias_fecha (fecha_hora_entrada)
);

-- ==============================================================================
-- FASE 6: COMITÉS Y EQUIPO ORGANIZADOR (MÓDULO 5)
-- ==============================================================================

CREATE TABLE comites_evento (
    id_comite INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_evento INT UNSIGNED NOT NULL,
    nombre_comite VARCHAR(100) NOT NULL,
    descripcion VARCHAR(255) NULL,
    created_by INT NOT NULL,
    updated_by INT NULL,
    deleted_by INT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (id_evento) REFERENCES eventos(id_evento),
    UNIQUE KEY uq_comite_evento_nombre (id_evento, nombre_comite)
);

CREATE TABLE comite_miembros (
    id_miembro INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_comite INT UNSIGNED NOT NULL,
    id_participante INT UNSIGNED NOT NULL,
    id_rol_comite INT UNSIGNED NOT NULL DEFAULT 2,
    created_by INT NOT NULL,
    updated_by INT NULL,
    deleted_by INT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (id_comite) REFERENCES comites_evento(id_comite),
    FOREIGN KEY (id_participante) REFERENCES participantes(id_participante),
    FOREIGN KEY (id_rol_comite) REFERENCES catalogo_roles_comite(id_rol_comite),
    UNIQUE KEY uq_miembro_comite_participante (id_comite, id_participante),
    UNIQUE KEY uq_miembro_comite (id_comite, id_miembro)
);

-- Tareas del comité. id_miembro NULL = tarea sin asignar todavía. La llave compuesta
-- (id_comite, id_miembro) obliga a que el responsable sea miembro de ese comité.
CREATE TABLE tareas_comite (
    id_tarea INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_comite INT UNSIGNED NOT NULL,
    id_miembro INT UNSIGNED NULL,
    id_estado_tarea INT UNSIGNED NOT NULL DEFAULT 1,
    titulo VARCHAR(150) NOT NULL,
    descripcion TEXT NULL,
    fecha_limite DATE NULL,
    created_by INT NOT NULL,
    updated_by INT NULL,
    deleted_by INT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (id_comite) REFERENCES comites_evento(id_comite),
    FOREIGN KEY (id_comite, id_miembro) REFERENCES comite_miembros(id_comite, id_miembro),
    FOREIGN KEY (id_estado_tarea) REFERENCES catalogo_estados_tarea(id_estado_tarea),
    INDEX idx_tareas_estado (id_comite, id_estado_tarea)
);

-- ==============================================================================
-- FASE 7: DATOS MAESTROS (los seeders de Laravel deben reproducir esto)
-- created_by = 1 (Superadministrador). En los seeders: crear el admin primero y
-- autenticarlo con Auth::setUser($admin); si no, Auth::id() es null y falla NOT NULL.
-- Los límites son valores de ejemplo y los precios quedan por definir según el costo
-- del hosting. Las organizaciones las crea el Superadministrador desde la aplicación
-- (los tipos de evento y las sedes los crea cada organización).
-- ==============================================================================

INSERT INTO catalogo_sexo (id_sexo, nombre_sexo, created_by) VALUES
    (1, 'Masculino', 1), (2, 'Femenino', 1);

INSERT INTO catalogo_modalidades_cobro (id_modalidad, nombre_modalidad, created_by) VALUES
    (1, 'Gratuito', 1), (2, 'Mensual', 1), (3, 'Anual', 1), (4, 'Por evento', 1);

INSERT INTO catalogo_estados_evento (id_estado_evento, nombre_estado_evento, created_by) VALUES
    (1, 'Borrador', 1), (2, 'Abierto', 1), (3, 'Cerrado', 1), (4, 'Finalizado', 1), (5, 'Cancelado', 1);

INSERT INTO catalogo_estados_inscripcion (id_estado_inscripcion, nombre_estado_inscripcion, created_by) VALUES
    (1, 'Pendiente', 1), (2, 'Confirmada', 1), (3, 'Lista de espera', 1), (4, 'Cancelada', 1);

INSERT INTO catalogo_metodos_pago (id_metodo_pago, nombre_metodo_pago, created_by) VALUES
    (1, 'Efectivo', 1), (2, 'Transferencia', 1), (3, 'Depósito', 1), (4, 'Otro', 1);

INSERT INTO catalogo_roles_comite (id_rol_comite, nombre_rol_comite, created_by) VALUES
    (1, 'Coordinador', 1), (2, 'Miembro', 1);

INSERT INTO catalogo_estados_tarea (id_estado_tarea, nombre_estado_tarea, created_by) VALUES
    (1, 'Pendiente', 1), (2, 'En proceso', 1), (3, 'Completada', 1), (4, 'Cancelada', 1);

INSERT INTO planes (id_plan, nombre_plan, max_eventos, max_participantes, incluye_gafetes, incluye_informes, created_by) VALUES
    (1, 'Gratuito',   2,  100,  FALSE, FALSE, 1),
    (2, 'Estándar',   12, 1000, TRUE,  TRUE,  1),
    (3, 'Por evento', 1,  500,  TRUE,  TRUE,  1);

INSERT INTO plan_tarifas (id_plan, id_modalidad, precio, created_by) VALUES
    (1, 1, 0,    1),
    (2, 2, NULL, 1),
    (2, 3, NULL, 1),
    (3, 4, NULL, 1);

-- ==============================================================================
-- FASE 8: VISTAS
-- ==============================================================================

-- Saldo de cada inscripción. El estado del pago se calcula aquí, no se guarda:
-- Sin costo (monto 0) | Pagado | Parcial | Pendiente.
CREATE OR REPLACE VIEW vista_inscripciones_saldo AS
SELECT
    i.id_inscripcion,
    i.id_evento,
    i.id_participante,
    i.monto,
    COALESCE(SUM(pg.monto), 0) AS total_pagado,
    i.monto - COALESCE(SUM(pg.monto), 0) AS saldo,
    CASE
        WHEN i.monto = 0 THEN 'Sin costo'
        WHEN COALESCE(SUM(pg.monto), 0) >= i.monto THEN 'Pagado'
        WHEN COALESCE(SUM(pg.monto), 0) > 0 THEN 'Parcial'
        ELSE 'Pendiente'
    END AS estado_pago
FROM inscripciones i
LEFT JOIN pagos pg ON pg.id_inscripcion = i.id_inscripcion AND pg.deleted_at IS NULL
WHERE i.deleted_at IS NULL
GROUP BY i.id_inscripcion, i.id_evento, i.id_participante, i.monto;

-- Resumen por evento para el dashboard: cupo, inscritos confirmados, cupos libres y
-- total cobrado. cupos_disponibles NULL = evento sin límite de cupo.
CREATE OR REPLACE VIEW vista_eventos_resumen AS
SELECT
    e.id_organizacion,
    e.id_evento,
    e.nombre_evento,
    t.nombre_tipo_evento,
    es.nombre_estado_evento AS estado,
    e.fecha_inicio,
    e.cupo,
    (SELECT COUNT(*) FROM inscripciones i
       JOIN catalogo_estados_inscripcion ei ON ei.id_estado_inscripcion = i.id_estado_inscripcion
      WHERE i.id_evento = e.id_evento AND ei.nombre_estado_inscripcion = 'Confirmada'
        AND i.deleted_at IS NULL) AS inscritos_confirmados,
    CASE WHEN e.cupo IS NULL THEN NULL
         ELSE e.cupo - (SELECT COUNT(*) FROM inscripciones i
                          JOIN catalogo_estados_inscripcion ei ON ei.id_estado_inscripcion = i.id_estado_inscripcion
                         WHERE i.id_evento = e.id_evento AND ei.nombre_estado_inscripcion = 'Confirmada'
                           AND i.deleted_at IS NULL)
    END AS cupos_disponibles,
    (SELECT COALESCE(SUM(pg.monto), 0) FROM pagos pg
       JOIN inscripciones i ON i.id_inscripcion = pg.id_inscripcion
      WHERE i.id_evento = e.id_evento AND pg.deleted_at IS NULL
        AND i.deleted_at IS NULL) AS total_pagado
FROM eventos e
JOIN catalogo_tipos_evento t ON t.id_tipo_evento = e.id_tipo_evento
JOIN catalogo_estados_evento es ON es.id_estado_evento = e.id_estado_evento
WHERE e.deleted_at IS NULL;

-- Presente o ausente de cada inscripción confirmada (para el filtro de asistencia).
CREATE OR REPLACE VIEW vista_asistencia_evento AS
SELECT
    e.id_organizacion,
    i.id_evento,
    e.nombre_evento,
    i.id_inscripcion,
    p.id_participante,
    p.nombres,
    p.apellidos,
    a.fecha_hora_entrada,
    a.id_registrador,
    CASE WHEN a.id_asistencia IS NULL THEN 'Ausente' ELSE 'Presente' END AS asistencia
FROM inscripciones i
JOIN catalogo_estados_inscripcion ei ON ei.id_estado_inscripcion = i.id_estado_inscripcion
JOIN eventos e ON e.id_evento = i.id_evento
JOIN participantes p ON p.id_participante = i.id_participante
LEFT JOIN asistencias_evento a
       ON a.id_inscripcion = i.id_inscripcion AND a.deleted_at IS NULL
WHERE ei.nombre_estado_inscripcion = 'Confirmada' AND i.deleted_at IS NULL;
