# 05. Calidad del código y verificaciones

## Remediación posterior (14-12-2026)

La evidencia de la sección siguiente es el snapshot de la auditoría inicial. Desde entonces se ajustaron el lockfile npm, el workflow y los scripts de setup; la suite quedó en verde localmente. Resultados actuales: `composer ci:check` pasa con 131 pruebas/556 assertions y PHPStan sin errores; `npm ci` limpio pasa en un directorio temporal aislado; `npm run build` valida 21 entradas del manifiesto, 30 archivos y 3 imágenes; `npm audit --include=dev`, `npm audit --omit=dev` y `composer audit --locked` informan cero vulnerabilidades/advisories. El build remoto y el dominio siguen sin verificarse.

La compilación aún informa que las URLs públicas `/assets/img/casa.jpg` y `/assets/img/profile-building.jpg` se resuelven en runtime; ambas imágenes existen bajo `public/assets/img`. `php artisan optimize` y `optimize:clear` también pasaron localmente. El archivo `.env` no se incluyó ni se leyó y el SQL no se verificó por contenido.

## Evidencia histórica (snapshot inicial)

Verificaciones hechas sobre el árbol de trabajo actual. phpunit.xml fuerza APP_ENV=testing y DB_CONNECTION=sqlite con DB_DATABASE=:memory:, por lo que la suite no usó ni migró la base MariaDB del propietario. Se ejecutaron comandos de análisis solamente; no se aplicaron fixers ni se construyó el frontend.

| Verificación | Resultado | Interpretación |
|---|---|---|
| php artisan test --no-ansi | **Falló:** 130 tests, 129 pasaron, 1 falló; 546 assertions; 15.6 s reportados | ReservationDashboardTest no encuentra el PDF en el disco public simulado. |
| composer run lint:check --no-interaction | **Falló:** Pint detectó formato en 4 archivos | app/Support/Navigation/CrmNavigation.php; database/seeders/LeadPipelineStageSeeder.php; calendar index.php; follow-ups index.php. No se ejecutó pint sin --test. |
| composer run types:check --no-interaction | **No terminó:** worker alcanzó PHP memory limit 128M | No es resultado de tipos limpios ni con errores; está incompleto. |
| npm ls --depth=0 | **Terminó con árbol no limpio** | Dependencias opcionales de plataforma reportadas como unmet en Windows y React 19.3.0 aparece extraneous. No demuestra fallo de producción. |
| npm audit | **0 advisories** en 294 dependencias del lock consultado | Reporte del advisory feed alcanzable y estado al momento; no garantiza ausencia de vulnerabilidades desconocidas. |
| composer audit --locked | **No verificable** | No pudo descargar Packagist por conectividad; no se interpreta como limpio. |
| Build de frontend | No ejecutado | El script escribe/actualiza public/build y genera .gz dentro de public; no se consideró lectura solamente. |
| Cobertura, carga, E2E | No ejecutadas | No hay porcentaje de cobertura o capacidad medidos. |

### Hallazgo del test de reserva (resuelto)

La prueba se corrigió para simular y verificar el disco `local`, que es el que usa `storeDocuments`; no se cambió el comportamiento del módulo. La suite ahora pasa y no se ejecutaron pruebas contra la base Railway.

### Calidad de CI (snapshot inicial)

El workflow .github/workflows/tests.yml:12-38 fija Actions por SHA y usa PHP 8.5/Node 22. Sin embargo, llama a composer setup, que también genera clave, migra, hace npm install y build según composer.json:48-60. No hay servicio MariaDB explícito en el workflow ni npm ci. PHPUnit cambia a SQLite en los tests, pero la instalación del workflow puede ejecutar la migración anterior usando las variables MySQL del entorno copiado. Esto debe hacerse explícito para que CI sea determinista. No se ejecutó el workflow remoto.

Dependabot se configura solo para GitHub Actions semanalmente; Composer/npm quedan fuera de ese calendario automatizado: .github/dependabot.yml:1-10.

## Tamaño de fuente

Conteo reproducible de líneas en archivos PHP, Blade/PHP, JS y CSS bajo app, resources, routes, config, database/migrations, database/seeders y tests. No incluye dependencias, build ni almacenamiento.

| Rango | Cantidad de archivos |
|---|---:|
| Hasta 100 líneas | 172 |
| 101–300 | 45 |
| 301–500 | 15 |
| 501–1000 | 15 |
| Más de 1000 | 1 |
| **Total** | **248** |

## Archivos para revisar primero

La extensión no prueba mala calidad por sí sola. El ranking pondera tamaño, responsabilidades mezcladas, lógica crítica y evidencia de defectos.

| Prioridad | Archivo | Evidencia/tamaño | Riesgo técnico | Refactor sugerido |
|---:|---|---|---|---|
| 1 | resources/views/pages/reports/⚡index/index.php | 746 líneas; estado de filtros, múltiples queries, cálculos y exportación | Complejidad y consultas difíciles de probar/reusar; número de líneas no implica que todo sea incorrecto | Extraer filtros/criterios, query services por reporte, presentadores y export pipeline; conservar autorización en caso de uso. |
| 2 | resources/views/pages/leads/⚡index/index.php | 516 líneas; importación, CRUD, filtros, scopes, KPIs/export | Mucha responsabilidad en UI, tamaño de importación y validación comparten componente | Separar ImportLeads use case, filtros, export, y consultas; pruebas de validación/duplicados/carga. |
| 3 | resources/views/pages/calendar/⚡index/index.php | 492 líneas; agenda/seguimientos/acciones | Varias operaciones y queries acopladas al componente | Usar acciones compartidas con follow-ups, servicio de calendario y pruebas de fechas/timezone. |
| 4 | resources/views/pages/follow-ups/⚡index/index.php | 430 líneas; solapa capacidades con calendario | Probable lógica duplicada de programación/autorización/export | Consolidar mutaciones en casos de uso compartidos; diferencias de UX como adaptadores. |
| 5 | resources/views/pages/sales/⚡index/index.php | 405 líneas; guardado, autorización, consultas, export | Invariantes críticas y UI conviven, aunque parte del flujo está en CreateSaleAction | Extraer formulario/queries; mantener CreateSaleAction como única transacción y probar fallos atómicos. |
| 6 | resources/views/pages/⚡assistant/assistant.php | 319+ líneas; métricas y chat de texto fijo | El nombre/expectativa de IA excede el comportamiento; UI mezcla insights con respuestas prefabricadas | Separar insights determinísticos y proveedor LLM futuro mediante contrato; cambiar estado del producto hasta existir IA real. |
| 7 | resources/views/pages/⚡dashboard/dashboard.php | 445 líneas | Agregaciones y métricas en el componente | Extraer consultas por rol/periodo; medir queries y evitar N+1. |
| 8 | resources/views/pages/properties/⚡index/index.php | 374 líneas | CRUD, validación e imágenes; validaciones de uploads en UI | Separar servicio de media, revisar tamaño/MIME/path y permiso del registro padre. |
| 9 | resources/views/pages/reservations/⚡index/index.php | 398+ líneas y test que falla por disco distinto | Manejo de documentos y workflow debe compartir contrato de storage con pruebas | Centralizar disco configurado, fakes de discos utilizados, rollback/cleanup si falla la escritura. |
| 10 | resources/css/modules/calendario.css | 1017 líneas | Único archivo >1000; reglas UI concentradas | Mantener CSS por módulo, extraer tokens/componentes repetidos y validar cascada responsive. |
| 11 | resources/css/modules/permisos.css y layouts/estructura-app.css | 992 y 969 líneas | Estilos extensos pero con responsabilidad de interfaz identificable | Extraer tokens/componentes repetidos; no fragmentar sin medir duplicación. |
| 12 | database/seeders/CrmCoreSeeder.php | Semillero de roles, catálogos y navegación | Idempotencia y cambios de catálogo requieren revisión por tenant | Separar catálogo base, defaults por organización y datos demo. |

## Mantenibilidad, SOLID y consultas

- **SRP:** no se cumple plenamente en páginas Livewire de mayor tamaño: presentación, validación, consulta y acción comparten clase anónima.
- **OCP/extensibilidad:** etapas se basan en catálogos, pero comportamiento por pipeline/tenant no es independiente; agregar reglas de otro sector exigiría tocar UI/modelos.
- **DIP:** integraciones y storage se llaman a través de componentes Laravel, lo que facilita infraestructura, pero no existe proveedor de IA o canal de mensajería abstracto.
- **Duplicación:** existen responsabilidades similares en Leads, follow-ups, calendario, pipeline y reportes. No se midió duplicación automática; conviene revisar funciones de filtros, porcentaje y exports antes de afirmar duplicación textual.
- **Tipado:** uso de PHP moderno, enums y anotaciones generics en parte de los modelos/Actions; PHPStan no acabó, por lo que el estado global no está verificado.
- **Dead code:** no se ejecutó detector de referencias en runtime. El campaign_id sin tabla y session_version sin uso observado son candidatos a revisión, no prueba de código muerto completo.
- **Consultas:** se usan Eloquent y scopes visibleFor; AppServiceProvider activa preventLazyLoading fuera de producción, señal útil de desarrollo. No se registró SQL, explain, N+1 ni carga.
- **Errores de dominio:** las Actions de reserva/venta hacen transacciones y row locks; la cobertura real de motores/concurrencia no se ha validado con MariaDB.

## Dependencias y supply chain

- package-lock.json/composer.lock están presentes, facilitando resolución reproducible.
- El workflow usa pins SHA para Actions y permisos mínimos de contenido de lectura.
- npm audit no encontró avisos en el árbol consultado; Composer audit no alcanzó el advisory feed.
- Dependabot no revisa dependencias PHP ni npm en su configuración actual.
- npm ls informa React extraneous aunque React no está declarado en package.json; revisar origen y lock/install para reducir deriva local.
- No se encontró ejecución de escáner de secretos, SAST/DAST o imagen de contenedor.

## Acciones de calidad y criterios de aceptación

1. Corregir la prueba de adjuntos y fijar contrato de storage; la suite completa debe pasar desde CI sobre SQLite y al menos un job de integración sobre MariaDB soportada.
2. Resolver cuatro advertencias Pint; la comprobación debe retornar 0 sin modificar archivos automáticamente durante CI.
3. Ejecutar PHPStan con memoria documentada; revisar avisos sin elevar baseline de forma indiscriminada.
4. Añadir cobertura de branch para autorización, tenant isolation una vez exista, importación y rollback; publicar cobertura como tendencia.
5. Crear pruebas de UI E2E para login, captación, reserva y venta tras estabilizar entorno.
6. Ejecutar análisis de dependencias PHP/npm y secretos en cada PR; tratar errores del feed como resultado “no verificado”, no limpio.
7. Medir consultas dashboard/reportes con volumen representativo antes de optimizar o añadir CQRS.

Referencias: composer.json:48-78; phpunit.xml:15-43; .github/workflows/tests.yml:12-38; .github/dependabot.yml:1-10; resultado de comandos no destructivos del 13-12-2026.

