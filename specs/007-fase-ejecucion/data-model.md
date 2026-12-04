# Modelo de datos: Fase de Ejecución

Todas las colecciones usan `project_id` (string, `projects._id`) y las listas embebidas como arrays nativos (sin cast `array`). Las referencias entre colecciones son ids en texto; no hay `$lookup`.

## `project_tasks`

| Campo | Tipo | Notas |
|---|---|---|
| `project_id` | string | Índice |
| `name` | string | Máx. 160 |
| `source_type` | string\|null | `activity` (cronograma) o `scope` (alcance/backlog) |
| `source_id` | string\|null | `id` del elemento en `baseline.schedule` o `baseline.scope` |
| `assignee_id` | string\|null | `id` del miembro en `closed_phase_snapshots.planificacion.artifacts.plan.team` |
| `assignee_name` | string | Copia del nombre al guardar |
| `status` | string | `TaskStatus`: `por_hacer`, `en_curso`, `bloqueada`, `hecha` |
| `progress` | int | 0–100; `hecha` ⇒ 100 |
| `progress_history` | list | `{date, progress}`: una entrada por día con el último avance; permite calcular el avance a una fecha de corte |
| `start_date`, `end_date` | string `Y-m-d` | `end ≥ start` |
| `created_by`, `updated_by` | string | `users._id` |

Índices: `(project_id, status)`.

## `work_entries`

| Campo | Tipo | Notas |
|---|---|---|
| `project_id`, `task_id` | string | Índice `(project_id, date)` y `(task_id)` |
| `date` | string `Y-m-d` | No futura |
| `hours` | float | > 0 |
| `cost` | float | ≥ 0, 2 decimales |
| `member_name` | string | Persona del equipo (texto, se conserva si cambia el equipo) |
| `note` | string\|null | Máx. 300 |
| `created_by` | string | `users._id` |

## `incidents`

| Campo | Tipo | Notas |
|---|---|---|
| `project_id` | string | Índice `(project_id, status, priority)` |
| `title`, `description` | string | |
| `priority` | string | `IncidentPriority`: `critica`, `alta`, `media`, `baja` |
| `owner` | string | Responsable (texto) |
| `task_id` | string\|null | Opcional |
| `status` | string | `abierto`, `resuelto` |
| `resolution`, `resolved_at`, `resolved_by_name` | string\|null | Obligatoria al resolver |
| `history` | list | `{action, at, by_name, note?}` embebido (reapertura incluida) |

## `project_deliverables`

| Campo | Tipo | Notas |
|---|---|---|
| `project_id` | string | |
| `scope_item_id` | string | `id` de `baseline.scope`; único con `project_id` (`pd_project_scope_unique`) |
| `code`, `name` | string | Copia del elemento de alcance |
| `acceptance_criteria` | list | Criterios de `quality` cuyo `deliverable` coincide con el nombre sin distinguir mayúsculas (informativo); los que no coinciden con ningún entregable se muestran en una sección general |
| `status` | string | `DeliverableAcceptanceStatus`: `en_trabajo`, `presentado`, `aceptado` |
| `decisions` | list | `{type: presentado|aceptado|rechazado|reabierto, at, by, decided_by_client?, note}` |

El rechazo devuelve el estado a `en_trabajo` y deja el motivo en `decisions`; `rechazado` solo existe como tipo de decisión.

## Instantánea (`closed_phase_snapshots.ejecucion.artifacts`)

```text
tasks: {total, by_status{...}, progress_weighted}
work: {hours_total, cost_total}
incidents: {total, open, critical_open}
deliverables: [{scope_item_id, code, name, status}]
```

## Índices (migración `000013`)

`project_tasks (project_id,status)`, `work_entries (project_id,date)`, `work_entries (task_id)`, `incidents (project_id,status,priority)`, `project_deliverables (project_id,scope_item_id) único`.
