# Auditoría integral del CRM CRMLAND

**Fecha de cierre:** 14 de diciembre de 2026 (America/Lima). La ejecución de pruebas local se realizó el 13 de diciembre de 2026.  
**Base revisada:** árbol de trabajo local, con HEAD 1dd8229 y cambios sin confirmar preexistentes.  
**Alcance:** inspección estática del repositorio y verificaciones locales no destructivas. No se alteró código, configuración ni base de datos de la aplicación.

## Dictamen en una página

CRMLAND es un CRM monolítico vertical para operación inmobiliaria, construido con Laravel 13, PHP 8.3+, Livewire 4 y MariaDB/MySQL como destino de configuración. Cuenta con flujos reales de prospectos, pipeline, propiedades, seguimientos, calendario, reservas, ventas, comisiones, informes y administración de usuarios/permisos. La evidencia de tests cubre partes sustantivas de esos flujos, pero no acredita una instalación de producción ni una operación SaaS.

**Madurez demostrable: nivel 2 de 7, CRM funcional. Evaluación estática: 41/100.** Esto no es un benchmark ni una certificación. El proyecto aún no tiene aislamiento por empresa, aprovisionamiento de tenants, suscripciones/facturación, API pública documentada, motor de automatización, IA conectada a un proveedor, telemetría operativa ni pruebas de carga. No corresponde llamarlo SaaS multiempresa empresarial.

### Decisión ejecutiva

| Ámbito | Dictamen | Motivo principal |
|---|---|---|
| Comercialización actual como SaaS | **NO-GO** | No hay tenant/org, facturación/planes ni garantías verificadas de operación, privacidad y soporte multiempresa. |
| Producción SaaS multiempresa | **NO-GO** | Esquema y políticas filtran por usuario/equipo, no por empresa. |
| Escalamiento empresarial | **NO-GO** | No hay carga medida, observabilidad, HA, recuperación probada ni workers/colas de negocio verificados. |
| Migración tecnológica | **GO CONDICIONADO** | Evolución incremental recomendada; conservar PHP/Laravel y extraer fronteras después de estabilizar y probar. No iniciar una reescritura total. |

**Uso interno controlado:** es razonable continuar validando el CRM con datos de prueba y un entorno protegido, sujeto a corregir el test fallido, cerrar el escaneo de dependencias PHP y confirmar la configuración real de producción. Esta auditoría no certifica la instancia local o pública.

## Resultados que cambian la decisión

1. **Pruebas:** Pest ejecutó 130 pruebas: 129 pasaron y 1 falló en guardar un documento de reserva. La configuración de PHPUnit fuerza SQLite en memoria, por lo que esto no prueba compatibilidad operativa con la MariaDB instalada.
2. **Calidad:** Pint informa cuatro archivos fuera del estilo; PHPStan no completó su análisis por el límite de memoria de 128 MB. npm audit reportó cero vulnerabilidades en el conjunto consultado; Composer audit no pudo conectarse a Packagist.
3. **Seguridad:** hay Fortify, verificación de correo, MFA, passkeys, rate limits de autenticación, autorización por políticas y cabeceras básicas. También hay registro público habilitado sin aprovisionamiento de empresa. No se encontró escritura del modelo AuditLog en el código de aplicación.
4. **Datos sensibles:** existe un dump SQL local sin seguimiento de Git ni regla de exclusión. El archivo contiene 31 definiciones de tabla y sentencias INSERT con datos de usuarios y hashes de contraseñas. No se reproduce ningún dato ni hash aquí. No hay evidencia en esta revisión de que el dump se haya publicado; sí existe riesgo de inclusión accidental en un commit.
5. **IA:** el chat responde con textos fijos por palabras clave; no llama a un modelo. El nombre “asistente IA” no equivale a IA implementada.
6. **Plataforma:** la ruta web está protegida por login, usuario activo, correo verificado y abilities, pero el alcance es usuario/equipo. No hay API ni tenant.

## Qué sí está sustentado

- Los flujos de registro de lead, movimiento de etapa, reserva y venta están encapsulados en Actions y usan transacciones; las acciones de reserva/venta incluyen bloqueo de filas (Actions bajo app/Actions).
- Existe RBAC con usuarios, roles, permisos y relaciones, políticas de dominio para seis entidades y tests de alcance asesor/supervisor/administrador.
- El sistema genera exportaciones PDF/XLSX/CSV, gestiona archivos locales y tiene configuración S3.
- Se ejecutaron pruebas sobre el código actual; el resultado queda registrado en 05_CALIDAD_CODIGO.md.
- Las versiones detectadas son las resueltas localmente el día de la auditoría. Soporte de versiones se verificó en fuentes oficiales citadas en los documentos.

## Próximos pasos recomendados

1. Asegurar el dump de datos fuera del área de publicación y excluirlo del control de versiones; confirmar si alguna copia se compartió.
2. Resolver y añadir una prueba estable del almacenamiento de documentos; obtener una ejecución de suite verde.
3. Subir la memoria asignada a PHPStan de manera controlada y resolver los hallazgos reales; volver a ejecutar Pint.
4. Acordar el modelo comercial, jurisdicciones, tratamiento de datos y estrategia de tenants antes de cambiar el esquema.
5. Diseñar tenant, membresías, RBAC por organización, auditoría efectiva y pruebas negativas de acceso cruzado antes de comercializar multiempresa.
6. Añadir pipeline CI reproducible, escaneo de dependencias PHP, secretos, cobertura y observabilidad; configurar deploy y recuperación.
7. Mantener Laravel como monolito modular. Introducir OpenAPI, trabajos asíncronos y proveedor de IA mediante interfaces únicamente al existir casos de uso, controles y mediciones.

## Limitaciones

La revisión no conectó con MariaDB, no inspeccionó datos de la instancia en ejecución, no abrió el CRM en navegador, no ejecutó pruebas intrusivas ni carga, no verificó servidor/TLS/DNS/copia de seguridad real, y no auditó un despliegue remoto. El archivo .env local no fue leído. La puntuación, estimaciones y prioridades son evaluación técnica documentada, no mediciones productivas.

## Documentos

Los documentos siguientes contienen inventario, referencias por ruta y línea, matriz funcional, seguridad, arquitectura, propuesta de stack, hoja de ruta y dictamen detallado.

