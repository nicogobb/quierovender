<?php
/**
 * Página 404 para tiendas no encontradas
 * Se incluye cuando una tienda con el slug especificado no existe
 */
$slug = $_GET['slug'] ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tienda no encontrada - QuieroVender</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <style>
        .error-container {
            min-height: 60vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 60px 20px;
            text-align: center;
        }
        
        .error-content {
            max-width: 600px;
            margin: 0 auto;
        }
        
        .error-icon {
            width: 120px;
            height: 120px;
            margin: 0 auto 30px;
            background: #fafafa;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 3px solid #e5e5e5;
        }
        
        .error-icon svg {
            width: 60px;
            height: 60px;
            color: #737373;
        }
        
        .error-content h1 {
            font-size: 2.5em;
            font-weight: 700;
            margin-bottom: 20px;
            color: #000000;
        }
        
        .error-content p {
            font-size: 1.2em;
            color: #737373;
            line-height: 1.6;
            margin-bottom: 30px;
        }
        
        .error-slug {
            background: #fafafa;
            padding: 12px 20px;
            border-radius: 8px;
            border: 1px solid #e5e5e5;
            font-family: 'Courier New', monospace;
            color: #000000;
            font-size: 1.1em;
            margin: 20px 0;
            display: inline-block;
        }
        
        .error-actions {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
            margin-top: 40px;
        }
        
        .btn-error {
            padding: 14px 28px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-size: 1em;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-error-primary {
            background: #000000;
            color: white;
        }
        
        .btn-error-primary:hover {
            background: #1a1a1a;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }
        
        .btn-error-secondary {
            background: white;
            color: #000000;
            border: 1px solid #e5e5e5;
        }
        
        .btn-error-secondary:hover {
            background: #fafafa;
            border-color: #d4d4d4;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <div class="header-content">
                <a href="/" class="header-logo">
                    <div class="header-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect>
                            <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path>
                            <line x1="12" y1="11" x2="12" y2="17"></line>
                            <line x1="8" y1="11" x2="8" y2="17"></line>
                            <line x1="16" y1="11" x2="16" y2="17"></line>
                        </svg>
                    </div>
                    <h1>QuieroVender</h1>
                </a>
            </div>
        </div>
    </header>

    <main>
        <div class="error-container">
            <div class="error-content">
                <div class="error-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                </div>
                <h1>Tienda no encontrada</h1>
                <p>
                    Lo sentimos, la tienda que buscas no existe o ha sido eliminada.
                    <?php if ($slug): ?>
                        <br><br>
                        El slug <span class="error-slug"><?php echo htmlspecialchars($slug); ?></span> no está disponible.
                    <?php endif; ?>
                </p>
            </div>
        </div>
    </main>

    <footer>
        <div class="container">
            <p style="text-align: center; padding: 60px 0;">
                &copy; <?php echo date('Y'); ?> QuieroVender. Todos los derechos reservados.
            </p>
        </div>
    </footer>
</body>
</html>
<?php
exit;
?>

