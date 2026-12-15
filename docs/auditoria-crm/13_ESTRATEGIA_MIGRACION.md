# 13. Estrategia de evolución y migración

## Principio

Evolucionar el proyecto existente con refactor incremental y patrón Strangler Fig donde una frontera nueva genere valor verificable. No migrar lenguaje o motor por aspiración. Antes de cualquier cambio de esquema: backup/restauración probados, inventario de datos, plan de dual-read/rollback y aceptación del propietario.

## Clasificación de componentes

| Categoría | Componentes |
|---|---|
| 1. Conservar | Laravel/PHP, Fortify, Livewire, modelos y migraciones que representan lead/property/follow-up/reservation/sale; Actions transaccionales; tests de seguridad/negocio; exportadores actuales mientras superen pruebas. |
| 2. Refactorizar | Componentes Livewire largos; queries de reportes/dashboard; identidad y scopes; almacenamiento de documentos; prueba de reserva; auditoría; CI; catálogos de estados; CSS repetido. |
| 3. Migrar | Configuración/versión MariaDB si no es LTS; archivos locales a objeto privado al necesitar varias instancias; cache/sesión/queue a store compartido cuando despliegue horizontal; datos de CRM a modelo tenant tras mapeo. |
| 4. Reconstruir | Solo piezas incompletas cuya forma actual no representa el producto: modelo Account/Contact/Opportunity y assistant si se decide IA; workflow visual una vez estabilizado contrato. No reconstruir el core a ciegas. |
| 5. Incorporar desde cero | Tenant/org/membership/billing, API/OpenAPI, auditoría persistente, canales de integración, observabilidad, cuotas y export/delete tenant. |
| 6. Retirar tras verificar reemplazo | campaign_id sin módulo solo tras decisión de producto; cualquier ruta/código placeholder; discos locales de docs después de conciliación de objetos y checksums; respuestas falsas de “IA” una vez exista una función real o se retire el claim. |

## Secuencia Strangler Fig propuesta

### Paso A: estabilizar interfaz de reglas

Crear pruebas de regresión para Actions existentes; asegurar una única mutación transaccional para reserva/venta; normalizar interfaces de consulta y storage. Las pantallas actuales siguen en uso y delegan gradualmente en casos de aplicación.

### Paso B: introducir tenant en la capa de identidad

Añadir organización, membresía, estado de tenant y resolución de contexto en una rama aislada. Migrar datos en staging primero. Durante la transición, leer el modelo antiguo para el CRM actual y escribir con tenant explícito usando una sola transacción. No permitir que dos fuentes de verdad diverjan.

### Paso C: asegurar datos y compatibilidad

Backfill con tenant solo con mapa aprobado; conciliación de conteos por tabla/tenant; crear índices/unique constraints; activar aislamiento en modo test; bloquear lecturas sin contexto. Ejecutar shadow queries para comparar resultados en staging, sin publicar nuevas APIs antes de validar.

### Paso D: separar endpoints

Crear API REST v1 para un caso de integración real y generar contrato OpenAPI. Mantener Livewire como cliente interno del mismo dominio. Introducir adapter de auth, rate limits por tenant/token, scopes y webhooks outbox. No exponer queries internas por endpoint.

### Paso E: modernizar storage y jobs

Migrar adjuntos con checksum, conteo y reintento; mantener ruta local/read fallback por ventana acordada. Cambiar escritura a S3 privado, leer desde destino, comparar luego retirar local. Los jobs deben llevar tenant y correlation id; usar retry con idempotency key.

### Paso F: aislar servicios solo con evidencia

IA, integraciones, envío masivo y analítica se pueden extraer cuando tengan ciclo de despliegue/escala/riesgo independiente. Cada servicio obtiene contrato, identidad de servicio, permisos mínimos, tracing, colas y plan de reconciliación.

## Conservación de datos y rollback

- Inventariar migraciones aplicadas en la instancia objetivo antes de deploy.
- Tomar backup cifrado, verificar restore y definir RPO/RTO aprobados por operación.
- Probar upgrade con copia anonimizada/restaurada y fixture compatible.
- Mantener columnas nuevas nullable durante backfill; lectura dual solo durante período acotado; escribir en una fuente autoritativa.
- Añadir constraints después de conciliación y validación.
- Mantener versión anterior de app/DB compatible hasta gate; documentar downgrade manual cuando la migración sea irreversible.
- Deploy por cohortes/tenant, feature flag reversible, seguimiento de errores/queries y criterio explícito de rollback.
- No borrar columnas/tablas/archivos hasta confirmar copia de destino, export y retención legal.
- Comunicar ventana de mantenimiento y proceso de congelamiento de escritura para cutover si dual-write no es seguro.

## Migración de MariaDB a PostgreSQL: cuándo considerarla

No es condición previa para convertirlo a SaaS. Si se elige PostgreSQL, pilotear con copia restaurada, esquema/migrations, collation/acentos/case sensitivity, fechas y timezone, boolean/numeric/JSON, soft deletes, unique indexes, lockForUpdate y export. Comparar resultados de queries, ejecutar integración contra ambos motores, medir costo/backup y rollback. No hacer dual-write de la base como estrategia permanente.

## Conservación de compatibilidad

- Modelos y enums actuales pueden conservarse durante la fase de dominio inmobiliario.
- API futura será una frontera nueva; no tiene que convertir toda la UI a React.
- Versionar eventos y webhooks para consumidores externos, soportar retries y dead-letter.
- Contratos de import/export documentados y versionados para no perder información local.
- La migración preserva historial de etapa, seguimiento, notas, documentos y actor; si falta atribución, registrar explícitamente unknown/legacy, no inventar actor.

## Criterios para reescritura parcial

Reescribir un módulo únicamente si se demuestra que: el modelo de datos no puede evolucionar sin riesgos inaceptables; la lógica necesita runtime aislado; requisitos de equipo/latencia/safety lo demandan; y existe plan de compatibilidad con tests y reversión. Una página de 500 líneas no constituye por sí sola razón para reescribirla.

