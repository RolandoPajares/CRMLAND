# 01. Inventario tecnológico

## Método y alcance

Se inspeccionaron los archivos fuente, manifests y locks, configuración, migraciones, tests, workflow CI, documentación de despliegue y archivos públicos. Se excluyeron del cálculo línea por línea los directorios generados vendor, node_modules, storage y public/build; no se leyó el .env local ni se consultó la base de datos conectada. Se revisó el árbol de trabajo, no solo HEAD.

Los números de versión “instalada” proceden de Composer, npm y runtimes locales. No prueban qué se ejecuta en producción. Los rangos de composer.json/package.json expresan compatibilidad declarada; lockfiles y comandos locales permiten identificar lo resuelto.

**Clasificación:** moderna = activa y adecuada en el contexto actual; vigente = mantenida/compatible; próxima a obsoleta = soporte o compatibilidad por cerrar; obsoleta = fin de soporte confirmado; no verificable = falta acceso o evidencia.

## Matriz

| Tecnología | Versión detectada | Ubicación | Función | Estado | Riesgo | Recomendación |
|---|---|---|---|---|---|---|
| PHP | Requisito ^8.3; CLI 8.5.0 | composer.json; entorno local | Backend | Vigente; versión instalada soportada al corte | Medio: la versión de producción no se verificó y el rango admite cambios menores | Mantener; fijar versión de CI/despliegue y actualizar parches. PHP 8.5 figura con soporte oficial hasta 2029. |
| Laravel | Requisito ^13.17; resuelto 13.35.0 | composer.json, composer.lock | Framework MVC, routing, ORM, sesión, auth, queue | Moderna/vigente | Bajo de versión; alto de configuración operativa no medida | Mantener. Laravel 13 requiere PHP >=8.3; soporte de seguridad oficial hasta marzo de 2028. |
| Livewire | ^4.1; 4.4.7 | composer.json/lock; resources/views/pages | UI reactiva servidor-cliente | Moderna/vigente | Medio: lógica y consultas se concentran en componentes extensos | Mantener; extraer lógica de aplicación y pruebas por componente. |
| Flux | ^2.13.1; 2.20.1 | composer.json/lock; vistas | Componentes de interfaz Livewire | Vigente | Bajo | Mantener y normalizar accesibilidad/estados visuales. |
| Livewire Blaze | ^1.0; 1.0.19 | composer.json/lock | Optimización de componentes Blade/Livewire | Vigente | Bajo; beneficio no medido | Mantener solo si el build/runtime confirma mejora. |
| Fortify | ^1.37.2; 1.41.0 | composer.json/lock, config/fortify.php | Backend de autenticación | Vigente | Medio: registro abierto sin flujo de organización | Mantener; cerrar el registro público o ligarlo a invitación/provisión antes de SaaS. |
| Eloquent ORM | Laravel 13.35.0 | app/Models, migraciones y consultas Livewire | Persistencia relacional | Vigente | Medio: visibilidad requiere invocar scopes manualmente | Mantener; añadir frontera obligatoria por tenant antes de multiempresa. |
| MariaDB/MySQL | Destino configurado MySQL en .env.example; conexión MariaDB declarada; versión servidor no consultada | config/database.php, .env.example, DEPLOYMENT.md | Datos transaccionales | No verificable en el servidor local; motores soportados por Laravel | Alto para producción: versión, collation, backup, grants y compatibilidad reales sin validar | Mantener motor si se inspecciona y parchea. No migrar por moda. Laravel 13 documenta MariaDB 10.3+ y versiones MySQL soportadas. |
| SQLite | En memoria en PHPUnit | phpunit.xml, config/database.php | Base de test | Vigente | Medio: no equivale a pruebas de SQL/locks en MariaDB | Mantener para tests rápidos; añadir job de integración contra motor de destino. |
| Bootstrap Icons | ^1.13.1; 1.13.1 instalado | package.json, package-lock.json, CSS/vistas | Iconografía | Vigente | Bajo; npm ls lista dependencias opcionales no instaladas y React extraneous | Mantener; limpiar instalación reproduciblemente y comprobar el CSS servido. |
| Tailwind CSS | ^4.0.7; 4.3.3 instalado | package.json, resources/css/app.css | Estilos utilitarios | Moderna | Bajo | Mantener; documentar tokens compartidos con CSS modular propio. |
| Vite | ^8.0.0; 8.3.3 instalado | package.json, vite.config.js | Build y desarrollo frontend | Moderna | Medio: build de producción no ejecutado durante auditoría | Mantener. Node 24.21 satisface los requisitos oficiales Vite 8 (20.19+ o 22.12+). |
| Vite+ | 0.3.0 | package.json y script build | CLI/build wrapper | Moderna pero joven | Medio: madurez/soporte no verificado independientemente | Mantener bajo CI; evaluar retirar el wrapper si añade fragilidad. |
| JavaScript | ESM, sin versión explícita | resources/js, scripts, vite.config.js | Cliente, WebAuthn, compresión de assets | Vigente | Bajo; no hay suite JS/e2e detectada | Mantener; TypeScript solo para nuevas zonas con contratos complejos. |
| DOMPDF | ^3.1; 3.1.6 | composer.json/lock; app/Support/Reports | Exportar PDF | Vigente | Medio: validar fuentes, límites de recursos y sanitización de contenido | Mantener; revisión actualizada de avisos PHP pendiente por conectividad. |
| OpenSpout | ^5.12; 5.12.0 | composer.json/lock; exportadores | Exportar CSV/XLSX/ODS | Vigente | Bajo/medio: falta prueba de archivos grandes | Mantener y añadir límites/métricas de memoria. |
| Pest | ^5.3; 5.3.0 | composer.json/lock, tests | Tests PHP | Moderna | Medio: suite con 1 falla y cobertura no medida | Mantener; exigir suite verde como puerta de merge. |
| Larastan/PHPStan | Larastan ^3.9; 3.13.0 instalado; PHPStan transitivo | composer.json/lock, phpstan.neon | Análisis estático | Vigente | Medio: análisis se abortó con 128 MB | Mantener; configurar memoria adecuada y publicar resultado de CI. |
| Laravel Pint | ^1.27; 1.32.1 | composer.json/lock, pint.json | Formato PHP | Vigente | Bajo/medio: 4 archivos informados en el árbol actual | Mantener como verificación obligatoria. |
| Composer | CLI 2.8.12 | composer.json/lock | Dependencias PHP y scripts | Vigente | Medio: Composer audit no conectó a Packagist | Mantener; incorporar audit en red confiable y Renovate/Dependabot Composer. |
| npm | CLI 12.2.0 | package.json/package-lock.json | Dependencias frontend | Vigente | Bajo/medio: Node CI usa 22, local 24; no se probó build | Usar npm ci en CI; fijar LTS soportada con matriz explícita. |
| Queue Laravel/database | Predeterminada en configuración y .env.example | config/queue.php, migración de jobs | Ejecución diferida | Parcial: driver disponible; no hay Jobs de dominio encontrados | Alto si se asume que correo/tareas van en background sin workers | Mantener por ahora; definir Jobs idempotentes y health del worker antes de anunciar procesamiento. |
| Cache | file por defecto en config y .env.example; drivers database/Redis disponibles | config/cache.php, .env.example | Caché y locks | Vigente, escala local | Medio: file no comparte estado entre nodos | Mantener en desarrollo; Redis/Valkey centralizado cuando haya más de una instancia/locks compartidos. |
| Sesiones | File por defecto; cifrado en ejemplo; secure cookie false en ejemplo | config/session.php, .env.example | Sesiones web | Parcial | Medio en producción si se copia el ejemplo y no se activa HTTPS seguro | Configurar database/Redis compartido y cookies Secure/HttpOnly/SameSite en despliegue. |
| Almacenamiento | local/private, public y S3 configurados | config/filesystems.php | Imágenes y documentos | Parcial | Medio: no se verificaron policy/retención/antivirus del storage real | Mantener interfaz Laravel Storage; documentar bucket privado, URLs firmadas, lifecycle y cifrado. |
| Mail | Drivers configurables; log en .env.example; servicios Postmark/Resend/SES declarados | config/mail.php, config/services.php | Reset de contraseña y notificaciones Laravel | Parcial | Medio: proveedor y entregabilidad reales no verificados | Elegir proveedor y probar rebotes, SPF/DKIM/DMARC, colas y límites. |
| API REST/OpenAPI | No se halló routes/api.php, esquema OpenAPI ni endpoint público documentado | routes, bootstrap/app.php | Integración externa | No implementada | Alto para ecosistema SaaS | Incorporar REST versionada y OpenAPI antes de integraciones de clientes. |
| Tiempo real | Livewire y configuración de broadcasting disponibles; driver log en ejemplo | package.json, configuración Laravel; .env.example | UI reactiva / eventos | No verificable como tiempo real multiusuario; no se hallaron broadcasts de dominio | Medio | Posponer WebSockets hasta requisito concreto. |
| IA | Sin SDK ni credenciales de modelo; assistant reply por ramas fijas | resources/views/pages/⚡assistant/assistant.php; config/services.php | Chat demostrativo | No implementada como IA | Alto riesgo de presentar al usuario como función real | No conectar hasta tenancy, privacidad, proveedor, evaluación y aprobación humana. |
| GitHub Actions | Workflow CI; Actions fijadas por SHA | .github/workflows/tests.yml | CI de PHP y Node | Parcial | Alto: configuración de BD no explícita como service y comandos setup mezclan instalación con migraciones | Mantener; reproducibilidad, MariaDB service, npm ci, logs de test y seguridad de supply chain. |
| Sail/Docker | laravel/sail 1.68 como dependencia de desarrollo; no se encontró Dockerfile/Compose en inventario revisado | composer.json, raíz | Entorno contenedorizado opcional | Parcial/no verificable | Bajo ahora, medio para paridad CI | Incorporar Docker Compose de desarrollo/CI solo si reduce divergencia de entornos. |
| Infra/observabilidad | Deployment.md manual, /up, logs; sin IaC/OTel/Prometheus/Grafana/Sentry | DEPLOYMENT.md, bootstrap/app.php | Operación | Parcial/básica | Alto para SLA/escala y diagnóstico | Añadir métricas, trazas, alertas, runbooks y backups restaurables antes de producción comercial. |
| Pruebas de carga/E2E | No se detectó k6, Playwright, Cypress o Selenium | tests, manifests | Calidad operativa/UI | No implementadas | Alto para escenarios de crecimiento | Incorporar pruebas k6 por rutas de negocio; Playwright para flujos críticos cuando haya entorno estable. |

## Tecnologías detectadas, pero no proveedoras de una capacidad completa

- Bootstrap Icons están instalados; su presencia no garantiza que las fuentes CSS se carguen en la instancia web.
- Los drivers Redis, SQS, S3 y mail existen en configuración Laravel, pero declarar un driver no prueba que haya conexión, credenciales correctas, worker o operación configurada.
- Un campo campaign_id aparece en el modelo/migración de leads, pero no se encontró entidad Campaign, API ni pantalla de campaña.
- Los eventos de UI Livewire no equivalen a event-driven architecture ni a una cola de procesos.

## Fuentes oficiales de versión

- [PHP: versiones con soporte](https://www.php.net/supported-versions.php)
- [Laravel 13: releases y política de soporte](https://laravel.com/php/docs/releases)
- [Laravel 13: bases de datos soportadas](https://laravel.com/php/docs/13.x/database)
- [Node.js: release schedule](https://nodejs.org/en/about/previous-releases)
- [Vite 8: Node.js support](https://vite.dev/blog/announcing-vite8)

