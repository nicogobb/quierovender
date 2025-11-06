-- Base de datos para QuieroVender - Plataforma de venta de productos
CREATE DATABASE IF NOT EXISTS quierovender CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE quierovender;

-- Tabla de usuarios para autenticación
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nombre VARCHAR(100),
    email VARCHAR(100),
    telefono VARCHAR(20),
    tipo ENUM('admin', 'tienda') DEFAULT 'tienda',
    activo TINYINT(1) DEFAULT 1,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ultimo_acceso TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de tiendas
CREATE TABLE IF NOT EXISTS tiendas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL UNIQUE,
    descripcion TEXT,
    usuario_id INT NOT NULL,
    tema VARCHAR(50) DEFAULT 'azul',
    activa TINYINT(1) DEFAULT 1,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    INDEX idx_slug (slug),
    INDEX idx_usuario (usuario_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de productos
CREATE TABLE IF NOT EXISTS productos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(255) NOT NULL,
    descripcion TEXT,
    precio DECIMAL(10, 2) NOT NULL,
    imagen VARCHAR(255),
    estado ENUM('disponible', 'reservado', 'vendido') DEFAULT 'disponible',
    link_referencia VARCHAR(500) DEFAULT NULL COMMENT 'Link de referencia para comparar precios del mismo producto en otro sitio',
    tienda_id INT NOT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tienda_id) REFERENCES tiendas(id) ON DELETE CASCADE,
    INDEX idx_tienda (tienda_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insertar usuario administrador por defecto
-- Usuario: admin
-- Contraseña: admin123 (cambiar después del primer login)
-- Hash generado con password_hash('admin123', PASSWORD_DEFAULT)
INSERT INTO usuarios (username, password, nombre, email, tipo) VALUES
('admin', '$2y$12$hqAkfElw9gGos9KbMI0H8exIL4Xk0/l2CH0Ni3MIj6Lnm4prv7aWW', 'Administrador', 'admin@ventas.com', 'admin')
ON DUPLICATE KEY UPDATE username=username;

-- Insertar usuario de tienda por defecto
-- Usuario: tienda
-- Contraseña: tienda123 (cambiar después del primer login)
-- Hash generado con password_hash('tienda123', PASSWORD_DEFAULT)
INSERT INTO usuarios (username, password, nombre, email, tipo) VALUES
('tienda', '$2y$12$psbi.1gf5sofPCejHFkDVegCyJXk2LB/4oizhEgCsAWkwOorrqeRK', 'Usuario Tienda', 'tienda@ventas.com', 'tienda')
ON DUPLICATE KEY UPDATE username=username;

-- Crear tienda para el usuario de ejemplo
-- Nota: Se necesita obtener el ID del usuario 'tienda' primero
SET @tienda_user_id = (SELECT id FROM usuarios WHERE username = 'tienda' LIMIT 1);
INSERT INTO tiendas (nombre, slug, descripcion, usuario_id) VALUES
('Mi Tienda', 'mi-tienda', 'Tienda de ejemplo para productos en venta', @tienda_user_id)
ON DUPLICATE KEY UPDATE nombre=nombre;

-- Tabla para imágenes múltiples de productos (galería)
CREATE TABLE IF NOT EXISTS producto_imagenes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    producto_id INT NOT NULL,
    ruta VARCHAR(255) NOT NULL,
    orden INT DEFAULT 0,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE CASCADE,
    INDEX idx_producto (producto_id),
    INDEX idx_orden (orden)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de notificaciones
CREATE TABLE IF NOT EXISTS notificaciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    titulo VARCHAR(255) NOT NULL,
    mensaje TEXT,
    tipo ENUM('info', 'success', 'warning', 'error') DEFAULT 'info',
    leida TINYINT(1) DEFAULT 0,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    INDEX idx_usuario (usuario_id),
    INDEX idx_leida (leida)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla para tokens de recuperación de contraseña
CREATE TABLE IF NOT EXISTS password_reset_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    token VARCHAR(255) NOT NULL UNIQUE,
    expira TIMESTAMP NOT NULL,
    usado TINYINT(1) DEFAULT 0,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    INDEX idx_token (token),
    INDEX idx_usuario (usuario_id),
    INDEX idx_expirado (expira, usado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Agregar campos para 2FA a usuarios
-- Nota: Si las columnas ya existen, este script fallará, pero puedes ejecutar solo estos ALTER si es necesario
ALTER TABLE usuarios 
ADD COLUMN two_factor_secret VARCHAR(255) NULL,
ADD COLUMN two_factor_enabled TINYINT(1) DEFAULT 0;

-- Insertar algunos productos de ejemplo (asociados a la tienda)
SET @tienda_id = (SELECT id FROM tiendas WHERE slug = 'mi-tienda' LIMIT 1);
INSERT INTO productos (nombre, descripcion, precio, estado, tienda_id) VALUES
('Sofá 3 plazas', 'Sofá cómodo en buen estado, color gris', 15000.00, 'disponible', @tienda_id),
('Mesa de comedor', 'Mesa de madera para 6 personas', 8000.00, 'disponible', @tienda_id),
('Televisor LED 32 pulgadas', 'Smart TV en excelente estado', 25000.00, 'disponible', @tienda_id),
('Refrigerador', 'Heladera no frost, 300 litros', 35000.00, 'reservado', @tienda_id),
('Librero de madera', 'Estantería con 5 niveles', 5000.00, 'disponible', @tienda_id);

