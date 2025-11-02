<?php
require_once 'config/auth.php';

// Requerir que el usuario esté logueado
requireLogin();

$currentUser = getCurrentUser();

// Función helper para generar URLs del admin
function adminUrl($path = 'admin.php', $params = []) {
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
                $nombre = $_POST['nombre'] ?? '';
                $descripcion = $_POST['descripcion'] ?? '';
                $precio = $_POST['precio'] ?? 0;
                $estado = $_POST['estado'] ?? ESTADO_DISPONIBLE;
                $imagen = $_POST['imagen'] ?? null;
                
                $stmt = $pdo->prepare("INSERT INTO productos (nombre, descripcion, precio, estado, imagen) VALUES (?, ?, ?, ?, ?)");
                if ($stmt->execute([$nombre, $descripcion, $precio, $estado, $imagen])) {
                    header('Location: ' . adminUrl('admin.php', ['success' => 'created']));
                    exit;
                } else {
                    $mensaje = 'Error al crear el producto';
                    $mensaje_tipo = 'error';
                }
                break;
                
            case 'actualizar':
                $id = $_POST['id'] ?? 0;
                $nombre = $_POST['nombre'] ?? '';
                $descripcion = $_POST['descripcion'] ?? '';
                $precio = $_POST['precio'] ?? 0;
                $estado = $_POST['estado'] ?? ESTADO_DISPONIBLE;
                $imagen = $_POST['imagen'] ?? null;
                
                $stmt = $pdo->prepare("UPDATE productos SET nombre = ?, descripcion = ?, precio = ?, estado = ?, imagen = ? WHERE id = ?");
                if ($stmt->execute([$nombre, $descripcion, $precio, $estado, $imagen, $id])) {
                    header('Location: ' . adminUrl('admin.php', ['success' => 'updated']));
                    exit;
                } else {
                    $mensaje = 'Error al actualizar el producto';
                    $mensaje_tipo = 'error';
                }
                break;
                
            case 'eliminar':
                $id = $_POST['id'] ?? 0;
                $stmt = $pdo->prepare("DELETE FROM productos WHERE id = ?");
                if ($stmt->execute([$id])) {
                    header('Location: ' . adminUrl('admin.php', ['success' => 'deleted']));
                    exit;
                } else {
                    $mensaje = 'Error al eliminar el producto';
                    $mensaje_tipo = 'error';
                }
                break;
                
            case 'cambiar_estado':
                $id = $_POST['id'] ?? 0;
                $estado = $_POST['estado'] ?? ESTADO_DISPONIBLE;
                $stmt = $pdo->prepare("UPDATE productos SET estado = ? WHERE id = ?");
                if ($stmt->execute([$estado, $id])) {
                    header('Location: ' . adminUrl('admin.php', ['success' => 'status_changed']));
                    exit;
                } else {
                    $mensaje = 'Error al actualizar el estado';
                    $mensaje_tipo = 'error';
                }
                break;
        }
    }
}

// Obtener todos los productos
$pdo = getDBConnection();
$stmt = $pdo->query("SELECT * FROM productos ORDER BY fecha_creacion DESC");
$productos = $stmt->fetchAll();

// Obtener producto para editar si existe
$producto_editar = null;
if (isset($_GET['editar'])) {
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
                    </p>
                </div>
                <div style="display: flex; gap: 10px;">
                    <a href="index.php" class="volver">← Volver al sitio</a>
                    <a href="logout.php" class="volver" style="background: rgba(239, 68, 68, 0.2);">Cerrar Sesión</a>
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
            }
        }
        if ($mensaje): ?>
            <div class="mensaje mensaje-<?php echo $mensaje_tipo; ?>">
                <?php echo htmlspecialchars($mensaje); ?>
            </div>
        <?php endif; ?>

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
                                    <a href="<?php echo adminUrl('admin.php', ['editar' => $producto['id']]); ?>" class="btn-small btn-edit">Editar</a>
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
    </main>
</body>
</html>

