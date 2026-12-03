# Implementation Plan: Fase de Planificación y líneas base

**Branch**: `006-fase-planificacion` | **Date**: `2026-12-03` | **Spec**: [spec.md](spec.md)

## Summary

Un plan por proyecto en la colección `project_plans` (enfoque + ocho listas embebidas con `id` propio), editado con una interfaz genérica por sección (`PlanSection` describe campos y reglas de cada una), con sincronización automática de los cinco entregables de Planificación mediante el motor de fases (patrón de la `004`) y congelación de las líneas base en la instantánea de `Planificación` al aprobar el paso (contribuyente `PlanningSnapshot`). Sin dependencias nuevas; Gantt con CSS.

## Technical Context

PHP 8.4 / Laravel 13, `mongodb/laravel-mongodb:^5.12`, Blade + Tailwind v4, Pest, Larastan nivel 6. Consistencia por actualización condicional por `version` con reintento (sin transacciones).

## Constitution Check

| Principio | Evaluación | Estado |
|---|---|---|
| I. PMBOK 7 y fases | Dominios Planificación, Equipo, Incertidumbre, Interesados y Enfoque; entregables derivados de artefactos reales; paso a Ejecución sigue exigiendo la aprobación de la PMO | PASA |
| II. Aislamiento | `ProjectPolicy::editPlan` (gerente asignado, proyecto activo, fase `Planificación`) y `view`; `{item}` validado contra el plan; `403` auditado `project_plan` | PASA |
| III. Trazabilidad | Auditoría de cada alta/edición/borrado/enfoque; plan inmutable fuera de `Planificación`; líneas base en instantánea | PASA |
| IV. Test-First | Tests unitarios del servicio (reglas, dependencias circulares, severidad, sincronización) y de integración antes de las vistas | PASA |
| VI. Accesibilidad | Gantt con tabla equivalente, errores en línea, `<dialog>` de borrado | PASA |
| VII. MVC simple | Un servicio, un enum de secciones, un controlador genérico; sin interfaces nuevas más allá de `PhaseSnapshotContributor` ya existente | PASA |
| VIII. Specs pequeñas | Una colección y un conjunto coherente de pantallas | PASA (spec grande, mitigado con diseño genérico) |

## Modelo de datos (`project_plans`)

| Campo | Tipo | Notas |
|---|---|---|
| `project_id` | string | Único (`pp_project_unique`) |
| `version` | int | `+1` en cada escritura |
| `approach` | string\|null | `DevelopmentApproach`: predictivo, agil, hibrido |
| `approach_rationale` | string\|null | Máx. 1000; obligatorio al definir enfoque |
| `scope` | list | `{id, code?, name, description?, priority?}` |
| `schedule` | list | `{id, name, start_date, end_date, is_milestone, depends_on[]}` (fechas `Y-m-d`) |
| `budget` | list | `{id, name, category, amount}` |
| `team` | list | `{id, name, role}` |
| `raci` | list | `{id, activity, responsible, accountable, consulted[], informed[]}` (ids de `team`) |
| `risks` | list | `{id, description, probability, impact, severity, response, owner}` |
| `communications` | list | `{id, audience, information, frequency, channel, owner}` |
| `quality` | list | `{id, deliverable, criterion, acceptance_criteria}` |
| `created_by`, `updated_by` | string | `users._id` |

Todos los elementos reciben `id` (`Str::ulid()`) al crearse. Las listas se guardan como arrays nativos (sin cast `array`).

## Entregables gestionados (se añaden a `MANAGED_TEMPLATE_CODES`)

`pla-enfoque-desarrollo` (enfoque + justificación), `pla-alcance-edt-backlog` (`scope ≥ 1`), `pla-cronograma-presupuesto` (`schedule ≥ 1` y `budget ≥ 1`), `pla-raci-riesgos-comunicaciones` (`raci ≥ 1`, `risks ≥ 1`, `communications ≥ 1`), `pla-criterios-calidad` (`quality ≥ 1`).

## Auditoría

`project_plan.approach_set`, `project_plan.item_added`, `project_plan.item_updated`, `project_plan.item_deleted` (con `section` en los valores), `project.deliverable_synced` (motor). `access.denied` con `entity_type = project_plan`.

## Rutas (`projects.` bajo `/proyectos/{project}`)

| Método | URI | Nombre |
|---|---|---|
| GET | `/planificacion` | `plan.show` (resumen + enfoque) |
| PUT | `/planificacion/enfoque` | `plan.approach` |
| GET | `/planificacion/{section}` | `plan.section` (`?editar={item}` precarga el formulario) |
| POST | `/planificacion/{section}` | `plan.item.store` |
| PUT | `/planificacion/{section}/{item}` | `plan.item.update` |
| DELETE | `/planificacion/{section}/{item}` | `plan.item.destroy` |

`{section}` es el valor de `PlanSection` (`alcance`, `cronograma`, `presupuesto`, `equipo`, `raci`, `riesgos`, `comunicaciones`, `calidad`).

## Código

```text
app/Enums/{DevelopmentApproach,PlanSection,RiskLevel}.php
app/Models/ProjectPlan.php + database/factories/ProjectPlanFactory.php
database/migrations/2026_12_05_000011_create_project_plans_indexes.php
database/migrations/2026_12_05_000012_recalculate_planning_deliverables.php
app/Services/{ProjectPlanService,PlanningDeliverableSync,PlanningSnapshot}.php
app/Http/Requests/{SetPlanApproachRequest,PlanItemRequest}.php
app/Http/Controllers/ProjectPlanController.php
app/Policies/ProjectPolicy.php (+ editPlan) · bootstrap/app.php · routes/web.php
resources/views/projects/plan/{show,section}.blade.php (+ partials/gantt)
tests/Unit/{ProjectPlanServiceTest,PlanningDeliverableSyncTest}.php
tests/Feature/{ProjectPlanTest,PlanningPhaseWorkflowTest}.php
```
