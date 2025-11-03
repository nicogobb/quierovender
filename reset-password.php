<?php
require_once 'config/config.php';
require_once 'config/auth.php';

// Si ya está logueado, redirigir al admin
if (isLoggedIn()) {
    header('Location: ' . url('admin'));
    exit;
}

$error = '';
$success = '';
$token = $_GET['token'] ?? '';
$mostrarFormulario = false;
$usuarioId = null;

// Validar token
if ($token) {
    $usuarioId = validarTokenRecuperacion(getDBConnection(), $token);
    if ($usuarioId) {
        $mostrarFormulario = true;
    } else {
        $error = 'El enlace de recuperación es inválido o ha expirado. Por favor, solicita uno nuevo.';
    }
}

// Procesar cambio de contraseña
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nueva_password'])) {
    $token = $_POST['token'] ?? '';
    $nuevaPassword = $_POST['nueva_password'] ?? '';
    $confirmarPassword = $_POST['confirmar_password'] ?? '';
    
    $pdo = getDBConnection();
    $usuarioId = validarTokenRecuperacion($pdo, $token);
    
    if (!$usuarioId) {
        $error = 'El token es inválido o ha expirado';
    } elseif (empty($nuevaPassword) || strlen($nuevaPassword) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres';
    } elseif ($nuevaPassword !== $confirmarPassword) {
        $error = 'Las contraseñas no coinciden';
    } else {
        // Actualizar contraseña
        $passwordHash = password_hash($nuevaPassword, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE usuarios SET password = ? WHERE id = ?");
        
        if ($stmt->execute([$passwordHash, $usuarioId])) {
            // Marcar token como usado
            marcarTokenUsado($pdo, $token);
            $success = 'Contraseña actualizada correctamente. Puedes iniciar sesión ahora.';
            $mostrarFormulario = false;
        } else {
            $error = 'Error al actualizar la contraseña';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Contraseña - QuieroVender</title>
    <link rel="icon" type="image/svg+xml" href="favicon.svg">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body {
            background: linear-gradient(135deg, #f5f5f5 0%, #ffffff 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .reset-container {
            background: white;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            max-width: 450px;
            width: 100%;
        }
        .reset-container h1 {
            margin-bottom: 10px;
            color: #000000;
        }
        .reset-container p {
            color: #737373;
            margin-bottom: 30px;
        }
    </style>
</head>
<body>
    <div class="reset-container">
        <h1>🔒 Recuperar Contraseña</h1>
        
        <?php if ($error): ?>
            <div class="mensaje mensaje-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="mensaje mensaje-success"><?php echo htmlspecialchars($success); ?></div>
            <div style="margin-top: 30px; text-align: center;">
                <a href="login" class="btn-login" style="display: inline-block;">Iniciar Sesión</a>
            </div>
        <?php elseif ($mostrarFormulario): ?>
            <p>Ingresa tu nueva contraseña:</p>
            
            <form method="POST">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                
                <div class="form-group">
                    <label for="nueva_password">Nueva Contraseña *</label>
                    <input type="password" id="nueva_password" name="nueva_password" required 
                           placeholder="Mínimo 6 caracteres" minlength="6" autofocus>
                    <small>Mínimo 6 caracteres</small>
                </div>
                
                <div class="form-group">
                    <label for="confirmar_password">Confirmar Contraseña *</label>
                    <input type="password" id="confirmar_password" name="confirmar_password" required 
                           placeholder="Repite tu nueva contraseña" minlength="6">
                </div>
                
                <button type="submit" class="btn-login">Cambiar Contraseña</button>
            </form>
        <?php else: ?>
            <p>Por favor, usa el enlace que recibiste por correo electrónico para recuperar tu contraseña.</p>
            <div style="margin-top: 30px; text-align: center;">
                <a href="login" class="btn-login" style="display: inline-block;">Volver al Login</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>

