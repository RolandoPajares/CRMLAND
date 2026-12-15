# 08. Stack tecnológico objetivo

## Tres alternativas posibles

| Capa | 1. Inicial de bajo coste | 2. Crecimiento profesional | 3. Operación internacional grande |
|---|---|---|---|
| Aplicación | PHP 8.5 + Laravel 13 modular + Livewire/Blade | PHP 8.5/8.6 según compatibilidad + Laravel actual, módulos bien delimitados; Livewire y API REST | Laravel modular como core; servicios externos selectivos por necesidad, no reescritura automática |
| Base de datos | MySQL/MariaDB LTS administrada o VPS con backup; SQLite solo tests | PostgreSQL administrado o MariaDB LTS actualizado; elegir con pruebas de tenant y equipo | PostgreSQL administrado con réplica, particionado y políticas según carga; bases aisladas para clientes/regiones que lo exijan |
| Cache/queue | File/database queue para una sola instancia; workers supervisados | Redis/Valkey para cache, locks, sesiones y queue; SQS si operación gestionada es preferible | Redis/Valkey administrado, colas gestionadas y event bus solo para integración/streaming probado |
| Archivos | Disco privado respaldado | S3 compatible, privado, versionado y lifecycle | S3 multi-región/replicación/CDN para contenido público, regiones y disaster recovery |
| Frontend | Livewire/Blade/Flux, Tailwind | Mantener Livewire; TypeScript para SDK o nuevas SPA según caso | Livewire para backoffice y frontend separado cuando producto móvil/portal lo justifique |
| Integración | Sin API externa hasta contrato mínimo | REST versionada + OpenAPI + OAuth/OIDC según audiencia; webhooks firmados | API gateway, cuotas, gestión de versiones/credenciales, catálogo de eventos y marketplace |
| IA | Sin llamada externa; prototipos fuera de datos personales | Proveedor por adapter; generación con casos medidos, aprobación y límites tenant | Model gateway, proveedores alternos/regionales, evaluación continua, aislamiento, gestión de coste y compliance |
| Infra/CI | VPS/PaaS, GitHub Actions, npm ci, deploy manual controlado | Contenedores si simplifican; CI de tests + MariaDB/Postgres; Terraform/OpenTofu cuando destino esté decidido | Infraestructura regional como código, CDN/balancer, despliegues canary, observabilidad y DR automatizados; Kubernetes si equipo plataforma lo opera |
| Calidad/observabilidad | Pest/Pint/PHPStan, logs y backup restaurable | + integración DB, E2E Playwright, k6 básico, Sentry/OTel | + SLOs/SLIs, tracing distribuido, prueba de caos/recuperación y seguridad auditada |

### Alternativas y compromisos

**Inicial de bajo coste:** prioriza terminar un producto vertical y hace pocos cambios. Mantener datos en una DB única es barato, pero no se debe permitir múltiples organizaciones sin un owner tenant obligatorio y tests de aislamiento. Session/cache filesystem no sirven al crecer a múltiples app instances.

**Crecimiento profesional (recomendada):** aprovecha el código existente, añade aislamiento/observabilidad/API/colas y consolida la operación antes de vender SaaS. PostgreSQL es opción razonable si el equipo quiere RLS y extensibilidad; mantener MariaDB LTS también es viable si la compatibilidad, backups y equipo local favorecen esa opción. La decisión de motor debe salir de pruebas de migración y operativa, no del ranking de popularidad.

**Internacional de gran escala:** alto costo de diseño, soporte, datos/seguridad y operación. Es una trayectoria futura y no una lista de compras. Multi-región, Kubernetes, event streaming y motores especializados son decisiones condicionadas a volumen, residencia legal, latencia, SLIs o equipos responsables.

## Stack elegido para empezar

**Alternativa 2, aplicada de forma incremental y condicionada.** Conservar Laravel/PHP y Livewire; primero estabilizar tests/CI, modelo SaaS y aislamiento, storage, API e instrumentación. Mantener la base actual hasta conocer su versión y ejecutar pruebas reales; planificar un upgrade si es una rama fuera de soporte. Introducir PostgreSQL solo con caso tangible, protocolo de conversión, verificación de queries/migraciones/locks y plan de rollback.

| Decisión | Recomendación inicial |
|---|---|
| Backend | Laravel modular con Actions/use cases para mutaciones, Policies centralizadas, Eloquent para CRUD. |
| Frontend | Livewire/Blade mantiene productividad y evita reescritura de interfaz. |
| Base de datos | Motor relacional único con versión LTS soportada, charset utf8mb4, backups/restores ensayados. Selección MariaDB vs PostgreSQL en ADR posterior. |
| Tenant | Compartido-schema con tenant_id explícito en entidades de negocio y claves/índices compuestos, tras plan de migración; aislamiento por DB para clientes con requisitos contractuales especiales. |
| Queue/cache/session | Para una instancia, database queue puede servir con worker operativo. Antes de varias instancias, Redis/Valkey/servicio gestionado para estados y locks compartidos. |
| Archivos | Disco privado, migrado a S3-compatible al desplegar varias instancias; acceso firmado y controlado. |
| API | REST versionada con OpenAPI, OAuth/OIDC o tokens de servicio rotables según integración, cuotas y auditoría. |
| IA | Adapter provider y feature flags; empezar por sugerencias/resúmenes no ejecutables, con opt-in, límites y revisión humana. |
| Operación | CI reproducible, scanning, DB service en test, staging, observabilidad de errores/latencia/colas, backups y restore. |

## Mantener Laravel vs reescritura

| Estrategia | Ventajas | Riesgos/costo | Dictamen |
|---|---|---|---|
| Evolución del monolito | Retiene flujos, modelos, tests y conocimiento; mejora rápida de seguridad y datos; un deploy | Requiere adelgazar Livewire y corregir deuda antes de cambios SaaS | **Recomendada** |
| Reescritura completa | Permite redefinir boundaries sin herencia accidental | Duplica funcionalidad, recrea bugs, necesita migración y coexistencia larga; cambia lenguaje/framework sin aislar tenants ni cumplir requisitos | No recomendada sin prueba de que el core no se puede evolucionar |
| Strangler Fig | Sustituye frontera concreta gradualmente, comparte identidad y contrato temporal | Requiere versionado, idempotencia, observabilidad y evitar doble escritura | Apropiado a futuro para API, integraciones o IA si existe motivo |

Un “nuevo frontend” no convierte por sí mismo el producto en SaaS. La seguridad de tenant, estructura comercial, SLAs, backup y migración de datos son trabajo independiente del framework UI.

## Coste/operación

No se estiman precios de nube: no se conoce jurisdicción, proveedores, tráfico, soporte, retención o nivel de servicio. La alternativa 1 minimiza servicios administrados pero carga al equipo con backups, parches y recuperación. La 2 añade costos controlados de DB/cache/observabilidad a cambio de prácticas operativas. La 3 aumenta notablemente costo de infraestructura, red, SRE, seguridad y soporte; tiene sentido solo cuando usuarios/regiones y contratos lo exijan.

Referencias de soporte: [PHP](https://www.php.net/supported-versions.php), [Laravel 13](https://laravel.com/php/docs/releases), [DB Laravel](https://laravel.com/php/docs/13.x/database), [queues Laravel](https://laravel.com/php/docs/13.x/queues), [Node releases](https://nodejs.org/en/about/previous-releases).

