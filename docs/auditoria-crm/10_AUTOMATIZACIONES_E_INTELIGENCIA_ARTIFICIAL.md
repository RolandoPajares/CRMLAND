# 10. Automatizaciones e inteligencia artificial

## Situación actual

### Automatización

No existe un motor de automatización editable por usuario: no se hallaron modelos de workflow/trigger/action, diseñador, versionado ni Jobs de negocio. Sí hay procesos específicos codificados en Actions: alta de lead escribe actividad; cambio de estado agrega historial; reserva valida y bloquea propiedad; venta registra comisión, actualiza propiedad y completa reserva. Son reglas de dominio síncronas, no automatizaciones genéricas.

La configuración de Laravel ofrece queue database, jobs y jobs fallidos; el repositorio no registra Jobs de CRM ni su despacho. Tener tabla jobs y worker documentado no significa que un procesamiento asíncrono de producto esté operando. La guía DEPLOYMENT.md instruye iniciar queue:work si se usa ese driver.

### IA

El chat de assistant.php añade mensajes en estado Livewire y assistantReply selecciona texto fijo mediante búsqueda de palabras como “venta”, “lead”, “seguimiento”, “usuario”, “permiso” o “rol”. No hay llamada HTTP a modelo, SDK de IA, secreto de proveedor, embeddings, RAG, evaluación ni agente. El asistente no ejecuta las consultas prometidas por el texto de la respuesta. El componente consulta algunas métricas separadas de su chat, pero no prueba razonamiento generativo.

Conclusión: **automatización avanzada no implementada; IA real no implementada.**

## Diseño del motor de automatización

Comenzar como módulo dentro del monolito con contratos internos simples:

1. **Disparadores tipados:** LeadCreated, LeadStageChanged, FollowUpDue, ReservationCreated/Expires, SaleRegistered, webhook verificado y Schedule.
2. **Definición de workflow:** tenant_id, nombre, estado, versión inmutable, trigger, reglas versionadas, acciones permitidas, creador, límites y fechas.
3. **Evaluación:** datos mínimos tipados; condiciones declarativas sin ejecutar PHP/SQL ingresado por usuarios; timeout/cantidad máxima de nodos.
4. **Ejecución:** escribir ejecución y evento/outbox en la misma transacción; job idempotente con clave de negocio+versión; retry con backoff; cola de fallas y botón/revisión de reintento.
5. **Acciones iniciales seguras:** crear tarea, cambiar asignación dentro del tenant, enviar plantilla aprobada, notificar usuario y actualizar campo whitelisted. No incluir borrar registros o acciones financieras hasta tener aprobación/rollback.
6. **Auditoría:** guardar input redacted, evaluación, regla ejecutada, resultado, actor, tenant, idempotency key, duración y motivo de fallo; proteger secretos y PII.
7. **Diseñador visual después:** frontend presenta grafo limitado a acciones soportadas; validación y preview; publicar crea nueva versión; ejecuciones existentes quedan en versión original.
8. **Scheduler:** detectar vencimientos y reglas temporales por lote, con cursor y ventana; no cargar toda la base en un proceso web.

No se recomienda Temporal/Camunda de inicio. Temporal es opción al aparecer procesos multi-hora/días, compensaciones y retries que el engine casero no gestione con seguridad. n8n sirve para automatización operada por integradores internos; no debe ser el plano de seguridad ni la UI multiempresa del CRM.

## Diseño de funciones IA

### Casos ordenados por riesgo

| Caso | Inicio recomendado | Riesgo y control |
|---|---|---|
| Redactar resumen de registro o historial | Hacerlo solo con datos del tenant y campos mínimos | Revisión humana, no afirmar hechos ausentes; capturar uso/consentimiento. |
| Sugerir siguiente actividad o mensaje | Recomendación no ejecutable y con explicación | Rep valida destinatario, texto y momento; medir aceptación y falsos positivos. |
| Clasificar prospecto/scoring | Baseline de reglas transparente antes del modelo | Revisar sesgo por ubicación/perfil; mostrar variables y monitorear drift. |
| Responder preguntas sobre CRM (RAG) | Recuperación filtrada antes de llamar al modelo | Permisos por registro antes de retrieval; documentos con prompt injection se tratan como datos; citas verificables. |
| Agente que cambia etapa/envía mensajes | Solo luego de controles, eval y opt-in por organización | Allowlist de herramienta, aprobación humana, límites, preview, reintentos idempotentes y registro completo. |

### Arquitectura del adaptador

Solicitud autenticada → resolver tenant/usuario y autorización local → seleccionar campos permitidos → policy de proveedor/retención → proveedor de modelo mediante adapter → validación estructurada de salida → aprobación humana si acción → acción de CRM normal autorizada → auditoría y métricas de coste.

El modelo nunca recibe credenciales, no decide su propio alcance y no sustituye la autorización server-side. No confiar en filtros de prompt para aislamiento. Evitar que retrieval consulte datos globales y filtrar por tenant antes de búsqueda semántica.

### Componentes internos y externos

**Construir dentro del CRM:** permisos y acceso a registros, selección/minimización de datos, contrato de tools, aprobación humana, presupuesto por tenant, logs redactados, feature flag, conjunto de evaluación de negocio y experiencia UI.  
**Comprar/consumir como proveedor:** inferencia de modelos y posiblemente embeddings/transcripción, tras comparar residencia, no retención, DPA, SLA, precios, latencia y posibilidad de cambiar de proveedor.  
**No introducir aún:** framework de agentes, vector DB o MCP servidor hasta tener usuarios, casos, pruebas y política de herramienta. Un adapter REST de modelos puede cubrir primer prototipo; Python/FastAPI solo si el stack PHP no cubre una librería o proceso especializado.

## Gobierno, seguridad y coste

- Feature flag y opt-in con campo por tenant; permitir desactivar IA completamente.
- Cuota monetaria y tokens por tenant, usuario, modelo y operación; hard cap mensual y alertas.
- No enviar campos de pago/documentos o PII innecesaria; política de redacción y no retención configurada y verificada.
- Mantener modelo, prompt versionado, plantilla de entrada, política, métricas y resultado de evaluación para auditoría; no almacenar chain-of-thought.
- Test de prompt injection indirecta/directa, fuga entre tenants, datos inventados, salida malformada, tool overreach y rate/cost exhaustion.
- Un output generativo nunca se escribe directamente en campos críticos. Validarlo con schema y reglas del dominio.

## Criterios de entrada a IA

No iniciar IA conectada a datos reales hasta cumplir: tenant isolation, consentimiento/base legal, revisión de proveedores y región, secrets manager, capa de minimización, permisos por registro, pruebas de fuga, evaluación humana de calidad, métricas de coste/calidad y procedimiento de incidentes.

Referencias de implementación actual: resources/views/pages/⚡assistant/assistant.php:36-63 y 296-319; config/queue.php; app/Actions; composer.json y config/services.php.

