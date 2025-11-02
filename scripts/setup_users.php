<?php
/**
 * Script para crear la tabla de usuarios automáticamente
 * Ejecuta este archivo desde el navegador una vez para crear la tabla
 */
require_once __DIR__ . '/../config/config.php';

try {
    $pdo = getDBConnection();
    
    // Crear tabla usuarios
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS usuarios (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            nombre VARCHAR(100),
            email VARCHAR(100),
            activo TINYINT(1) DEFAULT 1,
            fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            ultimo_acceso TIMESTAMP NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    // Insertar usuario admin por defecto (solo si no existe)
    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE username = 'admin'");
    $stmt->execute();
    
    if (!$stmt->fetch()) {
        $passwordHash = '$2y$12$hqAkfElw9gGos9KbMI0H8exIL4Xk0/l2CH0Ni3MIj6Lnm4prv7aWW'; // admin123
        $stmt = $pdo->prepare("INSERT INTO usuarios (username, password, nombre, email) VALUES (?, ?, ?, ?)");
        $stmt->execute(['admin', $passwordHash, 'Administrador', 'admin@ventas.com']);
        $mensaje = "✅ Tabla creada y usuario admin agregado exitosamente";
    } else {
        $mensaje = "✅ La tabla ya existe y el usuario admin ya está creado";
    }
    
    $exito = true;
} catch (PDOException $e) {
    $mensaje = "❌ Error: " . $e->getMessage();
    $exito = false;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuración - Crear Tabla Usuarios</title>
    <link rel="stylesheet" href="../assets/css/admin-style.css">
    <style>
        .setup-container {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: linear-gradient(135deg, #f5f7fa 0%, #e8ecf1 100%);
            padding: 20px;
        }
        .setup-box {
            background: white;
            padding: 50px 40px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            max-width: 600px;
            text-align: center;
        }
        .setup-box h1 {
            color: <?php echo $exito ? '#10b981' : '#ef4444'; ?>;
            margin-bottom: 20px;
        }
        .setup-box p {
            color: #64748b;
            font-size: 1.1em;
            margin-bottom: 30px;
            line-height: 1.6;
        }
        .btn {
            display: inline-block;
            padding: 12px 25px;
            background: linear-gradient(135deg, #C8102E 0%, #a00d24 100%);
            color: white;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 600;
            transition: transform 0.3s;
        }
        .btn:hover {
            transform: translateY(-2px);
        }
        .info-box {
            background: #f8fafc;
            border-left: 4px solid #C8102E;
            padding: 15px;
            margin: 20px 0;
            text-align: left;
            border-radius: 5px;
        }
        .info-box strong {
            color: #1e293b;
        }
    </style>
</head>
<body>
    <div class="setup-container">
        <div class="setup-box">
            <h1><?php echo $exito ? '✅' : '❌'; ?></h1>
            <h2><?php echo $exito ? 'Configuración Completada' : 'Error en la Configuración'; ?></h2>
            <p><?php echo htmlspecialchars($mensaje); ?></p>
            
            <?php if ($exito): ?>
                <div class="info-box">
                    <strong>Usuario administrador creado:</strong><br>
                    Usuario: <code>admin</code><br>
                    Contraseña: <code>admin123</code><br>
                    <small style="color: #ef4444;">⚠️ Cambia la contraseña después del primer login</small>
                </div>
                
                <a href="login.php" class="btn">Ir al Login</a>
            <?php else: ?>
                <a href="setup_users.php" class="btn">Intentar Nuevamente</a>
            <?php endif; ?>
            
            <div style="margin-top: 30px;">
                <a href="index.php" style="color: #64748b; text-decoration: none;">← Volver al inicio</a>
            </div>
        </div>
    </div>
</body>
</html>

