# 14. Roadmap de evolución

## Supuestos de estimación

El siguiente roadmap es una estimación de planificación, no una promesa de calendario ni resultado comprobado. Alcance: pasar de la implementación observada a un SaaS empresarial progresivamente internacional, incorporando estabilización, tenancy, API, automatización, IA supervisada, operación e internacionalización. No incluye cotización de nube, asesoría legal por jurisdicción, migración de histórico desconocido ni negociación con proveedores.

Esfuerzo total orientativo: **107–192 persona-semanas**, con incertidumbre aproximada de ±50% hasta que el propietario priorice requisitos y el equipo haga discovery. Una persona-semana representa una persona dedicada cinco días laborables; el esfuerzo incluye desarrollo, revisiones y tests básicos, pero no esperas de aprobación/proveedor/legal.

Supuestos de capacidad calendario: una persona dispone de 0.7 FTE de trabajo efectivo por semana; tres desarrolladores, 0.55 FTE efectivos cada uno por coordinación; cinco desarrolladores, 0.45 FTE cada uno por comunicación/integración. El camino crítico, perfiles no desarrolladores y disponibilidad del propietario pueden extender el calendario. No se han inventado fechas de inicio o término.

## Fase 0 — Auditoría y estabilización

- **Objetivos:** despejar fallos conocidos, fijar una línea base y tratar los riesgos inmediatos de datos/configuración.
- **Actividades:** propietario revisa este dictamen; separar secretos/dumps de la raíz publicada; resolver prueba de almacenamiento; investigar por qué Composer audit no accede al feed; subir memoria PHPStan de forma controlada; revisar configuración XAMPP/Apache y DB fuera de la auditoría; confirmar política de backup/restore.
- **Tecnologías:** stack actual, SQLite test, DB objetivo para integración, GitHub Actions.
- **Dependencias:** acceso autorizado a configuración de despliegue y a la persona responsable de los datos; no requiere cambio de motor.
- **Entregables:** CI de baseline, reporte de configuración, suite verde, inventario de datos y decisión de producto vertical/horizontal.
- **Riesgos:** test puede revelar un desacuerdo real entre disco esperado y configuración; version de MariaDB local desconocida.
- **Esfuerzo:** 4–7 persona-semanas.
- **Aceptación:** suite verde en CI; lint y análisis estático ejecutan con resultado interpretable; restore de copia validado; ninguna credencial/dump accidental en el repositorio público.
- **Pruebas obligatorias:** unit/feature actuales, test storage con fake correcto, integración DB destino, checklist de deploy y restore documentado.
- **Gate siguiente:** propietario acepta estado y define que se venderá el vertical actual o un CRM horizontal.

## Fase 1 — Calidad técnica y seguridad

- **Objetivos:** cerrar accesos, auditoría, secretos, CI, sesiones y releases antes de introducir SaaS.
- **Actividades:** revisión por action de todas las mutaciones; matriz rol/permiso; cerrar o limitar registro; implementar auditoría de cambios; CSP/HTTPS; revisión upload; análisis Dependabot Composer/npm; threat model; tests para IDOR, import/export, documentos y usuario inactivo.
- **Tecnologías:** Laravel/Fortify, PHPStan/Pint, npm/Composer audit, escáner de secretos, entorno staging y logging.
- **Dependencias:** fase 0; proceso aprobado para revisión de logs/PII.
- **Entregables:** baseline de seguridad, regla de MFA para admins si producto lo requiere, rotación de claves documentada, pruebas de autorización, política de retención/log.
- **Riesgos:** cambios de permisos pueden bloquear flujos que hoy dependen de super-admin; audit log puede registrar PII excesiva.
- **Esfuerzo:** 8–14 persona-semanas.
- **Aceptación:** ningún usuario de prueba accede a registro ajeno al scope; auditoría persiste y no se muestra a usuarios no autorizados; scan Composer/npm/secretos con resultados revisados.
- **Pruebas obligatorias:** tests de Auth/Policies/Livewire, negativos de IDOR y uploads, pruebas de cookies/cabeceras sobre HTTPS en staging.
- **Gate siguiente:** revisión de seguridad por responsable técnico/propietario; hallazgos críticos cerrados o aceptación explícita de riesgo residual.

## Fase 2 — Modernización arquitectónica

- **Objetivos:** reducir lógica de negocio en UI y formalizar módulos para soportar evolución.
- **Actividades:** mapear contextos y lenguaje; extraer use cases de lead, followup, reportes y pipeline; separar queries/reports; definir contrato storage; ADR de DB y API; eliminar placeholders solo tras reemplazo probado.
- **Tecnologías:** Laravel/Livewire existentes, Eloquent, Pest, PHPStan; OpenAPI cuando aparezca cliente real.
- **Dependencias:** fases 0–1 y mapa de proceso.
- **Entregables:** límites de módulo, Actions/repositories/ports selectivos, guía de contratos, suite de regresión y plan de import/export.
- **Riesgos:** refactor amplio puede alterar la interfaz o introducir cambios de comportamiento; no reescribir de una vez.
- **Esfuerzo:** 12–20 persona-semanas.
- **Aceptación:** pantallas separadas de mutaciones/queries críticas; reglas de venta/reserva mantienen resultado; tests comparan casos actuales.
- **Pruebas obligatorias:** regresión de módulos, integración de transacciones y consulta DB con dataset representativo.
- **Gate siguiente:** confirmar que el dominio de cuenta/cliente/oportunidad y multiempresa está definido con el propietario.

## Fase 3 — Conversión a SaaS multiempresa

- **Objetivos:** aislar tenants de extremo a extremo y permitir organización/membresía/provisión.
- **Actividades:** modelo Tenant/Membership/roles; resolver tenant seguro; backfill aprobado; tenant_id/constraints/índices; tests de aislamiento; configuración por organización; dominios; límites de plan; export/delete; provisionamiento y plan billing.
- **Tecnologías:** Laravel, MariaDB/PostgreSQL elegida por ADR, políticas tenant, queue/storage con tenant context, proveedor de billing cuando se seleccione.
- **Dependencias:** discovery de datos, términos/comercial, esquema de planes, fase 2.
- **Entregables:** onboarding tenant, separación de datos, roles por organización, controles de cuota, pipeline de facturación y playbook de soporte.
- **Riesgos:** backfill incorrecto, fuga entre organizaciones, impacto de índices, cargas de migración, cobro/impuestos y restauración por cliente.
- **Esfuerzo:** 20–35 persona-semanas.
- **Aceptación:** test automático demuestra que tenant A no lee ni altera datos/archivos/exports/jobs de B; tenant creado, suspendido, exportado y eliminado/anonimizado según política; membresía/rol configurable.
- **Pruebas obligatorias:** matriz de acceso cruzado, carga/migración en staging, restore, importación con conciliación de conteos, webhooks de billing idempotentes.
- **Gate siguiente:** security review aprobada, procedimiento de privacidad y soporte aceptados, pilot de clientes con datos no críticos.

## Fase 4 — Automatizaciones avanzadas

- **Objetivos:** definir y procesar trigger/condición/acción confiables y tenant-aware.
- **Actividades:** eventos tipados/outbox; jobs idempotentes; retries/DLQ; historial, versión, scheduler, límites por plan y editor visual mínimo para acciones seguras.
- **Tecnologías:** queue Laravel; Redis/Valkey o servicio de cola si una métrica/HA lo exige; outbox SQL; Temporal solo para workflows de larga duración probados.
- **Dependencias:** tenant model y workers/observabilidad; módulo de actividad estable.
- **Entregables:** automation definition, ejecución consultable, admin preview, auditoría y administración de errores.
- **Riesgos:** ejecuciones duplicadas, fan-out, loops, cambios de versiones durante retry y mensajes no consentidos.
- **Esfuerzo:** 12–22 persona-semanas.
- **Aceptación:** retry no duplica la acción; tenant queda ligado en cada job; usuario puede pausar/cancelar flujo; el sistema demuestra cómo recuperarse de failed execution.
- **Pruebas obligatorias:** doble dispatch, rollback, queue outage, idempotencia, cuota, reloj/timezone y mensajes de prueba.
- **Gate siguiente:** volumen/valor de workflows probado y operadores capaces de responder a fallos.

## Fase 5 — Inteligencia artificial

- **Objetivos:** incorporar asistencias útiles, medibles, seguras y no confundidas con texto simulado.
- **Actividades:** elegir caso y proveedor, minimizar campos, preparar conjunto de evaluación, adapter de modelo, opt-in, límites de gasto, aprobación humana, auditoría y flujo de rechazo.
- **Tecnologías:** proveedor externo detrás de interface; Laravel AI SDK u adapter HTTP; Python/FastAPI solamente si el procesamiento o ML lo requiere; RAG/vector solo si evaluación lo avala.
- **Dependencias:** tenancy, privacidad, gestor de secretos, scopes, logging, operaciones queue; criterios de negocio.
- **Entregables:** un caso inicial (resumen/sugerencia), tablero de coste/calidad, control por tenant, dataset de prueba y botón de feedback.
- **Riesgos:** inventar hechos, prompt injection, data leakage, coste inesperado, dependencia de proveedor y sesgo de scoring.
- **Esfuerzo:** 10–18 persona-semanas para un primer caso productivo, no para “IA global”.
- **Aceptación:** métricas de exactitud/aceptación acordadas; datos de otro tenant no aparecen; no hay acción crítica sin aprobación; costo mensual tiene límite.
- **Pruebas obligatorias:** red-team prompts, aislamiento, salida malformed, proveedor caído, rate limits, evaluación por cohortes y revisión humana.
- **Gate siguiente:** caso sostiene valor, privacidad y costo bajo observación; de lo contrario se pausa.

## Fase 6 — Escalabilidad empresarial

- **Objetivos:** medir y cumplir objetivos de desempeño/continuidad de clientes empresariales.
- **Actividades:** k6, profiling, índices, cache/queue horizontal, pool/connections, object storage, blue-green/canary, backups automáticos, DR, observabilidad, SLOs, incident response y capacity planning.
- **Tecnologías:** k6; OpenTelemetry; error tracking; PostgreSQL/MariaDB administrado; Redis/SQS si perfil de carga lo requiere; Docker/IaC por decisión de plataforma.
- **Dependencias:** tenant model, baseline de producción/staging y usuarios piloto.
- **Entregables:** informe reproducible de carga, SLO/SLI, dashboard, DR plan, runbooks, inventario de dependencias y recuperación ensayada.
- **Riesgos:** costos, cuello de botella externo, sesgo de dataset y mejoras prematuras.
- **Esfuerzo:** 15–28 persona-semanas.
- **Aceptación:** p95/error/queue targets definidos y demostrados para workload acordado; restore cumple RTO/RPO aceptados.
- **Pruebas obligatorias:** load/stress/soak, fallo de worker/DB/cache y restauración aislada.
- **Gate siguiente:** contratos enterprise y disponibilidad alineados con la evidencia; no prometer límites extrapolados.

## Fase 7 — Internacionalización

- **Objetivos:** habilitar configuración por tenant para idioma, moneda, formato y horario; revisar privacidad y residencia.
- **Actividades:** timezone per org/user, UTC en persistencia, locale, traducciones, ICU/plural, formato monetario decimal, conversion rate si reportes consolidan moneda, calendario/horarios y política regional de datos.
- **Tecnologías:** Carbon immutable y locale framework, catalogues, CLDR/ICU, DB columns explícitas, storage por región cuando contrato lo exija.
- **Dependencias:** tenancy y account settings; moneda/FX necesita fuente/fecha y owner del dato.
- **Entregables:** locales iniciales elegidos por clientes, pruebas de DST/locale, términos y matriz de residencia.
- **Riesgos:** facturas y reportes financieros deben conservar monto original y no alterar importes históricos; fechas ambiguas.
- **Esfuerzo:** 10–18 persona-semanas para idiomas/regiones priorizadas.
- **Aceptación:** no hay strings sin traducción en flujos piloto; conversiones monetarias explicitan fecha/FX; DST y timezone probados.
- **Pruebas obligatorias:** enero/DST/cambio de fecha, números negativos/decimales, plural, export PDF/CSV, mezcla de tenant locales.
- **Gate siguiente:** demanda de regiones priorizadas, soporte preparado y localización jurídica aprobada.

## Fase 8 — Plataforma global

- **Objetivos:** expandir operación multi-región, integración/marketplace, gobierno de modelos y resiliencia.
- **Actividades:** data residency, dominios/SSO/SCIM, tenant tier dedicado, despliegue regional, APIs y marketplace, DLP/retención, HA y DR entre regiones, disaster exercises, soporte de partners y governance board.
- **Tecnologías:** elegidas tras datos de F6/F7; IaC, CDN, balanceo, federación de identidad, análisis de riesgo y model gateway.
- **Dependencias:** SLO, volumen real, soporte por zonas, modelo legal/comercial, presupuesto y equipo SRE.
- **Entregables:** servicio regional operable, marketplace gobernado, controles de enterprise, plan de continuidad, reportes de auditoría técnica y comercial.
- **Riesgos:** consistencia cross-region, costo, legislación conflictiva, residencia, integraciones de terceros y disponibilidad de soporte 24/7.
- **Esfuerzo:** 16–30 persona-semanas de ingeniería base por primera iteración global; operación/soporte multi-región permanece como inversión continua.
- **Aceptación:** ejercicios de failover/restore exitosos; seguridad revisada externamente; SLA respaldado por telemetría y contrato; integración marketplace con versionado y revocación.
- **Pruebas obligatorias:** failover regional, restauración de tenant, rotación/revocación, fuzzing autorizado y pruebas de contrato.
- **Gate siguiente:** expandir una región/segmento por vez solo si retención, cumplimiento, SLO y costo son sostenibles.

## Escenarios orientativos de duración

| Equipo disponible | Capacidad efectiva asumida | Rango de calendario para 107–192 PW | Interpretación |
|---|---:|---:|---|
| 1 desarrollador | 0.7 FTE efectivo | aproximadamente 36–64 meses | La secuencia mayormente serial y operación soporte alarga el avance. |
| 3 desarrolladores | 1.65 FTE efectivo | aproximadamente 15–27 meses | Requiere liderazgo técnico y trabajo por módulos, con integración y revisión frecuentes. |
| 5 desarrolladores | 2.25 FTE efectivo | aproximadamente 11–20 meses | No crece linealmente; hace falta QA/DevOps/producto y que la concurrencia no bloquee dependencias. |

Estos intervalos no incluyen demora en definición de producto, legal, proveedores, financiación, pilotos o aprobaciones. Una sola persona con menos de 70% de dedicación al proyecto necesitaría más tiempo. El propietario debe reducir alcance o revisar esfuerzo con el equipo después de fases 0–2; estas cifras no son compromiso de venta.

