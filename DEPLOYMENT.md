# Despliegue de CRMLAND

## Requisitos

- PHP 8.3+ con `pdo_mysql`, `mbstring`, `xml`, `fileinfo`, `zip`, `dom`, `zlib` e `intl`.
- MySQL/MariaDB compatible con las migraciones.
- Composer 2.x, Node.js 20+ y npm.
- Servidor web apuntando exclusivamente a `public/`.

## Variables de producción

Crear `.env` en el servidor; no subirlo al repositorio. Como mínimo:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://crm.example.com
APP_KEY=base64:GENERAR_CON_PHP_ARTISAN_KEY_GENERATE
HASH_DRIVER=argon2id
ARGON_MEMORY=65536
ARGON_THREADS=1
ARGON_TIME=4
DB_CONNECTION=mysql
DB_HOST=...
DB_PORT=3306
DB_DATABASE=...
DB_USERNAME=...
DB_PASSWORD=...
SESSION_DRIVER=database
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
QUEUE_CONNECTION=database
CACHE_STORE=database
MAIL_MAILER=smtp
FILESYSTEM_DISK=local
```

Generar la clave una sola vez con `php artisan key:generate --force`. No cambiarla después de tener sesiones o datos cifrados en uso.

## Instalación

```bash
composer install --no-dev --prefer-dist --optimize-autoloader
npm ci
npm run build
php artisan migrate --force
php artisan db:seed --class=CrmCoreSeeder --force
php artisan storage:link
php artisan optimize
```

El usuario del servidor debe poder escribir en `storage/` y `bootstrap/cache/`. No debe poder escribir en el resto del código publicado.

## Procesos necesarios

Mantener un worker activo para las colas si se conserva `QUEUE_CONNECTION=database`:

```bash
php artisan queue:work --sleep=3 --tries=3 --max-time=3600
```

Programar también `php artisan schedule:run` cada minuto si se agregan tareas programadas.

## Verificación previa

```bash
php artisan about
php artisan route:list
php artisan view:cache
php artisan test
```

Verificar manualmente login, 2FA, permisos por rol, importación de Leads, exportación PDF/XLSX/CSV, correo de recuperación, subida de documentos y descarga de archivos. Confirmar HTTPS, backups de la base de datos y rotación de logs antes de abrir el sistema al público.
