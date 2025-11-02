<?php
// Configuración de la base de datos
define('DB_HOST', 'localhost');
define('DB_NAME', 'ventas_dinamarca');
define('DB_USER', 'root');
define('DB_PASS', '');

// Establecer conexión con la base de datos
function getDBConnection() {
    try {
        $pdo = new PDO(
            "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]
        );
        return $pdo;
    } catch (PDOException $e) {
        die("Error de conexión: " . $e->getMessage());
    }
}

// Estados posibles de los productos
define('ESTADO_DISPONIBLE', 'disponible');
define('ESTADO_RESERVADO', 'reservado');
define('ESTADO_VENDIDO', 'vendido');

// Clave secreta para acceder al panel de administración
// Cambia esto por una clave segura y única
define('ADMIN_KEY', 'dinamarca2024_secreta');
?>

