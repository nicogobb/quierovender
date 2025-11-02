<?php
/**
 * Script para crear nuevos usuarios
 * Ejecutar desde línea de comandos o navegador (proteger en producción)
 */
require_once __DIR__ . '/../config/config.php';

// Solo permitir ejecución desde CLI o con clave especial para web
$allowWeb = false; // Cambiar a true si quieres usar desde navegador

if (!$allowWeb && php_sapi_name() !== 'cli') {
    die('Este script solo puede ejecutarse desde línea de comandos');
}

function createUser($username, $password, $nombre = '', $email = '') {
    $pdo = getDBConnection();
    
    // Verificar si el usuario ya existe
    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
        return ['success' => false, 'message' => 'El usuario ya existe'];
    }
    
    // Crear hash de contraseña
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    
    // Insertar usuario
    $stmt = $pdo->prepare("INSERT INTO usuarios (username, password, nombre, email) VALUES (?, ?, ?, ?)");
    if ($stmt->execute([$username, $passwordHash, $nombre, $email])) {
        return ['success' => true, 'message' => 'Usuario creado exitosamente'];
    } else {
        return ['success' => false, 'message' => 'Error al crear el usuario'];
    }
}

// Si se ejecuta desde CLI
if (php_sapi_name() === 'cli') {
    if ($argc < 3) {
        echo "Uso: php create_user.php <username> <password> [nombre] [email]\n";
        echo "Ejemplo: php create_user.php juan juan123 \"Juan Pérez\" juan@email.com\n";
        exit(1);
    }
    
    $username = $argv[1];
    $password = $argv[2];
    $nombre = $argv[3] ?? '';
    $email = $argv[4] ?? '';
    
    $result = createUser($username, $password, $nombre, $email);
    echo $result['message'] . "\n";
    exit($result['success'] ? 0 : 1);
}

// Si se ejecuta desde navegador (si está habilitado)
if ($allowWeb && isset($_POST['username']) && isset($_POST['password'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $nombre = $_POST['nombre'] ?? '';
    $email = $_POST['email'] ?? '';
    
    $result = createUser($username, $password, $nombre, $email);
    echo json_encode($result);
    exit;
}
?>

