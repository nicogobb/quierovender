-- Script para agregar columnas de 2FA a la tabla usuarios
-- Ejecuta este script si las columnas no existen en tu base de datos

USE quierovender;

-- Verificar y agregar columna two_factor_secret
SET @column_exists = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = 'quierovender' 
    AND TABLE_NAME = 'usuarios' 
    AND COLUMN_NAME = 'two_factor_secret'
);

SET @sql = IF(@column_exists = 0,
    'ALTER TABLE usuarios ADD COLUMN two_factor_secret VARCHAR(255) NULL',
    'SELECT "Columna two_factor_secret ya existe" AS mensaje'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Verificar y agregar columna two_factor_enabled
SET @column_exists = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = 'quierovender' 
    AND TABLE_NAME = 'usuarios' 
    AND COLUMN_NAME = 'two_factor_enabled'
);

SET @sql = IF(@column_exists = 0,
    'ALTER TABLE usuarios ADD COLUMN two_factor_enabled TINYINT(1) DEFAULT 0',
    'SELECT "Columna two_factor_enabled ya existe" AS mensaje'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SELECT 'Columnas de 2FA agregadas correctamente' AS resultado;

