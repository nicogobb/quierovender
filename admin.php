<?php
require_once 'config/auth.php';

// Requerir que el usuario esté logueado
requireLogin();

$currentUser = getCurrentUser();

// Verificar si el usuario es admin
$isAdmin = isAdmin();

// Función helper para generar URLs del admin
function adminUrl($path = 'admin', $params = []) {
    return $path . ($params ? '?' . http_build_query($params) : '');
}

// Manejo de acciones
$mensaje = '';
$mensaje_tipo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo = getDBConnection();
    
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
                $imagen = $_POST['imagen'] ?? null;
                
                $stmt = $pdo->prepare("INSERT INTO productos (nombre, descripcion, precio, estado, imagen) VALUES (?, ?, ?, ?, ?)");
                if ($stmt->execute([$nombre, $descripcion, $precio, $estado, $imagen])) {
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
                $imagen = $_POST['imagen'] ?? null;
                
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
                $stmt = $pdo->prepare("DELETE FROM productos WHERE id = ?");
                if ($stmt->execute([$id])) {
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
                $email = trim($_POST['email'] ?? '');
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
                            $stmt = $pdo->prepare("INSERT INTO usuarios (username, password, email, tipo, activo) VALUES (?, ?, ?, ?, 1)");
                            if ($stmt->execute([$username, $passwordHash, $email, $tipo])) {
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
        }
    }
}

// Obtener conexión a la base de datos
$pdo = getDBConnection();

// Obtener todos los productos (solo si no es admin)
$productos = [];
if (!$isAdmin) {
    $stmt = $pdo->query("SELECT * FROM productos ORDER BY fecha_creacion DESC");
    $productos = $stmt->fetchAll();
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
// Admin solo puede ver usuarios, tienda solo puede ver productos
if ($isAdmin) {
    $tab_activa = $_GET['tab'] ?? 'usuarios';
    // Si admin intenta acceder a productos, redirigir a usuarios
    if ($tab_activa === 'productos') {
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
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h1>⚙️ Panel de Administración</h1>
                    <p style="margin: 5px 0 0 0; font-size: 0.9em; opacity: 0.9;">
                        Bienvenido, <strong><?php echo htmlspecialchars($currentUser['nombre'] ?? $currentUser['username']); ?></strong>
                        <?php if ($isAdmin): ?>
                            <span style="background: #C8102E; color: white; padding: 2px 8px; border-radius: 3px; font-size: 0.8em; margin-left: 8px;">Admin</span>
                        <?php else: ?>
                            <span style="background: #64748b; color: white; padding: 2px 8px; border-radius: 3px; font-size: 0.8em; margin-left: 8px;">Tienda</span>
                        <?php endif; ?>
                    </p>
                </div>
                <div style="display: flex; gap: 10px;">
                    <a href="index" class="volver">← Volver al sitio</a>
                    <a href="logout" class="volver" style="background: rgba(239, 68, 68, 0.2);">Cerrar Sesión</a>
                </div>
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
            }
        }
        if ($mensaje): ?>
            <div class="mensaje mensaje-<?php echo $mensaje_tipo; ?>">
                <?php echo htmlspecialchars($mensaje); ?>
            </div>
        <?php endif; ?>

        <!-- Pestañas de navegación -->
        <div style="display: flex; gap: 10px; margin-bottom: 30px; border-bottom: 2px solid #e2e8f0;">
            <?php if (!$isAdmin): ?>
            <a href="?tab=productos" style="padding: 12px 24px; text-decoration: none; color: <?php echo $tab_activa === 'productos' ? '#C8102E' : '#64748b'; ?>; border-bottom: 2px solid <?php echo $tab_activa === 'productos' ? '#C8102E' : 'transparent'; ?>; margin-bottom: -2px; font-weight: <?php echo $tab_activa === 'productos' ? '600' : '400'; ?>;">
                📦 Productos
            </a>
            <?php endif; ?>
            <?php if ($isAdmin): ?>
            <a href="?tab=usuarios" style="padding: 12px 24px; text-decoration: none; color: <?php echo $tab_activa === 'usuarios' ? '#C8102E' : '#64748b'; ?>; border-bottom: 2px solid <?php echo $tab_activa === 'usuarios' ? '#C8102E' : 'transparent'; ?>; margin-bottom: -2px; font-weight: <?php echo $tab_activa === 'usuarios' ? '600' : '400'; ?>;">
                👥 Usuarios
            </a>
            <?php endif; ?>
        </div>

        <?php if ($tab_activa === 'productos'): ?>

        <section class="formulario-producto">
            <h2><?php echo $producto_editar ? 'Editar Producto' : 'Agregar Nuevo Producto'; ?></h2>
            <form method="POST">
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
                    <label for="imagen">Nombre del archivo de imagen (opcional)</label>
                    <input type="text" id="imagen" name="imagen" 
                           placeholder="ej: sofa.jpg"
                           value="<?php echo htmlspecialchars($producto_editar['imagen'] ?? ''); ?>">
                    <small>
                        📁 Coloca las imágenes físicamente en la carpeta <strong>assets/images/</strong> de tu proyecto,<br>
                        luego ingresa aquí solo el nombre del archivo (ej: "sofa.jpg" o "mesa-comedor.png")
                    </small>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <?php echo $producto_editar ? 'Actualizar' : 'Crear'; ?> Producto
                </button>
                
                <?php if ($producto_editar): ?>
                    <a href="<?php echo adminUrl(); ?>" class="btn btn-secondary">Cancelar</a>
                <?php endif; ?>
            </form>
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
                    <label for="email">Correo Electrónico *</label>
                    <input type="email" id="email" name="email" required 
                           placeholder="usuario@ejemplo.com">
                    <small>Se enviará la contraseña generada a este correo</small>
                </div>
                
                <div class="form-group">
                    <label for="tipo">Tipo de Usuario *</label>
                    <select id="tipo" name="tipo" required>
                        <option value="tienda">Tienda</option>
                        <option value="admin">Administrador</option>
                    </select>
                    <small>El tipo de usuario determina los permisos en el sistema</small>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    ➕ Crear Usuario
                </button>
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
        <?php endif; ?>
    </main>
</body>
</html>

