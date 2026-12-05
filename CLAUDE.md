# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) and human developers continuing specs `011`–`012` in this repository.

## Estado actual del proyecto (specs `001`–`011`)

Proyecto académico (UTPL) de gestión de proyectos alineado al PMBOK 7.ª edición, desarrollado bajo **Spec-Driven Development (SDD)** con GitHub Spec Kit (`.specify/memory/constitution.md` v1.0.0) y el roadmap en `plan.md`.

1. **`001-base-y-ci`** *(integrada en `main`)*: base ejecutiva en **Laravel 13** (PHP 8.4-FPM en Docker), **MongoDB 8.0** (`mongodb/laravel-mongodb:^5.12`), Blade + Tailwind CSS v4, página pública de estado (`/`, `/estado`, `/health`) y CI en `.github/workflows/ci.yml` (Pint, Larastan, Pest + PCOV, SonarQube Quality Gate y comentario automático en PR).
2. **`002-usuarios-roles`** *(integrada en `main`)*: autenticación por sesión (`/login`, `/logout`, `/contrasena/olvide`, `/contrasena/restablecer/{token}`), roles estrictos (`UserRole`: `superadmin` y `administrador`), CRUD de usuarios (`/admin/usuarios*`) con protección al último Superadmin activo, aislamiento base (`ProjectPolicy`, `Project::visibleTo()`, `/proyectos*`), captura global de `403` (`access.denied`), bitácora inmutable `audit_logs` (`/admin/auditoria`) y *seeder* idempotente inicial (`SEED_SUPERADMIN_*`).
3. **`003-portafolio-fases`** *(implementada)*: gestión completa del portafolio PMO (`/admin/proyectos/*`, filtros combinados en `/proyectos`), catálogo configurable de entregables por fase vinculados a los 8 dominios PMBOK 7 (`/admin/entregables/*`, `PhaseDeliverableTemplateSeeder` con 15 entregables semilla), motor secuencial estricto de las 5 fases (`PhaseEngineService` + `PhaseReadiness`, `PhaseTransition` inmutable al resolverse, instantáneas congeladas en `closed_phase_snapshots`, archivo en solo lectura `archivado` al aprobar `Cierre`) e indicador guiado accesible (`resources/views/projects/partials/phase-stepper.blade.php`).
4. **`004-fase-inicio`** *(implementada)*: acta de constitución (`project_charters`, `ProjectCharterService`, `/proyectos/{id}/acta`) con estados `borrador`/`lista_para_aprobacion`/`aprobada`, bloqueo optimista por `version` y decisión del sponsor registrada por el Superadmin (copia `preliminary_*` a `projects.planned_*`, incluido el nuevo `planned_end_date`); registro de interesados (`stakeholders`, `StakeholderService`, `/proyectos/{id}/interesados`) con matriz de poder e interés derivada (`StakeholderQuadrant`); los entregables `ini-*` se sincronizan solos (`InitiationDeliverableSync`); `InitiationSnapshot` congela acta e interesados al aprobar el paso a Planificación; migración `000010` recalcula proyectos en Inicio; `InitiationDemoSeeder` solo en local.
5. **`005-cmi-basico`** *(implementada)*: CMI de proyecto (`/proyectos/{id}/cmi`) y de portafolio (`/cmi`, solo Superadmin) calculados al vuelo por `CmiService` con umbrales en `config/cmi.php` (tiempo en fase, avance de entregables obligatorios, antigüedad de la solicitud de paso); la salud general es el peor indicador (`HealthStatus`). La `010` conserva este servicio como salud operativa.
6. **`006-fase-planificacion`** *(implementada)*: plan del proyecto (`/proyectos/{id}/planificacion`, colección `project_plans`) con enfoque de desarrollo, alcance/EDT, cronograma con Gantt (CSS + tabla accesible), presupuesto, equipo, RACI, riesgos (probabilidad×impacto), comunicaciones y calidad; los 5 entregables `pla-*` son gestionados por `PlanningDeliverableSync` y las líneas base se congelan en `closed_phase_snapshots.planificacion.artifacts` vía `PlanningSnapshot` al aprobar el paso a Ejecución. El plan es de solo lectura fuera de Planificación o con solicitud pendiente.
7. **`007-fase-ejecucion`** *(implementada)*: tablero Kanban de tareas (`/proyectos/{id}/ejecucion`, colección `project_tasks` con `progress_history`), horas y costo real (`work_entries`), incidentes (`incidents`) y entregables del proyecto con aceptación del cliente (`project_deliverables`, uno por elemento de alcance de la línea base). Los 3 entregables `eje-*` los gestiona `ExecutionDeliverableSync`; `ExecutionSnapshot` congela el resumen en `closed_phase_snapshots.ejecucion.artifacts`. Se escribe solo con `ProjectPolicy::editExecution` (gerente asignado, fases `Ejecución` y `Seguimiento y control`, sin solicitud pendiente). Para la `008`: `BaselineService` lee las líneas base congeladas y `ExecutionMetricsService` entrega costo real acumulado (`actualCostTo`) y avance ponderado actual o a una fecha (`weightedProgress`, `weightedProgressAt`); el avance se pondera por la duración planificada de cada tarea. La aceptación del cliente la registra el gerente en su nombre (no existe rol de cliente).
8. **`008-seguimiento-control`** *(implementada)*: valor ganado a una fecha de corte (`/proyectos/{id}/seguimiento`, `EarnedValueService`: PV, EV, AC, CV, SV, CPI, SPI, EAC, ETC, VAC con umbrales en `config/evm.php` y semáforos `HealthStatus`) y mediciones guardadas (`performance_measurements`); solicitudes de cambio estructuradas de alcance, cronograma o costo (`change_requests`, `ChangeRequestService`, borrador → pendiente → decisión atómica del Superadmin con `ProjectPolicy::decideChange`); al aprobar se crea una versión nueva e inmutable de la línea base (`baseline_versions`, `BaselineVersionService`; la versión 1 es la instantánea de Planificación y `BaselineService::current/versions/version` resuelve la vigente); seguimiento de riesgos del plan y nuevos (`risk_trackings`, `RiskTrackingService`); lecciones aprendidas (`lessons_learned`, `LessonLearnedService`, escritura con `editLessons` desde la `009`: Ejecución, Seguimiento y control y Cierre). Rutas bajo `/proyectos/{id}/seguimiento/{cambios,lineas-base,riesgos,lecciones}`. El resto se escribe con `ProjectPolicy::editControl` y `ControlGuard` (gerente asignado, fase `Seguimiento y control`, sin solicitud pendiente). Los 2 entregables `seg-*` los gestiona `ControlDeliverableSync`; `ControlSnapshot` congela medición, versiones, cambios, riesgos y lecciones en `closed_phase_snapshots.seguimiento_control.artifacts`. Para la `009`: reutiliza `LessonLearnedService::list` y `BaselineService`. Cuidado: un contribuyente de instantánea (`PhaseSnapshotContributor`) no debe depender de servicios que usen `PhaseEngineService`, o se crea un ciclo de dependencias.
9. **`009-fase-cierre`** *(implementada)*: condiciones de cierre (`/proyectos/{id}/cierre`, `ClosureConditions`: todos los elementos de alcance con su entregable `aceptado`, ninguna solicitud de cambio `pendiente`, informe final generado y consolidación de lecciones válida; los riesgos abiertos solo avisan); informe final regenerable hasta pedir el cierre (`/cierre/informe`, `closure_reports`, `ClosureReportBuilder` compara alcance, cronograma, costo y calidad con la línea base y sus versiones); consolidación de lecciones (`/cierre/lecciones`, `lesson_consolidations`, huella SHA-256 de las lecciones: cualquier cambio posterior la invalida; `LessonLearned.shared` marca las que se comparten); biblioteca de lecciones de proyectos archivados (`/lecciones`, `LessonLibraryService`: el gerente ve solo las compartidas, el Superadmin todas). Los entregables `cie-*` los gestiona `ClosureDeliverableSync`; `ClosureSnapshot` congela informe, lecciones y resumen en `closed_phase_snapshots.cierre.artifacts`. **Barrera de aprobación**: contrato `App\Contracts\PhaseApprovalGuard` (etiqueta `APPROVAL_GUARDS_TAG`, tercer parámetro opcional de `PhaseEngineService`) que el motor ejecuta al solicitar y al aprobar la salida de una fase; `ClosureApprovalGuard` impide cerrar con condiciones incumplidas. Políticas `editClosure` (solo `Cierre`), `editDeliverables` y `editLessons` (`Ejecución`, `Seguimiento y control` y `Cierre`; `ExecutionGuard::assertWritableThroughClosure`). Cuidado con el ciclo de dependencias: ni las barreras, ni `ClosureConditions`, ni `ClosureSnapshot` pueden depender de servicios que usen `PhaseEngineService` (`ClosureGuard`, `ExecutionGuard`, los `*DeliverableSync`). Para la `010`: `ClosureReportBuilder` y `ClosureConditions` son reutilizables para indicadores de cierre.

10. **`010-cmi-completo`** *(implementada)*: CMI en cuatro perspectivas (`/proyectos/{id}/cmi`, `ScorecardService`: 13 indicadores en `config/scorecard.php` — financiera `cpi`, `budget_deviation`, `eac_vs_bac`; cliente `deliverables_accepted`, `sponsor_satisfaction`, `client_incidents_open`; procesos `spi`, `milestones_met`, `changes_rejected_rate`, `high_risks_open`; aprendizaje `lessons_count`, `training_hours`, `team_turnover`). El valor de CPI/SPI/EAC sale de `EarnedValueService` (paridad con la `008`); `ScorecardEvaluator` (puro) calcula semáforo (`IndicatorStatus`, con «Sin datos» que no pesa en la salud) y tendencia. Metas y umbrales los edita el Superadmin en `/admin/cmi/indicadores` (`cmi_indicator_settings`, `ScorecardSettingsService`, auditado, `ProjectPolicy::manageScorecard`). Captura manual del gerente (`editScorecardData`) de satisfacción, capacitación y movimientos de equipo (`sponsor_satisfactions`, `training_sessions`, `team_movements`, `ScorecardDataService`). Portafolio (`/cmi`, `PortfolioScorecardService`): ranking de salud de peor a mejor y presupuesto total (BAC) frente al ejecutado (AC). Exportación a PDF (dompdf) y Excel (openspout) con `ScorecardExportService` desde los mismos objetos que la vista (`/proyectos/{id}/cmi/exportar/{pdf|excel}`, `/cmi/exportar/{pdf|excel}`), auditada. La salud operativa de la `005` (`CmiService`) se conserva y se combina con el peor indicador. `CmiController` se reemplazó por `ScorecardController`.

11. **`011-observabilidad`** *(implementada)*: `/metrics` en formato Prometheus (`MetricsController`, token `METRICS_TOKEN`; sin token → 404) alimentado por el middleware `RecordRequestMetrics` y el registro `MetricsRegistry` (archivo JSON con `flock`, sin dependencias); perfil Docker `observability` con Prometheus y Grafana (`observability/`: panel y datasource provisionados, reglas de alerta, `thresholds.json`); `observability/load-test.sh`; `.github/scripts/collect-metrics.mjs`; job de CI `observability` en PR y fila ampliada del comentario (`formatObservability`). Guía en `docs/observabilidad.md`.

**Próxima spec:** `012-ux-accesibilidad-entrega` (ver dependencias y prompts en `plan.md`).

## Estructura principal y entorno local

- `app/Enums/`: `UserRole`, `ProjectPhase`, `PerformanceDomain`, `ProjectStatus`, `PhaseTransitionStatus`, `PhaseTransitionType`, `CharterStatus`, `CharterDecisionType`, `InfluenceLevel`, `StakeholderQuadrant`, `HealthStatus`, `DevelopmentApproach`, `PlanSection`, `RiskLevel`, `TaskStatus`, `IncidentPriority`, `IncidentStatus`, `DeliverableAcceptanceStatus`, `ChangeRequestType`, `ChangeRequestStatus`, `RiskTrackingStatus`, `LessonCategory`
- `app/Models/`: `User`, `PasswordResetToken`, `AuditLog` (inmutable), `Project` (`deliverable_states` y `closed_phase_snapshots` embebidos), `PhaseDeliverableTemplate`, `PhaseTransition` (inmutable tras resolverse), `ProjectCharter` (`decisions` embebidas), `Stakeholder`, `ProjectPlan`, `ProjectTask`, `WorkEntry`, `Incident`, `ProjectDeliverable`, `PerformanceMeasurement`, `ChangeRequest`, `BaselineVersion` (inmutable), `RiskTracking`, `LessonLearned` (con `shared`), `ClosureReport`, `LessonConsolidation`
- `app/Policies/`: `UserPolicy`, `ProjectPolicy`, `AuditLogPolicy`, `PhaseDeliverableTemplatePolicy`
- `app/Services/`: `HealthCheckService`, `AuditService`, `PasswordResetService`, `UserManagementService`, `ProjectPortfolioService`, `DeliverableCatalogService`, `PhaseEngineService`, `ProjectCharterService`, `StakeholderService`, `InitiationDeliverableSync`, `InitiationSnapshot`, `CmiService`, `ProjectPlanService`, `PlanningDeliverableSync`, `PlanningSnapshot`, `BaselineService`, `ExecutionGuard`, `TaskService`, `WorkEntryService`, `IncidentService`, `DeliverableAcceptanceService`, `ExecutionMetricsService`, `ExecutionDeliverableSync`, `ExecutionSnapshot`, `ControlGuard`, `EarnedValueService`, `PerformanceMeasurementService`, `ChangeRequestService`, `BaselineVersionService`, `RiskTrackingService`, `LessonLearnedService`, `ControlDeliverableSync`, `ControlSnapshot`, `ClosureConditions`, `ClosureReportBuilder`, `ClosureReportService`, `LessonConsolidationService`, `LessonLibraryService`, `ClosureDeliverableSync`, `ClosureSnapshot`, `ClosureApprovalGuard`, `ClosureGuard`
- `app/Http/Controllers/`: `StatusController`, `DashboardController`, `ProjectAccessController`, `ProjectPhaseController`, `ProjectCharterController`, `StakeholderController`, `CmiController`, `ProjectPlanController`, `ProjectExecutionController`, `ProjectTaskController`, `WorkEntryController`, `IncidentController`, `ProjectDeliverableController`, `ProjectControlController`, `PerformanceMeasurementController`, `ChangeRequestController`, `BaselineVersionController`, `RiskTrackingController`, `LessonLearnedController`, `ProjectClosureController`, `ClosureReportController`, `LessonConsolidationController`, `LessonLibraryController`, `Auth/*`, `Admin/*`
- `app/Http/Middleware/EnsureUserIsActive.php`, `app/Http/Requests/`, `app/Rules/ActiveManagerRule.php`, `app/Support/` (`ServiceCheckResult`, `SystemHealthStatus`, `PhaseReadiness`)
- `resources/views/`: `layouts/app.blade.php`, `status.blade.php`, `dashboard.blade.php`, `errors/403.blade.php`, `auth/*`, `admin/{users,projects,deliverables,audit}/*`, `projects/{index,show,partials/phase-stepper}.blade.php`, `projects/plan/*`, `projects/execution/*` (español, WCAG 2.2 AA)
- `database/migrations/` (migraciones de índices MongoDB y de recálculo de entregables) y `database/seeders/` (`DatabaseSeeder.php` y `PhaseDeliverableTemplateSeeder.php`)
- `tests/Concerns/RefreshesMongoDatabase.php` (limpia colecciones MongoDB entre pruebas) y suites en `tests/{Unit,Feature}/`

```bash
# Levantar entorno base (app + Nginx en :8000 + MongoDB 8.0)
docker compose up -d

# Inicializar índices MongoDB, Superadmin (admin@pmbok.local / CambioObligatorio2026!) y 15 entregables PMBOK 7
docker compose exec -T -u 1000:1000 -e HOME=/tmp app php artisan migrate --seed

# Restablecer base local limpia durante pruebas manuales
docker compose exec -T -u 1000:1000 -e HOME=/tmp app php artisan migrate:fresh --seed --force

# Ver correos de recuperación generados en entorno local (MAIL_MAILER=log)
tail -n 40 storage/logs/laravel.log

# Perfil opcional con SonarQube local (:9000)
docker compose --profile quality up -d

# Verificaciones obligatorias antes de commit/PR (no requiere PHP en el host)
npm run build
docker compose exec -T -u 1000:1000 -e HOME=/tmp app ./vendor/bin/pint --test
docker compose exec -T -u 1000:1000 -e HOME=/tmp app ./vendor/bin/phpstan analyse --memory-limit=512M
docker compose exec -T -u 1000:1000 -e HOME=/tmp app ./vendor/bin/pest --coverage --min=80 --coverage-clover=build/logs/clover.xml --log-junit=build/logs/junit.xml
node --test .github/scripts/format-pr-comment.test.mjs
```

## Puntos de extensión y convenciones para specs `004`–`012`

1. **Reutilización del motor de fases (`004`–`009`)**:
   - No dupliques la máquina de estados de fases. Usa `App\Services\PhaseEngineService` y `App\Support\PhaseReadiness`.
   - Cuando un entregable especializado (p. ej., Acta de constitución o Interesados en `004`, Líneas base en `006`, Informe final en `009`) quede completo, actualiza su cumplimiento a través del servicio del motor de fases (`Project.deliverable_states`) enlazando el código/plantilla correspondiente en `phase_deliverable_templates`.
   - **Entregables gestionados por el sistema**: añade su código a `PhaseEngineService::MANAGED_TEMPLATE_CODES` y actualízalo con `PhaseEngineService::syncManagedDeliverable()` (el marcado manual de esos códigos se rechaza). Ver `InitiationDeliverableSync` como ejemplo.
   - **Instantáneas de artefactos al cerrar una fase**: implementa `App\Contracts\PhaseSnapshotContributor` y etiquétalo en `AppServiceProvider` con `SNAPSHOT_CONTRIBUTORS_TAG`; el motor guarda su resultado en `closed_phase_snapshots.{fase}.artifacts` (ejemplo: `InitiationSnapshot`).
   - Incluye `@include('projects.partials.phase-stepper', ['project' => $project, 'readiness' => $readiness])` en nuevas vistas de detalle de fase para mantener el indicador guiado en español.
2. **Aislamiento y auditoría obligatorios**:
   - Protege toda ruta de proyecto con `ProjectPolicy` (`view`, `manage`, `reviewPhaseTransition`, `update`) y filtra listados con `Project::visibleTo($user)`. Recuerda que un proyecto `archivado` bloquea escritura operativa y solo admite consulta en lectura.
   - Registra toda acción de dominio con `AuditService::record()` (sanitiza recursivamente `password`, `token`, `secret`, `api_key` con `[REDACTADO]`).
   - Si agregas nuevas rutas bajo `/admin/*` o `/proyectos/*` con nuevos `entity_type`, actualiza el `match` del manejador de `AccessDeniedHttpException` en `bootstrap/app.php`.
3. **Convenciones de MongoDB (`mongodb/laravel-mongodb:^5.12`)**:
   - Almacena subdocumentos y listas embebidas como arrays PHP nativos **sin** usar cast `'array'` de SQL/Eloquent (evita serialización JSON).
   - Para unicidad en `FormRequest`, especifica siempre la conexión y clave MongoDB: `Rule::unique('mongodb.<coleccion>', '<campo>')->ignore($id, '_id')`.
   - Registra **toda colección nueva** en `tests/Concerns/RefreshesMongoDatabase.php` y crea sus índices en `database/migrations/` para que Pest limpie los datos entre tests.
   - En `Factory::state(...)`, usa `function () { ... }` (no `static fn`) porque Laravel hace `bindTo($this)`.
4. **Calidad, CI y UI accesible**:
   - Sigue el ciclo SDD completo (`specify → clarify → plan → [checklist] → tasks → analyze → implement`) partiendo de `main` actualizado y actualizando `.specify/feature.json`.
   - Disciplina **Test-First** obligatoria con cobertura `>= 80 %` global y en cada clase de `app/Services/` y `app/Policies/`. Ejecuta siempre `phpstan analyse --memory-limit=512M` (Larastan nivel 6).
   - Interfaz 100 % en español, **WCAG 2.2 AA**: un solo `<h1 id="contenido-principal" tabindex="-1">`, etiquetas `<label for>`, tablas con `<caption>` y `<th scope="col">`, confirmaciones destructivas con `<dialog>` nativo (`resources/js/app.js`, botón Cancelar con `autofocus`, sin `role="dialog"` ni `aria-modal` ni `onclick` en línea).

## Marco de referencia: PMBOK 7.ª edición

Todos los entregables de gestión de proyectos siguen la **7.ª edición del PMBOK**: 12 principios, 8 dominios de desempeño (interesados, equipo, enfoque de desarrollo y ciclo de vida, planificación, trabajo del proyecto, entrega, medición, incertidumbre), modelos/métodos/artefactos y adaptación (tailoring). No estructurar el trabajo por los 49 procesos ni las 10 áreas de conocimiento de la 6.ª edición salvo petición expresa.

## Skills del proyecto

Las skills viven en `.claude/skills/` y se instalaron con el CLI `skills`; `skills-lock.json` fija el repositorio de origen, el commit y el hash de cada una. No edites a mano las carpetas de skills: reinstala o actualiza con el CLI.

```bash
# Instalar una skill para Claude Code en este proyecto
npx skills add <url-del-repo> --skill <nombre> -a claude-code -y
```

| Skill | Origen | Uso |
|---|---|---|
| `pmbok-project-management` | zzafergok/skills | Inicio, planificación, riesgos, cambios, seguimiento y cierre de proyectos |
| `senior-architect` | alirezarezvani/claude-skills | Decisiones de arquitectura, ADRs, diagramas Mermaid (incluye scripts Python en `scripts/`) |
| `modern-web-guidance` | GoogleChrome/modern-web-guidance | Buenas prácticas actuales de HTML/CSS/JS del lado del cliente |
| `chrome-extensions` | GoogleChrome/modern-web-guidance | Extensiones de Chrome con Manifest V3 |
