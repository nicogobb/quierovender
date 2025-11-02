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
    try {
        $stmt = $pdo->prepare("SELECT id, username, nombre, email, telefono, tipo FROM usuarios WHERE id = ? AND activo = 1");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        
        // Guardar tipo en sesión si existe
        if ($user && isset($user['tipo'])) {
            $_SESSION['user_tipo'] = $user['tipo'];
        }
        
        return $user;
    } catch (PDOException $e) {
        // Si alguna columna no existe aún, intentar sin ella
        try {
            $stmt = $pdo->prepare("SELECT id, username, nombre, email, tipo FROM usuarios WHERE id = ? AND activo = 1");
            $stmt->execute([$_SESSION['user_id']]);
            return $stmt->fetch();
        } catch (PDOException $e2) {
            $stmt = $pdo->prepare("SELECT id, username, nombre, email FROM usuarios WHERE id = ? AND activo = 1");
            $stmt->execute([$_SESSION['user_id']]);
            return $stmt->fetch();
        }
    }
}

// Verificar si el usuario es administrador
function isAdmin() {
    if (!isLoggedIn()) {
        return false;
    }
    
    // Primero verificar en sesión
    if (isset($_SESSION['user_tipo']) && $_SESSION['user_tipo'] === 'admin') {
        return true;
    }
    
    // Si no está en sesión, obtener del usuario actual
    $user = getCurrentUser();
    return $user && isset($user['tipo']) && $user['tipo'] === 'admin';
}

// Requerir que el usuario sea administrador
function requireAdmin() {
    if (!isAdmin()) {
        header('Location: admin');
        exit;
    }
}

// Requerir login (redirige si no está logueado)
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login');
        exit;
    }
}

// Iniciar sesión
function login($username, $password) {
    $pdo = getDBConnection();
    // Intentar obtener tipo, si no existe la columna, solo obtener campos básicos
    $stmt = $pdo->prepare("SELECT id, username, password, nombre, activo, tipo FROM usuarios WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    // Si no obtuvo tipo, intentar sin el campo tipo (compatibilidad con bases antiguas)
    if ($user && !isset($user['tipo'])) {
        // La columna tipo no existe, eso está bien
    }
    
    if ($user && $user['activo'] == 1 && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['nombre'] = $user['nombre'] ?? $user['username'];
        
        // Guardar tipo en sesión si existe
        if (isset($user['tipo'])) {
            $_SESSION['user_tipo'] = $user['tipo'];
        }
        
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
    header('Location: login');
    exit;
}
?>

