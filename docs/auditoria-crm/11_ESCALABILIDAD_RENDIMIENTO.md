# 11. Escalabilidad y rendimiento

## Dictamen de capacidad

**No hay capacidad comprobada para ningún número de empresas, usuarios concurrentes, filas o solicitudes por segundo.** No se ejecutó load/stress/soak test, no se inspeccionaron métricas de producción ni se obtuvieron EXPLAINs. El cálculo de tablas y relaciones no permite inferir RPS o SLA.

El límite arquitectónico inmediato no es una cifra de throughput: el esquema no lleva tenant/organización. Aun si las consultas procesaran más filas, no cumplirían aislamiento y personalización por empresa. Después de diseñar tenancy, la carga debe medirse.

## Escenarios hipotéticos de empresas

| Empresas | Lo que el código permite afirmar | Preguntas que bloquean una conclusión | Recomendación de prueba |
|---:|---|---|---|
| 10 | Actualmente no están representadas como tenants. El sistema puede atender usuarios y datos segmentados por rol en una instancia local. | Datos/usuarios por empresa, patrón de lectura/escritura, archivos y colas | Dos tenants de prueba para barreras de aislamiento; después prueba con distribución desigual de datos y filtros. |
| 100 | No hay provisión, dominio, cuota, índice tenant ni cache per-tenant | Contención de DB, workers, sesiones compartidas, índices compuestos, pool conexiones | Staging con tenant cardinality y dataset sintético representativo; revisar p95 y locks. |
| 1 000 | Sin diseño tenant y métricas no es defendible una capacidad | Migraciones, fan-out de notificación, reportes globales, vacuums/maintenance, coste IA | Prueba de concurrencia y consultas de mayor cardinalidad; observar colas y conexiones DB. |
| 10 000 | No hay evidencia de arquitectura control plane/provisionamiento multi-tenant | Sharding/particiones, límites, regionalidad, restauración por cliente, soporte | Ensayo de failover, tenant hot-spot, restore y migración en lote antes de arquitectura dedicada. |
| 100 000 | Nada en el repositorio demuestra que opere ese volumen de cuentas | Tenants activos, usuarios concurrentes, esquema, bases por región y soporte | Solo diseñar como objetivo tras datos medidos y estrategia por cohortes/tier; no comprometer esa capacidad comercial. |

## Separación de métricas de escala

| Variable solicitada | Estado de evidencia | Qué medir |
|---|---|---|
| Empresas/tenants | Sin entidad Tenant | Tenant count, activos/suspendidos, onboarding/retention, límites por plan. |
| Usuarios registrados | Tabla users, conteo real no consultado por esta auditoría | Usuarios por tenant, roles y tasa de crecimiento. |
| Usuarios activos | No hay métrica de DAU/MAU verificada | DAU/WAU/MAU, sesiones válidas, actividad comercial. |
| Usuarios concurrentes | No medido | Requests simultáneos, Livewire polling/conexiones, p95 login y queries, conexiones DB. |
| Volumen de datos | No se consultó la BD real | Filas por tabla/tenant, tamaño de índices, crecimiento de eventos/docs, retención. |
| Solicitudes por segundo | No hay herramienta ni entorno de benchmark | RPS sostenido/pico por endpoint, p50/p95/p99, error rate y recursos de DB/PHP. |
| Archivos | Discos local/S3 configurados, volumen no medido | Cantidad, MB por tenant, velocidad, costo, retención, tamaño máximo y antivirus. |
| Colas | Jobs de framework disponibles; no jobs CRM vistos | Queue depth/edad, éxito/falla, retries, throughput, worker saturation. |

## Cuellos de botella probables, no medidos

- **PHP/Livewire:** múltiples consultas derivadas al renderizar dashboards y filtros, más roundtrips reactivos; medir consultas por request y tamaño payload.
- **Eloquent/DB:** consultas de agregación en páginas; scopes de visibilidad no son índices/partición tenant; revisar índices compuestos por filtros frecuentes.
- **Reportes:** report index.php llega a 746 líneas y calcula varios datasets. Exportación síncrona de un conjunto grande puede consumir memoria y bloquear PHP worker.
- **Archivos:** disk local puede no ser común entre instancias y se llena en host; S3 existe solo como configuración.
- **Cache/sesión:** file driver no es compartido entre máquinas; lock/rate-limit multiinstancia requiere store común.
- **Queue:** database driver y migración existen; sin Jobs/worker/monitor no se sabe latencia ni crecimiento. La guía menciona worker manual.
- **Integraciones/IA:** no hay conexión real, así que latencia/coste/proveedor no medibles.
- **Frontend:** no hay medición de bundle, navegación, accesibilidad o navegador real en esta auditoría.

## Plan de pruebas de rendimiento

### 1. Baseline

Preparar staging con snapshot anonimizado o factories masivas; fijar hardware, motor, parámetros PHP, workers, storage y configuración. Instrumentar logs por request, DB query duration, memoria, queue age y trazas sin datos personales.

### 2. Casos

- **Carga nominal:** login, dashboard, buscar leads, cambiar etapa, crear seguimiento, crear reserva, reportes/export.
- **Carga de pico:** comienzo de jornada, import de leads, vencimientos masivos y dashboards de supervisores.
- **Stress:** elevar concurrencia hasta que p95/error/DB pool rebase límites acordados.
- **Soak:** sostener carga representativa varias horas para detectar fugas, crecimiento de queue/cache, workers en memoria.
- **Concurrencia transaccional:** dos reservas para la misma propiedad y dos ventas concurrentes; comprobar una sola operación válida en MariaDB/PostgreSQL elegido.
- **Rendimiento de tenant:** distribución uniforme y un tenant “hot”; demostrar query isolation y que el tenant grande no degrade excesivamente al resto.
- **Resiliencia/recuperación:** parar worker, DB secundaria/cache si aplica y restaurar backup; comprobar jobs idempotentes y no pérdida/duplicidad.

### 3. Herramientas y umbrales

Usar k6 con escenarios de negocio; no fijar thresholds sin baseline y objetivo comercial. Acordar por escrito p95 de lectura/escritura, error budget, máximo edad de cola, recuperación, tasa de import y export, costo por operación y cantidad de usuarios simultáneos. Reportar hardware/dataset y curva de carga para que el número sea reproducible.

### 4. Puerta de escalamiento

Primero optimizar queries e índices con evidencia. Añadir Redis/workers/sizing horizontal después de observar limitación concreta; luego réplicas/partición y, si la independencia de carga/equipo lo requiere, extracción de módulo. No derivar necesidad de Kafka/Kubernetes de una estimación de usuarios sin medición.

## No se afirman capacidades numéricas

Ninguno de los rangos 10–100 000 empresas implica que el sistema actual soporte ese número. La tabla representa gates de validación, no predicciones.

