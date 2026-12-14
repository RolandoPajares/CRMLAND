# 04. Auditoría de arquitectura

## Arquitectura que existe

La implementación observada es un **monolito Laravel basado en MVC, con páginas Livewire Volt y módulos agrupados por carpetas/áreas**. El framework proporciona routing, middleware, ORM, sesión y validación; los componentes Livewire mezclan estado/presentación, consultas Eloquent y operaciones de aplicación. Hay algunas Actions separadas y Policies. Esto se aproxima a un monolito modular inicial, pero no tiene límites de dominio formales consistentes.

No hay rutas API separadas ni contratos OpenAPI. Tampoco se hallaron microservicios, bus de eventos de negocio, CQRS explícito, arquitectura hexagonal completa, Clean Architecture ni aggregates/repositorios de DDD táctico.

## Diagrama actual

```mermaid
flowchart TD
    U[Usuario navegador] --> W[Servidor HTTP apuntando a public]
    W --> B[Bootstrap Laravel 13 y middleware web]
    B --> R[Routes web y settings]
    R --> L[Livewire Volt: vistas Blade más clases PHP]
    L --> A[Actions: lead, etapa, reserva, venta]
    L --> P[Policies, Gate y validación]
    L --> M[Modelos Eloquent y scopes visibles por asesor/supervisor]
    A --> M
    M --> DB[(MySQL/MariaDB configurado; versión real no verificada)]
    L --> F[Storage local/public; S3 disponible en configuración]
    L -. driver database disponible, sin Jobs de dominio hallados .-> Q[(Tabla jobs)]
    L --> X[PDF / XLSX / CSV]
    L --> AI[Asistente determinista de respuestas fijas]
```

El diagrama muestra dependencias verificadas en el código; no acredita una topología de producción. El servidor objetivo descrito por DEPLOYMENT.md sirve el directorio public. El panel XAMPP observado por el propietario no es una definición de infraestructura guardada en el repositorio.

## Comparación de estilos arquitectónicos

| Estilo | Situación real | Evaluación |
|---|---|---|
| MVC | Sí, por convención Laravel y rutas web Livewire | Predominante; la View incorpora bastante lógica de aplicación. |
| Capas | Parcial | Controllers base, Actions, Models, Policies, Support, UI; no hay separación sistemática de application/domain/infrastructure. |
| Monolito tradicional | Sí | Un deploy PHP y base relacional contienen casi todas las capacidades. |
| Monolito modular | Parcial | Directorios/pages separan CRM, reportes, reservas, etc.; las rutas y entidades comparten modelos y consultas. |
| Hexagonal | No como arquitectura completa | Actions facilitan extraer puertos, pero no existen ports/adapters ni repositorios definidos por dominio. |
| Clean Architecture | No | La lógica Livewire usa Laravel/Eloquent directamente; el framework no está detrás de interfaces. |
| DDD estratégico | No evidenciado formalmente | Los nombres Leads/Properties/Sales identifican áreas, pero no hay context map, ownership ni lenguaje ubicuo transversal. |
| DDD táctico | Parcial/básico | Enums, Actions, políticas y transacciones; falta aggregate boundary, dominio independiente y eventos durables. |
| API First | No | La interfaz principal es Livewire server-driven; falta API externa/versionada/OpenAPI. |
| Event-Driven | No | Hay dispatch de eventos UI de Livewire, no contratos de dominio/publicación duradera/consumidores. |
| CQRS | No | El mismo Eloquent cubre comandos, consultas y pantallas; no existe modelo de lectura separado. |
| Microservicios/distribuido | No | No hay procesos o servicios separables con despliegue y contratos independientes. |

## Acoplamiento y cohesión observados

1. **Responsabilidades en UI:** pages como reports index.php (746 líneas) y leads index.php (516) incluyen estado, validación, autorización, queries, transformación y exportación. Esto hace que una refactorización visual pueda afectar reglas y datos.
2. **Consultas entre módulos:** pipeline/reportes/asistente consultan Leads, FollowUps, Reservations, Sales y roles directamente. No existe API de dominio para compartir métricas, por lo que una entidad o regla puede duplicarse.
3. **Business logic encapsulada parcialmente:** cuatro Actions separan create lead, cambiar etapa, reservar y vender; CreateReservationAction y CreateSaleAction usan DB transaction y lockForUpdate para algunas invariantes. No todas las mutaciones siguen necesariamente una única frontera.
4. **Autorización invocada desde pantallas y Policies:** rutas aplican ability y operaciones individuales hacen Gate::authorize. Buen patrón base; al depender de consulta visibleFor explícita, una consulta nueva puede olvidarla.
5. **Modelo de equipo acoplado a supervisor:** el alcance deriva de supervisor_user_id y asignación. Esto no representa equipos múltiples, empresa, sucursal ni miembros por rol.
6. **Auditoría aparente sin escritura:** existe tabla/modelo AuditLog y pantallas de consulta; no se hallaron llamadas de creación en app. El registro de auditoría de operaciones no está demostrado.
7. **Columna huérfana de campañas:** campaign_id aparece en leads, pero no se encontró Campaign entity/página. Deuda de modelo o requisito futuro.
8. **Ciclos de dependencia:** no se ejecutó herramienta de análisis de grafo de clases/dependencias; no se afirma ausencia de ciclos. Composer PSR-4 no define por sí mismo límites modulares.

## Arquitectura objetivo proporcionada

No se propone dividir por servicios ahora. Se recomienda un monolito modular con límites de dominio y puertos selectivos. El multi-tenant entra como política de datos transversal, no como microservicio. La API va como adaptador público al mismo dominio. Outbox/eventos y CQRS se agregan cuando haya integración o reporting que los requiera.

```mermaid
flowchart TB
    C[Web Livewire / futura app móvil] --> API[Adaptadores: web y REST versionada + OpenAPI]
    API --> IAM[Identidad, organizaciones y policy tenant]
    IAM --> APP[Casos de aplicación]
    APP --> CRM[Contexto CRM: lead, contacto, cuenta, oportunidad]
    APP --> ENG[Actividad, workflow y comunicación]
    APP --> REV[Reservas, propuestas, ventas y billing]
    APP --> BI[Consultas y analítica]
    CRM --> PORT[Puertos/repositorios y transacciones]
    ENG --> PORT
    REV --> PORT
    BI --> PORT
    PORT --> PG[(PostgreSQL compartido al inicio; tenant_id e índices)]
    APP --> OUT[Outbox transaccional cuando se necesiten eventos]
    OUT --> WORK[Workers Laravel, idempotentes]
    WORK --> EXT[Email, WhatsApp, webhooks, pagos, proveedores IA]
    APP --> FILES[Almacenamiento privado compatible S3]
    APP --> OBS[Logs estructurados, métricas, trazas y alertas]
    APP --> AI[Adaptador de modelos; herramientas limitadas y HITL]
```

## Patrones objetivo: cuándo sí y cuándo no

- **DDD estratégico:** mapear bounded contexts, equipos y lenguaje de CRM horizontal antes de refactorizar. No crear aggregates por cada tabla.
- **Hexagonal:** usar interfaces de proveedor para pagos, correo, WhatsApp e IA; usar ports/repositories solamente para persistencia o integraciones cuyo contrato ayude a probar y sustituir. Eloquent directo puede permanecer en consultas simples.
- **API First:** redactar OpenAPI para integraciones externas, autenticación, límites, versionado, error envelope y webhooks; mantener Livewire como UI actual.
- **Eventos/outbox:** primero definir eventos de dominio y tabla outbox transaccional para entregar eventos sin pérdida cuando haya integraciones asíncronas. No introducir Kafka por anticipado.
- **CQRS selectivo:** separar read models solo si dashboard/reportes muestran consultas lentas o agregaciones costosas medidas.
- **Microservicios:** extraer proveedor IA, import/export o integración si hay carga/equipo/escalado independiente demostrado y se acepta operar red, observabilidad, despliegue y consistencia distribuida. No extraer CRM core por aspiración.

## Recomendación arquitectónica

Evolucionar los módulos Livewire a través de Actions/use cases y policies reutilizables; establecer tests de invariantes y scopes; organizar namespaces por contexto; inventariar y eliminar campos huérfanos con una migración aprobada; introducir tenant resolver y pruebas de seguridad en un corte propio. Mantener transacciones atómicas para venta/reserva. No implementar tenancy sin mapear la importación de datos existentes, equipos, administradores y registros no asignados.

Referencias: bootstrap/app.php:9-22; routes/web.php:8-26; app/Providers/AppServiceProvider.php:54-80; app/Actions; app/Models/Concerns/HasAssignedUserScope.php:10-47; resources/views/pages/reports/⚡index/index.php; app/Models/AuditLog.php:11-45.

