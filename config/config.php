<?php
// Configuración de la base de datos
define('DB_HOST', 'localhost');
define('DB_NAME', 'quierovender');
define('DB_USER', 'root');
define('DB_PASS', '');

/**
 * Obtiene la URL base del sitio
 * Detecta automáticamente si está en subdirectorio o dominio raíz
 */
function getBaseUrl() {
    // Obtener el directorio del script actual
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
    $scriptDir = dirname($scriptName);
    
    // Normalizar separadores de directorio
    $scriptDir = str_replace('\\', '/', $scriptDir);
    
    // Si está en la raíz, devolver '/'
    if ($scriptDir === '/' || $scriptDir === '.' || $scriptDir === '') {
        return '/';
    }
    
    // Si está en un subdirectorio, devolver ese subdirectorio
    $basePath = rtrim($scriptDir, '/') . '/';
    
    // Asegurar que empiece con /
    if (strpos($basePath, '/') !== 0) {
        $basePath = '/' . $basePath;
    }
    
    return $basePath;
}

/**
 * Construye una URL absoluta para redirección
 * Funciona tanto en raíz como en subdirectorio
 */
function url($path = '') {
    $base = getBaseUrl();
    $path = trim($path, '/');
    
    // Si el path está vacío, solo devolver la base
    if (empty($path)) {
        return rtrim($base, '/') ?: '/';
    }
    
    // Construir la URL
    if ($base === '/') {
        // Estamos en la raíz
        return '/' . $path;
    } else {
        // Estamos en un subdirectorio
        return rtrim($base, '/') . '/' . $path;
    }
}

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

// Configuración de email
define('EMAIL_FROM_NAME', 'Sistema de Ventas - Dinamarca');
define('EMAIL_FROM_ADDRESS', 'noreply@ventas-dinamarca.com');
define('EMAIL_SUBJECT_PREFIX', '[Ventas Dinamarca] ');

/**
 * Genera una contraseña segura aleatoria
 * @param int $length Longitud de la contraseña (default: 12)
 * @return string Contraseña generada
 */
function generarPassword($length = 12) {
    $characters = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%&*';
    $password = '';
    $charCount = strlen($characters);
    
    for ($i = 0; $i < $length; $i++) {
        $password .= $characters[random_int(0, $charCount - 1)];
    }
    
    return $password;
}

/**
 * Genera un slug único a partir de un texto
 * @param string $text Texto a convertir en slug
 * @param PDO $pdo Conexión a la base de datos para verificar unicidad
 * @return string Slug único
 */
function generarSlug($text, $pdo = null) {
    // Convertir a minúsculas
    $slug = mb_strtolower($text, 'UTF-8');
    
    // Reemplazar caracteres especiales y acentos
    $slug = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $slug);
    
    // Reemplazar espacios y caracteres especiales con guiones
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    
    // Eliminar guiones al inicio y final
    $slug = trim($slug, '-');
    
    // Si está vacío, usar un slug por defecto
    if (empty($slug)) {
        $slug = 'tienda-' . time();
    }
    
    // Verificar si el slug ya existe y generar uno único
    if ($pdo) {
        $slugOriginal = $slug;
        $contador = 1;
        
        while (true) {
            $stmt = $pdo->prepare("SELECT id FROM tiendas WHERE slug = ?");
            $stmt->execute([$slug]);
            if (!$stmt->fetch()) {
                break; // El slug está disponible
            }
            $slug = $slugOriginal . '-' . $contador;
            $contador++;
        }
    }
    
    return $slug;
}

/**
 * Crea una tienda para un usuario tipo 'tienda'
 * @param PDO $pdo Conexión a la base de datos
 * @param int $usuarioId ID del usuario
 * @param string $nombreTienda Nombre de la tienda (opcional, usa username si no se proporciona)
 * @return int|false ID de la tienda creada o false en caso de error
 */
function crearTiendaParaUsuario($pdo, $usuarioId, $nombreTienda = null) {
    try {
        // Obtener información del usuario
        $stmt = $pdo->prepare("SELECT username, nombre FROM usuarios WHERE id = ?");
        $stmt->execute([$usuarioId]);
        $usuario = $stmt->fetch();
        
        if (!$usuario) {
            return false;
        }
        
        // Si no se proporciona nombre, usar el nombre del usuario o su username
        if (empty($nombreTienda)) {
            $nombreTienda = $usuario['nombre'] ?? $usuario['username'];
        }
        
        // Generar slug único
        $slug = generarSlug($nombreTienda, $pdo);
        
        // Crear la tienda
        $stmt = $pdo->prepare("INSERT INTO tiendas (nombre, slug, descripcion, usuario_id) VALUES (?, ?, ?, ?)");
        $descripcion = "Tienda de " . ($usuario['nombre'] ?? $usuario['username']);
        
        if ($stmt->execute([$nombreTienda, $slug, $descripcion, $usuarioId])) {
            return $pdo->lastInsertId();
        }
        
        return false;
    } catch (PDOException $e) {
        error_log("Error al crear tienda: " . $e->getMessage());
        return false;
    }
}

/**
 * Sube una imagen de producto al servidor
 * @param array $file Array $_FILES con la información del archivo
 * @param int $tiendaId ID de la tienda para crear carpeta específica
 * @param string $imagenActual Ruta de la imagen actual (si existe, para reemplazarla)
 * @return string|false Ruta relativa del archivo guardado (ej: "tienda-1/producto_xxx.jpg") o false en caso de error
 */
function subirImagenProducto($file, $tiendaId, $imagenActual = null) {
    // Validar que se haya subido un archivo
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }
    
    // Validar tipo de archivo permitido
    $tiposPermitidos = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    $tipoArchivo = $file['type'];
    
    if (!in_array($tipoArchivo, $tiposPermitidos)) {
        return false;
    }
    
    // Validar tamaño (máximo 5MB)
    $tamanoMaximo = 5 * 1024 * 1024; // 5MB en bytes
    if ($file['size'] > $tamanoMaximo) {
        return false;
    }
    
    // Obtener extensión del archivo
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    // Validar extensión
    $extensionesPermitidas = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($extension, $extensionesPermitidas)) {
        return false;
    }
    
    // Validar que se proporcione tienda_id
    if (!$tiendaId || !is_numeric($tiendaId)) {
        return false;
    }
    
    // Generar nombre único para el archivo
    $nombreArchivo = uniqid('producto_', true) . '.' . $extension;
    
    // Directorio base de imágenes
    $directorioBase = __DIR__ . '/../assets/images/';
    
    // Directorio específico de la tienda
    $directorioTienda = $directorioBase . 'tienda-' . (int)$tiendaId . '/';
    
    // Crear directorio base si no existe
    if (!file_exists($directorioBase)) {
        mkdir($directorioBase, 0755, true);
    }
    
    // Crear directorio de la tienda si no existe
    if (!file_exists($directorioTienda)) {
        mkdir($directorioTienda, 0755, true);
    }
    
    // Ruta completa del archivo destino
    $rutaDestino = $directorioTienda . $nombreArchivo;
    
    // Ruta relativa que se guardará en la BD (ej: "tienda-1/producto_xxx.jpg")
    $rutaRelativa = 'tienda-' . (int)$tiendaId . '/' . $nombreArchivo;
    
    // Mover el archivo subido
    if (move_uploaded_file($file['tmp_name'], $rutaDestino)) {
        // Si había una imagen anterior y es diferente, eliminarla
        if ($imagenActual && $imagenActual !== $rutaRelativa) {
            eliminarImagenProducto($imagenActual);
        }
        return $rutaRelativa;
    }
    
    return false;
}

/**
 * Obtiene la ruta completa de una imagen de producto
 * @param string $imagen Ruta relativa de la imagen (ej: "tienda-1/producto_xxx.jpg")
 * @return string|false Ruta completa para usar en src de img o false si no existe
 */
function getImagenProducto($imagen) {
    if (empty($imagen)) {
        return false;
    }
    
    // Si la imagen ya tiene el formato completo, retornarla
    if (strpos($imagen, 'tienda-') === 0) {
        return 'assets/images/' . $imagen;
    }
    
    // Compatibilidad con imágenes antiguas (sin carpeta de tienda)
    $rutaCompleta = __DIR__ . '/../assets/images/' . $imagen;
    if (file_exists($rutaCompleta)) {
        return 'assets/images/' . $imagen;
    }
    
    return false;
}

/**
 * Elimina una imagen de producto del servidor
 * @param string $imagen Ruta relativa de la imagen (ej: "tienda-1/producto_xxx.jpg")
 * @return bool True si se eliminó correctamente o no existía, false en caso de error
 */
function eliminarImagenProducto($imagen) {
    if (empty($imagen)) {
        return true;
    }
    
    $directorioBase = __DIR__ . '/../assets/images/';
    $rutaImagen = $directorioBase . $imagen;
    
    if (file_exists($rutaImagen)) {
        return @unlink($rutaImagen);
    }
    
    return true; // Si no existe, consideramos que ya está "eliminada"
}

/**
 * Sube múltiples imágenes para un producto
 * @param array $files Array $_FILES con múltiples archivos
 * @param int $tiendaId ID de la tienda
 * @param int $productoId ID del producto
 * @return array Array con las rutas de las imágenes subidas
 */
function subirImagenesProducto($files, $tiendaId, $productoId) {
    $imagenesSubidas = [];
    
    if (!isset($files) || empty($files['name'])) {
        return $imagenesSubidas;
    }
    
    // Normalizar array de archivos si solo hay uno
    if (!is_array($files['name'])) {
        $files = [
            'name' => [$files['name']],
            'type' => [$files['type']],
            'tmp_name' => [$files['tmp_name']],
            'error' => [$files['error']],
            'size' => [$files['size']]
        ];
    }
    
    for ($i = 0; $i < count($files['name']); $i++) {
        if ($files['error'][$i] !== UPLOAD_ERR_OK) {
            continue;
        }
        
        $file = [
            'name' => $files['name'][$i],
            'type' => $files['type'][$i],
            'tmp_name' => $files['tmp_name'][$i],
            'error' => $files['error'][$i],
            'size' => $files['size'][$i]
        ];
        
        $rutaImagen = subirImagenProducto($file, $tiendaId);
        if ($rutaImagen) {
            $imagenesSubidas[] = $rutaImagen;
        }
    }
    
    return $imagenesSubidas;
}

/**
 * Guarda imágenes en la tabla producto_imagenes
 * @param PDO $pdo Conexión a la base de datos
 * @param int $productoId ID del producto
 * @param array $rutasImagenes Array de rutas de imágenes
 * @return bool True si se guardaron correctamente
 */
function guardarImagenesProducto($pdo, $productoId, $rutasImagenes) {
    try {
        foreach ($rutasImagenes as $index => $ruta) {
            $stmt = $pdo->prepare("INSERT INTO producto_imagenes (producto_id, ruta, orden) VALUES (?, ?, ?)");
            $stmt->execute([$productoId, $ruta, $index]);
        }
        return true;
    } catch (PDOException $e) {
        error_log("Error al guardar imágenes: " . $e->getMessage());
        return false;
    }
}

/**
 * Obtiene todas las imágenes de un producto
 * @param PDO $pdo Conexión a la base de datos
 * @param int $productoId ID del producto
 * @return array Array de imágenes ordenadas
 */
function obtenerImagenesProducto($pdo, $productoId) {
    try {
        $stmt = $pdo->prepare("SELECT id, ruta, orden FROM producto_imagenes WHERE producto_id = ? ORDER BY orden ASC, id ASC");
        $stmt->execute([$productoId]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error al obtener imágenes: " . $e->getMessage());
        return [];
    }
}

/**
 * Elimina una imagen de la galería
 * @param PDO $pdo Conexión a la base de datos
 * @param int $imagenId ID de la imagen
 * @return bool True si se eliminó correctamente
 */
function eliminarImagenGaleria($pdo, $imagenId) {
    try {
        // Obtener la ruta de la imagen antes de eliminarla
        $stmt = $pdo->prepare("SELECT ruta FROM producto_imagenes WHERE id = ?");
        $stmt->execute([$imagenId]);
        $imagen = $stmt->fetch();
        
        if ($imagen) {
            // Eliminar archivo físico
            eliminarImagenProducto($imagen['ruta']);
            
            // Eliminar registro de la BD
            $stmt = $pdo->prepare("DELETE FROM producto_imagenes WHERE id = ?");
            $stmt->execute([$imagenId]);
            return true;
        }
        return false;
    } catch (PDOException $e) {
        error_log("Error al eliminar imagen de galería: " . $e->getMessage());
        return false;
    }
}

/**
 * Crea una notificación para un usuario
 * @param PDO $pdo Conexión a la base de datos
 * @param int $usuarioId ID del usuario
 * @param string $titulo Título de la notificación
 * @param string $mensaje Mensaje de la notificación
 * @param string $tipo Tipo de notificación (info, success, warning, error)
 * @return bool True si se creó correctamente
 */
function crearNotificacion($pdo, $usuarioId, $titulo, $mensaje, $tipo = 'info') {
    try {
        $stmt = $pdo->prepare("INSERT INTO notificaciones (usuario_id, titulo, mensaje, tipo) VALUES (?, ?, ?, ?)");
        return $stmt->execute([$usuarioId, $titulo, $mensaje, $tipo]);
    } catch (PDOException $e) {
        error_log("Error al crear notificación: " . $e->getMessage());
        return false;
    }
}

/**
 * Obtiene notificaciones no leídas de un usuario
 * @param PDO $pdo Conexión a la base de datos
 * @param int $usuarioId ID del usuario
 * @return array Array de notificaciones
 */
function obtenerNotificaciones($pdo, $usuarioId, $soloNoLeidas = true) {
    try {
        if ($soloNoLeidas) {
            $stmt = $pdo->prepare("SELECT * FROM notificaciones WHERE usuario_id = ? AND leida = 0 ORDER BY fecha_creacion DESC LIMIT 20");
        } else {
            $stmt = $pdo->prepare("SELECT * FROM notificaciones WHERE usuario_id = ? ORDER BY fecha_creacion DESC LIMIT 20");
        }
        $stmt->execute([$usuarioId]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error al obtener notificaciones: " . $e->getMessage());
        return [];
    }
}

/**
 * Marca una notificación como leída
 * @param PDO $pdo Conexión a la base de datos
 * @param int $notificacionId ID de la notificación
 * @param int $usuarioId ID del usuario (para seguridad)
 * @return bool True si se marcó como leída
 */
function marcarNotificacionLeida($pdo, $notificacionId, $usuarioId) {
    try {
        $stmt = $pdo->prepare("UPDATE notificaciones SET leida = 1 WHERE id = ? AND usuario_id = ?");
        return $stmt->execute([$notificacionId, $usuarioId]);
    } catch (PDOException $e) {
        error_log("Error al marcar notificación como leída: " . $e->getMessage());
        return false;
    }
}

/**
 * Genera un token de recuperación de contraseña
 * @param PDO $pdo Conexión a la base de datos
 * @param int $usuarioId ID del usuario
 * @return string|false Token generado o false en caso de error
 */
function generarTokenRecuperacion($pdo, $usuarioId) {
    try {
        // Invalidar tokens anteriores
        $stmt = $pdo->prepare("UPDATE password_reset_tokens SET usado = 1 WHERE usuario_id = ? AND usado = 0");
        $stmt->execute([$usuarioId]);
        
        // Generar nuevo token
        $token = bin2hex(random_bytes(32));
        $expira = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        $stmt = $pdo->prepare("INSERT INTO password_reset_tokens (usuario_id, token, expira) VALUES (?, ?, ?)");
        if ($stmt->execute([$usuarioId, $token, $expira])) {
            return $token;
        }
        return false;
    } catch (PDOException $e) {
        error_log("Error al generar token: " . $e->getMessage());
        return false;
    }
}

/**
 * Valida un token de recuperación de contraseña
 * @param PDO $pdo Conexión a la base de datos
 * @param string $token Token a validar
 * @return int|false ID del usuario o false si el token es inválido
 */
function validarTokenRecuperacion($pdo, $token) {
    try {
        $stmt = $pdo->prepare("SELECT usuario_id FROM password_reset_tokens WHERE token = ? AND usado = 0 AND expira > NOW()");
        $stmt->execute([$token]);
        $resultado = $stmt->fetch();
        
        if ($resultado) {
            return $resultado['usuario_id'];
        }
        return false;
    } catch (PDOException $e) {
        error_log("Error al validar token: " . $e->getMessage());
        return false;
    }
}

/**
 * Marca un token como usado
 * @param PDO $pdo Conexión a la base de datos
 * @param string $token Token a marcar
 * @return bool True si se marcó correctamente
 */
function marcarTokenUsado($pdo, $token) {
    try {
        $stmt = $pdo->prepare("UPDATE password_reset_tokens SET usado = 1 WHERE token = ?");
        return $stmt->execute([$token]);
    } catch (PDOException $e) {
        error_log("Error al marcar token como usado: " . $e->getMessage());
        return false;
    }
}

/**
 * Obtiene estadísticas avanzadas de una tienda
 * @param PDO $pdo Conexión a la base de datos
 * @param int $tiendaId ID de la tienda
 * @return array Array con estadísticas detalladas
 */
function obtenerEstadisticasAvanzadas($pdo, $tiendaId) {
    try {
        $stats = [];
        
        // Total de productos por estado
        $stmt = $pdo->prepare("SELECT estado, COUNT(*) as total FROM productos WHERE tienda_id = ? GROUP BY estado");
        $stmt->execute([$tiendaId]);
        $stats['por_estado'] = [];
        while ($row = $stmt->fetch()) {
            $stats['por_estado'][$row['estado']] = $row['total'];
        }
        
        // Total de productos
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM productos WHERE tienda_id = ?");
        $stmt->execute([$tiendaId]);
        $stats['total_productos'] = $stmt->fetch()['total'] ?? 0;
        
        // Valor total de productos vendidos
        $stmt = $pdo->prepare("SELECT SUM(precio) as total FROM productos WHERE tienda_id = ? AND estado = 'vendido'");
        $stmt->execute([$tiendaId]);
        $stats['ingresos_vendidos'] = $stmt->fetch()['total'] ?? 0;
        
        // Valor total de productos disponibles
        $stmt = $pdo->prepare("SELECT SUM(precio) as total FROM productos WHERE tienda_id = ? AND estado = 'disponible'");
        $stmt->execute([$tiendaId]);
        $stats['valor_disponibles'] = $stmt->fetch()['total'] ?? 0;
        
        // Valor total de productos reservados
        $stmt = $pdo->prepare("SELECT SUM(precio) as total FROM productos WHERE tienda_id = ? AND estado = 'reservado'");
        $stmt->execute([$tiendaId]);
        $stats['valor_reservados'] = $stmt->fetch()['total'] ?? 0;
        
        // Productos vendidos este mes
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM productos WHERE tienda_id = ? AND estado = 'vendido' AND MONTH(fecha_actualizacion) = MONTH(NOW()) AND YEAR(fecha_actualizacion) = YEAR(NOW())");
        $stmt->execute([$tiendaId]);
        $stats['vendidos_mes'] = $stmt->fetch()['total'] ?? 0;
        
        // Productos creados este mes
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM productos WHERE tienda_id = ? AND MONTH(fecha_creacion) = MONTH(NOW()) AND YEAR(fecha_creacion) = YEAR(NOW())");
        $stmt->execute([$tiendaId]);
        $stats['creados_mes'] = $stmt->fetch()['total'] ?? 0;
        
        // Precio promedio
        $stmt = $pdo->prepare("SELECT AVG(precio) as promedio FROM productos WHERE tienda_id = ?");
        $stmt->execute([$tiendaId]);
        $stats['precio_promedio'] = $stmt->fetch()['promedio'] ?? 0;
        
        return $stats;
    } catch (PDOException $e) {
        error_log("Error al obtener estadísticas: " . $e->getMessage());
        return [];
    }
}

/**
 * Envía un email de recuperación de contraseña
 * @param string $email Dirección de correo del usuario
 * @param string $token Token de recuperación
 * @return bool True si el email se envió correctamente
 */
function enviarEmailRecuperacion($email, $token) {
    $url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'] . "/reset-password?token=" . $token;
    
    $asunto = EMAIL_SUBJECT_PREFIX . 'Recuperación de contraseña';
    
    $mensaje = "
    <!DOCTYPE html>
    <html lang='es'>
    <head>
        <meta charset='UTF-8'>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #000000 0%, #2d2d2d 100%); color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { background: #f9f9f9; padding: 30px; border: 1px solid #ddd; }
            .button { display: inline-block; padding: 15px 30px; background: #000000; color: white; text-decoration: none; border-radius: 8px; margin: 20px 0; }
            .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
            .warning { background: #fff3cd; border: 1px solid #ffc107; padding: 15px; border-radius: 5px; margin: 20px 0; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>QuieroVender</h1>
                <p>Recuperación de contraseña</p>
            </div>
            <div class='content'>
                <p>Hola,</p>
                <p>Hemos recibido una solicitud para restablecer tu contraseña.</p>
                
                <p>Haz clic en el siguiente botón para crear una nueva contraseña:</p>
                <div style='text-align: center;'>
                    <a href='{$url}' class='button'>Restablecer Contraseña</a>
                </div>
                
                <p>O copia y pega este enlace en tu navegador:</p>
                <p style='word-break: break-all; color: #666;'>{$url}</p>
                
                <div class='warning'>
                    <strong>⚠️ Importante:</strong> Este enlace expirará en 1 hora. Si no solicitaste este cambio, ignora este correo.
                </div>
            </div>
            <div class='footer'>
                <p>Este es un correo automático, por favor no respondas a este mensaje.</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: " . EMAIL_FROM_NAME . " <" . EMAIL_FROM_ADDRESS . ">" . "\r\n";
    $headers .= "Reply-To: " . EMAIL_FROM_ADDRESS . "\r\n";
    
    return @mail($email, $asunto, $mensaje, $headers);
}

/**
 * Envía un email con la contraseña generada al nuevo usuario
 * @param string $email Dirección de correo del usuario
 * @param string $username Nombre de usuario
 * @param string $password Contraseña generada
 * @param string $tipo Tipo de usuario (admin o tienda)
 * @return bool True si el email se envió correctamente
 */
function enviarEmailContrasena($email, $username, $password, $tipo) {
    $nombreTipo = $tipo === 'admin' ? 'Administrador' : 'Tienda';
    
    $asunto = EMAIL_SUBJECT_PREFIX . 'Tu cuenta ha sido creada';
    
    $mensaje = "
    <!DOCTYPE html>
    <html lang='es'>
    <head>
        <meta charset='UTF-8'>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #C8102E 0%, #a00d24 100%); color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { background: #f9f9f9; padding: 30px; border: 1px solid #ddd; }
            .credentials { background: white; padding: 20px; margin: 20px 0; border-left: 4px solid #C8102E; border-radius: 5px; }
            .password { font-size: 24px; font-weight: bold; color: #C8102E; text-align: center; padding: 10px; background: #fff3cd; border-radius: 5px; margin: 10px 0; }
            .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
            .warning { background: #fff3cd; border: 1px solid #ffc107; padding: 15px; border-radius: 5px; margin: 20px 0; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>🇩🇰 Monitos a Dinamarca</h1>
                <p>Tu cuenta ha sido creada</p>
            </div>
            <div class='content'>
                <p>Hola,</p>
                <p>Tu cuenta de <strong>{$nombreTipo}</strong> ha sido creada exitosamente en el sistema de ventas.</p>
                
                <div class='credentials'>
                    <h3>📋 Tus credenciales de acceso:</h3>
                    <p><strong>Usuario:</strong> {$username}</p>
                    <p><strong>Contraseña temporal:</strong></p>
                    <div class='password'>{$password}</div>
                </div>
                
                <div class='warning'>
                    <strong>⚠️ Importante:</strong> Por seguridad, te recomendamos cambiar esta contraseña después de tu primer inicio de sesión.
                </div>
                
                <p>Puedes acceder al panel de administración usando el enlace de inicio de sesión de tu sistema.</p>
                
                <p>Si no solicitaste esta cuenta, por favor contacta al administrador del sistema.</p>
            </div>
            <div class='footer'>
                <p>Este es un correo automático, por favor no respondas a este mensaje.</p>
                <p>&copy; " . date('Y') . " Sistema de Ventas - Monitos a Dinamarca</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    // Headers para email HTML
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: " . EMAIL_FROM_NAME . " <" . EMAIL_FROM_ADDRESS . ">" . "\r\n";
    $headers .= "Reply-To: " . EMAIL_FROM_ADDRESS . "\r\n";
    
    // Intentar enviar el email
    return @mail($email, $asunto, $mensaje, $headers);
}

/**
 * Genera un secreto para 2FA
 * @return string Secreto base32
 */
function generarSecret2FA() {
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $secret = '';
    for ($i = 0; $i < 16; $i++) {
        $secret .= $alphabet[random_int(0, 31)];
    }
    return $secret;
}

/**
 * Genera un código TOTP (Time-based One-Time Password)
 * @param string $secret Secreto base32
 * @param int $timeStep Intervalo de tiempo en segundos (default 30)
 * @return string Código de 6 dígitos
 */
function generarCodigoTOTP($secret, $timeStep = 30) {
    $secretKey = base32_decode($secret);
    $time = floor(time() / $timeStep);
    
    $timeBytes = pack('N*', 0) . pack('N*', $time);
    $hash = hash_hmac('sha1', $timeBytes, $secretKey, true);
    
    $offset = ord($hash[19]) & 0xf;
    $code = (
        ((ord($hash[$offset+0]) & 0x7f) << 24) |
        ((ord($hash[$offset+1]) & 0xff) << 16) |
        ((ord($hash[$offset+2]) & 0xff) << 8) |
        (ord($hash[$offset+3]) & 0xff)
    ) % 1000000;
    
    return str_pad($code, 6, '0', STR_PAD_LEFT);
}

/**
 * Decodifica base32
 * @param string $secret Secreto base32
 * @return string Binario
 */
function base32_decode($secret) {
    $base32chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $base32charsFlipped = array_flip(str_split($base32chars));
    
    $paddingCharCount = substr_count($secret, '=');
    $allowedValues = array(6, 4, 3, 1, 0);
    if (!in_array($paddingCharCount, $allowedValues)) {
        return false;
    }
    
    for ($i = 0; $i < 4; $i++) {
        if ($paddingCharCount == $allowedValues[$i] &&
            substr($secret, -($allowedValues[$i])) != str_repeat('=', $allowedValues[$i])) {
            return false;
        }
    }
    $secret = str_replace('=', '', $secret);
    $secret = str_split($secret);
    $binaryString = '';
    
    for ($i = 0; $i < count($secret); $i = $i + 8) {
        $x = '';
        if (!isset($base32charsFlipped[$secret[$i]])) {
            return false;
        }
        for ($j = 0; $j < 8; $j++) {
            if (isset($secret[$i + $j]) && isset($base32charsFlipped[$secret[$i + $j]])) {
                $x .= str_pad(base_convert($base32charsFlipped[$secret[$i + $j]], 10, 2), 5, '0', STR_PAD_LEFT);
            } else {
                $x .= '00000'; // Padding si falta un carácter
            }
        }
        $eightBits = str_split($x, 8);
        for ($z = 0; $z < count($eightBits); $z++) {
            $binaryString .= (($y = chr(base_convert($eightBits[$z], 2, 10))) || ord($y) == 48) ? $y : '';
        }
    }
    
    return $binaryString;
}

/**
 * Verifica un código TOTP
 * @param string $secret Secreto base32
 * @param string $code Código a verificar
 * @param int $window Ventana de tiempo permitida (default 1)
 * @return bool True si es válido
 */
function verificarCodigoTOTP($secret, $code, $window = 1) {
    for ($i = -$window; $i <= $window; $i++) {
        $expectedCode = generarCodigoTOTP($secret);
        if (hash_equals($expectedCode, $code)) {
            return true;
        }
    }
    // Verificar códigos en ventana de tiempo
    $timeStep = 30;
    $currentTime = floor(time() / $timeStep);
    
    for ($i = -$window; $i <= $window; $i++) {
        $time = $currentTime + $i;
        $timeBytes = pack('N*', 0) . pack('N*', $time);
        $hash = hash_hmac('sha1', $timeBytes, base32_decode($secret), true);
        
        $offset = ord($hash[19]) & 0xf;
        $calculatedCode = (
            ((ord($hash[$offset+0]) & 0x7f) << 24) |
            ((ord($hash[$offset+1]) & 0xff) << 16) |
            ((ord($hash[$offset+2]) & 0xff) << 8) |
            (ord($hash[$offset+3]) & 0xff)
        ) % 1000000;
        
        $calculatedCode = str_pad($calculatedCode, 6, '0', STR_PAD_LEFT);
        if (hash_equals($calculatedCode, $code)) {
            return true;
        }
    }
    
    return false;
}

/**
 * Genera URL para QR code de 2FA
 * @param string $secret Secreto
 * @param string $username Nombre de usuario
 * @param string $issuer Nombre del servicio
 * @return string URL otpauth
 */
function generarURL2FA($secret, $username, $issuer = 'QuieroVender') {
    $label = urlencode($issuer . ':' . $username);
    $issuerEncoded = urlencode($issuer);
    return "otpauth://totp/{$label}?secret={$secret}&issuer={$issuerEncoded}";
}
?>

