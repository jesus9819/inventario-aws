-- ============================================
-- Proyecto Final AWS - Inventario de Productos
-- Script de creación de base, tabla, usuario y datos
-- Ejecutar en mysql-server con: sudo mysql < inventario.sql
-- (reemplazar CAMBIA_ESTA_CLAVE por una clave propia SOLO en el servidor)
-- ============================================

CREATE DATABASE IF NOT EXISTS inventario_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE inventario_db;

CREATE TABLE IF NOT EXISTS productos (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  codigo          VARCHAR(20)   NOT NULL UNIQUE,
  nombre          VARCHAR(100)  NOT NULL,
  categoria       VARCHAR(50)   NOT NULL,
  precio          DECIMAL(10,2) NOT NULL CHECK (precio >= 0),
  cantidad        INT           NOT NULL DEFAULT 0 CHECK (cantidad >= 0),
  creado_por      VARCHAR(50)   NULL,   -- servidor PHP que creó el registro
  modificado_por  VARCHAR(50)   NULL,   -- último servidor PHP que lo editó
  creado_en       TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
  actualizado_en  TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Usuario de la aplicación: solo puede conectarse desde la VPC (172.31.x.x)
CREATE USER IF NOT EXISTS 'inventario_app'@'172.31.%' IDENTIFIED BY 'CAMBIA_ESTA_CLAVE';

-- Solo los permisos que la app necesita, solo sobre su base
GRANT SELECT, INSERT, UPDATE, DELETE ON inventario_db.* TO 'inventario_app'@'172.31.%';
FLUSH PRIVILEGES;

-- Datos de ejemplo
INSERT INTO productos (codigo, nombre, categoria, precio, cantidad, creado_por) VALUES
('P-001', 'Teclado mecánico',    'Periféricos',    185000.00, 15, 'script-sql'),
('P-002', 'Mouse inalámbrico',   'Periféricos',     65000.00, 40, 'script-sql'),
('P-003', 'Monitor 24 pulgadas', 'Pantallas',      720000.00,  8, 'script-sql'),
('P-004', 'Disco SSD 1 TB',      'Almacenamiento', 310000.00, 22, 'script-sql'),
('P-005', 'Memoria RAM 16 GB',   'Componentes',    240000.00, 18, 'script-sql');
