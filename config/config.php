<?php
// Configuración de la base de datos
define('DB_HOST', 'localhost');
define('DB_NAME', 'quierovender');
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
?>

