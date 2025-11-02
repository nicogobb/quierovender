# Venta de Artículos - Nos vamos a Dinamarca 🇩🇰

Sistema simple en PHP para gestionar y mostrar productos en venta antes de mudarse a Dinamarca.

## Características

- ✅ Listado de productos con estado (disponible, reservado, vendido)
- ✅ Panel de administración para gestionar productos
- ✅ Sistema de autenticación con usuarios y contraseñas
- ✅ Filtros para ver productos por estado
- ✅ Diseño responsive y moderno
- ✅ Estadísticas de productos

## Instalación

### 1. Base de datos

Ejecuta el archivo `sql/schema.sql` en tu servidor MySQL para crear la base de datos y la tabla:

```bash
mysql -u root -p < sql/schema.sql
```

O importa el archivo desde phpMyAdmin o tu herramienta preferida.

### 2. Configuración

Edita el archivo `config/config.php` con tus credenciales de base de datos:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'ventas_dinamarca');
define('DB_USER', 'tu_usuario');
define('DB_PASS', 'tu_contraseña');
```

**IMPORTANTE:** El sistema ahora usa autenticación con usuarios. Después de ejecutar `schema.sql`, tendrás un usuario por defecto:
- **Usuario:** `admin`
- **Contraseña:** `admin123`

**⚠️ Cambia la contraseña del usuario admin después del primer login por seguridad.**

### 3. Servidor web

Asegúrate de tener un servidor web (Apache/Nginx) con PHP y MySQL configurados.

Si usas PHP built-in server:

```bash
php -S localhost:8000 router.php
```

Luego accede a:
- Página principal: `http://localhost:8000/index` (o `http://localhost:8000/`)
- Panel de administración: `http://localhost:8000/login`
  - Usuario por defecto: `admin`
  - Contraseña por defecto: `admin123`

**Nota:** Las URLs funcionan sin extensión `.php`. El archivo `router.php` maneja las rutas para que puedas usar `/admin`, `/login`, `/logout`, etc.

**🔒 Sistema de Autenticación:**
El panel de administración ahora usa un sistema de login seguro con usuarios almacenados en la base de datos. Debes iniciar sesión con un usuario válido para acceder.

**Para crear usuarios adicionales:**
```bash
php scripts/create_user.php <username> <password> [nombre] [email]
```
Ejemplo: `php scripts/create_user.php juan juan123 "Juan Pérez" juan@email.com`

### 4. Imágenes (opcional)

Coloca las imágenes de los productos en la carpeta `assets/images/`. Luego, cuando agregues un producto desde el panel de administración, especifica el nombre del archivo en el campo "imagen".

## Uso

### Página principal (`index.php`)
Muestra todos los productos con sus estados y permite filtrarlos.

### Panel de administración (`admin.php`)
- Agregar nuevos productos
- Editar productos existentes
- Cambiar el estado de los productos (disponible/reservado/vendido)
- Eliminar productos

## Estructura de archivos

```
vendotodo/
├── index.php              # Página principal
├── admin.php              # Panel de administración
├── login.php              # Página de inicio de sesión
├── logout.php             # Cerrar sesión
├── config/                # Configuración y autenticación
│   ├── config.php         # Configuración de base de datos
│   └── auth.php           # Sistema de autenticación
├── assets/                # Recursos estáticos
│   ├── css/
│   │   ├── style.css      # Estilos de la página principal
│   │   └── admin-style.css # Estilos del panel de administración
│   ├── js/
│   │   └── script.js      # JavaScript para filtros
│   └── images/            # Imágenes de productos
├── sql/                   # Scripts de base de datos
│   ├── schema.sql         # Esquema completo de la base de datos
│   └── add_users_table.sql # Script para agregar tabla de usuarios
├── scripts/               # Scripts de utilidad
│   ├── create_user.php    # Script para crear usuarios
│   └── setup_users.php    # Script para configurar usuarios
└── README.md              # Este archivo
```

## Próximas mejoras posibles

- Subida de imágenes desde el panel
- Cambio de contraseña desde el panel
- Búsqueda de productos
- Galería de imágenes múltiples por producto
- Sistema de contactos/consultas
- Categorías de productos

¡Buena suerte con la mudanza a Dinamarca! 🇩🇰

