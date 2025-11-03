<?php
// Sistema de autenticación
session_start();

require_once 'config.php';

// Función helper para URLs (si no existe)
if (!function_exists('url')) {
    function url($path = '') {
        require_once __DIR__ . '/config.php';
        return getBaseUrl() . ltrim($path, '/');
    }
}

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
        // Limpiar cualquier output antes de redirigir
        if (ob_get_level()) {
            ob_end_clean();
        }
        header('Location: ' . url('admin'));
        exit;
    }
}

// Requerir login (redirige si no está logueado)
function requireLogin() {
    if (!isLoggedIn()) {
        // Limpiar cualquier output antes de redirigir
        if (ob_get_level()) {
            ob_end_clean();
        }
        header('Location: ' . url('login'));
        exit;
    }
}

// Iniciar sesión (primera etapa - sin 2FA)
function login($username, $password) {
    $pdo = getDBConnection();
    try {
        $stmt = $pdo->prepare("SELECT id, username, password, nombre, activo, tipo, two_factor_enabled, two_factor_secret FROM usuarios WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
    } catch (PDOException $e) {
        // Si las columnas 2FA no existen, obtener sin ellas
        $stmt = $pdo->prepare("SELECT id, username, password, nombre, activo, tipo FROM usuarios WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
    }
    
    if ($user && $user['activo'] == 1 && password_verify($password, $user['password'])) {
        // Si tiene 2FA habilitado, requerir código
        if (isset($user['two_factor_enabled']) && $user['two_factor_enabled'] == 1 && !empty($user['two_factor_secret'])) {
            // Guardar en sesión temporal para verificación 2FA
            $_SESSION['login_user_id'] = $user['id'];
            $_SESSION['login_username'] = $user['username'];
            $_SESSION['login_pending'] = true;
            return '2FA_REQUIRED';
        }
        
        // Login completo sin 2FA
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['nombre'] = $user['nombre'] ?? $user['username'];
        
        if (isset($user['tipo'])) {
            $_SESSION['user_tipo'] = $user['tipo'];
        }
        
        $stmt = $pdo->prepare("UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = ?");
        $stmt->execute([$user['id']]);
        
        return true;
    }
    
    return false;
}

// Verificar código 2FA y completar login
function verificar2FA($code) {
    if (!isset($_SESSION['login_pending']) || !$_SESSION['login_pending']) {
        return false;
    }
    
    $pdo = getDBConnection();
    try {
        $stmt = $pdo->prepare("SELECT id, username, nombre, tipo, two_factor_secret FROM usuarios WHERE id = ?");
        $stmt->execute([$_SESSION['login_user_id']]);
        $user = $stmt->fetch();
    } catch (PDOException $e) {
        return false;
    }
    
    if (!$user || empty($user['two_factor_secret'])) {
        return false;
    }
    
    require_once 'config.php';
    if (verificarCodigoTOTP($user['two_factor_secret'], $code)) {
        // Login completo
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['nombre'] = $user['nombre'] ?? $user['username'];
        
        if (isset($user['tipo'])) {
            $_SESSION['user_tipo'] = $user['tipo'];
        }
        
        // Limpiar sesión temporal
        unset($_SESSION['login_user_id'], $_SESSION['login_username'], $_SESSION['login_pending']);
        
        // Actualizar último acceso
        $stmt = $pdo->prepare("UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = ?");
        $stmt->execute([$user['id']]);
        
        return true;
    }
    
    return false;
}

// Cerrar sesión
function logout() {
    // Limpiar cualquier output antes de redirigir
    if (ob_get_level()) {
        ob_end_clean();
    }
    session_destroy();
    header('Location: ' . url('login'));
    exit;
}
?>

