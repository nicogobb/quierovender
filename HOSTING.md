# Guía para Subir a Hosting

Este proyecto funciona tanto en desarrollo (servidor built-in de PHP) como en producción (hosting real).

## Hosting Compatible

### ✅ Apache (La mayoría de hostings compartidos)
- **Funciona automáticamente** con el archivo `.htaccess` incluido
- Soporta URLs sin extensión `.php`
- Ejemplos: cPanel, Shared Hosting, etc.

**URLs que funcionarán:**
- `/` → `index.php`
- `/admin` → `admin.php`
- `/login` → `login.php`
- `/logout` → `logout.php`

### ⚠️ Nginx (VPS/Dedicados)
Si tu hosting usa **Nginx**, necesitarás configurar el servidor. El `.htaccess` no funciona con Nginx.

**Configuración para Nginx** (agregar en el bloque `server`):
```nginx
location / {
    try_files $uri $uri/ $uri.php?$query_string;
    
    # Quitar .php de URLs
    if ($request_uri ~ ^/(.+)\.php$) {
        return 301 /$1;
    }
}

location ~ \.php$ {
    fastcgi_pass unix:/var/run/php/php-fpm.sock;
    fastcgi_index index.php;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    include fastcgi_params;
}
```

### 🔧 PHP Built-in Server (Solo desarrollo)
- Usa `router.php` para desarrollo local
- **No funciona en producción** (solo para desarrollo)

## Pasos para Subir a Hosting

### 1. Subir archivos
Sube todos los archivos EXCEPTO:
- ❌ `router.php` (solo para desarrollo local)
- ✅ `.htaccess` (DEBE subirse)
- ✅ Todos los demás archivos `.php`

### 2. Configurar base de datos
1. Crea la base de datos en tu hosting
2. Ejecuta el script `sql/schema.sql` en phpMyAdmin o desde la terminal
3. Edita `config/config.php` con las credenciales de tu hosting:
   ```php
   define('DB_HOST', 'localhost'); // o la IP de tu servidor
   define('DB_NAME', 'tu_base_datos');
   define('DB_USER', 'tu_usuario');
   define('DB_PASS', 'tu_contraseña');
   ```

### 3. Verificar permisos
- Archivos: `644` o `755`
- Directorios: `755`
- `.htaccess`: Debe estar en la raíz del proyecto

### 4. Probar URLs
Después de subir, prueba:
- `https://tudominio.com/` → Debe mostrar la página principal
- `https://tudominio.com/admin` → Debe redirigir a login
- `https://tudominio.com/login` → Debe mostrar el formulario de login

## Solución de Problemas

### Error 500
- Verifica que el hosting tenga `mod_rewrite` habilitado
- Revisa los logs de error del servidor
- Verifica que `.htaccess` esté en la raíz del proyecto

### URLs con .php siguen apareciendo
- Limpia la caché del navegador
- Verifica que `.htaccess` esté funcionando correctamente
- Prueba en modo incógnito

### Archivos estáticos (CSS/JS) no cargan
- Verifica que las rutas en el código sean relativas (ej: `assets/css/style.css`)
- No deberías tener problemas si el `.htaccess` está correcto

## Notas Importantes

⚠️ **Seguridad:**
- Cambia las contraseñas por defecto después de la primera instalación
- Mantén PHP actualizado
- No subas archivos de configuración con credenciales reales a repositorios públicos

✅ **Compatible con:**
- PHP 7.4+
- MySQL 5.7+ / MariaDB 10.2+
- Apache 2.4+ con mod_rewrite
- Nginx (con configuración personalizada)

