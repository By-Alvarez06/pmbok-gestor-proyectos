# Data Model: Fase de Cierre

Convenciones de MongoDB del proyecto: subdocumentos y listas como arrays PHP nativos; colecciones registradas en `RefreshesMongoDatabase`; índices en migración.

## `closure_reports`

| Campo | Tipo | Notas |
|---|---|---|
| `project_id` | string | Único: un informe por proyecto |
| `generation` | int | Empieza en 1 y se incrementa al regenerar |
| `generated_at` | string ISO-8601 | UTC |
| `generated_by`, `generated_by_name` | string | |
| `baseline_version` | int\|null | Versión vigente al generar |
| `scope` | array | `{planned, delivered, items: [{id, code, name, accepted, change?}], removed: [{id, name}]}`; `change` = `agregado` |
| `schedule` | array\|null | `{planned_start, planned_end, actual_start, actual_end, variance_days}`; `null` si no hay cronograma o tareas |
| `cost` | array\|null | `{original_budget, current_budget, actual_cost, variance, cpi}`; `cpi` puede ser `null` |
| `quality` | list | `{deliverable, criterion, acceptance_criteria, result}`, `result` ∈ `cumplido`, `no_cumplido`, `sin_entregable` |
| `versions` | list | `{number, source, change_request_id?, at?}` |

`null` en una sección indica «Sin datos» o «No disponible» (proyecto sin línea base).

## `lesson_consolidations`

| Campo | Tipo | Notas |
|---|---|---|
| `project_id` | string | Único |
| `summary` | string | Resumen general (qué haría distinto) |
| `fingerprint` | string | SHA-256 de las lecciones (ids, `updated_at`, `shared`) al confirmar |
| `lessons_count` | int | |
| `confirmed_by`, `confirmed_by_name` | string | |
| `confirmed_at` | string ISO-8601 | |

Es válida solo si `fingerprint` coincide con la huella actual de las lecciones del proyecto.

## `lessons_learned` (de la `008`)

Campo nuevo `shared` (bool; ausente = `false`). Índice nuevo `(project_id, shared)`.

## Instantánea (`closed_phase_snapshots.cierre.artifacts`)

```text
report: informe de la última generación | null
lessons: [{title, description, category, domain, shared, author}]
summary: resumen de la consolidación | null
```

## Índices (migración `000017`)

`closure_reports (project_id)` único; `lesson_consolidations (project_id)` único; `lessons_learned (project_id, shared)`.
