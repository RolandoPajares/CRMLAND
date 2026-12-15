# 02. Nivel de madurez actual

## Resultado

**Nivel asignado: 2, CRM funcional.** El repositorio contiene flujos operativos reales y tests que ejercitan varias operaciones. No cumple un CRM profesional de uso empresarial verificado (nivel 3) porque siguen abiertas pruebas, controles de operación, auditoría y completitud funcional; tampoco cumple los prerrequisitos de SaaS multiempresa de nivel 4.

No asigno nivel superior por apariencia de interfaz, número de pantallas o versiones recientes de framework.

## Criterios objetivos de la escala

| Nivel | Requisito verificable para asignarlo |
|---:|---|
| 0 — Prototipo conceptual | Pantallas/datos de muestra; persistencia y flujos centrales ausentes. |
| 1 — MVP básico | Autenticación básica y al menos un ciclo de lead simple persistido, con interfaz utilizable y una prueba esencial. |
| 2 — CRM funcional | Varios ciclos comerciales persistidos; gestión de usuarios/permisos; actividades; consultas/reportes básicos; pruebas de flujos centrales. |
| 3 — CRM profesional | Flujos completos y consistentes, controles de acceso con pruebas negativas, auditoría efectiva, suite verde, operación documentada, recuperación y despliegue verificables. |
| 4 — SaaS multiempresa | Tenant identificado en cada request; aislamiento probado entre organizaciones; miembros/roles por empresa; provisión, límites, planes y ciclo de datos. |
| 5 — SaaS empresarial escalable | Rendimiento demostrado, HA/backup/restore, observabilidad/alertas, gobernanza, contratos de API e integración y operación de soporte. |
| 6 — Plataforma internacional | Locales, monedas y zonas horarias por organización, requisitos de residencia/privacidad, dominios y despliegue multi-región con continuidad probada. |
| 7 — Plataforma global madura | Seguridad y disponibilidad auditadas, SLIs/SLOs, DR probado, marketplace/compatibilidad, automatización y modelos IA gobernados y medidos a escala. |

### Ubicación respecto al nivel 2

Cumple base de autenticación (Fortify), CRUD y proceso de leads, varias entidades relacionales, funnel, seguimiento/agenda, propiedades, ventas y reservas; tests/Feature contiene casos de leads, pipeline, calendario, reservas, ventas, reportes, roles y scopes. La suite observada no quedó verde, por lo que el nivel 3 no es defendible.

## Puntuación ponderada

Regla de puntuación: cada dimensión se evalúa de 0 a su ponderación máxima usando evidencia del repositorio. 0 representa ausente; 1–40% del peso representa diseño básico; 41–65% parcial; 66–85% sustancial con pruebas; >85% requiere validación integral y evidencia operativa. Ninguna dimensión obtiene puntos por una pantalla sin comportamiento sustentado. Se penaliza falta de evidencia cuando el requisito depende de ejecución real.

| Dimensión | Máximo | Puntos | Base de puntuación |
|---|---:|---:|---|
| Funcionalidad comercial | 15 | 10 | Leads, pipeline, tareas, reservas, ventas y comisiones existentes; faltan accounts, opportunities formales, quotes, objetivos y cobertura completa. |
| Arquitectura de software | 12 | 6 | Monolito Laravel ordenado en carpetas, policies y algunas Actions; lógica/queries complejas siguen inline en Livewire y no hay API/contracts. |
| Calidad y mantenibilidad | 10 | 6 | PSR y herramientas estáticas; archivos/componentes grandes, cuatro errores Pint y análisis PHPStan incompleto. |
| Seguridad y privacidad | 12 | 7 | Fortify, MFA, passkeys, rate limits, policies, hash y cabeceras; faltan tenant boundary, auditoría escrita, CSP, revisión externa y procedimientos operativos. |
| Arquitectura multiempresa | 10 | 0 | No hay tenant u organización en esquema/contexto ni billing/provisión. |
| Escalabilidad y rendimiento | 8 | 2 | ORM, índices y configuración de caché/colas disponibles; cero medición de carga, reparto de nodos o consultas costosas. |
| Automatizaciones | 7 | 2 | Reglas de negocio transaccionales y citas/manual tasks; no hay constructor ni motor de workflows/background business jobs. |
| Inteligencia artificial | 6 | 0 | Chat determinista de texto fijo; ningún modelo/SDK/RAG/agente. |
| APIs e integraciones | 5 | 0 | No se encontró API pública, webhooks, OpenAPI ni integración de CRM en ejecución. |
| Pruebas automatizadas | 5 | 3 | 130 pruebas ejecutadas; 1 falla; sin cobertura cuantificada, carga o E2E. |
| DevOps y observabilidad | 5 | 2 | CI y guía de despliegue; no hay contenedores/IaC/telemetría/backups automatizados demostrados. |
| Experiencia de usuario | 3 | 2 | Módulos Livewire y estilos por área; sin auditoría formal de accesibilidad, usabilidad o navegadores. |
| Internacionalización | 2 | 1 | Configuración española y preferencias de usuario de idioma/zona horaria existen; solo hay traducciones auth localizadas, la app usa UTC global y las monedas operativas por defecto son PEN; falta configuración completa por empresa. |
| **Total** | **100** | **41** | **Evaluación documental, no resultado de benchmark.** |

**Cobertura:** 13/13 dimensiones recibieron una puntuación documental; 0 dimensiones tienen acreditación de producción. La carga, disponibilidad, seguridad externa, experiencia multiempresa y recuperación real se marcan como no verificables, y limitan el puntaje. No se observó producción ni se midió ningún SLO.

## Evidencia de madurez por dominio

| Dominio | Evidencia positiva | Brecha que limita nivel |
|---|---|---|
| CRM comercial | Modelos y pantallas para leads, properties, follow-ups, reservations, sales y commissions; actions transaccionales | Foco inmobiliario; sin contacto/cuenta/oportunidad/quote como entidades completas |
| Roles | Role/Permission y pivote; policies, middleware can y filtros por supervisor/asesor | Un rol no es una organización; campo session_version sin consumidor localizado; no hay ABAC por tenant |
| Datos | Migraciones, FK, índices, softDeletes en lead/property/sale | Sin owner org/tenant; MariaDB real y backups no inspeccionados |
| Asistente | Componente UI con métricas consultadas | Respuestas predefinidas por palabras, sin modelo ni datos conversacionales persistentes |
| Operación | DEPLOYMENT.md, /up, GitHub Actions | Suite rota; workflow necesita DB ambiental implícita; sin telemetría/DR verificables |
| Calidad | 30 archivos en tests, 130 casos ejecutados | 1 fallo, Pint 4 archivos, PHPStan sin terminar por memoria |

## Dictamen de escalón

El sistema supera un prototipo/MVP de una sola pantalla: tiene módulos relacionados y procesos comerciales persistidos. Aún no acredita calidad sostenida, operación estable ni datos aislados por organización. El diagnóstico correcto es **CRM inmobiliario funcional en etapa de desarrollo/estabilización (nivel 2)**.

***

Referencias base: composer.json; routes/web.php:8-26; app/Actions; app/Policies; database/migrations; tests/Feature; resultados ejecutados el 13-12-2026, descritos en 05_CALIDAD_CODIGO.md.

