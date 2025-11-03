# QuieroVender 🛍️

Plataforma multi-tenant para que usuarios puedan crear sus propias tiendas online y vender productos de forma simple y directa, compartiendo su tienda con conocidos y familiares.

## 🎯 Características

### Multi-tenancy
- ✅ Cada usuario tipo "tienda" puede crear y administrar su propia tienda
- ✅ URLs personalizadas mediante slugs únicos (ej: `quierovender.com/mi-tienda`)
- ✅ Aislamiento completo de productos entre tiendas
- ✅ Gestión independiente de cada tienda

### Sistema de Roles
- ✅ **Administradores**: Gestionan usuarios del sistema (solo pueden ser creados por otros admins)
- ✅ **Tiendas**: Administran sus propios productos y configuración de tienda (pueden registrarse libremente)
- ✅ **Registro público**: Cualquier usuario puede crear su cuenta y tienda automáticamente
- ✅ **Creación automática de tienda**: Al registrarse, se crea automáticamente una tienda con slug único

### Gestión de Productos
- ✅ Estados: Disponible, Reservado, Vendido
- ✅ Filtros por estado
- ✅ Estadísticas de productos por tienda
- ✅ Edición y eliminación de productos
- ✅ Subida de imágenes para productos (JPG, PNG, GIF, WebP)
- ✅ **Galería de imágenes múltiples por producto** (sube varias imágenes a la vez)
- ✅ Vista previa de imágenes al subir
- ✅ Reemplazo y eliminación de imágenes individuales de la galería
- ✅ Validación de tamaño (máximo 5MB por imagen)
- ✅ Organización de imágenes por carpeta de tienda (tienda-{id}/)
- ✅ Creación automática de carpetas por tienda
- ✅ Vista previa mejorada con modal, zoom y navegación entre imágenes

### Gestión de Tiendas
- ✅ Edición de nombre y descripción de la tienda
- ✅ Personalización del slug (URL única)
- ✅ Validación de slugs únicos
- ✅ Activar/desactivar tiendas
- ✅ Gestión de datos de contacto (nombre, email, teléfono)
- ✅ Actualización de información personal desde el panel

### Gestión de Usuario
- ✅ Cambio de contraseña desde el panel
- ✅ Validación de contraseña actual antes de cambiar
- ✅ Requisitos mínimos de seguridad para nuevas contraseñas
- ✅ Confirmación de nueva contraseña
- ✅ **Recuperación de contraseña por email** (tokens seguros con expiración)
- ✅ **Autenticación de dos factores (2FA)** con TOTP
- ✅ Generación de códigos QR para configurar aplicaciones autenticadoras
- ✅ Compatible con Google Authenticator, Authy, Microsoft Authenticator, etc.

### Interfaz de Usuario
- ✅ Landing page moderna y profesional con botones de registro
- ✅ Páginas de tienda públicas personalizadas
- ✅ Panel de administración intuitivo
- ✅ Diseño responsive y minimalista
- ✅ URLs limpias (sin extensiones .php)
- ✅ Página 404 personalizada para tiendas no encontradas
- ✅ Botones de contacto directo (WhatsApp y Email) en productos
- ✅ Mensajes pre-rellenados con información del producto
- ✅ Contacto solo disponible para productos "disponibles"
- ✅ Header con tipografía moderna (Playfair Display en cursiva)
- ✅ Icono de tienda personalizado en el header
- ✅ Mensaje centrado cuando no hay productos en la tienda
- ✅ Sección "Cómo funciona" actualizada para registro público
- ✅ **Vista previa mejorada de productos** con modal interactivo, zoom y navegación con teclado
- ✅ **Sistema de notificaciones** con icono en header y dropdown
- ✅ **Estadísticas avanzadas** con métricas detalladas de ventas e inventario

## 🚀 Instalación

### 1. Requisitos
- PHP 7.4 o superior
- MySQL 5.7 o superior (o MariaDB)
- Servidor web (Apache/Nginx) o PHP built-in server

**Nota importante:** A partir de esta versión, los usuarios pueden registrarse de forma independiente. No es necesario contacto con un administrador para obtener una cuenta. Solo los administradores pueden crear usuarios tipo "admin".

### 2. Base de datos

Ejecuta el archivo `sql/schema.sql` en tu servidor MySQL:

```bash
mysql -u root -p < sql/schema.sql
```

O importa el archivo desde phpMyAdmin o tu herramienta preferida.

Esto creará:
- Base de datos: `quierovender`
- Tablas: `usuarios`, `tiendas`, `productos`, `producto_imagenes`, `notificaciones`, `password_reset_tokens`
- Campos para 2FA en tabla `usuarios` (`two_factor_secret`, `two_factor_enabled`)
- Usuario administrador por defecto
- Usuario tipo tienda de ejemplo

### 3. Configuración

Edita el archivo `config/config.php` con tus credenciales de base de datos:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'quierovender');
define('DB_USER', 'tu_usuario');
define('DB_PASS', 'tu_contraseña');
```

### 4. Servidor Web

#### Opción A: PHP Built-in Server (Desarrollo)

```bash
php -S localhost:8000 router.php
```

Luego accede a:
- Landing page: `http://localhost:8000/` o `http://localhost:8000/index`
- Registro: `http://localhost:8000/register`
- Login: `http://localhost:8000/login`
- Panel admin: `http://localhost:8000/admin`
- Tienda ejemplo: `http://localhost:8000/mi-tienda`

#### Opción B: Apache/Nginx (Producción)

Consulta el archivo `HOSTING.md` para instrucciones detalladas de despliegue en producción.

**Nota:** Las URLs funcionan sin extensión `.php`. El archivo `router.php` (desarrollo) o `.htaccess` (Apache) manejan las rutas limpias.

### 5. Configuración de Imágenes

El sistema almacena las imágenes de productos organizadas por tienda en `assets/images/tienda-{id}/`. Cada tienda tiene su propia carpeta, lo que facilita la organización y gestión de archivos.

Asegúrate de que los directorios tengan permisos de escritura:
```bash
chmod -R 755 assets/images
```

**Estructura de directorios:**
```
assets/images/
├── tienda-1/
│   ├── producto_xxx.jpg
│   └── producto_yyy.png
├── tienda-2/
│   ├── producto_zzz.jpg
│   └── producto_aaa.webp
└── ...
```

**Características:**
- Creación automática de carpetas por tienda
- Nombres únicos generados automáticamente para evitar conflictos
- Eliminación automática de imágenes al eliminar o reemplazar productos
- Compatibilidad con imágenes antiguas (sin carpeta de tienda)
- Configurado en `.gitignore` para evitar subir imágenes al repositorio

## 🔐 Usuarios por Defecto

### Administrador
- **Usuario:** `admin`
- **Contraseña:** `admin123`
- **Tipo:** Administrador

### Usuario Tienda (Ejemplo)
- **Usuario:** `tienda`
- **Contraseña:** `tienda123`
- **Tipo:** Tienda
- **Tienda:** `mi-tienda` (slug)

**⚠️ IMPORTANTE:** Cambia las contraseñas por defecto después del primer login por seguridad.

## 📖 Uso

### Landing Page (`index.php` o `/`)
Página de presentación de la plataforma que explica el servicio. Características:
- Botones de registro e inicio de sesión en el header
- Botón principal "Crear mi Tienda Gratis" en el hero
- Sección "Cómo funciona" con 4 pasos explicando el proceso de registro y uso
- Diseño moderno con tipografía elegante (Playfair Display en cursiva para el nombre)
- Icono de tienda personalizado con letrero "SALE"

### Registro (`/register`)
Los usuarios pueden crear su cuenta de forma independiente desde una página dedicada. Características:
- Formulario completo con validación en tiempo real
- Campos: usuario, email, contraseña, nombre completo (opcional), teléfono (opcional), nombre de tienda (opcional)
- Validaciones: usuario único, email válido, contraseña mínima de 6 caracteres
- Se crea automáticamente un usuario tipo "tienda"
- Se genera automáticamente una tienda personal con slug único
- Los usuarios pueden personalizar el nombre de su tienda durante el registro
- Solo los administradores pueden crear usuarios tipo "admin" desde el panel
- Diseño consistente con el resto de la plataforma

### Recuperación de Contraseña (`/forgot-password` y `/reset-password`)
Sistema completo de recuperación de contraseña por email:
- **Solicitar recuperación**: Ingresar email para recibir enlace de recuperación
- **Token seguro**: Tokens únicos con expiración de 1 hora
- **Email con instrucciones**: Enlace directo para restablecer contraseña
- **Validación de token**: Verificación de validez y expiración
- **Seguridad**: Mismo mensaje para emails válidos e inválidos (protección contra enumeración)

### Páginas de Tienda (`/[slug-tienda]`)
Cada tienda tiene su propia URL pública accesible mediante su slug único. Los visitantes pueden:
- Ver los productos de esa tienda específica
- Ver imágenes de los productos (galería múltiple si está disponible)
- **Vista previa mejorada**: Hacer clic en imágenes para abrir modal con zoom
- **Navegación en galería**: Navegar entre múltiples imágenes con botones o teclado (flechas)
- Ver indicador de cantidad de imágenes cuando hay más de una
- Contactar directamente al vendedor mediante botones de WhatsApp o Email
- Los botones de contacto solo aparecen para productos con estado "disponible"
- Los mensajes de contacto vienen pre-rellenados con los detalles del producto

### Panel de Administración (`/admin`)

#### Para Administradores:
- **Pestaña Usuarios:**
  - Crear nuevos usuarios (admin o tienda)
  - Asignar nombre completo al crear usuarios
  - Ver lista de usuarios
  - Resetear contraseñas
  - Asignar tipo de usuario

#### Para Usuarios Tipo Tienda:
- **Pestaña Productos:**
  - Crear, editar y eliminar productos
  - Subir múltiples imágenes por producto (galería)
  - Vista previa de todas las imágenes antes de subir
  - Reemplazar o eliminar imágenes individuales de la galería
  - Cambiar estado de productos (disponible/reservado/vendido)
  - Filtrar productos por estado
  
- **Pestaña Mi Tienda:**
  - Editar nombre de la tienda
  - Cambiar el slug (URL única)
  - Actualizar descripción
  - Ver información y URL de la tienda
  - Actualizar datos de contacto:
    - Nombre completo
    - Correo electrónico
    - Teléfono (para WhatsApp)
  - Los datos de contacto aparecen como botones en los productos disponibles

- **Pestaña Estadísticas:**
  - Total de productos (disponibles, reservados, vendidos)
  - Ingresos por productos vendidos
  - Valor de productos disponibles y reservados
  - Precio promedio de productos
  - Productos creados y vendidos este mes
  - Métricas visuales con tarjetas informativas

#### Para Todos los Usuarios:
- **Pestaña Cambiar Contraseña:**
  - Actualizar contraseña de acceso
  - Validación de contraseña actual
  - Requisito mínimo de 6 caracteres para nueva contraseña
  - Confirmación de nueva contraseña

- **Pestaña Autenticación 2FA:**
  - Activar autenticación de dos factores
  - Escanear código QR con aplicación autenticadora
  - Ver código secreto para ingreso manual
  - Desactivar 2FA (requiere verificación con código)
  - Protección adicional de seguridad para la cuenta

- **Sistema de Notificaciones:**
  - Icono de notificaciones en el header con contador
  - Dropdown con lista de notificaciones
  - Notificaciones automáticas para eventos importantes
  - Marcado como leído al hacer clic
  - Diferentes tipos: info, success, warning, error

### Sistema de URLs

El sistema soporta URLs limpias:
- `/` → Landing page
- `/index` → Landing page
- `/register` → Página de registro público
- `/login` → Página de login (con soporte para 2FA)
- `/forgot-password` → Solicitar recuperación de contraseña
- `/reset-password?token=...` → Restablecer contraseña con token
- `/admin` → Panel de administración
- `/logout` → Cerrar sesión
- `/[slug-tienda]` → Página pública de la tienda

## 📁 Estructura de Archivos

```
vendotodo/
├── index.php              # Landing page de la plataforma
├── tienda.php            # Página pública de cada tienda
├── admin.php             # Panel de administración
├── login.php             # Página de inicio de sesión (con soporte 2FA)
├── register.php          # Página de registro público
├── forgot-password.php   # Solicitar recuperación de contraseña
├── reset-password.php    # Restablecer contraseña con token
├── logout.php            # Cerrar sesión
├── 404-tienda.php        # Página 404 personalizada para tiendas no encontradas
├── router.php            # Router para PHP built-in server (desarrollo)
├── .htaccess             # Configuración de URLs limpias para Apache
├── .gitignore            # Archivos ignorados por Git (incluye imágenes de productos)
├── config/               
│   ├── config.php        # Configuración de base de datos y funciones (incluye subida de imágenes)
│   └── auth.php          # Sistema de autenticación
├── assets/                # Recursos estáticos
│   ├── css/
│   │   ├── style.css     # Estilos generales
│   │   ├── landing.css   # Estilos de la landing page
│   │   └── admin-style.css # Estilos del panel de administración
│   ├── js/
│   │   └── script.js     # JavaScript para filtros
│   └── images/           # Imágenes de productos (excluido de Git)
├── sql/
│   └── schema.sql        # Esquema completo de la base de datos
├── scripts/              # Scripts de utilidad
│   ├── create_user.php   # Script para crear usuarios
│   └── setup_users.php   # Script para configurar usuarios
├── HOSTING.md            # Guía de despliegue en producción
└── README.md             # Este archivo
```

## 🗄️ Estructura de Base de Datos

### Tabla: `usuarios`
- Almacena usuarios del sistema (admin y tienda)
- Tipos: `admin`, `tienda`
- Campos: `id`, `username`, `password`, `nombre`, `email`, `telefono`, `tipo`, `activo`, `fecha_creacion`, `ultimo_acceso`
- Relación uno-a-uno con `tiendas` para usuarios tipo tienda
- `nombre`: Nombre completo del usuario
- `telefono`: Teléfono para contacto (usado para WhatsApp)
- `email`: Correo electrónico para contacto

### Tabla: `tiendas`
- Almacena información de cada tienda
- `slug`: URL única de la tienda
- Relación con `usuarios` mediante `usuario_id`

### Tabla: `productos`
- Almacena productos de cada tienda
- Estados: `disponible`, `reservado`, `vendido`
- Campos: `id`, `tienda_id`, `nombre`, `descripcion`, `precio`, `estado`, `imagen`, `fecha_creacion`, `fecha_actualizacion`
- Relación con `tiendas` mediante `tienda_id`
- Cada producto pertenece a una única tienda
- `imagen`: Ruta relativa del archivo de imagen legacy (ej: `tienda-1/producto_xxx.jpg`) almacenado en `assets/images/`

### Tabla: `producto_imagenes`
- Almacena múltiples imágenes por producto (galería)
- Campos: `id`, `producto_id`, `ruta`, `orden`, `fecha_creacion`
- Relación con `productos` mediante `producto_id` (ON DELETE CASCADE)
- `ruta`: Ruta relativa de la imagen (ej: `tienda-1/producto_xxx.jpg`)
- `orden`: Orden de visualización de las imágenes
- Permite múltiples imágenes por producto con orden personalizado

### Tabla: `notificaciones`
- Sistema de notificaciones para usuarios
- Campos: `id`, `usuario_id`, `titulo`, `mensaje`, `tipo`, `leida`, `fecha_creacion`
- Relación con `usuarios` mediante `usuario_id` (ON DELETE CASCADE)
- `tipo`: ENUM('info', 'success', 'warning', 'error')
- `leida`: Boolean para marcar como leída/no leída
- Notificaciones automáticas para eventos del sistema

### Tabla: `password_reset_tokens`
- Tokens para recuperación de contraseña
- Campos: `id`, `usuario_id`, `token`, `expira`, `usado`, `fecha_creacion`
- Relación con `usuarios` mediante `usuario_id` (ON DELETE CASCADE)
- `token`: Token único de 64 caracteres hexadecimales
- `expira`: Fecha de expiración (default: 1 hora)
- `usado`: Boolean para invalidar tokens usados
- Un solo token válido por usuario a la vez

### Campos adicionales en `usuarios`
- `two_factor_secret`: Secreto base32 para TOTP (2FA)
- `two_factor_enabled`: Boolean para indicar si 2FA está activado

## 🔧 Scripts de Utilidad

### Crear Usuario
```bash
php scripts/create_user.php <username> <password> [nombre] [email]
```

Ejemplo:
```bash
php scripts/create_user.php juan juan123 "Juan Pérez" juan@email.com
```

### Configurar Usuarios Iniciales
```bash
php scripts/setup_users.php
```

## 🌐 Despliegue en Producción

Para instrucciones detalladas sobre cómo desplegar en Apache o Nginx, consulta el archivo `HOSTING.md`.

### Características importantes:
- URLs limpias configuradas en `.htaccess` (Apache) o configuración del servidor (Nginx)
- Sistema de routing funciona tanto en desarrollo como en producción
- Página 404 personalizada para tiendas no encontradas

## 🎨 Diseño

El sistema utiliza un diseño minimalista y moderno:
- Paleta de colores: Negro, gris y blanco
- Tipografía: Inter (Google Fonts) para texto general, Playfair Display (cursiva) para el nombre de la marca
- Diseño responsive
- Header sticky con gradiente oscuro elegante
- Icono de tienda personalizado con letrero "SALE" en el header
- Transiciones suaves y efectos hover elegantes
- Mensajes de estado centrados cuando no hay contenido
- Placeholder simple y agradable para productos sin imagen

## 🔒 Seguridad

- Contraseñas almacenadas con hash (password_hash)
- Validación de permisos por rol
- Protección contra acceso no autorizado
- Validación de slugs únicos
- Sanitización de inputs
- Validación de tipos de archivo para imágenes (solo JPG, PNG, GIF, WebP)
- Validación de tamaño de archivos (máximo 5MB)
- Nombres de archivos únicos para prevenir sobrescritura
- Validación de emails únicos
- **Autenticación de dos factores (2FA)** con TOTP
- **Tokens de recuperación seguros** con expiración y uso único
- **Protección contra enumeración** en recuperación de contraseña
- Validación de códigos 2FA con ventana de tiempo
- Hash seguro en tokens (bin2hex + random_bytes)

## 📝 Próximas Mejoras Posibles

- [x] Subida de imágenes desde el panel ✅
- [x] Sistema de contactos/consultas por producto ✅
- [x] Cambio de contraseña desde el panel ✅
- [x] Organización de imágenes por carpeta de tienda ✅
- [x] Sistema de registro público ✅
- [x] Creación automática de tienda al registrarse ✅
- [x] Galería de imágenes múltiples por producto ✅
- [x] Estadísticas avanzadas ✅
- [x] Sistema de notificaciones ✅
- [x] Vista previa mejorada de productos ✅
- [x] Recuperación de contraseña por email ✅
- [x] Autenticación de dos factores (2FA) ✅
- [ ] Categorías de productos
- [ ] Sistema de reseñas/valoraciones
- [ ] Exportar productos a PDF
- [ ] API REST para integraciones
- [ ] Sistema de favoritos
- [ ] Compartir productos en redes sociales

## 📄 Licencia

Este proyecto es de código abierto y está disponible para uso personal y comercial.

## 🤝 Contribuciones

Las contribuciones son bienvenidas. Por favor, abre un issue o pull request para sugerencias y mejoras.

---

**QuieroVender** - Vende lo que ya no necesitas de forma simple y directa 🛍️
