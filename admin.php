<?php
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
    return $path . ($params ? '?' . http_build_query($params) : '');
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
                
                // Obtener tienda_id del usuario actual
                if (!$tiendaId) {
                    $mensaje = 'No tienes una tienda asignada. Contacta al administrador.';
                    $mensaje_tipo = 'error';
                    break;
                }
                
                // Manejar subida de imagen
                $imagen = null;
                if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
                    $imagenSubida = subirImagenProducto($_FILES['imagen'], $tiendaId);
                    if ($imagenSubida) {
                        $imagen = $imagenSubida;
                    } else {
                        $mensaje = 'Error al subir la imagen. Verifica que sea JPG, PNG, GIF o WebP y que no exceda 5MB';
                        $mensaje_tipo = 'error';
                        break;
                    }
                }
                
                $stmt = $pdo->prepare("INSERT INTO productos (nombre, descripcion, precio, estado, imagen, tienda_id) VALUES (?, ?, ?, ?, ?, ?)");
                if ($stmt->execute([$nombre, $descripcion, $precio, $estado, $imagen, $tiendaId])) {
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
                
                // Manejar subida de imagen
                $imagen = $productoExistente['imagen']; // Mantener la imagen actual por defecto
                if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
                    $imagenSubida = subirImagenProducto($_FILES['imagen'], $tiendaId, $imagen);
                    if ($imagenSubida) {
                        $imagen = $imagenSubida;
                    } else {
                        $mensaje = 'Error al subir la imagen. Verifica que sea JPG, PNG, GIF o WebP y que no exceda 5MB';
                        $mensaje_tipo = 'error';
                        break;
                    }
                } elseif (isset($_POST['eliminar_imagen']) && $_POST['eliminar_imagen'] === '1') {
                    // Si se marca eliminar imagen, borrar el archivo y limpiar el campo
                    if ($imagen) {
                        eliminarImagenProducto($imagen);
                    }
                    $imagen = null;
                }
                
                $stmt = $pdo->prepare("UPDATE productos SET nombre = ?, descripcion = ?, precio = ?, estado = ?, imagen = ? WHERE id = ?");
                if ($stmt->execute([$nombre, $descripcion, $precio, $estado, $imagen, $id])) {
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
                
                // Actualizar la tienda
                try {
                    $stmt = $pdo->prepare("UPDATE tiendas SET nombre = ?, slug = ?, descripcion = ? WHERE id = ? AND usuario_id = ?");
                    if ($stmt->execute([$nombre, $slug, $descripcion, $tiendaId, $currentUser['id']])) {
                        // Actualizar $tiendaActual para reflejar los cambios
                        $tiendaActual['nombre'] = $nombre;
                        $tiendaActual['slug'] = $slug;
                        $tiendaActual['descripcion'] = $descripcion;
                        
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
        }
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
if (isset($_GET['editar']) && !$isAdmin) {
    $id = $_GET['editar'];
    $stmt = $pdo->prepare("SELECT * FROM productos WHERE id = ?");
    $stmt->execute([$id]);
    $producto_editar = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administración - Venta de Artículos</title>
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
                <a href="/" class="volver">← Volver al sitio</a>
                <a href="logout" class="volver logout">Cerrar Sesión</a>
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
            }
        }
        if ($mensaje): ?>
            <div class="mensaje mensaje-<?php echo $mensaje_tipo; ?>">
                <?php echo htmlspecialchars($mensaje); ?>
            </div>
        <?php endif; ?>

        <!-- Pestañas de navegación -->
        <div style="display: flex; gap: 10px; margin-bottom: 30px; border-bottom: 2px solid #e5e5e5;">
            <?php if (!$isAdmin): ?>
            <a href="?tab=productos" style="padding: 12px 24px; text-decoration: none; color: <?php echo $tab_activa === 'productos' ? '#000000' : '#737373'; ?>; border-bottom: 2px solid <?php echo $tab_activa === 'productos' ? '#000000' : 'transparent'; ?>; margin-bottom: -2px; font-weight: <?php echo $tab_activa === 'productos' ? '600' : '400'; ?>; transition: all 0.2s;">
                📦 Productos
            </a>
            <?php if ($tiendaId): ?>
            <a href="?tab=mi-tienda" style="padding: 12px 24px; text-decoration: none; color: <?php echo $tab_activa === 'mi-tienda' ? '#000000' : '#737373'; ?>; border-bottom: 2px solid <?php echo $tab_activa === 'mi-tienda' ? '#000000' : 'transparent'; ?>; margin-bottom: -2px; font-weight: <?php echo $tab_activa === 'mi-tienda' ? '600' : '400'; ?>; transition: all 0.2s;">
                🏪 Mi Tienda
            </a>
            <?php endif; ?>
            <?php endif; ?>
            <?php if ($isAdmin): ?>
            <a href="?tab=usuarios" style="padding: 12px 24px; text-decoration: none; color: <?php echo $tab_activa === 'usuarios' ? '#000000' : '#737373'; ?>; border-bottom: 2px solid <?php echo $tab_activa === 'usuarios' ? '#000000' : 'transparent'; ?>; margin-bottom: -2px; font-weight: <?php echo $tab_activa === 'usuarios' ? '600' : '400'; ?>; transition: all 0.2s;">
                👥 Usuarios
            </a>
            <?php endif; ?>
            <a href="?tab=cambiar-password" style="padding: 12px 24px; text-decoration: none; color: <?php echo $tab_activa === 'cambiar-password' ? '#000000' : '#737373'; ?>; border-bottom: 2px solid <?php echo $tab_activa === 'cambiar-password' ? '#000000' : 'transparent'; ?>; margin-bottom: -2px; font-weight: <?php echo $tab_activa === 'cambiar-password' ? '600' : '400'; ?>; transition: all 0.2s;">
                🔒 Cambiar Contraseña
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
                    <label for="imagen">Imagen del producto (opcional)</label>
                    
                    <?php if ($producto_editar && !empty($producto_editar['imagen'])): ?>
                    <div style="margin-bottom: 15px; padding: 20px; background: #fafafa; border-radius: 12px; border: 1px solid #e5e5e5;">
                        <div style="display: flex; align-items: flex-start; gap: 20px; margin-bottom: 15px;">
                            <div style="flex-shrink: 0;">
                                <?php 
                                $rutaImagen = getImagenProducto($producto_editar['imagen']);
                                if ($rutaImagen): ?>
                                <img src="<?php echo htmlspecialchars($rutaImagen); ?>" 
                                     alt="Imagen actual" 
                                     style="width: 120px; height: 120px; object-fit: cover; border-radius: 8px; border: 1px solid #e5e5e5; display: block;">
                                <?php endif; ?>
                            </div>
                            <div style="flex: 1; min-width: 0;">
                                <strong style="display: block; margin-bottom: 8px; color: #000000; font-size: 0.95em;">Imagen actual</strong>
                                <span style="color: #737373; font-size: 0.85em; word-break: break-all; display: block;"><?php echo htmlspecialchars($producto_editar['imagen']); ?></span>
                            </div>
                        </div>
                        <div style="border-top: 1px solid #e5e5e5; padding-top: 15px;">
                            <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; font-size: 0.9em; color: #737373;">
                                <input type="checkbox" name="eliminar_imagen" value="1" style="cursor: pointer; width: 16px; height: 16px;">
                                <span>Eliminar imagen actual</span>
                            </label>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <input type="file" id="imagen" name="imagen" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp" style="width: 100%; padding: 10px; border: 2px solid #e5e5e5; border-radius: 8px; background: white; font-size: 0.95em; cursor: pointer;">
                    <small style="display: block; margin-top: 8px; color: #737373; font-size: 0.85em;">
                        Formatos permitidos: JPG, PNG, GIF, WebP | Tamaño máximo: 5MB
                        <?php if (!$producto_editar || empty($producto_editar['imagen'])): ?>
                        <br>Opcional: Puedes agregar una imagen para que tu producto se vea más atractivo
                        <?php else: ?>
                        <br>Deja vacío para mantener la imagen actual, o selecciona una nueva para reemplazarla
                        <?php endif; ?>
                    </small>
                    <div id="preview-imagen" style="margin-top: 15px; display: none; padding: 15px; background: #fafafa; border-radius: 8px; border: 1px solid #e5e5e5;">
                        <strong style="display: block; margin-bottom: 10px; color: #000000; font-size: 0.9em;">Vista previa:</strong>
                        <img id="preview-img" src="" alt="Vista previa" style="max-width: 200px; max-height: 200px; border-radius: 8px; border: 1px solid #e5e5e5; display: block;">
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
                // Vista previa de imagen
                document.getElementById('imagen').addEventListener('change', function(e) {
                    const file = e.target.files[0];
                    if (file) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            const previewDiv = document.getElementById('preview-imagen');
                            const previewImg = document.getElementById('preview-img');
                            previewImg.src = e.target.result;
                            previewDiv.style.display = 'block';
                        };
                        reader.readAsDataURL(file);
                    } else {
                        document.getElementById('preview-imagen').style.display = 'none';
                    }
                });
                
                // Ocultar preview si se marca eliminar imagen
                const eliminarCheckbox = document.querySelector('input[name="eliminar_imagen"]');
                if (eliminarCheckbox) {
                    eliminarCheckbox.addEventListener('change', function() {
                        if (this.checked) {
                            document.getElementById('preview-imagen').style.display = 'none';
                            document.getElementById('imagen').value = '';
                        }
                    });
                }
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
        
        <?php if ($tab_activa === 'usuarios' && $isAdmin): ?>
        <!-- Esta sección ya existe más arriba, no necesitamos duplicarla -->
        <?php endif; ?>
    </main>
</body>
</html>

