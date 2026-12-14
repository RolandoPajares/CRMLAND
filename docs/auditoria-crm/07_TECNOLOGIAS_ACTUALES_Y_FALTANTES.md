# 07. Tecnologías actuales y evaluación de alternativas

## Criterios

La recomendación favorece un stack cohesivo y que pueda operar el equipo, basado en capacidades demandadas. Las herramientas se consideran “existentes” solo si hay dependencia y uso/código, no por estar listadas como driver disponible. No se propone adoptar el catálogo entero.

## Matriz de decisiones

| Componente | Tecnología actual | Alternativa recomendada | ¿Existe actualmente? | Acción | Prioridad | Justificación | Coste y complejidad |
|---|---|---|---|---|---|---|---|
| Lenguaje backend | PHP 8.3+ / Laravel | Mantener PHP; TS solo para contratos UI nuevos; Python para IA aislada si se justifica | Sí, PHP; JS; no TS/Python en app | Mantener | P0 | Laravel y dominio existente operan; reescribir todo multiplica coste y regresiones sin resolver tenants ni funcionalidad. Go/Rust/Java/C# no aportan valor suficiente ahora. | Bajo mantener; alto reescritura y dos runtimes. |
| Frontend web | Livewire/Blade/Flux | Mantener; Vue/React solo para interacción rica separable | Sí Livewire/Flux; no SPA actual | Mantener | P0 | UI server-driven encaja en Laravel y se está construyendo así; Next/Nuxt no son necesarios para app autenticada; Angular no justificado. | Bajo mantener; medio introducir SPA. |
| TypeScript | JavaScript ESM | TypeScript incremental para SDK/API o frontend de complejidad creciente | No | Posponer | P2 | Mejor tipado para contratos extensos; no compensa migrar scripts/Livewire completos. | Bajo por módulo, alto conversión global. |
| Tailwind | Tailwind 4 más CSS propio | Mantener con design tokens y convención modular | Sí | Mantener/refactorizar | P1 | Ya está instalado; coexistencia con CSS por módulo requiere pautas y evita dispersión visual. | Bajo. |
| TanStack Query | Sin cliente SPA de datos | No añadir con Livewire; evaluar solo al extraer SPA | No | Descartar por ahora | P3 | Duplica caché/estado que maneja Livewire. | Medio. |
| Storybook | Sin catálogo aislado de componentes | Incorporar solo cuando haya biblioteca compartida madura | No | Posponer | P3 | La interfaz usa componentes Flux y Blade, pero no se evidenció un sistema de componentes autónomo que justifique la operación inicial. | Medio. |
| Backend web | Laravel 13 + Livewire | Mantener; modularizar por dominio y casos de uso | Sí | Refactorizar | P0 | Reusa código, ORM, Auth y tests. NestJS/ASP.NET/Spring Boot exigirían duplicar el dominio y operación. | Bajo incremental, muy alto reescritura. |
| Servicio de IA | No hay proveedor/modelo | Adaptador de proveedor en Laravel; proceso Python/FastAPI separado solo si necesita librerías/model serving propios | No | Incorporar después de seguridad/tenant | P3 | Separa latencia/coste y permite alternativas de modelo; no iniciar agente antes de datos y permisos. | Medio-alto. |
| Datos transaccionales | MySQL/MariaDB destino, versión local no verificada; SQLite para tests | Mantener motor después de actualizar a LTS soportado; evaluar PostgreSQL si RLS, JSON/analítica o producto lo amerita | Configurado, servidor no verificado | Verificar/actualizar | P0 | Eloquent y migraciones son reutilizables; migración no es requisito para obtener SaaS. Postgres da opciones de RLS, pero no sustituye validación de tenant. | Medio upgrade; alto migración motor/datos. |
| Redis/Valkey | Drivers configurados, no confirmado en ejecución | Redis/Valkey para cache/queue/sesión compartida al llegar a varias instancias | Parcial/config | Posponer | P1 después de tenancy/HA | Beneficio claro en concurrencia y coordinación; tiene operación y failover que asumir. | Medio. |
| MongoDB | No usado | No añadir; relacional representa bien entidades/relaciones transaccionales actuales | No | Descartar | P3 | No hay caso de documento distribuido que compense consistencia/duplicación. | Alto y sin retorno claro. |
| pgvector | No usado | Evaluar si RAG/proximidad semántica llega a un caso real con privacidad | No | Posponer | P3 | IA ni vector search no existen; no diseñar antes del caso y conjunto de evaluación. | Medio. |
| OpenSearch | No usado | Evaluar al necesitar búsqueda de gran escala, facetas o texto multilingüe | No | Posponer | P3 | Query relacional actual no está medida; agrega clúster/índices/eventual consistency. | Alto. |
| ClickHouse | No usado | Posponer para analítica de eventos a gran volumen | No | Posponer | P3 | No hay volumen/telemetría que justifique warehouse columnar. | Alto. |
| Almacenamiento S3 | Disco local default y driver S3 configurable | S3 compatible privado con lifecycle y cifrado cuando el despliegue sea multiinstancia | Parcial | Complementar | P1 | Los documentos e imágenes requieren storage que sobreviva a despliegues y comparta datos entre workers. | Bajo-medio. |
| API | Rutas web Livewire | REST versionada; contratos OpenAPI y OAuth2/OIDC según clientes | No | Incorporar | P1 antes de marketplace | Integraciones no deben llamar endpoints de UI internos ni tocar BD directamente. | Medio-alto. |
| GraphQL | No | Evitar inicialmente; REST responde al CRUD y webhooks previstos | No | Descartar | P3 | Mayor superficie de autorización y complejidad de consulta sin cliente identificado. | Medio-alto. |
| gRPC | No | Posponer para comunicación interna de servicios con necesidad de latencia/contrato binario | No | Posponer | P3 | Sin microservicios no hay salto de valor. | Alto. |
| WebSockets / SSE | Livewire requests, sin broadcasts de negocio | Evaluar SSE para eventos unidireccionales o WebSockets si colaboración necesita baja latencia | No verificado | Posponer | P3 | No se demostró función colaborativa concurrente. | Medio-alto. |
| Webhooks | No | Incorporar salientes firmados, reintentos e idempotencia junto con API | No | Incorporar más adelante | P2 | Necesarios para ecosistema una vez estable el modelo de eventos. | Medio. |
| Colas | Queue database predeterminada; no jobs de CRM detectados | Jobs Laravel idempotentes; Redis o SQS si crece throughput/aislamiento | Parcial/config | Complementar | P1 | Database queue es simple y válida al comienzo; requieren worker/monitor/retries reales. | Bajo-medio. |
| RabbitMQ | No | Posponer salvo necesidad explícita de routing/ack y equipo que lo opere | No | Posponer | P3 | Redis queue/SQS cubren primero tareas comunes. | Medio-alto. |
| Kafka | No | Incorporar solo si existe stream de eventos de alto volumen con varios consumidores | No | Descartar por ahora | P3 | Coste de operación y consistencia no justificado por tamaño actual. | Muy alto. |
| NATS | No | Posponer hasta arquitectura distribuida que requiera bus liviano | No | Descartar por ahora | P3 | No hay consumidores ni servicios. | Alto. |
| BullMQ | Node no backend principal; sin Redis queue app | No añadir solo por usar Node | No | Descartar | P3 | Un segundo backend de jobs añade modelo de fallos. Preferir queue Laravel. | Medio. |
| Workflow engine | Actions específicas y tareas calendarizadas manuales | Motor propio acotado para reglas de CRM; Temporal para procesos largos; n8n para integración operada por técnicos, no como núcleo SaaS | No | Posponer/definir requisitos | P2 | Workflow es capacidad comercial futura; primero especificar triggers/acciones, versionado y retries. Camunda solo si hay BPMN empresarial y operaciones dedicadas. | Propio medio-alto; Temporal/Camunda alto; n8n medio. |
| IA modelos | No conectado | API de proveedor detrás de adapter, posibilidad de fallback; datos mínimos, presupuesto, evaluaciones, HITL | No | Incorporar en etapa posterior | P3 | Reduce lock-in y permite medir calidad. No existe ahora IA real. | Medio y coste variable. |
| Framework agente | No hay LangGraph/PydanticAI/MCP | Empezar con llamadas/tool use simples del Laravel AI SDK actual o proveedor adapter; framework Python si complejidad de orquestación lo requiere | No | Posponer | P3 | Agentes aumentan riesgo; no se necesitan para resumir/sugerir primeras funciones. MCP se aplaza hasta contratos, scopes y consentimiento. | Alto. |
| RAG/embeddings/vector DB | No | Solo implementar con corpus autorizado, permisos de tenant y evaluación de recuperación | No | Posponer | P3 | Embeddings no garantizan seguridad, precisión ni retorno. | Medio-alto. |
| Contenedores | Sail dependency; no compose/Dockerfile detectado | Compose para desarrollo/CI si resuelve paridad | Parcial | Complementar | P2 | Reduce “funciona en mi máquina”; no es requisito de runtime específico. | Bajo-medio. |
| Kubernetes | No | Mantener PaaS/VM/containers simples; Kubernetes cuando multi-service/autoescalado necesite equipo plataforma | No | Posponer | P3 | Complejidad operativa prematura para monolito único. | Muy alto. |
| CI | GitHub Actions test | Separar setup, test, MariaDB integration, npm ci, Composer audit y deploy gating | Sí, parcial | Refactorizar | P0 | El actual usa setup con migración y no declara DB explícita. | Bajo-medio. |
| IaC | No | Terraform/OpenTofu cuando la infraestructura objetivo y proveedores estén elegidos | No | Posponer | P2 | Evita codificar infraestructura especulativa ahora. | Medio-alto. |
| Observabilidad | Laravel logs, Pail dev, health /up | Métricas/trazas con OpenTelemetry; Sentry u opción equivalente para errores; Prometheus/Grafana si plataforma propia lo requiere | Básica | Incorporar | P1 | Necesarios para diagnóstico/SLI antes de SaaS; empezar gestionado y de bajo mantenimiento. | Medio. |
| CDN/balanceador | No definido en repo | Añadir CDN/balancer conforme a dominio, contenido estático y arquitectura de despliegue | No | Posponer | P2 | Hay necesidad solo al servir a usuarios/disponibilidad con diseño de origen. | Medio. |
| Tests | Pest, Pint, Larastan; PHPUnit in-memory | Mantener; MariaDB integration, Playwright E2E y k6 en pipelines separados | Sí, parcial | Actualizar/complementar | P0/P1 | Suite ya existe, pero tiene fallo y no cobertura/carga. Jest/Vitest no aportan al PHP salvo que se agregue lógica JS. Pytest solo para servicio Python futuro. | Bajo-medio. |
| SAST/DAST/secretos | No hallado | PHPStan + Composer audit + npm audit + escaneo de secretos; OWASP ZAP solo staging autorizado | No | Incorporar | P1 | Evita depender de revisión manual; hacer control de falsos positivos. | Bajo-medio. |
| SonarQube | No | Valorar servicio de métricas si el equipo lo necesita; PHPStan/Pint/tests ya cubren parte | No | Posponer | P3 | No es condición previa y añade costo si no se usan sus reportes. | Bajo-medio. |

## Resumen por acción

- **Mantener:** PHP, Laravel, Livewire, Eloquent, MariaDB/MySQL mientras sea LTS parcheada, Tailwind, Pest, DOMPDF/OpenSpout.
- **Actualizar/refactorizar:** suite y CI, revisión de dependencias PHP, manejo de storage, API/tenancy cuando el producto se apruebe.
- **Complementar:** OpenAPI/REST, tenant controls, Redis/S3 compartido, observabilidad, integración DB real, escaneo.
- **Posponer:** IA/agentes/RAG, Kubernetes, Kafka, búsqueda/analytics especializadas, SPA nueva.
- **Descartar por ahora:** reescribir backend a Go/Java/C# o migrar todo a Next/Nest; MongoDB, gRPC, GraphQL sin caso de uso.

***

Fuentes oficiales: [PHP support](https://www.php.net/supported-versions.php), [Laravel release policy](https://laravel.com/php/docs/releases), [Laravel databases](https://laravel.com/php/docs/13.x/database), [Laravel queues](https://laravel.com/php/docs/13.x/queues), [Vite 8 Node support](https://vite.dev/blog/announcing-vite8), [Node releases](https://nodejs.org/en/about/previous-releases).

