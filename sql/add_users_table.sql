-- Script para agregar la tabla de usuarios a una base de datos existente
-- Ejecuta este archivo si ya tienes la base de datos creada pero falta la tabla usuarios

USE ventas_dinamarca;

-- Tabla de usuarios para autenticación
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nombre VARCHAR(100),
    email VARCHAR(100),
    activo TINYINT(1) DEFAULT 1,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ultimo_acceso TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insertar usuario administrador por defecto
-- Usuario: admin
-- Contraseña: admin123 (cambiar después del primer login)
INSERT IGNORE INTO usuarios (username, password, nombre, email) VALUES
('admin', '$2y$12$hqAkfElw9gGos9KbMI0H8exIL4Xk0/l2CH0Ni3MIj6Lnm4prv7aWW', 'Administrador', 'admin@ventas.com');

