-- ============================================================
-- PERUQR - Esquema base (MariaDB compatible)
-- ============================================================

-- Ajustes de conexión (recomendado en phpMyAdmin)
SET NAMES utf8mb4;
SET collation_connection = 'utf8mb4_general_ci';

-- ------------------------------------------------------------
-- Base de datos
-- ------------------------------------------------------------
CREATE DATABASE IF NOT EXISTS peruqr
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;
USE peruqr;

-- ------------------------------------------------------------
-- Tabla: admin_usuarios
-- ------------------------------------------------------------
CREATE TABLE admin_usuarios (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  correo          VARCHAR(190) NOT NULL,
  password_hash   VARCHAR(255) NOT NULL,
  nombre          VARCHAR(120) NOT NULL,
  rol             ENUM('admin') NOT NULL DEFAULT 'admin',
  estado          ENUM('activo','suspendido') NOT NULL DEFAULT 'activo',
  last_login_at   DATETIME NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admin_correo (correo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Tabla: qrs_personas
--  Multimedia en /media/personas/{codigo_qr}/
--  media_principal almacena SOLO el nombre (p.ej. A45BL4_2.jpg)
-- ------------------------------------------------------------
CREATE TABLE qrs_personas (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  codigo_qr       CHAR(6) NOT NULL,
  titulo          VARCHAR(160) NOT NULL,
  subtitulo       VARCHAR(200) NULL,
  descripcion     TEXT NULL,
  template        VARCHAR(50) NOT NULL, -- halloween, romantico, navidad, ...
  media_principal VARCHAR(255) NULL,
  estado          ENUM('activo','suspendido','borrador') NOT NULL DEFAULT 'activo',
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_personas_codigo (codigo_qr),
  KEY ix_personas_estado (estado),
  KEY ix_personas_template (template)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Tabla: negocios
--  Multimedia en /media/negocios/{codigo_qr}/
-- ------------------------------------------------------------
CREATE TABLE negocios (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  codigo_qr       CHAR(6) NOT NULL,
  nombre          VARCHAR(160) NOT NULL,
  descripcion     TEXT NULL,
  cabecera_img    VARCHAR(255) NULL, -- p.ej. A45BL4_header.jpg
  whatsapp        VARCHAR(20) NOT NULL, -- con país, solo dígitos
  telefono        VARCHAR(20) NULL,
  redes_json      TEXT NULL,           -- JSON (texto) para compatibilidad amplia
  diferencial     VARCHAR(240) NULL,
  mapa_embed      TEXT NULL,           -- URL/embed
  template        VARCHAR(50) NOT NULL,
  visitas_count   INT UNSIGNED NOT NULL DEFAULT 0,
  estado          ENUM('activo','suspendido','borrador') NOT NULL DEFAULT 'activo',
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_negocios_codigo (codigo_qr),
  KEY ix_negocios_estado (estado),
  KEY ix_negocios_visitas (visitas_count)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Tabla: negocio_productos (máx. 6 por negocio -> controlar en app)
-- ------------------------------------------------------------
CREATE TABLE negocio_productos (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  codigo_qr       CHAR(6) NOT NULL, -- referencia a negocios.codigo_qr
  nombre          VARCHAR(160) NOT NULL,
  descripcion     TEXT NULL,
  imagen          VARCHAR(255) NULL, -- p.ej. A45BL4_prod1.jpg
  orden           TINYINT UNSIGNED NOT NULL DEFAULT 1, -- 1..6 (validar en app)
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_prod_codigo (codigo_qr),
  KEY ix_prod_orden (orden),
  CONSTRAINT fk_prod_negocio
    FOREIGN KEY (codigo_qr) REFERENCES negocios (codigo_qr)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Tabla: negocio_promos (máx. 3 por negocio -> controlar en app)
-- ------------------------------------------------------------
CREATE TABLE negocio_promos (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  codigo_qr       CHAR(6) NOT NULL, -- referencia a negocios.codigo_qr
  titulo          VARCHAR(160) NOT NULL,
  descripcion     TEXT NULL,
  imagen          VARCHAR(255) NULL,
  fecha_inicio    DATE NOT NULL,
  fecha_fin       DATE NOT NULL,
  orden           TINYINT UNSIGNED NOT NULL DEFAULT 1, -- 1..3 (validar en app)
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_promos_codigo (codigo_qr),
  KEY ix_promos_fechas (fecha_inicio, fecha_fin),
  KEY ix_promos_orden (orden),
  CONSTRAINT fk_promos_negocio
    FOREIGN KEY (codigo_qr) REFERENCES negocios (codigo_qr)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Tabla: negocio_testimonios
-- ------------------------------------------------------------
CREATE TABLE negocio_testimonios (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  codigo_qr       CHAR(6) NOT NULL, -- referencia a negocios.codigo_qr
  autor           VARCHAR(120) NOT NULL,
  texto           VARCHAR(500) NOT NULL,
  orden           TINYINT UNSIGNED NOT NULL DEFAULT 1,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_testi_codigo (codigo_qr),
  KEY ix_testi_orden (orden),
  CONSTRAINT fk_testi_negocio
    FOREIGN KEY (codigo_qr) REFERENCES negocios (codigo_qr)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Tabla: slugs (global para personas y negocios)
--  - slug único global; histórico con is_activo
--  - tipo: 'persona' | 'negocio'
--  - codigo_qr: identifica el dueño (validación de existencia por app)
-- ------------------------------------------------------------
CREATE TABLE slugs (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug            VARCHAR(160) NOT NULL,   -- minúsculas, sin tildes/espacios
  tipo            ENUM('persona','negocio') NOT NULL,
  codigo_qr       CHAR(6) NOT NULL,
  is_activo       TINYINT(1) NOT NULL DEFAULT 1,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_slug (slug),
  KEY ix_slug_tipo_codigo_activo (tipo, codigo_qr, is_activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Tabla: visitas (analítica básica)
-- ------------------------------------------------------------
CREATE TABLE visitas (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tipo            ENUM('persona','negocio') NOT NULL,
  codigo_qr       CHAR(6) NOT NULL,
  visit_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ip_hash         VARCHAR(128) NULL,  -- hash anónimo (SHA-256 recomendado)
  user_agent      VARCHAR(255) NULL,
  referrer        VARCHAR(512) NULL,
  PRIMARY KEY (id),
  KEY ix_visitas_target_time (tipo, codigo_qr, visit_at),
  KEY ix_visitas_ip_time (ip_hash, visit_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Seed opcional (quitar comentario y reemplazar hash)
-- ------------------------------------------------------------
-- INSERT INTO admin_usuarios (correo, password_hash, nombre)
-- VALUES ('admin@peruqr.test', '$2y$10$reemplaza_este_hash_bcrypt', 'Admin');

-- ------------------------------------------------------------
-- Notas:
-- 1) Los límites "máx. 6 productos" y "máx. 3 promos" se manejan en la app.
--    Aquí se valida solo el rango de "orden".
-- 2) 'slugs' mantiene histórico: un codigo_qr puede tener muchos slugs pero solo 1 activo.
--    Al cambiar el slug, desactiva el anterior (is_activo=0) y crea el nuevo (is_activo=1).
--    La app debe emitir 301 desde el slug antiguo al activo, y 301 desde /{codigo_qr}/ al slug activo si existe.
-- 3) Los archivos de PERSONAS se leerán por convención desde /media/personas/{codigo_qr}/
--    y NEGOCIOS desde /media/negocios/{codigo_qr}/
-- 4) Para NEGOCIOS, las FK están por codigo_qr (más simple para tu flujo).