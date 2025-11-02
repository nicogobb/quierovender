-- Script para agregar el campo 'tipo' a la tabla usuarios
-- Ejecuta este archivo si ya tienes la base de datos creada

USE ventas_dinamarca;

-- Agregar campo tipo a la tabla usuarios
ALTER TABLE usuarios 
ADD COLUMN IF NOT EXISTS tipo ENUM('admin', 'tienda') DEFAULT 'tienda' AFTER email;

-- Actualizar usuario admin existente si no tiene tipo
UPDATE usuarios SET tipo = 'admin' WHERE username = 'admin' AND tipo IS NULL;

