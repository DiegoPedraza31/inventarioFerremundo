-- Base de datos de Ferremundo. La app la crea sola la primera vez,
-- pero puedes ejecutar este archivo a mano en phpMyAdmin si prefieres.
CREATE DATABASE IF NOT EXISTS ferremundo CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci;
USE ferremundo;

CREATE TABLE IF NOT EXISTS productos (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  codigo      VARCHAR(64)   NOT NULL,
  nombre      VARCHAR(200)  NOT NULL,
  categoria   VARCHAR(100)  NOT NULL DEFAULT '',
  descripcion TEXT          NULL,
  precio      DECIMAL(14,2) NOT NULL DEFAULT 0,
  stock       INT           NOT NULL DEFAULT 0,
  creado      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uk_codigo (codigo),
  KEY idx_nombre (nombre),
  KEY idx_categoria (categoria)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

-- Historial de entradas, salidas y ajustes de stock
CREATE TABLE IF NOT EXISTS movimientos (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  producto_id INT UNSIGNED  NULL,
  codigo      VARCHAR(64)   NOT NULL,
  nombre      VARCHAR(200)  NOT NULL,
  tipo        ENUM('entrada','salida','ajuste') NOT NULL,
  cantidad    INT           NOT NULL,
  stock_final INT           NOT NULL,
  fecha       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_tipo_fecha (tipo, fecha),
  CONSTRAINT fk_mov_producto FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

-- Categorías de productos (el nombre es único sin distinguir mayúsculas ni tildes)
CREATE TABLE IF NOT EXISTS categorias (
  id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre  VARCHAR(100) NOT NULL,
  creado  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uk_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;
