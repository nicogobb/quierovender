<?php
require_once 'config/config.php';

// Obtener el slug de la tienda desde la URL
$slug = $_GET['slug'] ?? '';

if (empty($slug)) {
    header('HTTP/1.0 404 Not Found');
    require __DIR__ . '/404-tienda.php';
    exit;
}

$pdo = getDBConnection();

// Obtener información de la tienda
try {
    $stmt = $pdo->prepare("SELECT * FROM tiendas WHERE slug = ? AND activa = 1 LIMIT 1");
    $stmt->execute([$slug]);
    $tienda = $stmt->fetch();
    
    if (!$tienda) {
        header('HTTP/1.0 404 Not Found');
        require __DIR__ . '/404-tienda.php';
        exit;
    }
    
    // Obtener información del usuario propietario de la tienda para contacto
    $stmt = $pdo->prepare("SELECT email, telefono, nombre FROM usuarios WHERE id = ? LIMIT 1");
    $stmt->execute([$tienda['usuario_id']]);
    $usuarioTienda = $stmt->fetch();
    
    // Obtener productos de la tienda (incluyendo vendidos)
    $stmt = $pdo->prepare("SELECT * FROM productos WHERE tienda_id = ? ORDER BY fecha_creacion DESC");
    $stmt->execute([$tienda['id']]);
    $productos = $stmt->fetchAll();
    
    // Contadores por estado
    $contadores = [
        'disponible' => 0,
        'reservado' => 0,
        'vendido' => 0
    ];
    
    foreach ($productos as $producto) {
        if (isset($contadores[$producto['estado']])) {
            $contadores[$producto['estado']]++;
        }
    }
} catch (PDOException $e) {
    header('HTTP/1.0 500 Internal Server Error');
    die('Error al cargar la tienda');
}

// Función para obtener el color según el estado
function getColorEstado($estado) {
    switch ($estado) {
        case 'disponible':
            return 'verde';
        case 'reservado':
            return 'amarillo';
        case 'vendido':
            return 'gris';
        default:
            return 'gris';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($tienda['nombre']); ?> - QuieroVender</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
</head>
<body>
    <header>
        <div class="container">
            <div class="header-content">
                <a href="/" class="header-logo">
                    <div class="header-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="filter: drop-shadow(0 0 3px rgba(255,255,255,0.4));">
                            <!-- Fondo de tienda -->
                            <path d="M4 8h16v12H4z" fill="currentColor" opacity="0.15" stroke="none"></path>
                            <path d="M4 8h16v12H4z" stroke-width="2"></path>
                            <!-- Techo -->
                            <path d="M2 8l10-4 10 4" stroke-width="2.5"></path>
                            <!-- Puerta -->
                            <rect x="9" y="14" width="6" height="6" rx="1" stroke-width="2"></rect>
                            <circle cx="13.5" cy="17" r="0.8" fill="currentColor" opacity="0.6"></circle>
                            <!-- Ventana -->
                            <rect x="16" y="10" width="3" height="3" rx="0.5" stroke-width="1.5"></rect>
                            <line x1="17.5" y1="10" x2="17.5" y2="13" stroke-width="1.5"></line>
                            <line x1="16" y1="11.5" x2="19" y2="11.5" stroke-width="1.5"></line>
                            <!-- Letrero de venta -->
                            <path d="M5 4h6v2H5z" fill="currentColor" opacity="0.9"></path>
                            <text x="8" y="5.5" font-size="3" font-weight="bold" fill="white" text-anchor="middle" style="font-family: Arial, sans-serif;">SALE</text>
                        </svg>
                    </div>
                    <div class="header-brand">
                        <h1>QuieroVender</h1>
                    </div>
                </a>
            </div>
        </div>
    </header>
    
    <!-- Header de la tienda -->
    <div style="background: #fafafa; border-bottom: 1px solid #e5e5e5; padding: 40px 0;">
        <div class="container" style="text-align: center;">
            <h2 style="font-size: 2.5em; font-weight: 700; margin-bottom: 15px; color: #000000;"><?php echo htmlspecialchars($tienda['nombre']); ?></h2>
            <?php if ($tienda['descripcion']): ?>
                <p style="font-size: 1.2em; color: #737373; max-width: 600px; margin: 0 auto;"><?php echo htmlspecialchars($tienda['descripcion']); ?></p>
            <?php endif; ?>
        </div>
    </div>

    <main class="container">
        <section class="estadisticas">
            <div class="estadistica disponible">
                <div class="icono-estadistica">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M9 11l3 3L22 4"></path>
                        <path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"></path>
                    </svg>
                </div>
                <span class="numero"><?php echo $contadores['disponible']; ?></span>
                <span class="label">Disponibles</span>
            </div>
            <div class="estadistica reservado">
                <div class="icono-estadistica">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 16 14"></polyline>
                    </svg>
                </div>
                <span class="numero"><?php echo $contadores['reservado']; ?></span>
                <span class="label">Reservados</span>
            </div>
            <div class="estadistica vendido">
                <div class="icono-estadistica">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M20 6L9 17l-5-5"></path>
                    </svg>
                </div>
                <span class="numero"><?php echo $contadores['vendido']; ?></span>
                <span class="label">Vendidos</span>
            </div>
        </section>

        <section class="filtros">
            <button class="filtro-btn active" data-estado="todos">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"></line><line x1="8" y1="12" x2="21" y2="12"></line><line x1="8" y1="18" x2="21" y2="18"></line><line x1="3" y1="6" x2="3.01" y2="6"></line><line x1="3" y1="12" x2="3.01" y2="12"></line><line x1="3" y1="18" x2="3.01" y2="18"></line></svg>
                Todos
            </button>
            <button class="filtro-btn" data-estado="disponible">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"></path><path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"></path></svg>
                Disponibles
            </button>
            <button class="filtro-btn" data-estado="reservado">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                Reservados
            </button>
            <button class="filtro-btn" data-estado="vendido">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6L9 17l-5-5"></path></svg>
                Vendidos
            </button>
        </section>

        <section class="productos">
            <?php if (empty($productos)): ?>
                <p class="sin-productos">No hay productos disponibles por el momento.</p>
            <?php else: ?>
                <?php foreach ($productos as $producto): ?>
                    <div class="producto" data-estado="<?php echo $producto['estado']; ?>" data-id="<?php echo $producto['id']; ?>">
                        <div class="producto-imagen">
                            <?php 
                            // Obtener imágenes de la galería
                            $imagenes_galeria = [];
                            try {
                                $stmtImgs = $pdo->prepare("SELECT ruta FROM producto_imagenes WHERE producto_id = ? ORDER BY orden ASC, id ASC");
                                $stmtImgs->execute([$producto['id']]);
                                $imagenes_galeria = $stmtImgs->fetchAll();
                            } catch (Exception $e) {
                                // Si la tabla no existe aún, continuar
                            }
                            
                            // Si hay imágenes en la galería, usar la primera
                            if (!empty($imagenes_galeria)) {
                                $imagenPrincipal = getImagenProducto($imagenes_galeria[0]['ruta']);
                                $totalImagenes = count($imagenes_galeria);
                            } else {
                                // Fallback a imagen legacy
                                $imagenPrincipal = $producto['imagen'] ? getImagenProducto($producto['imagen']) : false;
                                $totalImagenes = 0;
                            }
                            
                            if ($imagenPrincipal): ?>
                                <div class="producto-imagen-container" style="position: relative; cursor: pointer;" onclick="abrirVistaPrevia(<?php echo $producto['id']; ?>)">
                                    <img src="<?php echo htmlspecialchars($imagenPrincipal); ?>" alt="<?php echo htmlspecialchars($producto['nombre']); ?>" loading="lazy">
                                    <?php if ($totalImagenes > 1): ?>
                                    <div style="position: absolute; bottom: 10px; right: 10px; background: rgba(0,0,0,0.7); color: white; padding: 6px 12px; border-radius: 20px; font-size: 0.85em; font-weight: 600;">
                                        <?php echo $totalImagenes; ?> imágenes
                                    </div>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <div class="sin-imagen">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                        <circle cx="8" cy="8" r="2"></circle>
                                        <path d="M21 15l-5-5L5 21"></path>
                                    </svg>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="producto-info">
                            <h3><?php echo htmlspecialchars($producto['nombre']); ?></h3>
                            <?php if ($producto['descripcion']): ?>
                                <p class="descripcion"><?php echo htmlspecialchars($producto['descripcion']); ?></p>
                            <?php endif; ?>
                            <div class="producto-footer">
                                <span class="precio">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <line x1="12" y1="1" x2="12" y2="23"></line>
                                        <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                                    </svg>
                                    $<?php echo number_format($producto['precio'], 0, ',', '.'); ?>
                                </span>
                                <span class="estado estado-<?php echo $producto['estado']; ?>">
                                    <?php 
                                    $estados_iconos = [
                                        'disponible' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M9 11l3 3L22 4"></path><path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"></path></svg> Disponible',
                                        'reservado' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg> Reservado',
                                        'vendido' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 6L9 17l-5-5"></path></svg> Vendido'
                                    ];
                                    echo $estados_iconos[$producto['estado']];
                                    ?>
                                </span>
                                <?php if ($producto['estado'] === 'disponible' && ($usuarioTienda['email'] || $usuarioTienda['telefono'])): ?>
                                <div class="contacto-icons">
                                    <?php if ($usuarioTienda['telefono']): 
                                        // Preparar mensaje para WhatsApp
                                        $mensajeWhatsApp = rawurlencode("Hola! Me interesa el producto: " . $producto['nombre'] . 
                                            "\n\nPrecio: $" . number_format($producto['precio'], 0, ',', '.') .
                                            ($producto['descripcion'] ? "\n\nDescripción: " . $producto['descripcion'] : "") .
                                            "\n\n¿Todavía está disponible?");
                                        // Limpiar teléfono (solo números y +)
                                        $telefonoLimpio = preg_replace('/[^0-9+]/', '', $usuarioTienda['telefono']);
                                        // Si no tiene + al inicio, agregar código de país por defecto (puedes ajustarlo)
                                        if (substr($telefonoLimpio, 0, 1) !== '+') {
                                            $telefonoLimpio = '+54' . $telefonoLimpio; // Código por defecto Argentina
                                        }
                                        $whatsappUrl = "https://wa.me/" . str_replace('+', '', $telefonoLimpio) . "?text=" . $mensajeWhatsApp;
                                    ?>
                                    <a href="<?php echo $whatsappUrl; ?>" target="_blank" class="icono-contacto icono-whatsapp" title="Contactar por WhatsApp">
                                        <svg viewBox="0 0 24 24" fill="currentColor">
                                            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/>
                                        </svg>
                                    </a>
                                    <?php endif; ?>
                                    
                                    <?php if ($usuarioTienda['email']): 
                                        // Preparar mensaje para Email
                                        $asuntoEmail = rawurlencode("Consulta sobre: " . $producto['nombre']);
                                        $cuerpoEmail = rawurlencode("Hola,\n\nMe interesa el producto: " . $producto['nombre'] . 
                                            "\n\nPrecio: $" . number_format($producto['precio'], 0, ',', '.') .
                                            ($producto['descripcion'] ? "\n\nDescripción: " . $producto['descripcion'] : "") .
                                            "\n\n¿Todavía está disponible?\n\nGracias.");
                                        $emailUrl = "mailto:" . htmlspecialchars($usuarioTienda['email']) . "?subject=" . $asuntoEmail . "&body=" . $cuerpoEmail;
                                    ?>
                                    <a href="<?php echo $emailUrl; ?>" class="icono-contacto icono-email" title="Contactar por Email">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                                            <polyline points="22,6 12,13 2,6"></polyline>
                                        </svg>
                                    </a>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </main>

    <footer>
        <div class="container">
            <p>Para consultas, contactanos</p>
        </div>
    </footer>

    <style>
        .contacto-icons {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-left: auto;
        }
        
        .icono-contacto {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: all 0.2s ease;
            border: 2px solid transparent;
        }
        
        .icono-whatsapp {
            background: #25D366;
            color: white;
        }
        
        .icono-whatsapp:hover {
            background: #20BA5A;
            transform: scale(1.1);
            box-shadow: 0 4px 12px rgba(37, 211, 102, 0.3);
        }
        
        .icono-email {
            background: #000000;
            color: white;
        }
        
        .modal-vista-previa {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.9);
            z-index: 10000;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .modal-vista-previa.activo {
            display: flex;
        }
        
        .modal-contenido {
            background: white;
            border-radius: 12px;
            max-width: 900px;
            max-height: 90vh;
            overflow: auto;
            position: relative;
            width: 100%;
        }
        
        .modal-header {
            padding: 20px;
            border-bottom: 1px solid #e5e5e5;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-cerrar {
            background: none;
            border: none;
            font-size: 2em;
            cursor: pointer;
            color: #737373;
            padding: 0;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: all 0.2s;
        }
        
        .modal-cerrar:hover {
            background: #f5f5f5;
            color: #000000;
        }
        
        .modal-imagenes {
            display: flex;
            gap: 15px;
            padding: 20px;
            overflow-x: auto;
        }
        
        .modal-imagen-item {
            flex-shrink: 0;
            width: 300px;
            height: 400px;
            border-radius: 8px;
            overflow: hidden;
            border: 2px solid #e5e5e5;
        }
        
        .modal-imagen-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .modal-navegacion {
            display: flex;
            justify-content: center;
            gap: 10px;
            padding: 20px;
            border-top: 1px solid #e5e5e5;
        }
        
        .btn-nav {
            background: #000000;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
        }
        
        .btn-nav:hover {
            background: #2d2d2d;
        }
        
        .btn-nav:disabled {
            background: #d4d4d4;
            cursor: not-allowed;
        }
        
        .icono-email:hover {
            background: #1a1a1a;
            transform: scale(1.1);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }
        
        .icono-contacto svg {
            width: 22px;
            height: 22px;
        }
        
        .producto-footer {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
    </style>

    <script src="assets/js/script.js"></script>
</body>
</html>

