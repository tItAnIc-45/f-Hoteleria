-- Base de datos de Terral. Importar en phpMyAdmin (pestaña "Importar").
-- Crea la base, las 6 tablas y los datos de ejemplo del sitio.
-- El primer administrador se crea en http://localhost/terral/auth/instalar.php

CREATE DATABASE IF NOT EXISTS terral CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE terral;

CREATE TABLE IF NOT EXISTS usuarios (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre        VARCHAR(100) NOT NULL,
  correo        VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  rol           ENUM('admin','staff','huesped') NOT NULL DEFAULT 'huesped',
  activo        TINYINT(1) NOT NULL DEFAULT 1,
  creado_en     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS estancias (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre       VARCHAR(100) NOT NULL,
  ubicacion    VARCHAR(150) NOT NULL,
  descripcion  TEXT NULL,
  precio_noche DECIMAL(10,2) NOT NULL,
  capacidad    TINYINT UNSIGNED NOT NULL DEFAULT 4,
  imagen       VARCHAR(60) NULL,
  activa       TINYINT(1) NOT NULL DEFAULT 1,
  creado_en    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS habitaciones (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  estancia_id  INT UNSIGNED NOT NULL,
  nombre       VARCHAR(100) NOT NULL,
  descripcion  TEXT NULL,
  m2           SMALLINT UNSIGNED NULL,
  cama         VARCHAR(60) NULL,
  capacidad    TINYINT UNSIGNED NOT NULL DEFAULT 2,
  precio_noche DECIMAL(10,2) NOT NULL,
  imagen       VARCHAR(60) NULL,
  activa       TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (estancia_id) REFERENCES estancias(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS experiencias (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre         VARCHAR(100) NOT NULL,
  precio_persona DECIMAL(10,2) NOT NULL,
  activa         TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reservas (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  estancia_id  INT UNSIGNED NOT NULL,
  habitacion_id INT UNSIGNED NULL,
  usuario_id   INT UNSIGNED NULL,
  nombre       VARCHAR(100) NOT NULL,
  correo       VARCHAR(150) NOT NULL,
  telefono     VARCHAR(25) NULL,
  llegada      DATE NOT NULL,
  salida       DATE NOT NULL,
  noches       SMALLINT UNSIGNED NOT NULL,
  huespedes    TINYINT UNSIGNED NOT NULL,
  experiencias TEXT NULL,                     -- JSON: [{id,nombre,precio_persona}]
  total        DECIMAL(10,2) NOT NULL,
  estado       ENUM('pendiente','confirmada','cancelada') NOT NULL DEFAULT 'pendiente',
  creado_en    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (estado),
  INDEX (llegada),
  FOREIGN KEY (estancia_id) REFERENCES estancias(id) ON DELETE RESTRICT,
  FOREIGN KEY (habitacion_id) REFERENCES habitaciones(id) ON DELETE SET NULL,
  FOREIGN KEY (usuario_id)  REFERENCES usuarios(id)  ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS suscriptores (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  correo    VARCHAR(150) NOT NULL UNIQUE,
  activo    TINYINT(1) NOT NULL DEFAULT 1,
  creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------- Datos de ejemplo (los mismos del sitio) ----------
-- Si ya importaste una versión anterior, ejecuta sql/migracion-habitacion.sql en vez de reimportar.
-- Los ids 1, 2 y 3 coinciden con el índice del <select id="lugar"> + 1.
INSERT INTO estancias (id, nombre, ubicacion, descripcion, precio_noche, capacidad, imagen) VALUES
 (1, 'Refugio Cumbaza',  'Tarapoto, San Martín',       'Sombra de palmeras y una piscina larga al borde del bosque.', 140, 4, 'piscina'),
 (2, 'Quinta Urubamba',  'Valle Sagrado, Cusco',       'Ventanales abiertos a las laderas y tardes de luz dorada.',   210, 4, 'terrazas'),
 (3, 'Casona Sillar',    'Centro histórico, Arequipa', 'Madera, sofás hondos y una chimenea en el centro del salón.', 125, 3, 'salon');

-- Los ids de las habitaciones (1 a 6) siguen este orden y coinciden con `cuartos` en src/main.js.
INSERT INTO habitaciones (estancia_id, nombre, descripcion, m2, cama, capacidad, precio_noche, imagen) VALUES
 (1, 'Cabaña Palmera',    'Terraza privada con vista a la piscina larga.',       32, 'King',              2, 140, 'piscina'),
 (1, 'Suite Bosque',      'Sala aparte y ventanales al bosque.',                 48, 'King + sofá cama',  4, 190, 'techos'),
 (2, 'Habitación Ladera', 'Ventanales abiertos a las terrazas del valle.',       30, 'Queen',             2, 210, 'terrazas'),
 (2, 'Casa Quinta',       'Casa completa con cocina y jardín propio.',           70, '2 King',            4, 320, 'techos'),
 (3, 'Doble Sillar',      'Muros de piedra volcánica y luz cálida.',             26, 'Queen',             2, 125, 'pasillo'),
 (3, 'Suite Chimenea',    'Chimenea propia y balcón al patio.',                  44, 'King',              3, 185, 'salon');

INSERT INTO experiencias (id, nombre, precio_persona) VALUES
 (1, 'Mesa de mercado',    35),
 (2, 'Caminata con guía',  50),
 (3, 'Bosque temprano',    25);
