# Implementation Plan: Fase de Cierre

**Branch**: `009-fase-cierre` | **Date**: `2026-12-04` | **Spec**: [spec.md](spec.md)

## Summary

Dos colecciones nuevas (`closure_reports`, `lesson_consolidations`) y un campo nuevo en `lessons_learned` (`shared`). Un evaluador de condiciones de cierre sin dependencias del motor de fases (`ClosureConditions`) que consumen la pantalla, la sincronización de los dos entregables `cie-*` (patrón `ControlDeliverableSync`), la instantánea de `Cierre` y una **barrera de aprobación** nueva en el motor de fases (contrato `PhaseApprovalGuard`, etiquetado como los contribuyentes de instantánea). Un constructor puro del informe (`ClosureReportBuilder`) separado del servicio que lo guarda y audita. El archivo en solo lectura lo sigue haciendo el motor (`CierreFinal`). Sin dependencias nuevas.

## Technical Context

PHP 8.4 / Laravel 13, `mongodb/laravel-mongodb:^5.12`, Blade + Tailwind v4, Pest, Larastan nivel 6. La línea base se lee de `BaselineService` (versionada en la `008`), el avance y costo real de `ExecutionMetricsService` y el CPI de `EarnedValueService`. Todo lo que cierra el informe se calcula al generar y se guarda; nada se recalcula después de aprobar el cierre.

## Constitution Check

| Principio | Evaluación | Estado |
|---|---|---|
| I. PMBOK 7 y fases | Dominios **Entrega** (aceptación, informe) y **Medición** (comparación con líneas base); el cierre sigue exigiendo aprobación de la PMO | PASA |
| II. Aislamiento | Habilidades nuevas `editClosure`, `editDeliverables` y `editLessons`; la biblioteca expone solo lecciones `shared` de proyectos `archivado` (decisión de `clarify`); `{lesson}` se valida contra el proyecto de la ruta; `403` auditado `project_closure` | PASA |
| III. Trazabilidad | Auditoría de generación, consolidación y compartición; el informe y las lecciones consolidadas se congelan en la instantánea de `Cierre` | PASA |
| IV. Test-First | Casos numéricos del informe (SC-001) y de condiciones de cierre antes de las vistas | PASA |
| VI. Accesibilidad | Condiciones en texto además de color, tablas con `<caption>`, formularios con errores en línea, `<dialog>` nativo | PASA |
| VII. MVC simple | Un servicio por concepto; solo `ClosureConditions` y `ClosureReportBuilder` se separan, por reutilización (guarda de aprobación, sincronización, instantánea) | PASA |
| VIII. Specs pequeñas | Cinco historias; la biblioteca (P2) al final y desacoplada | PASA |

## Decisiones de diseño

1. **Sin ciclos de dependencias** (lección de la `008`): `PhaseEngineService` recibe los contribuyentes de instantánea y ahora las barreras de aprobación. Por eso `ClosureSnapshot`, `ClosureApprovalGuard` y `ClosureConditions` consultan solo modelos y `BaselineService` (que no tiene dependencias); nunca `ClosureDeliverableSync`, `ExecutionGuard`, `ClosureGuard` (usa `hasPendingTransition`) ni servicios que dependan del motor. Solo los servicios de escritura usan las guardas.
2. **Barrera de aprobación**: contrato `App\Contracts\PhaseApprovalGuard` (`phase(): ProjectPhase`, `assertCanLeave(Project): void`), etiquetado con `APPROVAL_GUARDS_TAG` e inyectado en el motor como tercer parámetro opcional del constructor (`iterable $approvalGuards = []`, para no romper tests ni instanciaciones directas). El motor la ejecuta al solicitar y al aprobar el paso desde su fase; un `DomainException` impide la operación y la solicitud pendiente se conserva. `ClosureApprovalGuard` solo actúa en `Cierre`.
3. **Condiciones bloqueantes** (`ClosureConditions::evaluate`): (a) cada elemento de alcance de la línea base vigente tiene un entregable `aceptado` (un elemento sin entregable cuenta como no aceptado; alcance vacío cumple vacíamente); (b) ninguna solicitud de cambio `pendiente`; (c) existe informe final; (d) existe consolidación de lecciones válida. Los riesgos `identificado`, `vigilado` o `materializado` son solo aviso.
4. **Ventana de escritura en `Cierre`**: tres habilidades de `ProjectPolicy`: `editClosure` (gerente asignado, solo `Cierre`: informe y consolidación), `editDeliverables` y `editLessons` (gerente asignado, `Ejecución`, `Seguimiento y control` y `Cierre`: aceptar o reabrir entregables y mantener lecciones). `ExecutionGuard` gana `assertWritableThroughClosure` para esas dos; el resto de la ejecución sigue cerrado en `Cierre`. Sin esto no se podría cumplir la condición (a) en la fase donde se exige.
5. **Consolidación válida**: se guarda una huella (`fingerprint`) de las lecciones al confirmar (ids, `updated_at` y `shared` ordenados, en SHA-256). La consolidación es válida solo si la huella actual coincide; cualquier alta, edición, borrado o cambio de «compartida» posterior la invalida sin lógica adicional, incluso si ocurre tras un retroceso de fase.
6. **Informe**: `ClosureReportBuilder::build(Project, CarbonInterface $today)` devuelve las secciones. Alcance: elementos de la línea base vigente con el estado de su entregable, más agregados y quitados respecto de la v1. Cronograma: inicio y fin planificados (mínimo y máximo de la línea base vigente) frente a inicio y fin reales (mínimo y máximo de fechas de tareas) y variación en días; sin tareas, «Sin datos». Costo: presupuesto original (v1), vigente (BAC), costo real total, variación (BAC − AC) y CPI final de `EarnedValueService::measure` a la fecha de generación. Calidad: cada criterio del plan se empareja por nombre con su entregable (misma regla que la `007`); `cumplido` si está aceptado, `no_cumplido` si no, `sin_entregable` si no hay emparejamiento. Versiones: `BaselineService::versions`.
7. **Informe regenerable**: un documento por proyecto (`project_id` único); regenerar lo reemplaza e incrementa `generation`; el valor anterior queda en la bitácora. Es de solo lectura con solicitud pendiente o proyecto archivado.
8. **Entregables `cie-*`** (se añaden a `MANAGED_TEMPLATE_CODES`): `cie-aceptacion-informe-final` = condiciones (a), (b) y (c); `cie-lecciones-aprendidas` = ≥ 1 lección y condición (d). `ClosureDeliverableSync` recalcula solo en `Cierre` y se invoca desde el informe, la consolidación, los cambios de lecciones (`LessonLearnedService`) y la aceptación de entregables (`DeliverableAcceptanceService`).
9. **Lecciones compartidas**: `LessonLearned::shared` (bool, ausente = `false`); `LessonLearnedService` acepta `shared` y audita su cambio; en `Cierre` `LessonRequest` y el servicio usan `editLessons`/`assertWritableThroughClosure`. La pantalla de consolidación solo marca y confirma; alta, edición y borrado reutilizan la pantalla de lecciones de la `008`.
10. **Biblioteca**: `LessonLibraryService::list(User, filtros)` consulta los proyectos `archivado` y sus lecciones; al gerente (`administrador`) solo le entrega `shared = true`; al Superadmin, todas. Filtros por categoría, dominio y texto. Ruta global `/lecciones` (no cuelga de un proyecto), solo lectura.
11. **Instantánea** (`closed_phase_snapshots.cierre.artifacts`): informe (última generación), lecciones consolidadas con `shared`, resumen general. El motor ya congela entregables y comentario.
12. **Retroceso desde `Cierre`**: no se borra nada; la consolidación se invalida sola por la huella y el informe vuelve a ser regenerable al salir la solicitud de paso.
13. **Fuera de alcance**: PDF y Excel del informe e indicadores de cierre en el CMI (`010`), y foco tras errores de validación (`012`).

## Entregables gestionados

`cie-aceptacion-informe-final` y `cie-lecciones-aprendidas`. `PhaseEngineServiceTest` (único test que marca a mano `cie-aceptacion-informe-final`) se adapta a otro entregable.

## Auditoría

`closure_report.generated`; `lesson_consolidation.confirmed`; `lesson_learned.updated` (incluye `shared`); `project.deliverable_synced` (motor); `access.denied` con `entity_type = project_closure`. Los rechazos del motor al aprobar por condiciones incumplidas no escriben bitácora de dominio (la solicitud no cambia).

## Rutas

Ver [contracts/http-cierre.md](contracts/http-cierre.md).

## Código

```text
app/Contracts/PhaseApprovalGuard.php
app/Models/{ClosureReport,LessonConsolidation}.php + database/factories/*
app/Services/{ClosureConditions,ClosureReportBuilder,ClosureReportService,LessonConsolidationService,LessonLibraryService,ClosureDeliverableSync,ClosureSnapshot,ClosureApprovalGuard,ClosureGuard}.php
app/Http/Controllers/{ProjectClosureController,ClosureReportController,LessonConsolidationController,LessonLibraryController}.php
app/Http/Requests/ConfirmConsolidationRequest.php
resources/views/projects/closure/{show,report,lessons}.blade.php + resources/views/lessons/library.blade.php
database/migrations/2026_12_08_000017_create_closure_indexes.php
database/migrations/2026_12_08_000018_recalculate_closure_deliverables.php
```

Modificados: `PhaseEngineService` (barreras y `MANAGED_TEMPLATE_CODES`), `AppServiceProvider` (etiquetas), `ProjectPolicy`, `ExecutionGuard`, `DeliverableAcceptanceService` (guarda, lista en `Cierre` y sincronización), `LessonLearnedService` y `LessonRequest` (`shared`, ventana), `ProjectDeliverableController` y sus requests (`editDeliverables`), `bootstrap/app.php` (`project_closure`), `RefreshesMongoDatabase`, `routes/web.php`, navegación y ficha del proyecto.
