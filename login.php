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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    $code2FA = $_POST['code_2fa'] ?? '';
    
    if (isset($_SESSION['login_pending']) && $_SESSION['login_pending']) {
        // Verificar código 2FA
        if (empty($code2FA)) {
            $error = 'Por favor ingresa el código de autenticación';
        } else {
            if (verificar2FA($code2FA)) {
                ob_end_clean(); // Limpiar cualquier output antes de redirigir
                header('Location: ' . url('admin'));
                exit;
            } else {
                $error = 'Código de autenticación incorrecto';
            }
        }
    } else {
        // Login normal
        if (empty($username) || empty($password)) {
            $error = 'Por favor completa todos los campos';
        } else {
            $result = login($username, $password);
            if ($result === true) {
                ob_end_clean(); // Limpiar cualquier output antes de redirigir
                header('Location: ' . url('admin'));
                exit;
            } elseif ($result === '2FA_REQUIRED') {
                // Redirigir a la misma página para mostrar formulario 2FA
                ob_end_clean(); // Limpiar cualquier output antes de redirigir
                header('Location: ' . url('login') . '?2fa=required');
                exit;
            } else {
                $error = 'Usuario o contraseña incorrectos';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - QuieroVender</title>
    <link rel="icon" type="image/svg+xml" href="favicon.svg">
    <link rel="stylesheet" href="assets/css/admin-style.css">
    <style>
        .login-container {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: linear-gradient(135deg, #f5f7fa 0%, #e8ecf1 100%);
            padding: 20px;
        }
        .login-box {
            background: white;
            padding: 50px 40px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 450px;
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
        .login-header {
            text-align: center;
            margin-bottom: 40px;
        }
        .login-header h1 {
            font-size: 2em;
            color: #1e293b;
            margin-bottom: 10px;
        }
        .login-header p {
            color: #64748b;
            font-size: 0.95em;
        }
        .login-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 20px;
            background: linear-gradient(135deg, #C8102E 0%, #a00d24 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 8px 20px rgba(200, 16, 46, 0.3);
        }
        .login-icon svg {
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
            border-color: #C8102E;
            background: white;
            box-shadow: 0 0 0 3px rgba(200, 16, 46, 0.1);
        }
        .btn-login {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #C8102E 0%, #a00d24 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1em;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 4px 12px rgba(200, 16, 46, 0.3);
        }
        .btn-login:hover {
            background: linear-gradient(135deg, #a00d24 0%, #C8102E 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(200, 16, 46, 0.4);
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
            color: #C8102E;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
                <div class="login-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                </div>
                <h1>Panel de Administración</h1>
                <p>Inicia sesión para continuar</p>
            </div>
            
            <?php if ($error): ?>
                <div class="error-message">
                    ⚠️ <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['login_pending']) && $_SESSION['login_pending']): ?>
                <!-- Formulario 2FA -->
                <form method="POST">
                    <div class="form-group">
                        <label for="code_2fa">Código de Autenticación</label>
                        <input type="text" id="code_2fa" name="code_2fa" required autofocus 
                               placeholder="000000" maxlength="6" pattern="[0-9]{6}"
                               style="text-align: center; font-size: 1.5em; letter-spacing: 0.2em;">
                        <small style="color: #64748b; margin-top: 10px; display: block;">
                            Ingresa el código de 6 dígitos de tu aplicación autenticadora
                        </small>
                    </div>
                    <button type="submit" class="btn-login">Verificar y Continuar</button>
                    <div style="text-align: center; margin-top: 15px;">
                        <a href="login" style="color: #737373; text-decoration: none; font-size: 0.9em;">← Volver al login</a>
                    </div>
                </form>
            <?php else: ?>
                <!-- Formulario Login Normal -->
                <form method="POST">
                    <div class="form-group">
                        <label for="username">Usuario</label>
                        <input type="text" id="username" name="username" required autofocus 
                               placeholder="Ingresa tu usuario" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Contraseña</label>
                        <input type="password" id="password" name="password" required 
                               placeholder="Ingresa tu contraseña">
                    </div>
                    
                    <button type="submit" class="btn-login">Iniciar Sesión</button>
                    
                    <div style="text-align: center; margin-top: 20px;">
                        <a href="forgot-password" style="color: #737373; text-decoration: none; font-size: 0.9em;">¿Olvidaste tu contraseña?</a>
                    </div>
                </form>
            <?php endif; ?>
            
            <div class="back-link">
                <a href="/">← Volver al sitio</a>
            </div>
        </div>
    </div>
</body>
</html>

