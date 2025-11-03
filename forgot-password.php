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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Por favor ingresa un email válido';
    } else {
        $pdo = getDBConnection();
        
        // Buscar usuario por email
        $stmt = $pdo->prepare("SELECT id, username FROM usuarios WHERE email = ?");
        $stmt->execute([$email]);
        $usuario = $stmt->fetch();
        
        if ($usuario) {
            $token = generarTokenRecuperacion($pdo, $usuario['id']);
            if ($token) {
                @enviarEmailRecuperacion($email, $token);
                $success = 'Si el email existe en nuestro sistema, recibirás instrucciones para recuperar tu contraseña.';
            } else {
                $error = 'Error al generar el token de recuperación';
            }
        } else {
            // Por seguridad, mostrar el mismo mensaje
            $success = 'Si el email existe en nuestro sistema, recibirás instrucciones para recuperar tu contraseña.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Olvidé mi Contraseña - QuieroVender</title>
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
        .forgot-container {
            background: white;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            max-width: 450px;
            width: 100%;
        }
        .forgot-container h1 {
            margin-bottom: 10px;
            color: #000000;
        }
        .forgot-container p {
            color: #737373;
            margin-bottom: 30px;
        }
    </style>
</head>
<body>
    <div class="forgot-container">
        <h1>🔒 ¿Olvidaste tu contraseña?</h1>
        <p>Ingresa tu correo electrónico y te enviaremos un enlace para recuperar tu contraseña.</p>
        
        <?php if ($error): ?>
            <div class="mensaje mensaje-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="mensaje mensaje-success"><?php echo htmlspecialchars($success); ?></div>
            <div style="margin-top: 30px; text-align: center;">
                <a href="login" class="btn-login" style="display: inline-block;">Volver al Login</a>
            </div>
        <?php else: ?>
            <form method="POST">
                <div class="form-group">
                    <label for="email">Correo Electrónico *</label>
                    <input type="email" id="email" name="email" required 
                           placeholder="tu@email.com" autofocus value="<?php echo htmlspecialchars($email ?? ''); ?>">
                </div>
                
                <button type="submit" class="btn-login">Enviar Enlace de Recuperación</button>
            </form>
            
            <div style="margin-top: 20px; text-align: center;">
                <a href="login" style="color: #737373; text-decoration: none; font-size: 0.9em;">← Volver al Login</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>

