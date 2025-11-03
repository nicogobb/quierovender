<?php
// Activar output buffering para evitar errores de headers
if (!ob_get_level()) {
    ob_start();
}

require_once 'config/config.php';
require_once 'config/auth.php';

// Si ya está logueado, redirigir al admin
if (isLoggedIn()) {
    ob_end_clean(); // Limpiar cualquier output antes de redirigir
    header('Location: ' . url('admin'));
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';
    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $nombreTienda = trim($_POST['nombre_tienda'] ?? '');
    
    // Validaciones
    if (empty($username) || empty($password) || empty($email)) {
        $error = 'Por favor completa todos los campos obligatorios';
    } elseif (strlen($password) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres';
    } elseif ($password !== $passwordConfirm) {
        $error = 'Las contraseñas no coinciden';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'El correo electrónico no es válido';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $error = 'El usuario solo puede contener letras, números y guiones bajos';
    } else {
        $pdo = getDBConnection();
        
        // Verificar si el usuario o email ya existe
        try {
            $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            if ($stmt->fetch()) {
                $error = 'El usuario o correo electrónico ya está en uso';
            } else {
                // Crear usuario tipo 'tienda'
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO usuarios (username, nombre, password, email, telefono, tipo, activo) VALUES (?, ?, ?, ?, ?, 'tienda', 1)");
                
                if ($stmt->execute([$username, $nombre ?: null, $passwordHash, $email, $telefono ?: null])) {
                    $nuevoUsuarioId = $pdo->lastInsertId();
                    
                    // Crear tienda automáticamente para el usuario
                    $tiendaId = crearTiendaParaUsuario($pdo, $nuevoUsuarioId, $nombreTienda ?: null);
                    
                    if ($tiendaId) {
                        $success = '¡Cuenta creada exitosamente! Ya puedes iniciar sesión.';
                        // Limpiar campos del formulario después del éxito
                        $_POST = [];
                    } else {
                        $error = 'Error al crear la tienda. Contacta al administrador.';
                    }
                } else {
                    $error = 'Error al crear la cuenta. Intenta nuevamente.';
                }
            }
        } catch (PDOException $e) {
            $error = 'Error al procesar el registro: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrarse - QuieroVender</title>
    <link rel="icon" type="image/svg+xml" href="favicon.svg">
    <link rel="stylesheet" href="assets/css/admin-style.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .register-container {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: linear-gradient(135deg, #f5f7fa 0%, #e8ecf1 100%);
            padding: 20px;
        }
        .register-box {
            background: white;
            padding: 50px 40px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 500px;
            animation: fadeIn 0.5s ease;
        }
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .register-header {
            text-align: center;
            margin-bottom: 40px;
        }
        .register-header h1 {
            font-size: 2em;
            color: #1e293b;
            margin-bottom: 10px;
            font-family: 'Playfair Display', serif;
            font-style: italic;
        }
        .register-header p {
            color: #64748b;
            font-size: 0.95em;
        }
        .register-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 20px;
            background: linear-gradient(135deg, #000000 0%, #2d2d2d 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
        }
        .register-icon svg {
            width: 40px;
            height: 40px;
            color: white;
        }
        .form-group {
            margin-bottom: 25px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #1e293b;
            font-size: 0.95em;
        }
        .form-group input {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 1em;
            font-family: inherit;
            transition: all 0.3s;
            background: #f8fafc;
        }
        .form-group input:focus {
            outline: none;
            border-color: #000000;
            background: white;
            box-shadow: 0 0 0 3px rgba(0, 0, 0, 0.1);
        }
        .form-group small {
            display: block;
            margin-top: 5px;
            color: #64748b;
            font-size: 0.85em;
        }
        .btn-register {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #000000 0%, #2d2d2d 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1em;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }
        .btn-register:hover {
            background: linear-gradient(135deg, #2d2d2d 0%, #000000 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3);
        }
        .error-message {
            background: #fee2e2;
            color: #dc2626;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 25px;
            border: 2px solid #fca5a5;
            font-size: 0.9em;
        }
        .success-message {
            background: #d1fae5;
            color: #059669;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 25px;
            border: 2px solid #86efac;
            font-size: 0.9em;
        }
        .back-link {
            text-align: center;
            margin-top: 25px;
        }
        .back-link a {
            color: #64748b;
            text-decoration: none;
            font-size: 0.9em;
            transition: color 0.3s;
        }
        .back-link a:hover {
            color: #000000;
        }
        .login-link {
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #e5e5e5;
        }
        .login-link a {
            color: #000000;
            text-decoration: none;
            font-weight: 500;
        }
        .login-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-box">
            <div class="register-header">
                <div class="register-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                        <circle cx="8.5" cy="7" r="4"></circle>
                        <line x1="20" y1="8" x2="20" y2="14"></line>
                        <line x1="23" y1="11" x2="17" y2="11"></line>
                    </svg>
                </div>
                <h1>Crear Cuenta</h1>
                <p>Regístrate y comienza a vender tus productos</p>
            </div>
            
            <?php if ($error): ?>
                <div class="error-message">
                    ⚠️ <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success-message">
                    ✅ <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>
            
            <?php if (!$success): ?>
            <form method="POST">
                <div class="form-group">
                    <label for="username">Usuario *</label>
                    <input type="text" id="username" name="username" required autofocus 
                           placeholder="Ej: mi_usuario" 
                           pattern="[a-zA-Z0-9_]+"
                           title="Solo letras, números y guiones bajos"
                           value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                    <small>Solo letras, números y guiones bajos</small>
                </div>
                
                <div class="form-group">
                    <label for="email">Correo Electrónico *</label>
                    <input type="email" id="email" name="email" required 
                           placeholder="tu@email.com"
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="nombre">Nombre Completo (opcional)</label>
                    <input type="text" id="nombre" name="nombre" 
                           placeholder="Ej: Juan Pérez"
                           value="<?php echo htmlspecialchars($_POST['nombre'] ?? ''); ?>">
                    <small>Aparecerá en los productos para que los compradores puedan contactarte</small>
                </div>
                
                <div class="form-group">
                    <label for="telefono">Teléfono (opcional)</label>
                    <input type="text" id="telefono" name="telefono" 
                           placeholder="Ej: +54 9 11 1234-5678"
                           value="<?php echo htmlspecialchars($_POST['telefono'] ?? ''); ?>">
                    <small>Se mostrará en tus productos para WhatsApp</small>
                </div>
                
                <div class="form-group">
                    <label for="nombre_tienda">Nombre de tu Tienda (opcional)</label>
                    <input type="text" id="nombre_tienda" name="nombre_tienda" 
                           placeholder="Ej: Mi Tienda"
                           value="<?php echo htmlspecialchars($_POST['nombre_tienda'] ?? ''); ?>">
                    <small>Si no lo especificas, se usará tu nombre o usuario</small>
                </div>
                
                <div class="form-group">
                    <label for="password">Contraseña *</label>
                    <input type="password" id="password" name="password" required 
                           placeholder="Mínimo 6 caracteres" minlength="6">
                    <small>Mínimo 6 caracteres</small>
                </div>
                
                <div class="form-group">
                    <label for="password_confirm">Confirmar Contraseña *</label>
                    <input type="password" id="password_confirm" name="password_confirm" required 
                           placeholder="Repite tu contraseña" minlength="6">
                </div>
                
                <button type="submit" class="btn-register">Crear Cuenta</button>
            </form>
            
            <div class="login-link">
                ¿Ya tienes cuenta? <a href="login">Iniciar Sesión</a>
            </div>
            <?php else: ?>
            <div class="back-link">
                <a href="login">Iniciar Sesión →</a>
            </div>
            <?php endif; ?>
            
            <div class="back-link">
                <a href="/">← Volver al sitio</a>
            </div>
        </div>
    </div>
</body>
</html>

