<?php
require_once 'config/config.php';

// Obtener estadísticas de tiendas activas para mostrar en la landing
$pdo = getDBConnection();
try {
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM tiendas WHERE activa = 1");
    $totalTiendas = $stmt->fetch()['total'] ?? 0;
} catch (PDOException $e) {
    $totalTiendas = 0;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QuieroVender - Tu tienda personal para vender lo que ya no necesitas</title>
    <link rel="icon" type="image/svg+xml" href="favicon.svg">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/landing.css">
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
                        <span class="header-tagline">Tu tienda personal</span>
                    </div>
                </a>
                <button class="menu-toggle" id="menu-toggle" aria-label="Menú">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
                <div class="menu-overlay" id="menu-overlay"></div>
                <div class="header-actions" id="header-actions">
                    <a href="register" class="btn-header btn-header-secondary">Registrarse</a>
                    <a href="login" class="btn-header btn-header-primary">Iniciar Sesión</a>
                </div>
            </div>
        </div>
    </header>

    <main>
        <section class="hero">
            <div class="container">
                <h1>Vende lo que ya no necesitas<br>de forma simple y directa</h1>
                <p class="tagline">Crea tu tienda personal en minutos y comparte fácilmente con tus conocidos</p>
                <div class="cta-buttons">
                    <a href="register" class="btn-hero btn-hero-primary">Crear mi Tienda Gratis</a>
                    <a href="#como-funciona" class="btn-hero btn-hero-secondary">Ver cómo funciona</a>
                </div>
            </div>
        </section>

        <section class="problem-section">
            <div class="container">
                <h2>¿Cansado de que tus productos se pierdan<br>en grandes plataformas?</h2>
                <p>
                    En plataformas masivas de venta online, tus productos compiten con millones de anuncios, 
                    lo que hace difícil que sean vistos por las personas que realmente te conocen. Además, 
                    muchas veces cobran comisiones altas y el proceso puede ser complicado e impersonal.
                </p>
                <p style="margin-top: 30px; font-weight: 600; color: #000000;">
                    QuieroVender es diferente. Crea tu propia tienda, comparte el enlace directamente con tus conocidos, 
                    amigos y familia, y vende sin complicaciones ni costos ocultos.
                </p>
            </div>
        </section>

        <section class="features">
            <div class="container">
                <h2 style="text-align: center; font-size: 2.5em; margin-bottom: 20px; color: #1e293b;">¿Por qué QuieroVender?</h2>
                <p style="text-align: center; font-size: 1.2em; color: #64748b; margin-bottom: 50px;">
                    La forma más simple de vender tus cosas a quienes realmente conoces
                </p>
                <div class="features-grid">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                <circle cx="12" cy="12" r="10"></circle>
                                <path d="M12 6v6l4 2"></path>
                            </svg>
                        </div>
                        <h3>Rápido y fácil</h3>
                        <p>Crea tu tienda en minutos, sin complicaciones. Solo necesitas un nombre y listo. Tu tienda tendrá su propia URL única y fácil de compartir.</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                <path d="M18 16h-2a4 4 0 0 0-4 4H8a4 4 0 0 0-4-4V8a4 4 0 0 1 4-4h8a4 4 0 0 1 4 4v4"></path>
                                <path d="M16 12h2a4 4 0 0 1 4 4v4a4 4 0 0 1-4 4h-2"></path>
                            </svg>
                        </div>
                        <h3>Comparte con quien quieras</h3>
                        <p>Comparte el enlace de tu tienda directamente por WhatsApp, email o redes sociales. Tus productos llegarán directamente a tus contactos.</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                <line x1="12" y1="1" x2="12" y2="23"></line>
                                <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                            </svg>
                        </div>
                        <h3>Sin comisiones</h3>
                        <p>No cobramos comisiones por tus ventas. Gestiona tus productos, precios y contacto directamente con tus compradores.</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                <polyline points="22 4 12 14.01 9 11.01"></polyline>
                            </svg>
                        </div>
                        <h3>Gestión simple</h3>
                        <p>Agrega productos fácilmente, actualiza estados (disponible, reservado, vendido) y mantén todo organizado desde un panel sencillo.</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                            </svg>
                        </div>
                        <h3>Para tu círculo cercano</h3>
                        <p>Diseñado pensando en vender a amigos, familia y conocidos. Sin la presión de competir con miles de vendedores profesionales.</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                <path d="M9 9h6v6H9z"></path>
                            </svg>
                        </div>
                        <h3>Diseño limpio</h3>
                        <p>Tu tienda se verá profesional y fácil de navegar. Tus productos destacarán sin distracciones innecesarias.</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="how-it-works" id="como-funciona">
            <h2>¿Cómo funciona?</h2>
            <div class="steps">
                <div class="step">
                    <div class="step-number">1</div>
                    <h3>Regístrate gratis</h3>
                    <p>Crea tu cuenta en segundos. Solo necesitas un usuario, correo electrónico y contraseña. Tu tienda se creará automáticamente con una URL única (quierovender.com/tu-tienda).</p>
                </div>
                <div class="step">
                    <div class="step-number">2</div>
                    <h3>Personaliza tu tienda</h3>
                    <p>Accede a tu panel de administración y configura el nombre de tu tienda, añade tu información de contacto y personaliza tu espacio.</p>
                </div>
                <div class="step">
                    <div class="step-number">3</div>
                    <h3>Agrega tus productos</h3>
                    <p>Sube fotos, añade descripciones y precios. Gestiona fácilmente el estado de cada producto (disponible, reservado, vendido).</p>
                </div>
                <div class="step">
                    <div class="step-number">4</div>
                    <h3>Comparte y vende</h3>
                    <p>Comparte el enlace único de tu tienda con tus conocidos por WhatsApp, email o redes sociales. Coordina la venta directamente con ellos.</p>
                </div>
            </div>
        </section>
    </main>

    <footer>
        <div class="container">
            <p>© <?php echo date('Y'); ?> QuieroVender - Tu tienda personal para vender lo que ya no necesitas</p>
        </div>
    </footer>

    <script>
        // Menú hamburguesa
        const menuToggle = document.getElementById('menu-toggle');
        const headerActions = document.getElementById('header-actions');
        
        const menuOverlay = document.getElementById('menu-overlay');
        
        function toggleMenu() {
            menuToggle.classList.toggle('active');
            headerActions.classList.toggle('active');
            if (menuOverlay) {
                menuOverlay.classList.toggle('active');
            }
        }
        
        function closeMenu() {
            menuToggle.classList.remove('active');
            headerActions.classList.remove('active');
            if (menuOverlay) {
                menuOverlay.classList.remove('active');
            }
        }
        
        if (menuToggle && headerActions) {
            menuToggle.addEventListener('click', toggleMenu);
            
            if (menuOverlay) {
                menuOverlay.addEventListener('click', closeMenu);
            }
            
            // Cerrar menú al hacer clic en un enlace
            const menuLinks = headerActions.querySelectorAll('a');
            menuLinks.forEach(link => {
                link.addEventListener('click', closeMenu);
            });
            
            // Cerrar menú con ESC
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && headerActions.classList.contains('active')) {
                    closeMenu();
                }
            });
        }
    </script>
</body>
</html>
