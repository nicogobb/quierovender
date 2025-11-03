<?php
/**
 * Archivo temporal para depurar problemas de redirección
 * Eliminar después de resolver el problema
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/config.php';

echo "<h1>Debug de Redirección</h1>";
echo "<h2>Información del Servidor:</h2>";
echo "<pre>";
echo "SCRIPT_NAME: " . ($_SERVER['SCRIPT_NAME'] ?? 'NO DEFINIDO') . "\n";
echo "REQUEST_URI: " . ($_SERVER['REQUEST_URI'] ?? 'NO DEFINIDO') . "\n";
echo "HTTP_HOST: " . ($_SERVER['HTTP_HOST'] ?? 'NO DEFINIDO') . "\n";
echo "SERVER_NAME: " . ($_SERVER['SERVER_NAME'] ?? 'NO DEFINIDO') . "\n";
echo "PHP_SELF: " . ($_SERVER['PHP_SELF'] ?? 'NO DEFINIDO') . "\n";
echo "</pre>";

echo "<h2>Función getBaseUrl():</h2>";
echo "<pre>";
$baseUrl = getBaseUrl();
echo "Base URL: " . $baseUrl . "\n";
echo "</pre>";

echo "<h2>Función url():</h2>";
echo "<pre>";
echo "url('admin'): " . url('admin') . "\n";
echo "url('login'): " . url('login') . "\n";
echo "</pre>";

echo "<h2>Pruebas de Redirección:</h2>";
echo "<p><a href='" . url('admin') . "'>Probar redirección a /admin</a></p>";
echo "<p><a href='" . url('login') . "'>Probar redirección a /login</a></p>";

echo "<h2>Archivos PHP:</h2>";
echo "<pre>";
$files = ['admin.php', 'login.php', 'register.php', 'logout.php'];
foreach ($files as $file) {
    $exists = file_exists(__DIR__ . '/' . $file);
    echo "$file: " . ($exists ? "✓ Existe" : "✗ No existe") . "\n";
}
echo "</pre>";
?>

