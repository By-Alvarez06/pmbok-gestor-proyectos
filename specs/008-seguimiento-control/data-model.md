# Modelo de datos: Seguimiento, control y cambios

Todas las colecciones usan `project_id` (string) y listas embebidas como arrays nativos (sin cast `array`). Las referencias entre colecciones son ids en texto.

## `baseline_versions` (solo v ≥ 2; v1 es la instantánea de `Planificación`)

| Campo | Tipo | Notas |
|---|---|---|
| `project_id`, `number` | string, int | Índice único `(project_id, number)` |
| `approach`, `scope`, `schedule`, `cost{items,total}` | | Misma forma que `closed_phase_snapshots.planificacion.artifacts.baseline` |
| `change_request_id` | string | Solicitud aprobada que la originó |
| `created_by` | string | `users._id` (Superadmin que aprobó) |

Nunca se actualiza ni se borra.

## `change_requests`

| Campo | Tipo | Notas |
|---|---|---|
| `project_id` | string | Índice `(project_id, status)` |
| `type` | string | `ChangeRequestType`: `alcance`, `cronograma`, `costo` |
| `title`, `description`, `justification` | string | |
| `impact` | object | `{scope, schedule, cost}` texto; obligatorio al enviar |
| `changes` | list | `{op: add\|update\|remove, item_id?, fields{...}}`; no vacía al enviar |
| `status` | string | `borrador`, `pendiente`, `aprobada`, `rechazada` |
| `decision` | object\|null | `{by, by_name, at, note, baseline_version?}` |
| `submitted_at` | string\|null | |
| `created_by` | string | |

## `performance_measurements`

| Campo | Tipo | Notas |
|---|---|---|
| `project_id`, `cutoff_date` | string | Índice `(project_id, cutoff_date)` |
| `baseline_version` | int | Versión usada |
| `bac`, `pv`, `ev`, `ac`, `cv`, `sv`, `cpi`, `spi`, `eac`, `etc`, `vac` | float\|null | `null` = no calculable; 2 decimales (índices 4) |
| `cpi_status`, `spi_status` | string\|null | `verde`, `ambar`, `rojo` |
| `created_by` | string | |

## `risk_trackings`

| Campo | Tipo | Notas |
|---|---|---|
| `project_id`, `risk_id` | string, string\|null | Único `(project_id, risk_id)` con `risk_id` del plan; los nuevos usan `risk_id = null` |
| `source` | string | `plan` o `nuevo` |
| `description`, `probability`, `impact`, `response`, `owner` | | Copia del plan o datos del riesgo nuevo |
| `status` | string | `RiskTrackingStatus` |
| `trigger` | string\|null | Disparador |
| `incident_id`, `change_request_id` | string\|null | Vínculos opcionales |
| `history` | list | `{status, at, by_name, note?}` |

## `lessons_learned`

| Campo | Tipo | Notas |
|---|---|---|
| `project_id` | string | Índice `(project_id, category)` |
| `title`, `description` | string | |
| `category` | string | `LessonCategory`: `funciono`, `no_funciono`, `recomendacion` |
| `domain` | string\|null | `PerformanceDomain` opcional |
| `created_by`, `created_by_name` | string | |

## Instantánea (`closed_phase_snapshots.seguimiento_control.artifacts`)

```text
measurement: última medición guardada | null
baseline_versions: [{number, source, change_request_id?, at}]
change_requests: [{id, type, title, status, decided_at?}]
risks: [{source, description, status}]
lessons: [{title, category}]
```

## Índices (migración `000015`)

`baseline_versions (project_id,number) único`, `change_requests (project_id,status)`, `performance_measurements (project_id,cutoff_date)`, `risk_trackings (project_id,risk_id) único parcial`, `lessons_learned (project_id,category)`.
