# 03. Auditoría funcional

## Criterio de avance

Los porcentajes son una estimación técnica de alcance visible en modelo, migración, pantalla, lógica y prueba; no son porcentaje de líneas ni aceptación del negocio. Un módulo puede funcionar parcialmente y no estar listo para uso productivo. “Completo” exige comportamiento, seguridad, pruebas y operación para el alcance descrito. Ningún módulo de esta matriz alcanza ese umbral completo.

### Área A. Gestión comercial

| Módulo | Estado / avance | Archivos y dependencias principales | Calidad y pruebas observadas | Riesgo, faltantes y prioridad |
|---|---|---|---|---|
| 1. Prospectos | Parcial — 70% | app/Models/Lead.php; migración create_crm_lead_base_tables; páginas leads index/show; Actions CreateLeadAction y UpdateLeadStageAction; LeadSource/LeadStatus | CRUD, filtros, asignación, notas, actividad, import/export; tests DashboardTest, DataScopeTest, PipelineDashboardTest | Validar duplicados/importación masiva y reglas universales de contactos/consentimiento; faltan captura externa, SLA, merge de duplicados. **P1** |
| 2. Contactos y clientes | Básico — 35% | Lead guarda nombre/email/teléfono; no hay entidades Contact o Customer separadas | Parte de datos del lead cubiertos por tests; no existe prueba de lifecycle lead-to-contact | Mezcla persona/contacto/prospecto y cliente; convertir al modelo general solo tras mapear datos. **P1** |
| 3. Empresas y cuentas | No implementado — 0% | No hay modelo Account/Company ni tabla correspondiente en migraciones | Sin tests | Bloquea CRM horizontal B2B, ownership organizacional y SaaS. **P0** |
| 4. Oportunidades | Básico — 35% | Pipeline usa lead_status; Sales/Reservation son resultados comerciales | PipelineDashboardTest; CreateSaleActionTest | No hay entidad Opportunity con valor, probabilidad, cierre esperado, productos, propietario, cuenta y forecast. **P1** |
| 5. Embudos personalizables | Parcial — 55% | LeadStatus, seeder CRM, Pipeline Livewire y UpdateLeadStageAction; campos slug/orden en migración | Mover etapa probado; cálculo de funnel en pipeline | Catálogo por instalación, no por organización ni por proceso/industria; agregar auditoría, versionado y etapas con reglas antes de SaaS. **P1** |
| 6. Cotizaciones/propuestas | No implementado — 0% | No hay modelo Quote, catálogo de líneas ni flujo comercial relacionado; DOMPDF por sí solo no lo implementa | Sin pruebas | No hay aprobación, expiración, revisión ni firma. **P2** |
| 7. Actividades, tareas y reuniones | Parcial — 70% | FollowUp, LeadActivity, calendario, notas y calendar/follow-ups Livewire | CalendarDashboardTest y FollowUpDashboardTest; create/update/complete | Agenda CRM interna, no sync Google/Outlook, recordatorios confiables ni canal unificado; confirmar worker de notificaciones. **P1** |
| 8. Pronósticos y objetivos | No implementado — 10% | Dashboard/Reports suman resultados; no se halló entidad Goal/Quota ni forecast model | Dashboard/Report tests verifican datos resumidos, no precisión predictiva | Agregar objetivos medibles por periodo/usuario/moneda y distinguir estimación humana de forecast. **P2** |

### Área B. Marketing y comunicación

| Módulo | Estado / avance | Archivos y dependencias principales | Calidad y pruebas observadas | Riesgo, faltantes y prioridad |
|---|---|---|---|---|
| 9. Campañas | Básico — 5% | campaign_id sin entidad asociada en migración de leads; seeder crea fuentes de lead | No hay tests de Campaign | No hay CRUD, tracking, audiencia, costo ni atribución; retirar/normalizar columna solo mediante decisión de producto y migración aprobada. **P2** |
| 10. Segmentación | Básico — 30% | filtros de Leads/Reports por texto, estado, fuente, asesor, zona y fechas | Parte de filtros aparece en dashboard tests; sin prueba de segmentos guardados | No hay constructor de segmentos, listas dinámicas, consentimiento ni sincronización externa. **P2** |
| 11. Email marketing | No implementado — 5% | config/mail.php, reset password y servicios configurables | Tests Auth cubren parte de recuperación, no marketing | Mail de sistema no es email marketing: faltan plantillas, campañas, unsubscribe, consentimiento, entregabilidad y métricas. **P2** |
| 12. WhatsApp Business | Básico — 5% | source “WhatsApp” en CrmCoreSeeder; tipos de seguimiento y clases de UI | Sin integración/API tests | Etiquetas y actividades no conectan Cloud API, plantilla aprobada, consentimiento, webhook o ventana de servicio. **P2** |
| 13. Bandeja omnicanal | No implementado — 0% | Sin conversación/mensaje/canal unificado en modelos | Sin tests | Requiere identidad del cliente, proveedores, cola, deduplicación, historial, consentimientos y routing. **P2** |
| 14. Formularios/captura | Básico — 5% | Fortify registration captura usuarios, no leads; no hay lead public endpoint/form | RegistrationTest no es captura de prospectos | Añadir formulario público firmado, validación anti-spam, consentimiento, rate limit, atribución y procesamiento seguro. **P1** |

### Área C. Automatización e IA

| Módulo | Estado / avance | Archivos y dependencias principales | Calidad y pruebas observadas | Riesgo, faltantes y prioridad |
|---|---|---|---|---|
| 15. Motor de automatización | No implementado — 0% | Algunas Actions hacen reglas sin motor; config de queue existe | Tests verifican los flujos sin cola | No hay trigger catalog, scheduler de negocio, retry, idempotencia, historial ni ejecución visible. **P2** |
| 16. Diseñador visual de workflows | No implementado — 0% | Sin definiciones ni canvas/versionado de workflows | Sin tests | No construir interfaz visual antes de definir modelo de proceso, ejecución y permisos. **P3** |
| 17. Reglas, condiciones y acciones | Básico — 20% | Reglas hard-coded en CreateReservationAction/CreateSaleAction y policies | Tests de reserva/venta prueban varias invariantes | Los usuarios no configuran reglas; falta validación transaccional común y definición versionable. **P2** |
| 18. Lead scoring | No implementado — 0% | No hay score/feature engineering/modelo | Sin tests | Primero acordar variables, explicabilidad, sesgo, ventana de datos y utilidad de negocio. **P3** |
| 19. Asistente IA | Básico — 5% | resources/views/pages/⚡assistant/assistant.php | Sin tests que prueben modelo/respuesta real; consulta metrics por usuario | assistantReply usa coincidencias de palabras y cadenas fijas; no hay provider/API/LLM/RAG. La interfaz hoy simula capacidades que el backend no entrega. **P0 para etiquetado correcto; P3 para IA real** |
| 20. Agentes supervisados | No implementado — 0% | Sin herramientas autorizadas, políticas de acción ni registro de aprobación IA | Sin tests | No permitir operaciones de escritura vía modelo sin scopes de tenant, allowlist, confirmación humana, idempotencia y trazabilidad. **P3** |

### Área D. Atención y fidelización

| Módulo | Estado / avance | Archivos y dependencias principales | Calidad y pruebas observadas | Riesgo, faltantes y prioridad |
|---|---|---|---|---|
| 21. Tickets y soporte | No implementado — 0% | Sin Ticket/Case ni módulo de soporte | Sin tests | Definir prioridad, SLA, asignación, relación con cuenta/contacto, adjuntos y privacidad. **P3** |
| 22. Historial de interacciones | Parcial — 50% | LeadActivity, LeadNote, PipelineHistory; AuditLog model/migration | Vistas de lead; tests de algunas operaciones; no se halló escritura de AuditLog en app | Actividades cubren parte del lifecycle; falta timeline omnicanal y auditoría inmutable/usable. **P1** |
| 23. Fidelización/posventa | Básico — 20% | FollowUp, actividad de venta | Tests de agenda/venta | No hay cartera de clientes, renovaciones, NPS, soporte ni tarea posventa automatizada. **P3** |

### Área E. Inteligencia empresarial

| Módulo | Estado / avance | Archivos y dependencias principales | Calidad y pruebas observadas | Riesgo, faltantes y prioridad |
|---|---|---|---|---|
| 24. Dashboards | Parcial — 55% | dashboard y páginas de pipeline/calendar/leads/assistant | DashboardTest, CalendarDashboardTest y PipelineDashboardTest | Métricas en código de página, ventanas/zonas horarias globales y consultas repetidas; faltan KPIs configurables y pruebas de volumen. **P1** |
| 25. Reportes avanzados | Parcial — 45% | resources/views/pages/reports/⚡index/index.php; app/Support/Reports; DOMPDF/OpenSpout | ReportExportTest | Es una página de 746 líneas que compone consultas, filtros, render y exportación; no hay report builder, permisos por tenant ni consultas analíticas separadas. **P2** |
| 26. Analítica predictiva | No implementado — 0% | Sin modelo predictivo o pipeline de datos | Sin pruebas/ML | No inferir predicción de gráficos y reportes descriptivos. **P3** |

### Área F. Plataforma SaaS

| Módulo | Estado / avance | Archivos y dependencias principales | Calidad y pruebas observadas | Riesgo, faltantes y prioridad |
|---|---|---|---|---|
| 27. Usuarios, equipos, roles y permisos | Parcial — 65% | User/Role/Permission, migrations RBAC, policies, páginas users/roles/permissions | UsersDashboardTest, RolesDashboardTest, RoleAuthorizationTest, PermissionsDashboardTest | Roles y jerarquía supervisor funcionan en parte; equipo es vínculo de supervisor, no entidad organizacional; revisar bypass administrativo y ABAC. **P1** |
| 28. Multiempresa/configuración organizacional | No implementado — 0% | No tenant_id/organization_id/Company en esquema/modelos | No hay pruebas de acceso cruzado entre organizaciones | No vender como multiempresa; requisito bloqueante. **P0** |
| 29. Suscripciones/facturación/planes | No implementado — 0% | No hay billing, Stripe/Cashier, entidad Plan/Subscription | Sin tests | Faltan trials, cobro recurrente, impuestos, cambios de plan, límites, mora y cancelación. **P2** |
| 30. Integraciones, API, marketplace | No implementado — 5% | config/services declara mail/Slack/AWS; rutas web autenticadas | Sin tests de integración externa | No hay contrato API, webhooks, OAuth cliente, marketplace ni gestión de credenciales por organización. **P2** |

## Funcionalidad lateral existente

- Inventario inmobiliario, tipos, unidades, imágenes y relación lead-property (Property, PropertyImage, PropertyUnit, LeadProperty).
- Reserva de inmueble con aprobación, vencimiento, datos de pago/documentos y bloqueo para evitar duplicidad.
- Registro de venta con comisión y reglas de propiedad/reserva; transaccional en CreateSaleAction.
- Notificaciones internas y navegación editable por catálogo/permiso.
- Preferencias de interfaz/usuario, passkeys y autenticación de dos factores.
- Exportación de listas/reportes en PDF, CSV y XLSX.

## Implicación

La cobertura prioritaria para formalizar un producto vertical es completar y probar gestión comercial, activity timeline, importación/exportación, operaciones de reserva/venta y roles. Para convertirlo en SaaS horizontal se deben modelar cuentas/contactos/oportunidades y tenant antes de añadir canales, workflows o agentes. El orden de dependencias figura en 14_ROADMAP_DESARROLLO.md.

## Referencias representativas

- Rutas protegidas: routes/web.php:8-26.
- Captura y gestión de leads: resources/views/pages/leads/⚡index/index.php:84-358.
- Pipeline: resources/views/pages/pipeline/⚡index/index.php:48-102; app/Actions/Leads/UpdateLeadStageAction.php:12-29.
- Reserva: resources/views/pages/reservations/⚡index/index.php:53-202; app/Actions/Reservations/CreateReservationAction.php:19-86.
- Venta: resources/views/pages/sales/⚡index/index.php:63-217; app/Actions/Sales/CreateSaleAction.php:24-108.
- Reportes: resources/views/pages/reports/⚡index/index.php:50-182.
- IA simulada: resources/views/pages/⚡assistant/assistant.php:36-51,296-319.

