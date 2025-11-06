<?php
// Activar output buffering para evitar errores de headers
if (!ob_get_level()) {
    ob_start();
}

require_once 'config/auth.php';

// Requerir que el usuario esté logueado
requireLogin();

$currentUser = getCurrentUser();

// Verificar si el usuario es admin
$isAdmin = isAdmin();

// Obtener conexión a la base de datos (necesario para obtener tienda)
$pdo = getDBConnection();

// Obtener la tienda del usuario actual (si es tipo tienda)
$tiendaActual = null;
$tiendaId = null;
if (!$isAdmin) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM tiendas WHERE usuario_id = ? LIMIT 1");
        $stmt->execute([$currentUser['id']]);
        $tiendaActual = $stmt->fetch();
        if ($tiendaActual) {
            $tiendaId = $tiendaActual['id'];
        }
    } catch (PDOException $e) {
        error_log("Error al obtener tienda del usuario: " . $e->getMessage());
    }
}

// Función helper para generar URLs del admin
function adminUrl($path = 'admin', $params = []) {
    // Usar la función url() si existe, sino construir manualmente
    if (function_exists('url')) {
        $baseUrl = url($path);
    } else {
        // Fallback: construir URL relativa a la raíz
        $path = ltrim($path, '/');
        $baseUrl = '/' . $path;
    }
    return $baseUrl . ($params ? '?' . http_build_query($params) : '');
}

// Función helper para redirigir limpiando el output buffer
function redirect($url) {
    if (ob_get_level()) {
        ob_end_clean();
    }
    header('Location: ' . $url);
    exit;
}

// Manejo de acciones
$mensaje = '';
$mensaje_tipo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    if (isset($_POST['accion'])) {
        switch ($_POST['accion']) {
            case 'crear':
                // Solo usuarios tipo tienda pueden crear productos
                if ($isAdmin) {
                    $mensaje = 'Los administradores no pueden gestionar productos';
                    $mensaje_tipo = 'error';
                    break;
                }
                $nombre = $_POST['nombre'] ?? '';
                $descripcion = $_POST['descripcion'] ?? '';
                $precio = $_POST['precio'] ?? 0;
                $estado = $_POST['estado'] ?? ESTADO_DISPONIBLE;
                $link_referencia = !empty($_POST['link_referencia']) ? trim($_POST['link_referencia']) : null;
                
                // Validar URL si se proporciona
                if ($link_referencia && !filter_var($link_referencia, FILTER_VALIDATE_URL)) {
                    $mensaje = 'El link de referencia debe ser una URL válida (ej: https://ejemplo.com)';
                    $mensaje_tipo = 'error';
                    break;
                }
                
                // Obtener tienda_id del usuario actual
                if (!$tiendaId) {
                    $mensaje = 'No tienes una tienda asignada. Contacta al administrador.';
                    $mensaje_tipo = 'error';
                    break;
                }
                
                // Manejar subida de imagen (compatibilidad con imagen única)
                $imagen = null;
                if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
                    $imagenSubida = subirImagenProducto($_FILES['imagen'], $tiendaId);
                    if ($imagenSubida) {
                        $imagen = $imagenSubida;
                    }
                }
                
                $stmt = $pdo->prepare("INSERT INTO productos (nombre, descripcion, precio, estado, imagen, link_referencia, tienda_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
                if ($stmt->execute([$nombre, $descripcion, $precio, $estado, $imagen, $link_referencia, $tiendaId])) {
                    $productoId = $pdo->lastInsertId();
                    
                    // Manejar subida de múltiples imágenes
                    if (isset($_FILES['imagenes']) && !empty($_FILES['imagenes']['name'][0])) {
                        $imagenesSubidas = subirImagenesProducto($_FILES['imagenes'], $tiendaId, $productoId);
                        if (!empty($imagenesSubidas)) {
                            guardarImagenesProducto($pdo, $productoId, $imagenesSubidas);
                            // Crear notificación
                            crearNotificacion($pdo, $currentUser['id'], 'Producto creado', "Se creó el producto '{$nombre}' con " . count($imagenesSubidas) . " imagen(es)", 'success');
                        }
                    } else {
                        crearNotificacion($pdo, $currentUser['id'], 'Producto creado', "Se creó el producto '{$nombre}'", 'success');
                    }
                    
                    header('Location: ' . adminUrl('admin', ['success' => 'created']));
                    exit;
                } else {
                    $mensaje = 'Error al crear el producto';
                    $mensaje_tipo = 'error';
                }
                break;
                
            case 'actualizar':
                // Solo usuarios tipo tienda pueden actualizar productos
                if ($isAdmin) {
                    $mensaje = 'Los administradores no pueden gestionar productos';
                    $mensaje_tipo = 'error';
                    break;
                }
                $id = $_POST['id'] ?? 0;
                $nombre = $_POST['nombre'] ?? '';
                $descripcion = $_POST['descripcion'] ?? '';
                $precio = $_POST['precio'] ?? 0;
                $estado = $_POST['estado'] ?? ESTADO_DISPONIBLE;
                $link_referencia = !empty($_POST['link_referencia']) ? trim($_POST['link_referencia']) : null;
                
                // Validar URL si se proporciona
                if ($link_referencia && !filter_var($link_referencia, FILTER_VALIDATE_URL)) {
                    $mensaje = 'El link de referencia debe ser una URL válida (ej: https://ejemplo.com)';
                    $mensaje_tipo = 'error';
                    break;
                }
                
                // Verificar que el producto pertenezca a la tienda del usuario
                if ($tiendaId) {
                    $stmtVerificar = $pdo->prepare("SELECT id, imagen FROM productos WHERE id = ? AND tienda_id = ?");
                    $stmtVerificar->execute([$id, $tiendaId]);
                    $productoExistente = $stmtVerificar->fetch();
                    if (!$productoExistente) {
                        $mensaje = 'No tienes permisos para editar este producto';
                        $mensaje_tipo = 'error';
                        break;
                    }
                } else {
                    $mensaje = 'No tienes una tienda asignada. Contacta al administrador.';
                    $mensaje_tipo = 'error';
                    break;
                }
                
                // Manejar subida de imagen (compatibilidad legacy)
                $imagen = $productoExistente['imagen']; // Mantener la imagen actual por defecto
                if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
                    $imagenSubida = subirImagenProducto($_FILES['imagen'], $tiendaId, $imagen);
                    if ($imagenSubida) {
                        $imagen = $imagenSubida;
                    }
                } elseif (isset($_POST['eliminar_imagen']) && $_POST['eliminar_imagen'] === '1') {
                    if ($imagen) {
                        eliminarImagenProducto($imagen);
                    }
                    $imagen = null;
                }
                
                // Manejar subida de múltiples imágenes nuevas
                if (isset($_FILES['imagenes']) && !empty($_FILES['imagenes']['name'][0])) {
                    $imagenesSubidas = subirImagenesProducto($_FILES['imagenes'], $tiendaId, $id);
                    if (!empty($imagenesSubidas)) {
                        guardarImagenesProducto($pdo, $id, $imagenesSubidas);
                    }
                }
                
                $stmt = $pdo->prepare("UPDATE productos SET nombre = ?, descripcion = ?, precio = ?, estado = ?, imagen = ?, link_referencia = ? WHERE id = ?");
                if ($stmt->execute([$nombre, $descripcion, $precio, $estado, $imagen, $link_referencia, $id])) {
                    crearNotificacion($pdo, $currentUser['id'], 'Producto actualizado', "Se actualizó el producto '{$nombre}'", 'success');
                    header('Location: ' . adminUrl('admin', ['success' => 'updated']));
                    exit;
                } else {
                    $mensaje = 'Error al actualizar el producto';
                    $mensaje_tipo = 'error';
                }
                break;
                
            case 'eliminar':
                // Solo usuarios tipo tienda pueden eliminar productos
                if ($isAdmin) {
                    $mensaje = 'Los administradores no pueden gestionar productos';
                    $mensaje_tipo = 'error';
                    break;
                }
                $id = $_POST['id'] ?? 0;
                
                // Verificar que el producto pertenezca a la tienda del usuario y obtener imagen
                if ($tiendaId) {
                    $stmtVerificar = $pdo->prepare("SELECT id, imagen FROM productos WHERE id = ? AND tienda_id = ?");
                    $stmtVerificar->execute([$id, $tiendaId]);
                    $productoEliminar = $stmtVerificar->fetch();
                    if (!$productoEliminar) {
                        $mensaje = 'No tienes permisos para eliminar este producto';
                        $mensaje_tipo = 'error';
                        break;
                    }
                    
                    // Eliminar la imagen del servidor si existe
                    if (!empty($productoEliminar['imagen'])) {
                        eliminarImagenProducto($productoEliminar['imagen']);
                    }
                } else {
                    $mensaje = 'No tienes una tienda asignada. Contacta al administrador.';
                    $mensaje_tipo = 'error';
                    break;
                }
                
                $stmt = $pdo->prepare("DELETE FROM productos WHERE id = ? AND tienda_id = ?");
                if ($stmt->execute([$id, $tiendaId])) {
                    header('Location: ' . adminUrl('admin', ['success' => 'deleted']));
                    exit;
                } else {
                    $mensaje = 'Error al eliminar el producto';
                    $mensaje_tipo = 'error';
                }
                break;
                
            case 'cambiar_estado':
                // Solo usuarios tipo tienda pueden cambiar estados de productos
                if ($isAdmin) {
                    $mensaje = 'Los administradores no pueden gestionar productos';
                    $mensaje_tipo = 'error';
                    break;
                }
                $id = $_POST['id'] ?? 0;
                $estado = $_POST['estado'] ?? ESTADO_DISPONIBLE;
                
                // Verificar que el producto pertenezca a la tienda del usuario
                if ($tiendaId) {
                    $stmtVerificar = $pdo->prepare("SELECT id FROM productos WHERE id = ? AND tienda_id = ?");
                    $stmtVerificar->execute([$id, $tiendaId]);
                    if (!$stmtVerificar->fetch()) {
                        $mensaje = 'No tienes permisos para modificar este producto';
                        $mensaje_tipo = 'error';
                        break;
                    }
                }
                
                $stmt = $pdo->prepare("UPDATE productos SET estado = ? WHERE id = ?");
                if ($stmt->execute([$estado, $id])) {
                    header('Location: ' . adminUrl('admin', ['success' => 'status_changed']));
                    exit;
                } else {
                    $mensaje = 'Error al actualizar el estado';
                    $mensaje_tipo = 'error';
                }
                break;
                
            case 'crear_usuario':
                // Solo administradores pueden crear usuarios
                if (!isAdmin()) {
                    $mensaje = 'No tienes permisos para crear usuarios';
                    $mensaje_tipo = 'error';
                    break;
                }
                
                $username = trim($_POST['username'] ?? '');
                $nombre = trim($_POST['nombre'] ?? '');
                $email = trim($_POST['email'] ?? '');
                $telefono = trim($_POST['telefono'] ?? '');
                $tipo = $_POST['tipo'] ?? 'tienda';
                
                // Validaciones
                if (empty($username) || empty($email)) {
                    $mensaje = 'El usuario y el correo son obligatorios';
                    $mensaje_tipo = 'error';
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $mensaje = 'El correo electrónico no es válido';
                    $mensaje_tipo = 'error';
                } else {
                    // Verificar si el usuario ya existe
                    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE username = ? OR email = ?");
                    $stmt->execute([$username, $email]);
                    if ($stmt->fetch()) {
                        $mensaje = 'El usuario o correo ya existe';
                        $mensaje_tipo = 'error';
                    } else {
                        // Generar contraseña aleatoria
                        $password = generarPassword(12);
                        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                        
                        // Crear usuario
                        try {
                            $stmt = $pdo->prepare("INSERT INTO usuarios (username, nombre, password, email, telefono, tipo, activo) VALUES (?, ?, ?, ?, ?, ?, 1)");
                            if ($stmt->execute([$username, $nombre ?: null, $passwordHash, $email, $telefono ?: null, $tipo])) {
                                $nuevoUsuarioId = $pdo->lastInsertId();
                                
                                // Si es tipo 'tienda', crear tienda automáticamente
                                if ($tipo === 'tienda') {
                                    $nombreTienda = $_POST['nombre_tienda'] ?? null;
                                    $tiendaId = crearTiendaParaUsuario($pdo, $nuevoUsuarioId, $nombreTienda);
                                    if (!$tiendaId) {
                                        // Si falla crear la tienda, registrar el error pero no bloquear la creación del usuario
                                        error_log("Advertencia: Usuario creado pero no se pudo crear la tienda para usuario ID: $nuevoUsuarioId");
                                    }
                                }
                                
                                // Intentar enviar email (pero siempre mostrar contraseña en pantalla)
                                @enviarEmailContrasena($email, $username, $password, $tipo);
                                
                                // SIEMPRE guardar la contraseña en sesión para mostrarla
                                $_SESSION['user_password_temp'] = $password;
                                $_SESSION['user_username_temp'] = $username;
                                
                                // Siempre redirigir para mostrar la contraseña
                                header('Location: ' . adminUrl('admin', ['success' => 'user_created', 'tab' => 'usuarios']));
                                exit;
                            } else {
                                $mensaje = 'Error al crear el usuario';
                                $mensaje_tipo = 'error';
                            }
                        } catch (PDOException $e) {
                            $mensaje = 'Error al crear el usuario: ' . $e->getMessage();
                            $mensaje_tipo = 'error';
                        }
                    }
                }
                break;
                
            case 'resetear_password':
                // Solo administradores pueden resetear contraseñas
                if (!isAdmin()) {
                    $mensaje = 'No tienes permisos para resetear contraseñas';
                    $mensaje_tipo = 'error';
                    break;
                }
                
                $id = $_POST['id'] ?? 0;
                
                if ($id) {
                    try {
                        // Obtener información del usuario
                        $stmt = $pdo->prepare("SELECT username, email, tipo FROM usuarios WHERE id = ?");
                        $stmt->execute([$id]);
                        $usuario = $stmt->fetch();
                        
                        if ($usuario) {
                            // Generar nueva contraseña
                            $nuevaPassword = generarPassword(12);
                            $passwordHash = password_hash($nuevaPassword, PASSWORD_DEFAULT);
                            
                            // Actualizar contraseña
                            $stmt = $pdo->prepare("UPDATE usuarios SET password = ? WHERE id = ?");
                            if ($stmt->execute([$passwordHash, $id])) {
                                // Intentar enviar email
                                $emailEnviado = enviarEmailContrasena($usuario['email'], $usuario['username'], $nuevaPassword, $usuario['tipo'] ?? 'tienda');
                                
                                if ($emailEnviado) {
                                    header('Location: ' . adminUrl('admin', ['success' => 'password_reset', 'tab' => 'usuarios']));
                                } else {
                                    // Guardar contraseña en sesión si el email falla
                                    $_SESSION['user_password_temp'] = $nuevaPassword;
                                    $_SESSION['user_username_temp'] = $usuario['username'];
                                    header('Location: ' . adminUrl('admin', ['success' => 'password_reset_no_email', 'tab' => 'usuarios']));
                                }
                                exit;
                            } else {
                                $mensaje = 'Error al resetear la contraseña';
                                $mensaje_tipo = 'error';
                            }
                        } else {
                            $mensaje = 'Usuario no encontrado';
                            $mensaje_tipo = 'error';
                        }
                    } catch (PDOException $e) {
                        $mensaje = 'Error: ' . $e->getMessage();
                        $mensaje_tipo = 'error';
                    }
                }
                break;
                
            case 'actualizar_datos_contacto':
                // Solo usuarios tipo tienda pueden actualizar sus datos de contacto
                if ($isAdmin) {
                    $mensaje = 'Los administradores no pueden gestionar sus datos desde aquí';
                    $mensaje_tipo = 'error';
                    break;
                }
                
                $email = trim($_POST['email'] ?? '');
                $telefono = trim($_POST['telefono'] ?? '');
                $nombre = trim($_POST['nombre_usuario'] ?? '');
                
                // Validaciones
                if (empty($email)) {
                    $mensaje = 'El correo electrónico es obligatorio';
                    $mensaje_tipo = 'error';
                    break;
                }
                
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $mensaje = 'El correo electrónico no es válido';
                    $mensaje_tipo = 'error';
                    break;
                }
                
                // Verificar que el email no esté en uso por otro usuario
                try {
                    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ? AND id != ?");
                    $stmt->execute([$email, $currentUser['id']]);
                    if ($stmt->fetch()) {
                        $mensaje = 'Este correo electrónico ya está en uso por otro usuario';
                        $mensaje_tipo = 'error';
                        break;
                    }
                } catch (PDOException $e) {
                    $mensaje = 'Error al verificar el correo: ' . $e->getMessage();
                    $mensaje_tipo = 'error';
                    break;
                }
                
                // Actualizar los datos del usuario
                try {
                    $stmt = $pdo->prepare("UPDATE usuarios SET nombre = ?, email = ?, telefono = ? WHERE id = ?");
                    if ($stmt->execute([$nombre ?: null, $email, $telefono ?: null, $currentUser['id']])) {
                        // Actualizar la sesión con los nuevos datos
                        $currentUser['nombre'] = $nombre ?: $currentUser['nombre'];
                        $currentUser['email'] = $email;
                        $currentUser['telefono'] = $telefono ?: null;
                        $_SESSION['user'] = $currentUser;
                        
                        header('Location: ' . adminUrl('admin', ['success' => 'datos_contacto_updated', 'tab' => 'mi-tienda']));
                        exit;
                    } else {
                        $mensaje = 'Error al actualizar los datos de contacto';
                        $mensaje_tipo = 'error';
                    }
                } catch (PDOException $e) {
                    $mensaje = 'Error al actualizar los datos: ' . $e->getMessage();
                    $mensaje_tipo = 'error';
                }
                break;
                
            case 'actualizar_tienda':
                // Solo usuarios tipo tienda pueden actualizar su tienda
                if ($isAdmin) {
                    $mensaje = 'Los administradores no pueden gestionar tiendas';
                    $mensaje_tipo = 'error';
                    break;
                }
                
                if (!$tiendaId) {
                    $mensaje = 'No tienes una tienda asignada';
                    $mensaje_tipo = 'error';
                    break;
                }
                
                $nombre = trim($_POST['nombre'] ?? '');
                $slug = trim($_POST['slug'] ?? '');
                $descripcion = trim($_POST['descripcion'] ?? '');
                $tema = trim($_POST['tema'] ?? 'azul');
                
                // Validaciones
                if (empty($nombre)) {
                    $mensaje = 'El nombre de la tienda es obligatorio';
                    $mensaje_tipo = 'error';
                    break;
                }
                
                if (empty($slug)) {
                    $mensaje = 'El slug es obligatorio';
                    $mensaje_tipo = 'error';
                    break;
                }
                
                // Validar formato del slug (solo letras, números y guiones)
                if (!preg_match('/^[a-z0-9-]+$/', $slug)) {
                    $mensaje = 'El slug solo puede contener letras minúsculas, números y guiones';
                    $mensaje_tipo = 'error';
                    break;
                }
                
                // Verificar que el slug no esté en uso por otra tienda
                try {
                    $stmt = $pdo->prepare("SELECT id FROM tiendas WHERE slug = ? AND id != ?");
                    $stmt->execute([$slug, $tiendaId]);
                    if ($stmt->fetch()) {
                        $mensaje = 'Este slug ya está en uso por otra tienda';
                        $mensaje_tipo = 'error';
                        break;
                    }
                } catch (PDOException $e) {
                    $mensaje = 'Error al verificar el slug: ' . $e->getMessage();
                    $mensaje_tipo = 'error';
                    break;
                }
                
                // Validar tema
                $temasValidos = ['azul', 'verde', 'purpura', 'rojo', 'naranja', 'teal', 'rosa', 'gris'];
                if (!in_array($tema, $temasValidos)) {
                    $tema = 'azul';
                }
                
                // Actualizar la tienda
                try {
                    $stmt = $pdo->prepare("UPDATE tiendas SET nombre = ?, slug = ?, descripcion = ?, tema = ? WHERE id = ? AND usuario_id = ?");
                    if ($stmt->execute([$nombre, $slug, $descripcion, $tema, $tiendaId, $currentUser['id']])) {
                        // Actualizar $tiendaActual para reflejar los cambios
                        $tiendaActual['nombre'] = $nombre;
                        $tiendaActual['slug'] = $slug;
                        $tiendaActual['descripcion'] = $descripcion;
                        $tiendaActual['tema'] = $tema;
                        
                        header('Location: ' . adminUrl('admin', ['success' => 'tienda_updated', 'tab' => 'mi-tienda']));
                        exit;
                    } else {
                        $mensaje = 'Error al actualizar la tienda';
                        $mensaje_tipo = 'error';
                    }
                } catch (PDOException $e) {
                    $mensaje = 'Error al actualizar la tienda: ' . $e->getMessage();
                    $mensaje_tipo = 'error';
                }
                break;
                
            case 'cambiar_password':
                // Todos los usuarios pueden cambiar su contraseña
                $passwordActual = $_POST['password_actual'] ?? '';
                $passwordNueva = $_POST['password_nueva'] ?? '';
                $passwordNuevaConfirmar = $_POST['password_nueva_confirmar'] ?? '';
                
                // Validaciones
                if (empty($passwordActual)) {
                    $mensaje = 'Debes ingresar tu contraseña actual';
                    $mensaje_tipo = 'error';
                    break;
                }
                
                if (empty($passwordNueva)) {
                    $mensaje = 'Debes ingresar una nueva contraseña';
                    $mensaje_tipo = 'error';
                    break;
                }
                
                if (strlen($passwordNueva) < 6) {
                    $mensaje = 'La nueva contraseña debe tener al menos 6 caracteres';
                    $mensaje_tipo = 'error';
                    break;
                }
                
                if ($passwordNueva !== $passwordNuevaConfirmar) {
                    $mensaje = 'Las contraseñas nuevas no coinciden';
                    $mensaje_tipo = 'error';
                    break;
                }
                
                // Verificar contraseña actual
                try {
                    $stmt = $pdo->prepare("SELECT password FROM usuarios WHERE id = ?");
                    $stmt->execute([$currentUser['id']]);
                    $userData = $stmt->fetch();
                    
                    if (!$userData || !password_verify($passwordActual, $userData['password'])) {
                        $mensaje = 'La contraseña actual es incorrecta';
                        $mensaje_tipo = 'error';
                        break;
                    }
                    
                    // Verificar que la nueva contraseña sea diferente a la actual
                    if (password_verify($passwordNueva, $userData['password'])) {
                        $mensaje = 'La nueva contraseña debe ser diferente a la actual';
                        $mensaje_tipo = 'error';
                        break;
                    }
                    
                    // Actualizar la contraseña
                    $passwordHash = password_hash($passwordNueva, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE usuarios SET password = ? WHERE id = ?");
                    if ($stmt->execute([$passwordHash, $currentUser['id']])) {
                        header('Location: ' . adminUrl('admin', ['success' => 'password_changed', 'tab' => 'cambiar-password']));
                        exit;
                    } else {
                        $mensaje = 'Error al actualizar la contraseña';
                        $mensaje_tipo = 'error';
                    }
                } catch (PDOException $e) {
                    $mensaje = 'Error al cambiar la contraseña: ' . $e->getMessage();
                    $mensaje_tipo = 'error';
                }
                break;
                
            case 'eliminar_imagen_galeria':
                if (!$tiendaId) {
                    $mensaje = 'No tienes permisos';
                    $mensaje_tipo = 'error';
                    break;
                }
                
                $imagenId = intval($_POST['imagen_id'] ?? 0);
                if ($imagenId > 0) {
                    // Verificar que la imagen pertenezca a un producto de la tienda
                    $stmt = $pdo->prepare("SELECT pi.id FROM producto_imagenes pi 
                                           JOIN productos p ON pi.producto_id = p.id 
                                           WHERE pi.id = ? AND p.tienda_id = ?");
                    $stmt->execute([$imagenId, $tiendaId]);
                    if ($stmt->fetch()) {
                        if (eliminarImagenGaleria($pdo, $imagenId)) {
                            $mensaje = 'Imagen eliminada correctamente';
                            $mensaje_tipo = 'success';
                        } else {
                            $mensaje = 'Error al eliminar la imagen';
                            $mensaje_tipo = 'error';
                        }
                    } else {
                        $mensaje = 'No tienes permisos para eliminar esta imagen';
                        $mensaje_tipo = 'error';
                    }
                }
                break;
                
            case 'marcar_notificacion_leida':
                $notificacionId = intval($_POST['notificacion_id'] ?? 0);
                if ($notificacionId > 0) {
                    marcarNotificacionLeida($pdo, $notificacionId, $currentUser['id']);
                }
                exit; // Solo retornar, no mostrar mensaje
                
            case 'solicitar_recuperacion':
                $email = trim($_POST['email'] ?? '');
                if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $mensaje = 'Email inválido';
                    $mensaje_tipo = 'error';
                    break;
                }
                
                // Buscar usuario por email
                $stmt = $pdo->prepare("SELECT id, username FROM usuarios WHERE email = ?");
                $stmt->execute([$email]);
                $usuario = $stmt->fetch();
                
                if ($usuario) {
                    $token = generarTokenRecuperacion($pdo, $usuario['id']);
                    if ($token) {
                        @enviarEmailRecuperacion($email, $token);
                        $mensaje = 'Si el email existe, recibirás instrucciones para recuperar tu contraseña';
                        $mensaje_tipo = 'success';
                    } else {
                        $mensaje = 'Error al generar el token de recuperación';
                        $mensaje_tipo = 'error';
                    }
                } else {
                    // Por seguridad, mostrar el mismo mensaje
                    $mensaje = 'Si el email existe, recibirás instrucciones para recuperar tu contraseña';
                    $mensaje_tipo = 'success';
                }
                break;
                
            case 'activar_2fa':
                try {
                    // Verificar que las columnas existan
                    $stmt = $pdo->query("SHOW COLUMNS FROM usuarios LIKE 'two_factor_secret'");
                    if ($stmt->rowCount() == 0) {
                        // Las columnas no existen, intentar crearlas
                        try {
                            $pdo->exec("ALTER TABLE usuarios ADD COLUMN two_factor_secret VARCHAR(255) NULL");
                            $pdo->exec("ALTER TABLE usuarios ADD COLUMN two_factor_enabled TINYINT(1) DEFAULT 0");
                        } catch (PDOException $alterError) {
                            $mensaje = 'Las columnas de 2FA no existen. Por favor ejecuta la actualización del schema.sql: ' . $alterError->getMessage();
                            $mensaje_tipo = 'error';
                            break;
                        }
                    }
                    
                    $secret = generarSecret2FA();
                    if (!$secret) {
                        $mensaje = 'Error al generar el secreto 2FA';
                        $mensaje_tipo = 'error';
                        break;
                    }
                    
                    $stmt = $pdo->prepare("UPDATE usuarios SET two_factor_secret = ?, two_factor_enabled = 0 WHERE id = ?");
                    if ($stmt->execute([$secret, $currentUser['id']])) {
                        $_SESSION['2fa_secret_temp'] = $secret;
                        ob_clean(); // Limpiar output buffer antes del redirect
                        header('Location: ' . adminUrl('admin', ['tab' => '2fa', 'setup' => '1']));
                        exit;
                    } else {
                        $mensaje = 'Error al actualizar el usuario';
                        $mensaje_tipo = 'error';
                    }
                } catch (PDOException $e) {
                    $mensaje = 'Error al activar 2FA: ' . $e->getMessage();
                    $mensaje_tipo = 'error';
                    error_log("Error 2FA: " . $e->getMessage());
                }
                break;
                
            case 'confirmar_2fa':
                $secret = $_POST['secret'] ?? '';
                $codigo = trim($_POST['codigo_verificacion'] ?? '');
                
                if (empty($secret) || empty($codigo)) {
                    $mensaje = 'Por favor completa todos los campos';
                    $mensaje_tipo = 'error';
                    break;
                }
                
                if (!verificarCodigoTOTP($secret, $codigo)) {
                    $mensaje = 'Código de verificación incorrecto. Asegúrate de ingresar el código actual de tu aplicación.';
                    $mensaje_tipo = 'error';
                    break;
                }
                
                try {
                    $stmt = $pdo->prepare("UPDATE usuarios SET two_factor_secret = ?, two_factor_enabled = 1 WHERE id = ?");
                    if ($stmt->execute([$secret, $currentUser['id']])) {
                        unset($_SESSION['2fa_secret_temp']);
                        crearNotificacion($pdo, $currentUser['id'], '2FA Activado', 'Se activó la autenticación de dos factores en tu cuenta', 'success');
                        ob_clean(); // Limpiar output buffer antes del redirect
                        header('Location: ' . adminUrl('admin', ['success' => '2fa_activated', 'tab' => '2fa']));
                        exit;
                    } else {
                        $mensaje = 'Error al activar 2FA';
                        $mensaje_tipo = 'error';
                    }
                } catch (PDOException $e) {
                    $mensaje = 'Error al activar 2FA: ' . $e->getMessage();
                    $mensaje_tipo = 'error';
                    error_log("Error confirmar 2FA: " . $e->getMessage());
                }
                break;
                
            case 'desactivar_2fa':
                try {
                    $codigo = trim($_POST['codigo_verificacion'] ?? '');
                    if (empty($codigo)) {
                        $mensaje = 'Debes ingresar el código de verificación';
                        $mensaje_tipo = 'error';
                        break;
                    }
                    
                    // Verificar código antes de desactivar
                    $stmt = $pdo->prepare("SELECT two_factor_secret FROM usuarios WHERE id = ?");
                    $stmt->execute([$currentUser['id']]);
                    $user = $stmt->fetch();
                    
                    if ($user && !empty($user['two_factor_secret'])) {
                        if (verificarCodigoTOTP($user['two_factor_secret'], $codigo)) {
                            $stmt = $pdo->prepare("UPDATE usuarios SET two_factor_secret = NULL, two_factor_enabled = 0 WHERE id = ?");
                            $stmt->execute([$currentUser['id']]);
                            crearNotificacion($pdo, $currentUser['id'], '2FA Desactivado', 'Se desactivó la autenticación de dos factores en tu cuenta', 'info');
                            $mensaje = '2FA desactivado correctamente';
                            $mensaje_tipo = 'success';
                        } else {
                            $mensaje = 'Código de verificación incorrecto';
                            $mensaje_tipo = 'error';
                        }
                    } else {
                        $mensaje = 'No tienes 2FA activado';
                        $mensaje_tipo = 'error';
                    }
                } catch (PDOException $e) {
                    $mensaje = 'Error al desactivar 2FA: ' . $e->getMessage();
                    $mensaje_tipo = 'error';
                    error_log("Error desactivar 2FA: " . $e->getMessage());
                }
                break;
        }
    }
}

// Obtener notificaciones del usuario
$notificaciones = [];
$notificacionesNoLeidas = 0;
try {
    $notificaciones = obtenerNotificaciones($pdo, $currentUser['id'], false);
    $notificacionesNoLeidas = count(obtenerNotificaciones($pdo, $currentUser['id'], true));
} catch (Exception $e) {
    // Si la tabla no existe aún, continuar sin notificaciones
}

// Obtener estadísticas avanzadas (solo para usuarios tienda)
$estadisticas = null;
if (!$isAdmin && $tiendaId) {
    try {
        $estadisticas = obtenerEstadisticasAvanzadas($pdo, $tiendaId);
    } catch (Exception $e) {
        // Si hay error, continuar sin estadísticas
    }
}

// Obtener todos los productos (solo si no es admin)
$productos = [];
if (!$isAdmin && $tiendaId) {
    // Filtrar productos por tienda del usuario
    $stmt = $pdo->prepare("SELECT * FROM productos WHERE tienda_id = ? ORDER BY fecha_creacion DESC");
    $stmt->execute([$tiendaId]);
    $productos = $stmt->fetchAll();
} elseif (!$isAdmin && !$tiendaId) {
    // Usuario tipo tienda pero sin tienda asignada
    $productos = [];
}

// Obtener todos los usuarios
try {
    $stmt = $pdo->query("SELECT id, username, email, tipo, activo, fecha_creacion FROM usuarios ORDER BY fecha_creacion DESC");
    $usuarios = $stmt->fetchAll();
} catch (PDOException $e) {
    // Si la columna tipo no existe, obtener usuarios sin tipo
    $stmt = $pdo->query("SELECT id, username, email, activo, fecha_creacion FROM usuarios ORDER BY fecha_creacion DESC");
    $usuarios = $stmt->fetchAll();
}

// Determinar qué pestaña mostrar
// Admin solo puede ver usuarios y cambiar password, tienda puede ver productos y su tienda
if ($isAdmin) {
    $tab_activa = $_GET['tab'] ?? 'usuarios';
    // Si admin intenta acceder a productos o mi-tienda, redirigir a usuarios
    if ($tab_activa === 'productos' || $tab_activa === 'mi-tienda') {
        $tab_activa = 'usuarios';
        header('Location: ' . adminUrl('admin', ['tab' => 'usuarios']));
        exit;
    }
} else {
    $tab_activa = $_GET['tab'] ?? 'productos';
    // Si el usuario no es admin y está intentando acceder a usuarios, redirigir a productos
    if ($tab_activa === 'usuarios') {
        $tab_activa = 'productos';
        header('Location: ' . adminUrl('admin', ['tab' => 'productos']));
        exit;
    }
    // Validar que exista la tienda antes de mostrar la pestaña mi-tienda
    if ($tab_activa === 'mi-tienda' && !$tiendaId) {
        $tab_activa = 'productos';
        header('Location: ' . adminUrl('admin', ['tab' => 'productos']));
        exit;
    }
}

// Obtener producto para editar si existe (solo para usuarios tipo tienda)
$producto_editar = null;
$imagenes_producto = [];
if (isset($_GET['editar']) && !$isAdmin) {
    $id = $_GET['editar'];
    $stmt = $pdo->prepare("SELECT * FROM productos WHERE id = ?");
    $stmt->execute([$id]);
    $producto_editar = $stmt->fetch();
    
    // Cargar imágenes de la galería si existe el producto
    if ($producto_editar) {
        $imagenes_producto = obtenerImagenesProducto($pdo, $producto_editar['id']);
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administración - QuieroVender</title>
    <link rel="icon" type="image/svg+xml" href="favicon.svg">
    <link rel="stylesheet" href="assets/css/admin-style.css">
</head>
<body>
    <header>
        <div class="container">
            <div class="header-admin-left">
                <div class="header-admin-info">
                    <h1>Panel de Administración</h1>
                    <p>
                        Bienvenido, <strong><?php echo htmlspecialchars($currentUser['nombre'] ?? $currentUser['username']); ?></strong>
                        <?php if ($isAdmin): ?>
                            <span style="background: #000000; color: white; padding: 2px 8px; border-radius: 3px; font-size: 0.8em; margin-left: 8px;">Admin</span>
                        <?php else: ?>
                            <span style="background: #525252; color: white; padding: 2px 8px; border-radius: 3px; font-size: 0.8em; margin-left: 8px;">Tienda</span>
                            <?php if ($tiendaActual): ?>
                                <span style="margin-left: 10px; font-size: 0.85em;">
                                    📦 <strong><?php echo htmlspecialchars($tiendaActual['nombre']); ?></strong>
                                    | URL: <code style="background: rgba(255, 255, 255, 0.2); padding: 2px 6px; border-radius: 3px; color: white;">/<?php echo htmlspecialchars($tiendaActual['slug']); ?></code>
                                </span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </p>
                </div>
            </div>
            <div class="header-admin-actions">
                <?php if ($notificacionesNoLeidas > 0): ?>
                <div class="notificaciones-icon" style="position: relative; z-index: 1001;">
                    <button id="btn-notificaciones" type="button" style="background: none; border: none; cursor: pointer; padding: 8px; position: relative; display: flex; align-items: center; justify-content: center; outline: none;" onfocus="this.style.outline='2px solid rgba(255,255,255,0.5)'" onblur="this.style.outline='none'">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 24px; height: 24px; color: white; pointer-events: none;">
                            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                            <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                        </svg>
                        <span style="position: absolute; top: 2px; right: 2px; background: #dc2626; color: white; border-radius: 50%; width: 18px; height: 18px; font-size: 11px; display: flex; align-items: center; justify-content: center; font-weight: bold; pointer-events: none; z-index: 1;"><?php echo $notificacionesNoLeidas; ?></span>
                    </button>
                    <div id="notificaciones-dropdown" style="display: none; position: absolute; right: 0; top: 100%; margin-top: 10px; background: white; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.15); min-width: 300px; max-width: 400px; z-index: 10000; max-height: 400px; overflow-y: auto;">
                        <div style="padding: 15px; border-bottom: 1px solid #e5e5e5; font-weight: 600; color: #000000; font-size: 1.1em;">Notificaciones</div>
                        <div id="notificaciones-lista">
                            <?php foreach ($notificaciones as $notif): ?>
                            <div class="notificacion-item" style="padding: 15px; border-bottom: 1px solid #f5f5f5; cursor: pointer; <?php echo $notif['leida'] ? '' : 'background: #f8fafc;'; ?>" data-id="<?php echo $notif['id']; ?>">
                                <div style="display: flex; justify-content: space-between; align-items: start; gap: 10px;">
                                    <div style="flex: 1;">
                                        <strong style="display: block; margin-bottom: 5px; color: #000000;"><?php echo htmlspecialchars($notif['titulo']); ?></strong>
                                        <p style="margin: 0; color: #737373; font-size: 0.9em;"><?php echo htmlspecialchars($notif['mensaje']); ?></p>
                                        <small style="color: #94a3b8; font-size: 0.8em;"><?php echo date('d/m/Y H:i', strtotime($notif['fecha_creacion'])); ?></small>
                                    </div>
                                    <?php if (!$notif['leida']): ?>
                                    <span style="width: 8px; height: 8px; background: #000000; border-radius: 50%; display: block; flex-shrink: 0; margin-top: 5px;"></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php if (empty($notificaciones)): ?>
                            <div style="padding: 30px; text-align: center; color: #94a3b8;">No hay notificaciones</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                <a href="/" class="volver">← Volver al sitio</a>
                <a href="<?php echo url('logout'); ?>" class="volver logout">Cerrar Sesión</a>
            </div>
        </div>
    </header>

    <main class="container">
        <?php 
        // Mostrar mensaje de éxito si hay parámetro en URL (después de redirect)
        if (isset($_GET['success'])) {
            $success_msg = $_GET['success'] ?? '';
            if ($success_msg === 'created') {
                echo '<div class="mensaje mensaje-success">Producto creado exitosamente</div>';
            } elseif ($success_msg === 'updated') {
                echo '<div class="mensaje mensaje-success">Producto actualizado exitosamente</div>';
            } elseif ($success_msg === 'deleted') {
                echo '<div class="mensaje mensaje-success">Producto eliminado exitosamente</div>';
            } elseif ($success_msg === 'status_changed') {
                echo '<div class="mensaje mensaje-success">Estado actualizado exitosamente</div>';
            } elseif ($success_msg === 'user_created') {
                // SIEMPRE mostrar contraseña al crear usuario
                $password = $_SESSION['user_password_temp'] ?? '';
                $username_temp = $_SESSION['user_username_temp'] ?? '';
                if ($password && $username_temp) {
                    echo '<div class="mensaje mensaje-success" style="border: 2px solid #059669; background: #d1fae5; padding: 20px; border-radius: 10px;">';
                    echo '<div style="font-size: 18px; font-weight: bold; margin-bottom: 15px; color: #059669;">✅ Usuario creado exitosamente</div>';
                    echo '<div style="margin: 15px 0;">';
                    echo '<strong style="font-size: 16px;">Usuario:</strong> <code style="background: white; padding: 5px 10px; border-radius: 5px; font-size: 16px;">' . htmlspecialchars($username_temp) . '</code><br><br>';
                    echo '<strong style="font-size: 16px;">📋 Contraseña generada:</strong><br>';
                    echo '<code style="background: white; padding: 12px 20px; border-radius: 8px; font-size: 24px; font-weight: bold; display: inline-block; margin-top: 10px; color: #C8102E; border: 2px solid #C8102E;">' . htmlspecialchars($password) . '</code>';
                    echo '</div>';
                    echo '<small style="color: #059669; margin-top: 15px; display: block; font-weight: bold;">⚠️ Guarda esta contraseña de forma segura. Esta es la única vez que se mostrará.</small>';
                    echo '</div>';
                    // Limpiar la sesión después de mostrar
                    unset($_SESSION['user_password_temp'], $_SESSION['user_username_temp']);
                } else {
                    echo '<div class="mensaje mensaje-success">✅ Usuario creado exitosamente.</div>';
                }
            } elseif ($success_msg === 'user_created_no_email') {
                // Fallback por si acaso
                $password = $_SESSION['user_password_temp'] ?? '';
                $username_temp = $_SESSION['user_username_temp'] ?? '';
                if ($password && $username_temp) {
                    echo '<div class="mensaje mensaje-warning">⚠️ Usuario <strong>' . htmlspecialchars($username_temp) . '</strong> creado exitosamente. <br><br><strong>📋 Contraseña generada:</strong> <code style="background: #fff3cd; padding: 8px 15px; border-radius: 5px; font-size: 18px; font-weight: bold; display: inline-block; margin-top: 10px;">' . htmlspecialchars($password) . '</code><br><small style="color: #d97706; margin-top: 5px; display: block;">⚠️ Guarda esta contraseña de forma segura - solo se mostrará esta vez.</small></div>';
                    // Limpiar la sesión después de mostrar
                    unset($_SESSION['user_password_temp'], $_SESSION['user_username_temp']);
                }
            } elseif ($success_msg === 'password_reset') {
                echo '<div class="mensaje mensaje-success">✅ Contraseña reseteada exitosamente. La nueva contraseña ha sido enviada por correo electrónico.</div>';
            } elseif ($success_msg === 'password_reset_no_email') {
                $password = $_SESSION['user_password_temp'] ?? '';
                $username_temp = $_SESSION['user_username_temp'] ?? '';
                if ($password && $username_temp) {
                    echo '<div class="mensaje mensaje-warning">⚠️ Contraseña reseteada para <strong>' . htmlspecialchars($username_temp) . '</strong>, pero el correo no pudo enviarse. <strong>Nueva contraseña:</strong> <code style="background: #fff3cd; padding: 5px 10px; border-radius: 3px; font-size: 16px;">' . htmlspecialchars($password) . '</code> (Guarda esta contraseña de forma segura - solo se mostrará esta vez)</div>';
                    // Limpiar la sesión después de mostrar
                    unset($_SESSION['user_password_temp'], $_SESSION['user_username_temp']);
                }
            } elseif ($success_msg === 'tienda_updated') {
                echo '<div class="mensaje mensaje-success">✅ Información de la tienda actualizada exitosamente</div>';
            } elseif ($success_msg === 'datos_contacto_updated') {
                echo '<div class="mensaje mensaje-success">✅ Datos de contacto actualizados exitosamente</div>';
            } elseif ($success_msg === 'password_changed') {
                echo '<div class="mensaje mensaje-success">✅ Contraseña actualizada exitosamente</div>';
            } elseif ($success_msg === '2fa_activated') {
                echo '<div class="mensaje mensaje-success">✅ Autenticación 2FA activada exitosamente</div>';
            }
        }
        if ($mensaje): ?>
            <div class="mensaje mensaje-<?php echo $mensaje_tipo; ?>">
                <?php echo htmlspecialchars($mensaje); ?>
            </div>
        <?php endif; ?>

        <!-- Pestañas de navegación -->
        <div class="admin-tabs">
            <?php if (!$isAdmin): ?>
            <a href="?tab=productos" class="admin-tab <?php echo $tab_activa === 'productos' ? 'active' : ''; ?>">
                📦 Productos
            </a>
            <?php if ($tiendaId): ?>
            <a href="?tab=mi-tienda" class="admin-tab <?php echo $tab_activa === 'mi-tienda' ? 'active' : ''; ?>">
                🏪 Mi Tienda
            </a>
            <a href="?tab=estadisticas" class="admin-tab <?php echo $tab_activa === 'estadisticas' ? 'active' : ''; ?>">
                📊 Estadísticas
            </a>
            <?php endif; ?>
            <?php endif; ?>
            <?php if ($isAdmin): ?>
            <a href="?tab=usuarios" class="admin-tab <?php echo $tab_activa === 'usuarios' ? 'active' : ''; ?>">
                👥 Usuarios
            </a>
            <?php endif; ?>
            <a href="?tab=cambiar-password" class="admin-tab <?php echo $tab_activa === 'cambiar-password' ? 'active' : ''; ?>">
                🔒 Cambiar Contraseña
            </a>
            <a href="?tab=2fa" class="admin-tab <?php echo $tab_activa === '2fa' ? 'active' : ''; ?>">
                🔐 Autenticación 2FA
            </a>
        </div>

        <?php if ($tab_activa === 'productos'): ?>

        <section class="formulario-producto">
            <h2><?php echo $producto_editar ? 'Editar Producto' : 'Agregar Nuevo Producto'; ?></h2>
            <form method="POST" enctype="multipart/form-data">
                <?php if ($producto_editar): ?>
                    <input type="hidden" name="id" value="<?php echo $producto_editar['id']; ?>">
                    <input type="hidden" name="accion" value="actualizar">
                <?php else: ?>
                    <input type="hidden" name="accion" value="crear">
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="nombre">Nombre del producto *</label>
                    <input type="text" id="nombre" name="nombre" required 
                           value="<?php echo htmlspecialchars($producto_editar['nombre'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="descripcion">Descripción</label>
                    <textarea id="descripcion" name="descripcion" rows="4"><?php echo htmlspecialchars($producto_editar['descripcion'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="precio">Precio *</label>
                        <input type="number" id="precio" name="precio" step="0.01" min="0" required 
                               value="<?php echo htmlspecialchars($producto_editar['precio'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="estado">Estado *</label>
                        <select id="estado" name="estado" required>
                            <option value="disponible" <?php echo ($producto_editar['estado'] ?? '') === 'disponible' ? 'selected' : ''; ?>>Disponible</option>
                            <option value="reservado" <?php echo ($producto_editar['estado'] ?? '') === 'reservado' ? 'selected' : ''; ?>>Reservado</option>
                            <option value="vendido" <?php echo ($producto_editar['estado'] ?? '') === 'vendido' ? 'selected' : ''; ?>>Vendido</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="link_referencia">Link de referencia para comparar precios (opcional)</label>
                    <input type="url" id="link_referencia" name="link_referencia" 
                           placeholder="https://ejemplo.com/producto" 
                           value="<?php echo htmlspecialchars($producto_editar['link_referencia'] ?? ''); ?>">
                    <small style="display: block; margin-top: 6px; color: #737373; font-size: 0.85em;">
                        Agrega un enlace donde se vende el mismo producto para que los visitantes puedan comparar precios
                    </small>
                </div>
                
                <div class="form-group">
                    <label for="imagenes">Imágenes del producto (opcional)</label>
                    <p style="color: #737373; font-size: 0.9em; margin-bottom: 10px;">Puedes subir múltiples imágenes para crear una galería</p>
                    
                    <?php if ($producto_editar && !empty($imagenes_producto)): ?>
                    <div style="margin-bottom: 20px; padding: 20px; background: #fafafa; border-radius: 12px; border: 1px solid #e5e5e5;">
                        <strong style="display: block; margin-bottom: 15px; color: #000000;">Imágenes actuales de la galería:</strong>
                        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); gap: 15px;">
                            <?php foreach ($imagenes_producto as $img): ?>
                            <div style="position: relative;">
                                <?php $rutaImg = getImagenProducto($img['ruta']); if ($rutaImg): ?>
                                <img src="<?php echo htmlspecialchars($rutaImg); ?>" 
                                     alt="Imagen <?php echo $img['orden'] + 1; ?>" 
                                     style="width: 100%; height: 120px; object-fit: cover; border-radius: 8px; border: 1px solid #e5e5e5; display: block;">
                                <button type="button" class="eliminar-imagen-btn" data-imagen-id="<?php echo $img['id']; ?>" 
                                        style="position: absolute; top: 5px; right: 5px; background: #dc2626; color: white; border: none; border-radius: 50%; width: 28px; height: 28px; cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 16px; font-weight: bold;" title="Eliminar imagen">
                                    ×
                                </button>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($producto_editar && !empty($producto_editar['imagen'])): ?>
                    <div style="margin-bottom: 15px; padding: 15px; background: #fff3cd; border-radius: 8px; border: 1px solid #ffc107;">
                        <strong style="display: block; margin-bottom: 8px; color: #856404;">Imagen principal (legacy)</strong>
                        <?php 
                        $rutaImagen = getImagenProducto($producto_editar['imagen']);
                        if ($rutaImagen): ?>
                        <img src="<?php echo htmlspecialchars($rutaImagen); ?>" 
                             alt="Imagen actual" 
                             style="width: 100px; height: 100px; object-fit: cover; border-radius: 8px; border: 1px solid #e5e5e5; display: block; margin-top: 10px;">
                        <?php endif; ?>
                        <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; font-size: 0.9em; color: #856404; margin-top: 10px;">
                            <input type="checkbox" name="eliminar_imagen" value="1" style="cursor: pointer;">
                            <span>Eliminar imagen principal</span>
                        </label>
                    </div>
                    <?php endif; ?>
                    
                    <input type="file" id="imagenes" name="imagenes[]" multiple accept="image/jpeg,image/jpg,image/png,image/gif,image/webp" style="width: 100%; padding: 10px; border: 2px solid #e5e5e5; border-radius: 8px; background: white; font-size: 0.95em; cursor: pointer;">
                    <small style="display: block; margin-top: 8px; color: #737373; font-size: 0.85em;">
                        Formatos permitidos: JPG, PNG, GIF, WebP | Tamaño máximo por imagen: 5MB
                        <br>Puedes seleccionar múltiples imágenes a la vez (Ctrl+Click o Cmd+Click)
                    </small>
                    <div id="preview-imagenes" style="margin-top: 15px; display: none; padding: 15px; background: #fafafa; border-radius: 8px; border: 1px solid #e5e5e5;">
                        <strong style="display: block; margin-bottom: 10px; color: #000000; font-size: 0.9em;">Vista previa:</strong>
                        <div id="preview-imagenes-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); gap: 15px;"></div>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <?php echo $producto_editar ? 'Actualizar' : 'Crear'; ?> Producto
                </button>
                
                <?php if ($producto_editar): ?>
                    <a href="<?php echo adminUrl(); ?>" class="btn btn-secondary">Cancelar</a>
                <?php endif; ?>
            </form>
            
            <script>
                // Vista previa de múltiples imágenes
                const inputImagenes = document.getElementById('imagenes');
                if (inputImagenes) {
                    inputImagenes.addEventListener('change', function(e) {
                        const files = Array.from(e.target.files);
                        const previewDiv = document.getElementById('preview-imagenes');
                        const previewGrid = document.getElementById('preview-imagenes-grid');
                        
                        previewGrid.innerHTML = '';
                        
                        if (files.length > 0) {
                            previewDiv.style.display = 'block';
                            
                            files.forEach((file, index) => {
                                const reader = new FileReader();
                                reader.onload = function(e) {
                                    const imgDiv = document.createElement('div');
                                    imgDiv.style.position = 'relative';
                                    const img = document.createElement('img');
                                    img.src = e.target.result;
                                    img.style.width = '100%';
                                    img.style.height = '120px';
                                    img.style.objectFit = 'cover';
                                    img.style.borderRadius = '8px';
                                    img.style.border = '1px solid #e5e5e5';
                                    imgDiv.appendChild(img);
                                    previewGrid.appendChild(imgDiv);
                                };
                                reader.readAsDataURL(file);
                            });
                        } else {
                            previewDiv.style.display = 'none';
                        }
                    });
                }
                
                // Eliminar imagen de la galería
                document.querySelectorAll('.eliminar-imagen-btn').forEach(btn => {
                    btn.addEventListener('click', function() {
                        if (!confirm('¿Estás seguro de eliminar esta imagen?')) return;
                        
                        const imagenId = this.getAttribute('data-imagen-id');
                        const form = document.createElement('form');
                        form.method = 'POST';
                        form.innerHTML = '<input type="hidden" name="accion" value="eliminar_imagen_galeria"><input type="hidden" name="imagen_id" value="' + imagenId + '">';
                        document.body.appendChild(form);
                        form.submit();
                    });
                });
                
            </script>
        </section>

        <section class="lista-productos">
            <h2>Lista de Productos (<?php echo count($productos); ?>)</h2>
            
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Precio</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($productos)): ?>
                        <tr>
                            <td colspan="5" class="sin-datos">No hay productos registrados</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($productos as $producto): ?>
                            <tr>
                                <td><?php echo $producto['id']; ?></td>
                                <td><?php echo htmlspecialchars($producto['nombre']); ?></td>
                                <td>$<?php echo number_format($producto['precio'], 0, ',', '.'); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $producto['estado']; ?>">
                                        <?php echo ucfirst($producto['estado']); ?>
                                    </span>
                                </td>
                                <td class="acciones">
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('¿Cambiar estado?');">
                                        <input type="hidden" name="accion" value="cambiar_estado">
                                        <input type="hidden" name="id" value="<?php echo $producto['id']; ?>">
                                        <select name="estado" onchange="this.form.submit()" class="select-estado">
                                            <option value="disponible" <?php echo $producto['estado'] === 'disponible' ? 'selected' : ''; ?>>Disponible</option>
                                            <option value="reservado" <?php echo $producto['estado'] === 'reservado' ? 'selected' : ''; ?>>Reservado</option>
                                            <option value="vendido" <?php echo $producto['estado'] === 'vendido' ? 'selected' : ''; ?>>Vendido</option>
                                        </select>
                                    </form>
                                    <a href="<?php echo adminUrl('admin', ['editar' => $producto['id']]); ?>" class="btn-small btn-edit">Editar</a>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('¿Estás seguro de eliminar este producto?');">
                                        <input type="hidden" name="accion" value="eliminar">
                                        <input type="hidden" name="id" value="<?php echo $producto['id']; ?>">
                                        <button type="submit" class="btn-small btn-delete">Eliminar</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>
        <?php elseif ($tab_activa === 'usuarios'): ?>
        
        <!-- Sección de Gestión de Usuarios -->
        <section class="formulario-producto">
            <h2>👤 Crear Nuevo Usuario</h2>
            <form method="POST">
                <input type="hidden" name="accion" value="crear_usuario">
                
                <div class="form-group">
                    <label for="username">Usuario *</label>
                    <input type="text" id="username" name="username" required 
                           placeholder="Nombre de usuario único"
                           pattern="[a-zA-Z0-9_]+" 
                           title="Solo letras, números y guiones bajos">
                </div>
                
                <div class="form-group">
                    <label for="nombre">Nombre completo</label>
                    <input type="text" id="nombre" name="nombre" 
                           placeholder="Ej: Juan Pérez"
                           value="<?php echo htmlspecialchars($_POST['nombre'] ?? ''); ?>">
                    <small>Nombre completo del usuario (opcional)</small>
                </div>
                
                <div class="form-group">
                    <label for="email">Correo Electrónico *</label>
                    <input type="email" id="email" name="email" required 
                           placeholder="usuario@ejemplo.com">
                    <small>Se enviará la contraseña generada a este correo</small>
                </div>
                
                <div class="form-group">
                    <label for="telefono">Teléfono</label>
                    <input type="tel" id="telefono" name="telefono" 
                           placeholder="Ej: +54 9 11 1234-5678"
                           pattern="[+]?[0-9\s\-()]+"
                           value="<?php echo htmlspecialchars($_POST['telefono'] ?? ''); ?>">
                    <small>Teléfono de contacto (opcional). Se mostrará en los productos para que los interesados puedan contactarte.</small>
                </div>
                
                <div class="form-group">
                    <label for="tipo">Tipo de Usuario *</label>
                    <select id="tipo" name="tipo" required onchange="toggleNombreTienda()">
                        <option value="tienda">Tienda</option>
                        <option value="admin">Administrador</option>
                    </select>
                    <small>El tipo de usuario determina los permisos en el sistema</small>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    ➕ Crear Usuario
                </button>
                
                <script>
                function toggleNombreTienda() {
                    const tipo = document.getElementById('tipo').value;
                    const grupo = document.getElementById('nombre-tienda-group');
                    const input = document.getElementById('nombre_tienda');
                    
                    if (tipo === 'tienda') {
                        grupo.style.display = 'block';
                        input.removeAttribute('disabled');
                    } else {
                        grupo.style.display = 'none';
                        input.setAttribute('disabled', 'disabled');
                        input.value = '';
                    }
                }
                // Ejecutar al cargar la página
                toggleNombreTienda();
                </script>
            </form>
        </section>

        <section class="lista-productos">
            <h2>Lista de Usuarios (<?php echo count($usuarios); ?>)</h2>
            
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Usuario</th>
                        <th>Correo</th>
                        <th>Tipo</th>
                        <th>Estado</th>
                        <th>Fecha Creación</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($usuarios)): ?>
                        <tr>
                            <td colspan="7" class="sin-datos">No hay usuarios registrados</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($usuarios as $usuario): ?>
                            <tr>
                                <td><?php echo $usuario['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($usuario['username']); ?></strong></td>
                                <td><?php echo htmlspecialchars($usuario['email'] ?? '-'); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo ($usuario['tipo'] ?? 'tienda') === 'admin' ? 'vendido' : 'reservado'; ?>">
                                        <?php echo ucfirst($usuario['tipo'] ?? 'tienda'); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo ($usuario['activo'] ?? 1) ? 'disponible' : 'vendido'; ?>">
                                        <?php echo ($usuario['activo'] ?? 1) ? 'Activo' : 'Inactivo'; ?>
                                    </span>
                                </td>
                                <td><?php echo date('d/m/Y H:i', strtotime($usuario['fecha_creacion'])); ?></td>
                                <td class="acciones">
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('¿Estás seguro de resetear la contraseña de <?php echo htmlspecialchars($usuario['username']); ?>? Se generará una nueva contraseña y se enviará por correo.');">
                                        <input type="hidden" name="accion" value="resetear_password">
                                        <input type="hidden" name="id" value="<?php echo $usuario['id']; ?>">
                                        <button type="submit" class="btn-small btn-edit" title="Resetear contraseña">🔑 Resetear</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>
        <?php elseif ($tab_activa === 'mi-tienda' && !$isAdmin && $tiendaId): ?>
        
        <!-- Sección de Administración de Tienda -->
        <section class="formulario-producto">
            <h2>🏪 Administrar Mi Tienda</h2>
            <form method="POST">
                <input type="hidden" name="accion" value="actualizar_tienda">
                
                <div class="form-group">
                    <label for="nombre">Nombre de la Tienda *</label>
                    <input type="text" id="nombre" name="nombre" required 
                           value="<?php echo htmlspecialchars($tiendaActual['nombre'] ?? ''); ?>"
                           placeholder="Ej: Mi Tienda">
                    <small>Este es el nombre que verán los visitantes en tu tienda</small>
                </div>
                
                <div class="form-group">
                    <label for="slug">URL de la Tienda (Slug) *</label>
                    <div style="display: flex; align-items: center; gap: 10px; margin-top: 5px;">
                        <span style="color: #737373;">quierovender.com/</span>
                        <input type="text" id="slug" name="slug" required 
                               value="<?php echo htmlspecialchars($tiendaActual['slug'] ?? ''); ?>"
                               pattern="[a-z0-9-]+"
                               style="flex: 1;"
                               placeholder="mi-tienda">
                    </div>
                    <small style="margin-top: 8px; display: block;">Solo letras minúsculas, números y guiones. Tu tienda será accesible en: <strong>quierovender.com/<?php echo htmlspecialchars($tiendaActual['slug'] ?? 'slug'); ?></strong></small>
                </div>
                
                <div class="form-group">
                    <label for="descripcion">Descripción</label>
                    <textarea id="descripcion" name="descripcion" rows="4" 
                              placeholder="Describe brevemente tu tienda (opcional)"><?php echo htmlspecialchars($tiendaActual['descripcion'] ?? ''); ?></textarea>
                    <small>Esta descripción aparecerá en la página pública de tu tienda</small>
                </div>
                
                <div class="form-group">
                    <label for="tema">Tema de Colores</label>
                    <div id="temas-container" style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-top: 10px;">
                        <?php 
                        $temas = [
                            'azul' => ['nombre' => 'Azul', 'color' => '#3b82f6', 'preview' => '🔵'],
                            'verde' => ['nombre' => 'Verde', 'color' => '#10b981', 'preview' => '🟢'],
                            'purpura' => ['nombre' => 'Púrpura', 'color' => '#8b5cf6', 'preview' => '🟣'],
                            'rojo' => ['nombre' => 'Rojo', 'color' => '#ef4444', 'preview' => '🔴'],
                            'naranja' => ['nombre' => 'Naranja', 'color' => '#f97316', 'preview' => '🟠'],
                            'teal' => ['nombre' => 'Turquesa', 'color' => '#14b8a6', 'preview' => '🔷'],
                            'rosa' => ['nombre' => 'Rosa', 'color' => '#ec4899', 'preview' => '🌸'],
                            'gris' => ['nombre' => 'Gris Elegante', 'color' => '#6b7280', 'preview' => '⚫']
                        ];
                        $temaActual = $tiendaActual['tema'] ?? 'azul';
                        foreach ($temas as $valor => $info): 
                        ?>
                        <label style="cursor: pointer; display: flex; flex-direction: column; align-items: center; padding: 15px; border: 2px solid <?php echo $temaActual === $valor ? $info['color'] : '#e5e5e5'; ?>; border-radius: 12px; background: <?php echo $temaActual === $valor ? $info['color'] . '15' : 'white'; ?>; transition: all 0.2s;">
                            <input type="radio" name="tema" value="<?php echo $valor; ?>" <?php echo $temaActual === $valor ? 'checked' : ''; ?> style="display: none;">
                            <span style="font-size: 2em; margin-bottom: 8px;"><?php echo $info['preview']; ?></span>
                            <span style="font-weight: 600; color: #000000; font-size: 0.9em;"><?php echo $info['nombre']; ?></span>
                            <div style="width: 100%; height: 4px; background: <?php echo $info['color']; ?>; border-radius: 2px; margin-top: 8px;"></div>
                        </label>
                        <?php endforeach; ?>
                    </div>
                    <small style="margin-top: 10px; display: block;">Elige el tema de colores para personalizar la apariencia de tu tienda</small>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    💾 Guardar Cambios
                </button>
            </form>
        </section>
        
        <!-- Sección de Datos de Contacto -->
        <section class="formulario-producto" style="margin-top: 40px;">
            <h2>📞 Mis Datos de Contacto</h2>
            <p style="color: #737373; margin-bottom: 25px;">Estos datos aparecerán en el botón "Me interesa" de tus productos para que los compradores puedan contactarte.</p>
            <form method="POST">
                <input type="hidden" name="accion" value="actualizar_datos_contacto">
                
                <div class="form-group">
                    <label for="nombre_usuario">Nombre completo</label>
                    <input type="text" id="nombre_usuario" name="nombre_usuario" 
                           value="<?php echo htmlspecialchars($currentUser['nombre'] ?? ''); ?>"
                           placeholder="Ej: Juan Pérez">
                    <small>Tu nombre completo (opcional)</small>
                </div>
                
                <div class="form-group">
                    <label for="email">Correo Electrónico *</label>
                    <input type="email" id="email" name="email" required 
                           value="<?php echo htmlspecialchars($currentUser['email'] ?? ''); ?>"
                           placeholder="tu@email.com">
                    <small>Este correo aparecerá en tus productos para que los interesados puedan contactarte</small>
                </div>
                
                <div class="form-group">
                    <label for="telefono">Teléfono</label>
                    <input type="tel" id="telefono" name="telefono" 
                           value="<?php echo htmlspecialchars($currentUser['telefono'] ?? ''); ?>"
                           placeholder="Ej: +54 9 11 1234-5678"
                           pattern="[+]?[0-9\s\-()]+">
                    <small>Tu teléfono de contacto (opcional). Aparecerá junto con tu email en los productos</small>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    💾 Guardar Datos de Contacto
                </button>
            </form>
        </section>
        
        <section class="lista-productos" style="margin-top: 40px;">
            <h2>Información de la Tienda</h2>
            <div style="background: white; padding: 30px; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid #e5e5e5;">
                <div style="margin-bottom: 20px;">
                    <strong style="color: #737373; display: block; margin-bottom: 5px;">URL de tu tienda:</strong>
                    <a href="<?php echo '/' . htmlspecialchars($tiendaActual['slug'] ?? ''); ?>" target="_blank" 
                       style="color: #000000; text-decoration: none; font-size: 1.1em; font-weight: 600;">
                        quierovender.com/<?php echo htmlspecialchars($tiendaActual['slug'] ?? ''); ?>
                        <svg style="width: 16px; height: 16px; display: inline-block; margin-left: 6px; vertical-align: middle;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path>
                            <polyline points="15 3 21 3 21 9"></polyline>
                            <line x1="10" y1="14" x2="21" y2="3"></line>
                        </svg>
                    </a>
                    <small style="color: #737373; display: block; margin-top: 8px;">Haz clic para ver tu tienda pública</small>
                </div>
                <div style="margin-bottom: 20px;">
                    <strong style="color: #737373; display: block; margin-bottom: 5px;">Estado:</strong>
                    <span style="padding: 6px 12px; border-radius: 6px; font-size: 0.9em; font-weight: 500; background: <?php echo ($tiendaActual['activa'] ?? 1) ? '#000000' : '#737373'; ?>; color: white;">
                        <?php echo ($tiendaActual['activa'] ?? 1) ? '✓ Activa' : '✗ Inactiva'; ?>
                    </span>
                </div>
                <div>
                    <strong style="color: #737373; display: block; margin-bottom: 5px;">Fecha de creación:</strong>
                    <span style="color: #000000;">
                        <?php echo date('d/m/Y H:i', strtotime($tiendaActual['fecha_creacion'] ?? 'now')); ?>
                    </span>
                </div>
            </div>
        </section>
        <?php endif; ?>
        
        <?php if ($tab_activa === 'estadisticas' && !$isAdmin && $tiendaId && $estadisticas): ?>
        <section class="formulario-producto">
            <h2>📊 Estadísticas de mi Tienda</h2>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px;">
                <div style="background: white; padding: 25px; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid #e5e5e5;">
                    <div style="color: #94a3b8; font-size: 0.9em; margin-bottom: 8px;">Total de Productos</div>
                    <div style="font-size: 2.5em; font-weight: 700; color: #000000;"><?php echo $estadisticas['total_productos'] ?? 0; ?></div>
                </div>
                
                <div style="background: white; padding: 25px; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid #e5e5e5;">
                    <div style="color: #94a3b8; font-size: 0.9em; margin-bottom: 8px;">Disponibles</div>
                    <div style="font-size: 2.5em; font-weight: 700; color: #000000;"><?php echo $estadisticas['por_estado']['disponible'] ?? 0; ?></div>
                </div>
                
                <div style="background: white; padding: 25px; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid #e5e5e5;">
                    <div style="color: #94a3b8; font-size: 0.9em; margin-bottom: 8px;">Reservados</div>
                    <div style="font-size: 2.5em; font-weight: 700; color: #525252;"><?php echo $estadisticas['por_estado']['reservado'] ?? 0; ?></div>
                </div>
                
                <div style="background: white; padding: 25px; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid #e5e5e5;">
                    <div style="color: #94a3b8; font-size: 0.9em; margin-bottom: 8px;">Vendidos</div>
                    <div style="font-size: 2.5em; font-weight: 700; color: #d4d4d4;"><?php echo $estadisticas['por_estado']['vendido'] ?? 0; ?></div>
                </div>
            </div>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px;">
                <div style="background: white; padding: 25px; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid #e5e5e5;">
                    <div style="color: #94a3b8; font-size: 0.9em; margin-bottom: 8px;">Ingresos por Ventas</div>
                    <div style="font-size: 2em; font-weight: 700; color: #059669;">$<?php echo number_format($estadisticas['ingresos_vendidos'] ?? 0, 0, ',', '.'); ?></div>
                    <small style="color: #94a3b8;">Valor total de productos vendidos</small>
                </div>
                
                <div style="background: white; padding: 25px; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid #e5e5e5;">
                    <div style="color: #94a3b8; font-size: 0.9em; margin-bottom: 8px;">Valor en Disponibles</div>
                    <div style="font-size: 2em; font-weight: 700; color: #000000;">$<?php echo number_format($estadisticas['valor_disponibles'] ?? 0, 0, ',', '.'); ?></div>
                    <small style="color: #94a3b8;">Valor total de productos disponibles</small>
                </div>
                
                <div style="background: white; padding: 25px; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid #e5e5e5;">
                    <div style="color: #94a3b8; font-size: 0.9em; margin-bottom: 8px;">Precio Promedio</div>
                    <div style="font-size: 2em; font-weight: 700; color: #000000;">$<?php echo number_format($estadisticas['precio_promedio'] ?? 0, 0, ',', '.'); ?></div>
                    <small style="color: #94a3b8;">Precio promedio de todos los productos</small>
                </div>
            </div>
            
            <div style="background: white; padding: 25px; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid #e5e5e5;">
                <h3 style="margin-bottom: 20px; color: #000000;">📈 Este Mes</h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
                    <div>
                        <div style="color: #94a3b8; font-size: 0.9em; margin-bottom: 5px;">Productos Creados</div>
                        <div style="font-size: 1.8em; font-weight: 700; color: #000000;"><?php echo $estadisticas['creados_mes'] ?? 0; ?></div>
                    </div>
                    <div>
                        <div style="color: #94a3b8; font-size: 0.9em; margin-bottom: 5px;">Productos Vendidos</div>
                        <div style="font-size: 1.8em; font-weight: 700; color: #059669;"><?php echo $estadisticas['vendidos_mes'] ?? 0; ?></div>
                    </div>
                </div>
            </div>
        </section>
        <?php endif; ?>
        
        <?php if ($tab_activa === 'cambiar-password'): ?>
        <section class="formulario-producto">
            <h2>🔒 Cambiar Contraseña</h2>
            <p style="color: #737373; margin-bottom: 25px;">Actualiza tu contraseña de acceso al panel de administración.</p>
            
            <form method="POST">
                <input type="hidden" name="accion" value="cambiar_password">
                
                <div class="form-group">
                    <label for="password_actual">Contraseña Actual *</label>
                    <input type="password" id="password_actual" name="password_actual" required 
                           placeholder="Ingresa tu contraseña actual" autocomplete="current-password">
                    <small>Necesitas confirmar tu contraseña actual para realizar el cambio</small>
                </div>
                
                <div class="form-group">
                    <label for="password_nueva">Nueva Contraseña *</label>
                    <input type="password" id="password_nueva" name="password_nueva" required 
                           placeholder="Ingresa tu nueva contraseña" autocomplete="new-password" minlength="6">
                    <small>Mínimo 6 caracteres. Elige una contraseña segura.</small>
                </div>
                
                <div class="form-group">
                    <label for="password_nueva_confirmar">Confirmar Nueva Contraseña *</label>
                    <input type="password" id="password_nueva_confirmar" name="password_nueva_confirmar" required 
                           placeholder="Confirma tu nueva contraseña" autocomplete="new-password" minlength="6">
                    <small>Debe coincidir con la nueva contraseña</small>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    🔒 Actualizar Contraseña
                </button>
            </form>
        </section>
        <?php endif; ?>
        
        <?php if ($tab_activa === '2fa'): ?>
        <section class="formulario-producto">
            <h2>🔐 Autenticación de Dos Factores (2FA)</h2>
            
            <?php
            $twoFactorEnabled = false;
            $twoFactorSecret = null;
            try {
                $stmt = $pdo->prepare("SELECT two_factor_enabled, two_factor_secret FROM usuarios WHERE id = ?");
                $stmt->execute([$currentUser['id']]);
                $user2FA = $stmt->fetch();
                if ($user2FA) {
                    $twoFactorEnabled = $user2FA['two_factor_enabled'] ?? 0;
                    $twoFactorSecret = $user2FA['two_factor_secret'] ?? null;
                }
            } catch (PDOException $e) {}
            
            $secretTemp = $_SESSION['2fa_secret_temp'] ?? null;
            if ($secretTemp) {
                $twoFactorSecret = $secretTemp;
            }
            ?>
            
            <?php if ($twoFactorEnabled && $twoFactorSecret && !$secretTemp): ?>
                <div style="background: #d1fae5; border: 1px solid #059669; padding: 20px; border-radius: 12px; margin-bottom: 30px;">
                    <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 15px;">
                        <span style="font-size: 1.5em;">✅</span>
                        <strong style="color: #065f46;">Autenticación 2FA está activada</strong>
                    </div>
                    <p style="color: #047857; margin: 0;">
                        Tu cuenta está protegida con autenticación de dos factores.
                    </p>
                </div>
                
                <form method="POST" style="background: white; padding: 25px; border-radius: 12px; border: 1px solid #e5e5e5;">
                    <input type="hidden" name="accion" value="desactivar_2fa">
                    <h3 style="margin-bottom: 15px; color: #dc2626;">Desactivar 2FA</h3>
                    <p style="color: #737373; margin-bottom: 20px;">
                        Para desactivar 2FA, debes verificar con un código de tu aplicación autenticadora.
                    </p>
                    
                    <div class="form-group">
                        <label for="codigo_verificacion">Código de Verificación *</label>
                        <input type="text" id="codigo_verificacion" name="codigo_verificacion" required 
                               placeholder="000000" maxlength="6" pattern="[0-9]{6}"
                               style="text-align: center; font-size: 1.2em; letter-spacing: 0.2em; width: 200px;">
                    </div>
                    
                    <button type="submit" class="btn btn-primary" style="background: #dc2626;">
                        🚫 Desactivar 2FA
                    </button>
                </form>
            <?php elseif ($secretTemp): ?>
                <div style="background: #fff3cd; border: 1px solid #ffc107; padding: 25px; border-radius: 12px; margin-bottom: 30px;">
                    <h3 style="margin-bottom: 15px; color: #856404;">⚠️ Configura tu aplicación autenticadora</h3>
                    <p style="color: #856404; margin-bottom: 20px;">
                        Escanea este código QR con una aplicación autenticadora.
                    </p>
                    
                    <div style="background: white; padding: 20px; border-radius: 8px; display: inline-block; margin-bottom: 20px;">
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=<?php echo urlencode(generarURL2FA($secretTemp, $currentUser['username'])); ?>" alt="QR Code 2FA">
                    </div>
                    
                    <div style="background: #f8fafc; padding: 15px; border-radius: 8px; margin-top: 20px;">
                        <strong style="display: block; margin-bottom: 8px;">Código secreto:</strong>
                        <code style="background: white; padding: 10px 15px; border-radius: 6px; font-size: 1.1em; letter-spacing: 0.1em; color: #000000; display: inline-block;">
                            <?php echo chunk_split($secretTemp, 4, ' '); ?>
                        </code>
                    </div>
                </div>
                
                <form method="POST" style="background: white; padding: 25px; border-radius: 12px; border: 1px solid #e5e5e5;">
                    <input type="hidden" name="accion" value="confirmar_2fa">
                    <input type="hidden" name="secret" value="<?php echo htmlspecialchars($secretTemp); ?>">
                    
                    <div class="form-group">
                        <label for="codigo_verificacion">Verifica el código de tu aplicación *</label>
                        <input type="text" id="codigo_verificacion" name="codigo_verificacion" required 
                               placeholder="000000" maxlength="6" pattern="[0-9]{6}"
                               style="text-align: center; font-size: 1.2em; letter-spacing: 0.2em; width: 200px;">
                    </div>
                    
                    <button type="submit" class="btn btn-primary">✅ Activar 2FA</button>
                    <a href="?tab=2fa" class="btn btn-secondary" style="margin-left: 10px;">Cancelar</a>
                </form>
            <?php else: ?>
                <div style="background: #eff6ff; border: 1px solid #3b82f6; padding: 25px; border-radius: 12px; margin-bottom: 30px;">
                    <h3 style="margin-bottom: 15px; color: #1e40af;">🛡️ Protege tu cuenta con 2FA</h3>
                    <p style="color: #1e3a8a; margin-bottom: 15px;">
                        La autenticación de dos factores añade una capa adicional de seguridad a tu cuenta.
                    </p>
                </div>
                
                <form method="POST">
                    <input type="hidden" name="accion" value="activar_2fa">
                    <button type="submit" class="btn btn-primary" style="font-size: 1.1em; padding: 15px 30px;">
                        🔐 Activar Autenticación 2FA
                    </button>
                </form>
            <?php endif; ?>
        </section>
        <?php endif; ?>
        
        <?php if ($tab_activa === 'usuarios' && $isAdmin): ?>
        <!-- Esta sección ya existe más arriba, no necesitamos duplicarla -->
        <?php endif; ?>
    </main>
    
    <script>
        // Script global para notificaciones (funciona en todas las pestañas)
        document.addEventListener('DOMContentLoaded', function() {
            const btnNotificaciones = document.getElementById('btn-notificaciones');
            const dropdownNotificaciones = document.getElementById('notificaciones-dropdown');
            
            if (btnNotificaciones && dropdownNotificaciones) {
                // Toggle notificaciones
                btnNotificaciones.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    const isVisible = dropdownNotificaciones.style.display === 'block';
                    dropdownNotificaciones.style.display = isVisible ? 'none' : 'block';
                });
                
                // Cerrar al hacer click fuera
                document.addEventListener('click', function(e) {
                    if (btnNotificaciones && dropdownNotificaciones) {
                        const btnContainer = btnNotificaciones.closest('.notificaciones-icon');
                        if (!btnContainer.contains(e.target) && !dropdownNotificaciones.contains(e.target)) {
                            dropdownNotificaciones.style.display = 'none';
                        }
                    }
                });
                
                // Marcar como leída al hacer click en notificación
                document.querySelectorAll('.notificacion-item').forEach(item => {
                    item.addEventListener('click', function(e) {
                        e.stopPropagation();
                        const notifId = this.getAttribute('data-id');
                        if (notifId) {
                            fetch('admin', {
                                method: 'POST',
                                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                                body: 'accion=marcar_notificacion_leida&notificacion_id=' + notifId
                            }).then(() => {
                                this.style.background = '';
                                const dot = this.querySelector('span[style*="background: #000000"]');
                                if (dot) dot.remove();
                            });
                        }
                    });
                });
            }
        });
    </script>

    <footer>
        <div class="container">
            <p>© <?php echo date('Y'); ?> QuieroVender - Tu tienda personal para vender lo que ya no necesitas</p>
        </div>
    </footer>
</body>
</html>
<?php
// Finalizar output buffering
if (ob_get_level()) {
    ob_end_flush();
}
?>

