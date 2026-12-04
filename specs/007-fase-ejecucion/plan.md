# Implementation Plan: Fase de Ejecución

**Branch**: `007-fase-ejecucion` | **Date**: `2026-12-03` | **Spec**: [spec.md](spec.md)

## Summary

Cuatro colecciones nuevas (`project_tasks`, `work_entries`, `incidents`, `project_deliverables`) gestionadas por cuatro servicios delgados, un lector único de líneas base (`BaselineService`), una interfaz de lectura de métricas para la `008` (`ExecutionMetricsService`), sincronización automática de los tres entregables `eje-*` (patrón `PlanningDeliverableSync`) y una instantánea de `Ejecución` (`ExecutionSnapshot`). Tablero Kanban con botones "Mover a…" (sin arrastre) y sin dependencias nuevas.

## Technical Context

PHP 8.4 / Laravel 13, `mongodb/laravel-mongodb:^5.12`, Blade + Tailwind v4, Pest, Larastan nivel 6. A diferencia de la `006` (un documento con decenas de elementos), aquí el volumen crece (cientos de tareas, miles de entradas), por lo que cada concepto es una colección propia con `project_id` indexado; no hace falta control de versión por documento porque cada escritura toca un solo registro.

## Constitution Check

| Principio | Evaluación | Estado |
|---|---|---|
| I. PMBOK 7 y fases | Dominios Trabajo del proyecto, Equipo, Entrega y Medición; entregables `eje-*` derivados de datos reales; el paso a `Seguimiento y control` sigue exigiendo la aprobación de la PMO | PASA |
| II. Aislamiento | `ProjectPolicy::editExecution` (gerente asignado, proyecto activo, fase `Ejecución` o `Seguimiento y control`) y `view`; `{task}`, `{incident}`, `{deliverable}` se validan contra el proyecto de la ruta; `403` auditado `project_execution` | PASA |
| III. Trazabilidad | Auditoría de cada alta, edición, cambio de estado y borrado; líneas base solo se leen, nunca se editan | PASA |
| IV. Test-First | Tests de servicio con casos numéricos (totales, avance ponderado, costo acumulado) antes de las vistas | PASA |
| VI. Accesibilidad | Kanban operable con teclado, estado en texto, `<dialog>` de borrado, errores en línea | PASA |
| VII. MVC simple | Servicios por concepto, un controlador por concepto, sin capas nuevas; `BaselineService` y `ExecutionMetricsService` se justifican por reutilización en `008` y `009` | PASA |
| VIII. Specs pequeñas | Cuatro historias independientes y demostrables | PASA (spec grande, mitigado con historias independientes) |

## Decisiones de diseño

1. **Ventana de edición**: `editExecution` permite `Ejecución` y `Seguimiento y control`. `ExecutionDeliverableSync` solo recalcula en `Ejecución` (el motor ya ignora plantillas de otra fase).
2. **Línea base**: `BaselineService::current($project)` lee `closed_phase_snapshots.planificacion.artifacts.baseline`; devuelve `null` si no existe. La `008` lo extenderá con versiones.
3. **Entregables del proyecto**: se materializan de forma idempotente desde `baseline.scope` la primera vez que se abre `Ejecución` (índice único `project_id + scope_item_id`).
4. **Avance ponderado**: peso = duración planificada de la tarea en días (`fin − inicio + 1`); avance del proyecto = Σ(avance × peso) / Σ(peso).
5. **Costo real**: lo indica el gerente en cada entrada de trabajo; AC acumulado a una fecha = Σ costo de entradas con `date ≤ fecha`.
6. **Hecha ⇒ 100 %**: mover a "Hecha" fija el avance en 100; salir de "Hecha" exige avance < 100.

## Entregables gestionados (se añaden a `MANAGED_TEMPLATE_CODES`)

`eje-seguimiento-tareas` (≥ 1 tarea), `eje-horas-costos-reales` (≥ 1 entrada), `eje-incidentes-aceptacion` (≥ 1 entregable aceptado y ningún incidente crítico abierto).

## Auditoría

`execution_task.created|updated|moved|deleted`, `work_entry.created|updated|deleted`, `incident.created|updated|resolved|reopened|deleted`, `project_deliverable.presented|accepted|rejected|reopened`, más `project.deliverable_synced` (motor). `access.denied` con `entity_type = project_execution`.

## Rutas (`projects.` bajo `/proyectos/{project}`)

Ver [contracts/http-execution.md](contracts/http-execution.md).

## Código

```text
app/Enums/{TaskStatus,IncidentPriority,IncidentStatus,DeliverableAcceptanceStatus}.php
app/Models/{ProjectTask,WorkEntry,Incident,ProjectDeliverable}.php + database/factories/*
database/migrations/2026_12_06_000013_create_execution_indexes.php
database/migrations/2026_12_06_000014_recalculate_execution_deliverables.php
app/Services/{BaselineService,TaskService,WorkEntryService,IncidentService,DeliverableAcceptanceService,ExecutionMetricsService,ExecutionDeliverableSync,ExecutionSnapshot}.php
app/Http/Requests/{TaskRequest,MoveTaskRequest,WorkEntryRequest,IncidentRequest,ResolveIncidentRequest,AcceptanceDecisionRequest}.php
app/Http/Controllers/{ProjectExecutionController,ProjectTaskController,WorkEntryController,IncidentController,ProjectDeliverableController}.php
app/Policies/ProjectPolicy.php (+ editExecution) · bootstrap/app.php · routes/web.php · AppServiceProvider (etiqueta ExecutionSnapshot)
resources/views/projects/execution/{show,tasks,entries,incidents,deliverables}.blade.php (+ partials/kanban)
tests/Unit/{BaselineServiceTest,TaskServiceTest,WorkEntryServiceTest,IncidentServiceTest,DeliverableAcceptanceServiceTest,ExecutionMetricsServiceTest,ExecutionDeliverableSyncTest}.php
tests/Feature/{ProjectExecutionTest,ExecutionPhaseWorkflowTest,ExecutionMigrationTest}.php
tests/Concerns/RefreshesMongoDatabase.php (+ 4 colecciones)
```
