# 12. Comparativa con plataformas internacionales

## Método

La comparación se limita a funciones descritas públicamente por los proveedores y la evidencia del repositorio. Los productos cambian con frecuencia y pueden requerir edición/licencia específica; las páginas se consultaron al corte del 13-12-2026. No se infiere arquitectura interna, seguridad privada, capacidad o infraestructura de competidores.

## Comparativa funcional

| Capacidad | CRMLAND actual | Referencia pública de plataforma | Brecha observada |
|---|---|---|---|
| Leads, contactos, cuentas, oportunidades | Lead existe; contacto es parte del lead; no hay Account ni Opportunity separada | Salesforce publica gestión de Lead/Account/Contact/Opportunity y Forecast/Pipeline; Zoho enumera leads/accounts/contacts/deals; HubSpot y Dynamics documentan sus ciclos de leads/deals | Modelo CRM de relaciones y ciclo lead-to-account incompleto. |
| Pipeline y actividades | Pipeline de estados y actividades/tasks, con interfaz Livewire | Pipedrive publica pipeline customizable, tareas y métricas; Salesforce y HubSpot documentan gestión de actividades y ventas | CRMLAND tiene flujo vertical básico, no pipeline múltiple configurable por empresa, catálogo robusto o seguimiento omnicanal. |
| Cotizaciones, propuestas, forecast | No se encontró Quote ni forecast formal | Salesforce publica cotizaciones y forecasts; HubSpot describe quoting y forecasting; Dynamics gestiona quote/order/invoice y pronósticos | Falta cierre comercial documentado y gestión de forecast/objetivos. |
| Marketing/email/campañas | Solo fuente de lead y campo campaign_id; no motor campaign/email | HubSpot comercializa herramientas Sales/Marketing/Service; Zoho publica campaigns, workflow y canales; Dynamics documenta listas y campañas | Falta captación, consentimientos y atribución. |
| Omnicanal/WhatsApp | Catálogos “WhatsApp” sin API o inbox | Zoho describe email/teléfono/WhatsApp/social/live chat/SMS en una vista; Pipedrive publica integraciones/WhatsApp (según oferta) | Falta conversación, sincronización y permisos de canal. |
| Workflows y automatización | Mutaciones manuales y reglas específicas en PHP | HubSpot documenta Sales automation/workflows; Dynamics ofrece secuencias y automatización condicional; Pipedrive publica workflow automation | No hay editor ni engine configurable por admins. |
| IA/scoring/agentes | Chat determinista de respuestas fijas | Salesforce/Agentforce y Dynamics/Copilot publican IA/agents y scoring; Zoho Zia publica predicción/asistente; HubSpot comercializa agentes, scoring y forecasting según oferta | Brecha de capacidad; no es apropiado conectar IA sin tenancy/privacidad/evaluación. |
| Analytics/reporting | Dashboards y reportes descriptivos con export PDF/CSV/XLSX | Salesforce publica reportes, dashboards y forecast; HubSpot publica sales analytics/reporting; Zoho presenta BI; Pipedrive presenta Insights | CRMLAND carece de report builder, goals, forecast, cohortes, BI y señales predictivas. |
| Soporte y atención | No hay ticket/service case | HubSpot integra Service Hub; Dynamics documenta service cases asociados a cuentas/oportunidades; Salesforce publica funcionalidades de servicio en su suite | No hay lifecycle posventa/soporte. |
| SaaS/planes, personalización e integraciones | No multiempresa, billing ni API de cliente | Los productos públicos ofrecen ediciones, ecosistemas, integraciones y personalización de objetos/flows (varía por plan) | Brecha básica de comercialización, gobernanza y ecosistema. |

## Observaciones públicas por producto

- **Salesforce (Agentforce Sales/Sales Cloud):** su página y documentación describen cuentas, contactos, leads, oportunidades, actividades, pipeline, forecasts, workflow automation y, en determinadas ediciones, APIs/IA/cotizaciones. La edición y empaquetado condicionan disponibilidad.
- **HubSpot Sales Hub/Customer Platform:** su página pública describe gestión de leads y contactos, deal pipeline, secuencias de email, automatización, analítica, forecast, documentos y quote/CPQ en Revenue Hub; algunas capacidades requieren plan o add-on.
- **Zoho CRM:** lista públicamente leads, accounts, contacts, deals, actividades, forecasts, workflow suggestions y canales; su documentación describe email/teléfono/WhatsApp/social/live chat/SMS y Zia/analytics. Disponibilidad varía por edición.
- **Microsoft Dynamics 365 Sales:** Microsoft Learn describe leads, opportunities, accounts, contacts, quote/order/invoice, forecasts, campañas, predictive scoring, secuencias, Copilot, agentes e integraciones Microsoft.
- **Pipedrive:** publica CRM centrado en pipeline/deals, actividades, automatización, dashboards, informes y marketplace de integraciones; las capacidades dependen del plan y add-ons.

## Fuentes públicas oficiales

- [Salesforce Sales Cloud](https://www.salesforce.com/sales/cloud/)
- [Salesforce Sales Cloud editions and features](https://www.salesforce.com/en-us/wp-content/uploads/sites/4/documents/PDF/sales-cloud-edition-datasheet.pdf)
- [HubSpot Sales Hub](https://www.hubspot.com/products/sales)
- [HubSpot product catalogue](https://legal.hubspot.com/hubspot-product-and-services-catalog/products)
- [Zoho CRM welcome and capabilities](https://help.zoho.com/portal/en/kb/crm/getting-started/articles/welcome-to-zoho-crm)
- [Zoho feature list by edition](https://www.zoho.com/crm/complete-feature-list.html)
- [Microsoft Dynamics 365 Sales overview](https://learn.microsoft.com/en-us/dynamics365/sales/overview)
- [Dynamics 365 Sales use and features](https://learn.microsoft.com/en-us/dynamics365/sales)
- [Pipedrive CRM functions](https://www.pipedrive.com/en/crm/features/crm-functions)
- [Pipedrive pipeline management](https://www.pipedrive.com/en/features/pipeline-management)

## Conclusión comparativa

CRMLAND hoy compite mejor como herramienta vertical en proceso inmobiliario de lead a reserva/venta, con gestión de inmueble, comisión y equipo. La brecha principal no es “elegir framework moderno”: es convertir ese flujo vertical en un CRM general con entidades Account/Contact/Opportunity, automatización, canales, informes avanzados, soporte, SaaS y APIs. Copiar todas las funciones de las plataformas enumeradas no es un objetivo realista de corto plazo. La ruta debe diferenciar CRMLAND con experiencia inmobiliaria y luego generalizar el core de forma validada.

