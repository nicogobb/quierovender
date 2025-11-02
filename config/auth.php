<?php
// Sistema de autenticación
session_start();

require_once 'config.php';

// Verificar si el usuario está logueado
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

// Obtener información del usuario actual
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT id, username, nombre, email FROM usuarios WHERE id = ? AND activo = 1");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

// Requerir login (redirige si no está logueado)
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

// Iniciar sesión
function login($username, $password) {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT id, username, password, nombre, activo FROM usuarios WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if ($user && $user['activo'] == 1 && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['nombre'] = $user['nombre'] ?? $user['username'];
        
        // Actualizar último acceso
        $stmt = $pdo->prepare("UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = ?");
        $stmt->execute([$user['id']]);
        
        return true;
    }
    
    return false;
}

// Cerrar sesión
function logout() {
    session_destroy();
    header('Location: login.php');
    exit;
}
?>

