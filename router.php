<?php
/**
 * Router para el servidor built-in de PHP
 * Este archivo permite URLs sin extensión .php
 */

// Obtener la ruta solicitada
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

// Si la ruta es para un archivo estático (CSS, JS, imágenes, etc.), servirlo normalmente
if (preg_match('/\.(css|js|png|jpg|jpeg|gif|svg|ico|woff|woff2|ttf|eot)$/i', $uri)) {
    return false;
}

// Si la ruta es para un directorio de assets o config, servirlo normalmente
if (preg_match('#^/(assets|config|scripts|sql)/#', $uri)) {
    return false;
}

// Si es un archivo que existe físicamente, servirlo normalmente
if ($uri !== '/' && file_exists(__DIR__ . $uri)) {
    return false;
}

// Si la ruta termina con /, quitar el slash final
$uri = rtrim($uri, '/');

// Si la URI está vacía o es solo "/", mostrar index.php
if ($uri === '' || $uri === '/') {
    $uri = '/index';
}

// Quitar el slash inicial si existe
$uri = ltrim($uri, '/');

// Lista de archivos PHP disponibles sin extensión
$routes = [
    'index' => 'index.php',
    'admin' => 'admin.php',
    'login' => 'login.php',
    'register' => 'register.php',
    'logout' => 'logout.php',
    'forgot-password' => 'forgot-password.php',
    'reset-password' => 'reset-password.php',
];

// Si la ruta está en la lista, servir el archivo PHP
if (isset($routes[$uri])) {
    $_SERVER['SCRIPT_NAME'] = '/' . $routes[$uri];
    $_SERVER['PHP_SELF'] = '/' . $routes[$uri];
    require __DIR__ . '/' . $routes[$uri];
    return true;
}

// Verificar si la ruta es un slug de tienda (antes de buscar archivos .php)
// Solo si no contiene caracteres especiales de archivo y no es un archivo existente
if (!empty($uri) && preg_match('/^[a-z0-9-]+$/i', $uri) && !file_exists(__DIR__ . '/' . $uri . '.php')) {
    // Intentar verificar si existe una tienda con ese slug
    try {
        require_once __DIR__ . '/config/config.php';
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT id FROM tiendas WHERE slug = ? AND activa = 1 LIMIT 1");
        $stmt->execute([$uri]);
        if ($stmt->fetch()) {
            // Es un slug de tienda válido
            $_GET['slug'] = $uri;
            $_SERVER['SCRIPT_NAME'] = '/tienda.php';
            $_SERVER['PHP_SELF'] = '/tienda.php';
            require __DIR__ . '/tienda.php';
            return true;
        } else {
            // Es un slug que parece válido pero no existe la tienda
            http_response_code(404);
            $_GET['slug'] = $uri;
            require __DIR__ . '/404-tienda.php';
            return true;
        }
    } catch (Exception $e) {
        // Si hay error, continuar con el flujo normal
    }
}

// Si el archivo .php existe, servirlo
if (file_exists(__DIR__ . '/' . $uri . '.php')) {
    $_SERVER['SCRIPT_NAME'] = '/' . $uri . '.php';
    $_SERVER['PHP_SELF'] = '/' . $uri . '.php';
    require __DIR__ . '/' . $uri . '.php';
    return true;
}

// Si no se encuentra nada, mostrar 404 genérico
http_response_code(404);
echo "<!DOCTYPE html><html lang='es'><head><meta charset='UTF-8'><title>404 - Página no encontrada</title></head><body style='font-family: system-ui, sans-serif; text-align: center; padding: 60px 20px;'><h1>404 - Página no encontrada</h1><p>La página que buscas no existe.</p><a href='/index' style='color: #000; text-decoration: underline;'>Volver al inicio</a></body></html>";
return true;

