<?php
// Activar output buffering para evitar errores de headers
if (!ob_get_level()) {
    ob_start();
}

require_once 'config/config.php';
require_once 'config/auth.php';

logout();
?>

