-- Base de datos para productos en venta
CREATE DATABASE IF NOT EXISTS ventas_dinamarca CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE ventas_dinamarca;

-- Tabla de productos
CREATE TABLE IF NOT EXISTS productos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(255) NOT NULL,
    descripcion TEXT,
    precio DECIMAL(10, 2) NOT NULL,
    imagen VARCHAR(255),
    estado ENUM('disponible', 'reservado', 'vendido') DEFAULT 'disponible',
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de usuarios para autenticación
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nombre VARCHAR(100),
    email VARCHAR(100),
    tipo ENUM('admin', 'tienda') DEFAULT 'tienda',
    activo TINYINT(1) DEFAULT 1,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ultimo_acceso TIMESTAMP NULL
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

-- Insertar algunos productos de ejemplo
INSERT INTO productos (nombre, descripcion, precio, estado) VALUES
('Sofá 3 plazas', 'Sofá cómodo en buen estado, color gris', 15000.00, 'disponible'),
('Mesa de comedor', 'Mesa de madera para 6 personas', 8000.00, 'disponible'),
('Televisor LED 32 pulgadas', 'Smart TV en excelente estado', 25000.00, 'disponible'),
('Refrigerador', 'Heladera no frost, 300 litros', 35000.00, 'reservado'),
('Librero de madera', 'Estantería con 5 niveles', 5000.00, 'disponible');

