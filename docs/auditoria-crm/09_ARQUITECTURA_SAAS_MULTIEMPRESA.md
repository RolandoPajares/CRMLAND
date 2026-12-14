# 09. Arquitectura SaaS multiempresa

## Estado actual comprobado

La base del CRM no tiene tenant/organization/company en migraciones ni modelos. Los usuarios se vinculan a roles y supervisor; leads, propiedades, seguimientos, reservas y ventas se asocian a usuarios asignados. Los scopes de visibilidad limitan por administrador, supervisor y asesor, pero no por organización. Por ello, el producto actual es de una sola empresa/espacio CRM con segmentación de visibilidad operativa; no es multi-tenant.

### Matriz de capacidad SaaS

| Capacidad | Evidencia | Estado |
|---|---|---|
| Resolver tenant por request | No existe dominio, selector o relación organizacional | Ausente |
| Owner tenant en filas | No hay tenant_id en entidades del CRM revisadas | Ausente |
| Usuarios miembros de empresas | User tiene role_id y supervisor_user_id, no membership org | Ausente |
| Aislamiento en todas las queries | Scopes de owner/team no equivalen a tenant y pueden omitirse | Insuficiente |
| Roles por empresa | Roles/permissions globales | Parcial solo a nivel de instancia |
| Embudos/campos configurables por empresa | LeadStatus/source globales; no hay preferencia tenant | Ausente |
| Límites y consumo por plan | Sin suscripciones/cuotas | Ausente |
| Suscripción/facturación | No hay Billing/Plan/Subscription ni Cashier | Ausente |
| Dominios de cliente | No hay tenant hostname/domain resolver | Ausente |
| Aprovisionamiento | Seeders e instalación por entorno; sin creación empresa/plan | Ausente |
| Auditoría por organización | AuditLog schema sin tenant y sin escritura de app hallada | Insuficiente |
| Exportación/eliminación por empresa | Exportaciones por scope de usuario; no exportación/portabilidad tenant | Ausente |
| Prueba de aislamiento cruzado | Tests de usuario/equipo, no entre tenants | Ausente |

## Comparación de estrategias de datos

| Estrategia | Aislamiento | Coste/operación | Pros | Contras | Cuándo usar |
|---|---|---|---|---|---|
| Base y esquema compartidos con tenant_id | Aislamiento lógico; se refuerza con claves, constraints, scopes y, en PostgreSQL, RLS | Menor costo, migración única | Buen costo por tenant, actualizaciones simples y analítica entre tenants controlable | Un bug de query puede cruzar datos; todas las tablas/jobs/files deben llevar tenant; RLS exige diseño/test cuidadoso | Recomendable para inicio SaaS SMB/midmarket después de implementar pruebas y guardrails |
| Esquema separado por tenant | Separación lógica mayor | Migraciones y observabilidad más complejas | Reduce colisiones de nombres y permite límites por esquema | Escalado operativo y migrations N veces; algunas herramientas no lo soportan igual | Solo si DB y gobierno de clientes medianos lo justifican y hay automatización |
| Base de datos separada por tenant | Aislamiento operacional alto | Coste/operación altos | Claves/backups/retención/residencia dedicados; restauración por cliente más clara | Provisionamiento, upgrades, pooling, observabilidad, analítica y failover multiplicados | Cliente enterprise/regulado o requisito contractual, preferiblemente arquitectura híbrida |

## Modelo recomendado por etapas

1. **Etapa previa:** definir empresa/tenant, memberships, usuarios globales con membresía, roles por tenant, quién es admin de plataforma, sucursales/equipos, personalización y datos sin asignar. Inventariar todos los modelos/tablas, import/export, documentos y jobs antes de tocar esquema.
2. **Primer SaaS:** base compartida y columnas tenant_id obligatorias en cada entidad de negocio y cada pivot que pueda relacionar datos de distintos dueños. Claves únicas compuestas por tenant (por ejemplo, código/slug/correo cuando aplique); claves foráneas compuestas o validación central para prohibir referencias cruzadas.
3. **Contexto de ejecución:** resolver tenant desde una membership autenticada o dominio verificado, nunca confiar en un tenant_id enviado libremente por el navegador. Inyectar TenantContext por request, job y comando; fallar cerrado si falta para entidades tenantizadas.
4. **Defensa en profundidad:** query scopes/Policies como guardrail, DB RLS opcional con PostgreSQL, asserts de tenant en repositorios/actions, auditoría y test parametrizado por rol/tenant. Ninguna técnica aislada es garantía.
5. **Datos relacionados:** archivos bajo prefijo tenant; URLs firmadas breves; caché/sesión/locks con clave tenant; jobs incluyen tenant id validado; logs y métricas no filtran PII.
6. **Planes:** tabla Plan/version, subscription/status/periodo/proveedor, límite configurado y contabilizador idempotente. Autorizar uso y administrar cobro de forma desacoplada del módulo CRM.
7. **Portabilidad:** exportación asíncrona cifrada, permisos y auditoría; petición de supresión con política legal de retención/backups y mecanismo de eliminación recuperable cuando aplique.
8. **Tier dedicado:** abstraer tenant-to-database routing sin obligar a cada cliente a tener base dedicada desde el día 1; solo activarlo con criterio comercial/contractual.

## Invariantes de seguridad multiempresa

- Cada entidad, pivot, documento, notificación, importación, exportación, cache key y job debe mantener un mismo tenant.
- No aceptar IDs de lead/property/sale/reservation sin consultar además la pertenencia al tenant activo.
- El acceso administrativo global requiere cuenta separada y evidencia de elevación temporal, MFA, motivos, logs y revisión.
- Cambiar de organización exige rotar contexto y limpiar estado UI/cache; no se confía en el último tenant guardado por cliente.
- El tenant suspendido no puede crear jobs, webhooks ni generar archivos; el acceso de soporte se limita y audita.
- Test negativo: usuario de tenant A manipula ID, URL, Livewire state, export parameters, filename, token y job; la respuesta no revela existencia/datos de tenant B.

## Pruebas de aceptación antes de SaaS

1. Suite de aislamiento con dos tenants y al menos tres roles cada uno para todos los modelos tenantizados.
2. Pruebas de create/read/update/delete, búsqueda, conteos y export/import que demuestren filtrado.
3. Verificación de relaciones cruzadas, unique keys, transacción e idempotencia.
4. Test de aislamiento para storage, links temporales, mail, queue, cache y logs.
5. Restore/backup selectivo por tenant probado antes de prometer portabilidad/retención.
6. Análisis estático que impida queries tenantizadas sin TenantContext/scopes; revisión y aprobación de cambios de esquema.

## Riesgo de migración de datos existente

Las filas actuales no tienen organización explícita. Por tanto, asignarlas automáticamente a una sola empresa puede ser una hipótesis plausible, pero no verificable sin revisar los datos y entrevistarse con el propietario. Antes de la migración se necesita clasificación de usuarios, registros no asignados, superusuarios, duplicados, historial, archivos y datos de demostración; la operación debe ser reversible con backup y conteos conciliados. Esta auditoría no ejecutó ni diseñó una migración real.

Evidencia: app/Models/Concerns/HasAssignedUserScope.php:10-47; app/Models/User.php:45-80; migrations RBAC/lead/operational; tests/Feature/DataScopeTest.php y OperationalDataScopeTest.php.

