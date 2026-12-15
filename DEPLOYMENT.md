# Despliegue de CRMLAND en Railway

Railway usa Railpack para detectar PHP/Laravel y Node/Vite. Laravel necesita PHP 8.4 o posterior porque la configuración usa la subclase PDO específica de MySQL. Node queda fijado en `.node-version` y npm en `package.json`.

## Variables del servicio web

Configurar en Railway, sin añadir un archivo `.env` al repositorio:

```dotenv
APP_NAME=CRMLAND
APP_ENV=production
APP_DEBUG=false
APP_URL=https://<dominio-publico-del-servicio>
APP_KEY=<conservar-el-valor-existente-en-Railway>
APP_LOCALE=es
APP_FALLBACK_LOCALE=es
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=${{MariaDB.MYSQLHOST}}
DB_PORT=${{MariaDB.MYSQLPORT}}
DB_DATABASE=${{MariaDB.MYSQLDATABASE}}
DB_USERNAME=${{MariaDB.MYSQLUSER}}
DB_PASSWORD=${{MariaDB.MYSQLPASSWORD}}

RAILPACK_SKIP_MIGRATIONS=true
RAILPACK_NODE_NPM_INSTALL=npm ci --include=dev --no-audit --no-fund

SESSION_DRIVER=file
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
CACHE_STORE=file
FILESYSTEM_DISK=local
```

Conservar el valor existente de `QUEUE_CONNECTION`. Si no está definido, Laravel usa `database`; si la aplicación despacha trabajos asíncronos, verificar que exista la tabla `jobs` y configurar un worker de Railway antes de depender de esos trabajos. El despliegue no creará tablas.

Reemplazar `MariaDB` por el nombre exacto del servicio de base de datos y seleccionar sus variables privadas. Si el servicio publica variables con otros nombres, mapear las equivalentes. La aplicación toma host, puerto, base, usuario y contraseña de las cinco variables `DB_*`; la configuración ignora `DB_URL` para MySQL/MariaDB.

`RAILPACK_SKIP_MIGRATIONS=true` es obligatorio para este despliegue: evita que el inicio automático de Laravel ejecute migraciones sobre la base importada. No ejecutar migraciones ni seeders como parte del despliegue actual.

Las sesiones y la caché quedan en archivos para no depender de tablas o servicios no verificados. Se perderán al reemplazar la instancia y no se comparten entre réplicas; mantener una sola réplica si se conserva este almacenamiento. Para persistencia compartida, preparar y verificar previamente Redis o las tablas necesarias, sin cambiar el driver a ciegas.

Las imágenes y documentos que los usuarios suban a los discos `public` y `local` también quedan en el sistema de archivos de la instancia, que Railway puede reemplazar en un despliegue. Antes de depender de esos archivos en producción, configurar almacenamiento persistente compatible; esta auditoría no agrega volúmenes ni servicios con costo.

## Instalación y compilación local

En un entorno con PHP 8.4+ y las extensiones de `composer.json`:

```powershell
composer install --prefer-dist --optimize-autoloader
npm ci --include=dev --no-audit --no-fund
npm run build
php artisan test
npm audit --include=dev
composer audit --locked
```

La compilación valida que `public/build/manifest.json` exista, contenga todas las entradas Vite configuradas y apunte a archivos generados. Railway debe usar `npm ci` para respetar `package-lock.json`.

## Verificación después del despliegue

1. Revisar los logs y confirmar que Railpack instaló PHP 8.4+, Node 24.21.0 y npm 12.2.0, compiló Vite y omitió migraciones.
2. Desde el contenedor desplegado del servicio web (Railway Console o `railway ssh`), ejecutar esta consulta de solo lectura:

   ```sh
   railway ssh -s NOMBRE_SERVICIO_WEB -e NOMBRE_ENTORNO -- php artisan tinker --execute='dump(DB::select("SELECT DATABASE() AS database_name, COUNT(*) AS table_count FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = ?", ["BASE TABLE"]))'
   ```

3. Abrir `https://<dominio-publico-del-servicio>/up` y comprobar inicio de sesión, cookies seguras, imágenes y archivos estáticos en el navegador.
4. Confirmar que `database_name` sea la base esperada y `table_count` sea 31. La consulta solo lee `information_schema`; no modifica la base ni sus datos. No ejecutar comandos de migración o seed.

La conexión privada solo se valida desde un proceso en el mismo proyecto y entorno de Railway. `railway ssh` ejecuta dentro del contenedor desplegado; `railway run` ejecuta localmente con variables inyectadas y no demuestra acceso a `*.railway.internal`.

## APP_KEY y rotación

Conservar la `APP_KEY` actual si no hay evidencia de exposición. Cambiarla invalida datos cifrados y puede cerrar sesiones. Para una rotación planificada, guardar primero la clave anterior como secreto `APP_PREVIOUS_KEYS`, generar una clave nueva fuera del repositorio (`php artisan key:generate --show`), reemplazar `APP_KEY` en Railway y desplegar. Mantener la anterior durante la transición y retirar `APP_PREVIOUS_KEYS` solo después de validar y re-cifrar cualquier dato persistido que dependa de la clave anterior.

No imprimir claves en logs, tickets o commits. Nunca generar una clave nueva automáticamente durante cada despliegue.

## Railpack o Dockerfile

Se conserva Railpack: ya detecta Laravel/FrankenPHP y el Node de Vite, sin mantener una imagen propia ni añadir un flujo de publicación de contenedores. Se elimina Vite Plus, que agregaba herramientas de lint y pruebas no usadas en producción. Si una compilación limpia aún termina con código 137 después de reducir dependencias, revisar los logs y métricas de memoria del builder; solo entonces evaluar una imagen Docker multietapa construida fuera de Railway.
