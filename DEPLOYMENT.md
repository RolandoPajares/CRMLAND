# Despliegue de CRMLAND en Railway

Railway usa Railpack para detectar PHP/Laravel y Node/Vite. Laravel necesita PHP 8.4 o posterior porque la configuración usa la subclase PDO específica de MySQL. Node queda fijado en `.node-version` y npm en `package.json`.

## Variables del servicio web

Configurar en Railway, sin añadir un archivo `.env` al repositorio:

```dotenv
APP_NAME=CRMLAND
APP_ENV=production
APP_DEBUG=false
APP_URL=https://<dominio-publico-del-servicio>
APP_KEY=<clave-nueva-generada-para-la-rotacion>
APP_LOCALE=es
APP_FALLBACK_LOCALE=es
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=${{MariaDB.MYSQLHOST}}
DB_PORT=${{MariaDB.MYSQLPORT}}
DB_DATABASE=${{MariaDB.MYSQLDATABASE}}
DB_USERNAME=${{MariaDB.MYSQLUSER}}
DB_PASSWORD=${{MariaDB.MYSQLPASSWORD}}

RAILPACK_NODE_VERSION=24.21.0
RAILPACK_SKIP_MIGRATIONS=true
RAILPACK_NODE_NPM_INSTALL=npm ci --include=dev --no-audit --no-fund --engine-strict
RAILPACK_NODE_PRUNE_CMD=rm -rf node_modules

SESSION_DRIVER=file
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
CACHE_STORE=file
FILESYSTEM_DISK=local
```

La clave anterior se considera comprometida. Generar y activar la clave nueva siguiendo el procedimiento de rotación de abajo; mantener el dominio público deshabilitado durante la ventana en que `APP_PREVIOUS_KEYS` contenga la clave antigua. No cambiar `APP_KEY` de forma aislada: primero se debe validar y re-cifrar la configuración de dos factores almacenada.

Conservar el valor existente de `QUEUE_CONNECTION`. Si no está definido, Laravel usa `database`; si la aplicación despacha trabajos asíncronos, verificar que exista la tabla `jobs` y configurar un worker de Railway antes de depender de esos trabajos. El despliegue no creará tablas.

Reemplazar `MariaDB` por el nombre exacto del servicio de base de datos y seleccionar sus variables privadas. Si el servicio publica variables con otros nombres, mapear las equivalentes. La aplicación toma host, puerto, base, usuario y contraseña de las cinco variables `DB_*`; la configuración ignora `DB_URL` para MySQL/MariaDB.

`RAILPACK_SKIP_MIGRATIONS=true` es obligatorio para este despliegue: evita que el inicio automático de Laravel ejecute migraciones sobre la base importada. No ejecutar migraciones ni seeders como parte del despliegue actual.

Las sesiones y la caché quedan en archivos para no depender de tablas o servicios no verificados. Se perderán al reemplazar la instancia y no se comparten entre réplicas; mantener una sola réplica si se conserva este almacenamiento. Para persistencia compartida, preparar y verificar previamente Redis o las tablas necesarias, sin cambiar el driver a ciegas.

Las imágenes y documentos que los usuarios suban a los discos `public` y `local` también quedan en el sistema de archivos de la instancia, que Railway puede reemplazar en un despliegue. Antes de depender de esos archivos en producción, configurar almacenamiento persistente compatible; esta auditoría no agrega volúmenes ni servicios con costo.

## Instalación y compilación local

En un entorno con PHP 8.4+ y las extensiones de `composer.json`:

```powershell
composer install --no-interaction --prefer-dist --no-progress --optimize-autoloader
npm ci --include=dev --no-audit --no-fund --engine-strict
npm run build
php artisan test
npm audit --include=dev
npm audit --omit=dev
composer audit --locked
```

`composer setup` también instala dependencias y compila, pero ya no genera/reemplaza `APP_KEY` ni ejecuta migraciones. Para un `.env` nuevo, genera una clave local una sola vez. La compilación valida que `public/build/manifest.json` exista, contenga todas las entradas Vite configuradas y apunte a archivos generados.

Railpack debe usar npm `12.2.0` según `packageManager` y `.node-version`. El comando de instalación usa `npm ci` y `--engine-strict`; el comando `RAILPACK_NODE_PRUNE_CMD` elimina todo `node_modules` después del build. Laravel no necesita Node en producción y conserva `public/build`, así evita ejecutar el `npm prune` que falló y no copia esas dependencias a la imagen final. Railpack documenta el comando de prune personalizable. [Railpack Node](https://railpack.com/languages/node/)

No hay `start` de Node, Dockerfile ni comando de servidor propio: Railway debe dejar que Railpack PHP arranque Laravel con FrankenPHP/Caddy, document root `public/` y el puerto dinámico asignado. No sobrescribirlo con `php artisan serve`.

## Verificación después del despliegue

1. Revisar los logs y confirmar que Railpack instaló PHP 8.4+, Node 24.21.0 y npm 12.2.0, compiló Vite y omitió migraciones.
2. Desde el contenedor desplegado del servicio web (Railway Console o `railway ssh`), revisar migraciones pendientes sin ejecutarlas:

   ```sh
   railway ssh -s NOMBRE_SERVICIO_WEB -e NOMBRE_ENTORNO -- php artisan migrate:status
   ```

   Luego, ejecutar esta consulta de solo lectura:

   ```sh
   railway ssh -s NOMBRE_SERVICIO_WEB -e NOMBRE_ENTORNO -- php artisan tinker --execute='dump(DB::select("SELECT DATABASE() AS database_name, COUNT(*) AS table_count FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = ?", ["BASE TABLE"]))'
   ```

3. Abrir `https://<dominio-publico-del-servicio>/up` y comprobar inicio de sesión, cookies seguras, imágenes y archivos estáticos en el navegador.
4. Confirmar que `database_name` sea la base esperada y `table_count` sea 31. La consulta solo lee `information_schema`; no modifica la base ni sus datos. No ejecutar comandos de migración o seed.

La conexión privada solo se valida desde un proceso en el mismo proyecto y entorno de Railway. `railway ssh` ejecuta dentro del contenedor desplegado; `railway run` ejecuta localmente con variables inyectadas y no demuestra acceso a `*.railway.internal`.

## APP_KEY expuesta y rotación

La clave anterior debe tratarse como comprometida. Generar una nueva fuera del repositorio con `php artisan key:generate --show` y guardarla directamente como variable secreta `APP_KEY` en Railway. No poner la clave anterior en `APP_PREVIOUS_KEYS` en el servicio público: el middleware de cifrado la aceptaría para descifrar cookies y conservaría capacidad de abuso mientras esté configurada.

Fortify cifra `two_factor_secret` y `two_factor_recovery_codes` con `APP_KEY`. Para preservarlos, el repositorio incluye `security:rotate-two-factor-secrets`: sin opciones solo valida los datos y no escribe; `--apply` vuelve a cifrar únicamente esas dos columnas con la clave activa dentro de una transacción. La clave anterior solo se agrega temporalmente a `APP_PREVIOUS_KEYS` para esa operación privada. No actualiza `updated_at`, no modifica datos comerciales ni se ejecuta durante build o arranque.

Procedimiento: 1) verificar que existe una copia restaurable de MariaDB y deshabilitar temporalmente el dominio público; 2) generar una nueva clave y preparar Railway con la nueva `APP_KEY` y la anterior en `APP_PREVIOUS_KEYS`, manteniendo `RAILPACK_SKIP_MIGRATIONS=true`; 3) desplegar con el dominio deshabilitado; 4) ejecutar `php artisan security:rotate-two-factor-secrets` para validar y, solo si termina correctamente, ejecutar `php artisan security:rotate-two-factor-secrets --apply` desde SSH en el contenedor privado; 5) retirar completamente `APP_PREVIOUS_KEYS` y desplegar otra vez; 6) verificar `/up`, conexión, login y 2FA; 7) reactivar el dominio. Si la validación falla, no ejecutar `--apply`; mantener deshabilitado el dominio y revisar la clave/configuración antes de continuar.

El cambio invalida cookies y sesiones existentes, por lo que las personas deberán iniciar sesión nuevamente. No incluir ninguna clave en logs, tickets, historial Git o mensajes.

## Railpack o Dockerfile

Se conserva Railpack. El segundo fallo 137 fue durante el prune, así que se sustituye ese comando por la eliminación de `node_modules` después del build. La imagen de Laravel mantiene el servidor y las extensiones que gestiona Railpack, pero no incorpora Node ni sus paquetes. Esto conserva una sola estrategia y evita mantener un Dockerfile paralelo. Docker multietapa queda como alternativa solo si el próximo build demuestra en sus logs una limitación específica de Railpack; cambiar a Docker no aumentaría automáticamente la memoria disponible del builder.
