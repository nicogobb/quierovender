# QuieroVender 🛍️

Plataforma multi-tenant para que usuarios puedan crear sus propias tiendas online y vender productos de forma simple y directa, compartiendo su tienda con conocidos y familiares.

## 🎯 Características

### Multi-tenancy
- ✅ Cada usuario tipo "tienda" puede crear y administrar su propia tienda
- ✅ URLs personalizadas mediante slugs únicos (ej: `quierovender.com/mi-tienda`)
- ✅ Aislamiento completo de productos entre tiendas
- ✅ Gestión independiente de cada tienda

### Sistema de Roles
- ✅ **Administradores**: Gestionan usuarios del sistema
- ✅ **Tiendas**: Administran sus propios productos y configuración de tienda

### Gestión de Productos
- ✅ Estados: Disponible, Reservado, Vendido
- ✅ Filtros por estado
- ✅ Estadísticas de productos por tienda
- ✅ Edición y eliminación de productos

### Gestión de Tiendas
- ✅ Edición de nombre y descripción de la tienda
- ✅ Personalización del slug (URL única)
- ✅ Validación de slugs únicos
- ✅ Activar/desactivar tiendas

### Interfaz de Usuario
- ✅ Landing page moderna y profesional
- ✅ Páginas de tienda públicas personalizadas
- ✅ Panel de administración intuitivo
- ✅ Diseño responsive y minimalista
- ✅ URLs limpias (sin extensiones .php)
- ✅ Página 404 personalizada para tiendas no encontradas

## 🚀 Instalación

### 1. Requisitos
- PHP 7.4 o superior
- MySQL 5.7 o superior (o MariaDB)
- Servidor web (Apache/Nginx) o PHP built-in server

### 2. Base de datos

Ejecuta el archivo `sql/schema.sql` en tu servidor MySQL:

```bash
mysql -u root -p < sql/schema.sql
```

O importa el archivo desde phpMyAdmin o tu herramienta preferida.

Esto creará:
- Base de datos: `quierovender`
- Tablas: `usuarios`, `tiendas`, `productos`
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
- Login: `http://localhost:8000/login`
- Panel admin: `http://localhost:8000/admin`
- Tienda ejemplo: `http://localhost:8000/mi-tienda`

#### Opción B: Apache/Nginx (Producción)

Consulta el archivo `HOSTING.md` para instrucciones detalladas de despliegue en producción.

**Nota:** Las URLs funcionan sin extensión `.php`. El archivo `router.php` (desarrollo) o `.htaccess` (Apache) manejan las rutas limpias.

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
Página de presentación de la plataforma que explica el servicio y permite a usuarios crear sus propias tiendas.

### Páginas de Tienda (`/[slug-tienda]`)
Cada tienda tiene su propia URL pública accesible mediante su slug único. Los visitantes pueden ver los productos de esa tienda específica.

### Panel de Administración (`/admin`)

#### Para Administradores:
- **Pestaña Usuarios:**
  - Crear nuevos usuarios (admin o tienda)
  - Ver lista de usuarios
  - Resetear contraseñas
  - Asignar tipo de usuario

#### Para Usuarios Tipo Tienda:
- **Pestaña Productos:**
  - Crear, editar y eliminar productos
  - Cambiar estado de productos (disponible/reservado/vendido)
  - Filtrar productos por estado
  
- **Pestaña Mi Tienda:**
  - Editar nombre de la tienda
  - Cambiar el slug (URL única)
  - Actualizar descripción
  - Ver información y URL de la tienda

### Sistema de URLs

El sistema soporta URLs limpias:
- `/` → Landing page
- `/index` → Landing page
- `/login` → Página de login
- `/admin` → Panel de administración
- `/logout` → Cerrar sesión
- `/[slug-tienda]` → Página pública de la tienda

## 📁 Estructura de Archivos

```
vendotodo/
├── index.php              # Landing page de la plataforma
├── tienda.php            # Página pública de cada tienda
├── admin.php             # Panel de administración
├── login.php             # Página de inicio de sesión
├── logout.php            # Cerrar sesión
├── 404-tienda.php        # Página 404 personalizada para tiendas no encontradas
├── router.php            # Router para PHP built-in server (desarrollo)
├── .htaccess             # Configuración de URLs limpias para Apache
├── config/               
│   ├── config.php        # Configuración de base de datos y funciones
│   └── auth.php          # Sistema de autenticación
├── assets/                # Recursos estáticos
│   ├── css/
│   │   ├── style.css     # Estilos generales
│   │   ├── landing.css   # Estilos de la landing page
│   │   └── admin-style.css # Estilos del panel de administración
│   ├── js/
│   │   └── script.js     # JavaScript para filtros
│   └── images/           # Imágenes de productos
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
- Relación uno-a-uno con `tiendas` para usuarios tipo tienda

### Tabla: `tiendas`
- Almacena información de cada tienda
- `slug`: URL única de la tienda
- Relación con `usuarios` mediante `usuario_id`

### Tabla: `productos`
- Almacena productos de cada tienda
- Estados: `disponible`, `reservado`, `vendido`
- Relación con `tiendas` mediante `tienda_id`
- Cada producto pertenece a una única tienda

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
- Tipografía: Inter (Google Fonts)
- Diseño responsive
- Header sticky
- Transiciones suaves

## 🔒 Seguridad

- Contraseñas almacenadas con hash (password_hash)
- Validación de permisos por rol
- Protección contra acceso no autorizado
- Validación de slugs únicos
- Sanitización de inputs

## 📝 Próximas Mejoras Posibles

- [ ] Subida de imágenes desde el panel
- [ ] Cambio de contraseña desde el panel
- [ ] Búsqueda de productos
- [ ] Galería de imágenes múltiples por producto
- [ ] Sistema de contactos/consultas por producto
- [ ] Categorías de productos
- [ ] Estadísticas avanzadas
- [ ] Sistema de notificaciones
- [ ] Exportar productos a PDF
- [ ] API REST para integraciones

## 📄 Licencia

Este proyecto es de código abierto y está disponible para uso personal y comercial.

## 🤝 Contribuciones

Las contribuciones son bienvenidas. Por favor, abre un issue o pull request para sugerencias y mejoras.

---

**QuieroVender** - Vende lo que ya no necesitas de forma simple y directa 🛍️
