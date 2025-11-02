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
    'logout' => 'logout.php',
];

// Si la ruta está en la lista, servir el archivo PHP
if (isset($routes[$uri])) {
    $_SERVER['SCRIPT_NAME'] = '/' . $routes[$uri];
    $_SERVER['PHP_SELF'] = '/' . $routes[$uri];
    require __DIR__ . '/' . $routes[$uri];
    return true;
}

// Si el archivo .php existe, servirlo
if (file_exists(__DIR__ . '/' . $uri . '.php')) {
    $_SERVER['SCRIPT_NAME'] = '/' . $uri . '.php';
    $_SERVER['PHP_SELF'] = '/' . $uri . '.php';
    require __DIR__ . '/' . $uri . '.php';
    return true;
}

// Si no se encuentra nada, mostrar 404
http_response_code(404);
echo "<h1>404 - Página no encontrada</h1>";
echo "<p>La página que buscas no existe.</p>";
echo "<a href='/index'>Volver al inicio</a>";
return true;

