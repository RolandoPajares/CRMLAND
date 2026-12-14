# 06. Auditoría de seguridad y privacidad

## Alcance y método

Revisión documental de código/configuración y tests, organizada según OWASP Top 10:2025 y OWASP API Security Top 10:2023. No se ejecutó pentest, fuzzing, escaneo DAST, explotación, revisión de red ni acceso a producción. Los niveles indican prioridad de remediación, no explotación confirmada.

El Top 10 web vigente al corte es la edición 2025 ([fuente OWASP](https://top10.owasp.org/)). El API Top 10 2023 prioriza BOLA, autenticación, autorización de propiedades/funciones, consumo de recursos, SSRF y gestión de inventario ([fuente OWASP API](https://api-security.owasp.org/editions/2023/en/0x00-header/)). El sistema no expone hoy API REST pública según las rutas inspeccionadas.

## Hallazgos priorizados

| ID | Severidad | Hallazgo / evidencia | Impacto y alcance | Acción |
|---|---|---|---|---|
| SEC-01 | **Alta** | database/crmland.sql existe localmente, no está trackeado ni ignorado; contiene sentencias INSERT y datos de usuarios/hashes. | Riesgo de fuga/commit accidental de información y hashes. No hay evidencia de publicación; no se muestran valores. | Guardarlo fuera del repositorio y fuera de la raíz web; añadir exclusión segura; revisar historial/compartición y rotar credenciales solo si hubo exposición. Validar con el propietario la retención del respaldo. |
| SEC-02 | **Crítica para SaaS / Alta antes de multitenancy** | Migraciones/modelos no definen Tenant/Organization ni tenant_id; visibilidad visibleFor se basa en usuario y supervisor. | Si se introducen varias empresas sin partición de datos, un error de consulta, exportación o job podría revelar datos de otra empresa. | No habilitar SaaS multiempresa hasta diseñar el tenant context y pasar pruebas negativas de API, UI, export y archivos. |
| SEC-03 | **Alta** | config/fortify.php habilita Features::registration(); no existe flujo de aprovisionamiento de organización/plan. | Usuarios pueden registrarse en un espacio global si se expone el sistema; no se asocian a un tenant. | En producción restringir altas a invitación/registro cerrado o vincularlas atómicamente a una organización aprobada. |
| SEC-04 | **Alta** | Model AuditLog, migración y vistas de consulta existen, pero búsqueda del código no encontró creación/persistencia desde app. | No se demuestra trazabilidad de cambios, accesos o acciones administrativas; investigar incidente y cumplir requerimientos es difícil. | Registrar actor, tenant, entidad, before/after permitido, request/correlation id; protección contra alteración y política de retención/acceso. |
| SEC-05 | **Media** | SecurityHeaders agrega nosniff, SAMEORIGIN, Referrer-Policy y Permissions-Policy; no agrega CSP. HSTS depende de request secure y app production. | Defensa en profundidad parcial; CSP ayuda contra XSS y HSTS depende de proxy/HTTPS configurado correctamente. | Definir CSP por etapas con nonce/hash para Livewire y fuentes externas; verificar proxy trust, HTTPS, subdominios y preload antes de anunciar HSTS. |
| SEC-06 | **Media** | .env.example contiene SESSION_SECURE_COOKIE=false, SESSION_HTTP_ONLY=true, SESSION_SAME_SITE=lax; DEPLOYMENT.md instruye secure=true en producción. | Copiar ejemplo sin override podría enviar cookie de sesión por HTTP. | Configuración de producción fail-closed, validar APP_ENV/URL/cookies en deploy y smoke tests de cabeceras. No usar APP_DEBUG=true. |
| SEC-07 | **Media** | User model y migration tienen session_version, pero el campo solo se declara/castea/inicializa y no se halló middleware/guard que lo consuma. | El mecanismo de invalidación global de sesiones sugerido por el campo no queda implementado; revocación no puede darse por hecha. | Definir propósito: implementarlo como control de revocación probado o retirar el campo con migración aprobada. |
| SEC-08 | **Media** | npm audit dio cero advisories en árbol inspeccionado; composer audit falló por conectividad a Packagist; Dependabot solo cubre GitHub Actions. | Estado de dependencias PHP desconocido y alertas automáticas parciales. | Automatizar composer audit/npm audit y escaneo de secretos/SAST en CI; fallar de forma clara ante ausencia de feed. |
| SEC-09 | **Media** | Documents se guardan en disco local; uploads y sus descargas dependen de Policies/Storage. No se verificó AV, retención ni encryption del proveedor real. | Documento personal/comprobante podría conservarse indefinidamente o compartirse en bucket mal configurado. | Usar private storage por defecto, controles de MIME/tamaño, nombres aleatorios, URL temporal, escaneo, autorización por registro y retención/eliminación verificadas. |
| SEC-10 | **Media** | Gate::before concede todas las abilities a Administrador; es un superusuario global y no tiene tenant boundary. | Un administrador no limitado por organización tendría alcance de todo el CRM al introducir tenants. | Convertir a rol de plataforma explícito o atarlo a tenant; exigir MFA para roles elevados, auditoría y pruebas de separación. |
| SEC-11 | **Informativa** | Auth utiliza Fortify con verificación de correo, MFA y passkeys habilitados; login/TFA/passkeys tienen rate limits. No se observa SSO/OIDC/SCIM ni imposición de MFA para administrador. | Buena base de autenticación, insuficiente para gobierno empresarial y acceso federado. | Mantener; definir MFA obligatorio para roles elevados, recuperación segura y, cuando se venda enterprise, OIDC/SAML y ciclo de vida de identidad. |
| SEC-12 | **Informativa** | Laravel ORM/Blade y validaciones aparecen en rutas de negocio; no se observó una prueba de penetración de XSS/SQLi/CSRF. | Ausencia de hallazgo estático no equivale a ausencia de vulnerabilidad. | Mantener CSRF de middleware web, escaping Blade y Eloquent; añadir casos de abuso de datos y escaneo autorizado en staging. |
| SEC-13 | **Informativa** | Existe /up, logs Laravel y encabezados; no hay evidencia de alertas, SOC integration, backups automatizados o DR probado. | Detección y recuperación son no verificables. | Diseñar alertas, retención de auditoría/logs, backup cifrado, restore ensayado y runbooks. |
| SEC-14 | **Informativa** | No hay conexión a modelo, herramientas IA, RAG o agente en ejecución. | No se confirmaron riesgos de prompt injection reales; capacidades no existen aún. | Antes de IA, separar datos por tenant, aplicar autorización por herramienta, ocultar secretos, defensa prompt/data injection, presupuesto y revisión humana. |

## Mapeo OWASP Top 10:2025

| Categoría | Evidencia actual / diagnóstico |
|---|---|
| A01 Broken Access Control | Policies y Gate asignan acceso por permiso y propietario/equipo; falta organización/tenant y el aislamiento cruzado no tiene pruebas. El campo de alcance se aplica explícitamente a queries, así que toda consulta nueva debe revisarse. |
| A02 Security Misconfiguration | Ejemplo de cookie insegura para desarrollo; CSP ausente; HSTS condicional; proceso CI y servidor real no verificados. |
| A03 Software Supply Chain Failures | Lockfiles y GitHub Actions fijados por SHA son positivos; scan Composer no pudo ejecutarse por red y Dependabot omite Composer/npm. |
| A04 Cryptographic Failures | Hash driver argon2id configurado; modelo oculta password/2FA secrets y sesión está cifrada en ejemplo. Cifrado DB, discos, backups y transporte de proveedor no verificables. |
| A05 Injection | ORM y Blade constituyen mitigaciones de framework; no hubo DAST, prueba de consultas raw, HTML enriquecido ni revisión de todas las entradas. Riesgo no demostrado por ausencia de patrón puntual. |
| A06 Insecure Design | Signup y datos globales sin tenant; no hay threat model ni clasificación de datos que guíe SaaS. |
| A07 Authentication Failures | Fortify, throttling, verify-email, passkeys y MFA disponibles. No se comprobó imposición de MFA, SSO, sesión en múltiples dispositivos ni revocación por session_version. |
| A08 Software or Data Integrity Failures | GitHub workflow limita permisos y pinnea acciones; no se halló firma/attestation de artefactos ni revisión de build de terceros. |
| A09 Security Logging and Alerting Failures | AuditLog existe pero no se ve escritura de aplicación; alertas y respuesta a incidentes no verificables. |
| A10 Mishandling of Exceptional Conditions | Transacciones ayudan en venta/reserva. El test fallido de storage demuestra desacuerdo test/driver y artefacto local de cero bytes; falta prueba de compensación de archivos si la BD falla. |

## API Security Top 10: evaluación de aplicabilidad

No se encontró routes/api.php, OpenAPI ni endpoints REST públicos; OWASP API Top 10 se usa como requisitos para el futuro, no como test fallido de API existente. En el diseño futuro, priorizar API1 BOLA, API2 auth, API3 propiedad de datos/mass assignment, API4 consumo de recursos, API5 permisos por función, API6 procesos sensibles, API7 SSRF, API8 configuración, API9 inventario/versiones y API10 consumo seguro de proveedores.

## Controles positivos observados

- Fortify autentica, limita intentos y reconoce usuarios inactivos: app/Providers/FortifyServiceProvider.php:37-106.
- MFA/passkeys están habilitados como features: config/fortify.php:164-176.
- Roles/permisos y políticas incluyen owner/team: app/Providers/AppServiceProvider.php:57-80; app/Policies; app/Models/Concerns/HasAssignedUserScope.php.
- Clave hash y secretos se ocultan en serialización del modelo: app/Models/User.php:45-80.
- Operaciones reserva/venta se transaccionan y bloquean filas: app/Actions/Reservations/CreateReservationAction.php:19-86; app/Actions/Sales/CreateSaleAction.php:24-108.
- middleware agrega cabeceras base: app/Http/Middleware/SecurityHeaders.php:9-25.

## Límites legales y de privacidad

No se infiere conformidad con leyes nacionales o sectoriales. Antes de vender internacionalmente, definir responsable/encargado, bases legales, avisos y consentimientos, derechos de acceso/exportación/supresión, retención, subencargados de IA, localización y acuerdos contractuales junto a asesoría competente en cada jurisdicción. Esto es requisito de producto y operación, no solo de código.

