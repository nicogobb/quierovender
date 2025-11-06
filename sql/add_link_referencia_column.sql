-- Script para agregar columna link_referencia a la tabla productos
-- Ejecuta este script si la columna no existe en tu base de datos
-- Fecha: 2024
-- Descripción: Agrega un campo opcional para almacenar un link de referencia
--              donde se vende el mismo producto para comparar precios

USE quierovender;

-- Verificar y agregar columna link_referencia
SET @column_exists = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = 'quierovender' 
    AND TABLE_NAME = 'productos' 
    AND COLUMN_NAME = 'link_referencia'
);

SET @sql = IF(@column_exists = 0,
    'ALTER TABLE productos ADD COLUMN link_referencia VARCHAR(500) DEFAULT NULL COMMENT ''Link de referencia para comparar precios del mismo producto en otro sitio''',
    'SELECT "Columna link_referencia ya existe" AS mensaje'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SELECT 'Columna link_referencia agregada correctamente' AS resultado;

