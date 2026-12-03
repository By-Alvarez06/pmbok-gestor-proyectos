# Contrato de servicios y auditoría: Ejecución

## `BaselineService`

- `current(Project): ?array` devuelve `{approach, scope, schedule, cost{items,total}}` de `closed_phase_snapshots.planificacion.artifacts.baseline`, o `null`.
- `scopeItems(Project): list`, `activities(Project): list`.

## `ExecutionMetricsService` (lectura para la `008`)

| Método | Resultado |
|---|---|
| `totals(Project)` | `{hours, cost}` del proyecto |
| `totalsByTask(Project)` | `[task_id => {hours, cost}]` |
| `actualCostTo(Project, CarbonInterface)` | AC acumulado con `date ≤ fecha` |
| `weightedProgress(Project)` | 0–100 actual, ponderado por duración planificada de cada tarea |
| `weightedProgressAt(Project, CarbonInterface)` | 0–100 a una fecha de corte según `progress_history` (sin historial usa el avance actual) |
| `taskCounts(Project)` | por estado |

Casos de prueba numéricos: tareas de 10 y 30 días con avances 100 y 50 ⇒ `(100×10 + 50×30)/40 = 62,5`; entradas de 100,00 (día 1) y 250,50 (día 5) ⇒ AC al día 3 = 100,00 y al día 5 = 350,50.

## Servicios de escritura

Todos reciben `(User $actor, Project $project, …, ?string $ip)`, verifican `assertWritable` (proyecto activo, fase `Ejecución` o `Seguimiento y control`, sin solicitud de paso pendiente → `DomainException`) y llaman a `ExecutionDeliverableSync::recalculate` al terminar.

- `TaskService`: `create`, `update`, `move`, `delete` (rechaza con entradas).
- `WorkEntryService`: `create`, `update`, `delete` (fecha no futura, horas > 0, costo ≥ 0).
- `IncidentService`: `create`, `update`, `resolve`, `reopen`, `delete`.
- `DeliverableAcceptanceService`: `ensureForProject` (materializa desde `baseline.scope`), `present`, `decide`, `reopen`.

## Sincronización

`ExecutionDeliverableSync::recalculate(Project, ?User, string $source, ?string $ip)` solo actúa en `Ejecución` y llama a `PhaseEngineService::syncManagedDeliverable` para los tres códigos `eje-*`.

## `ExecutionSnapshot`

Implementa `PhaseSnapshotContributor` para `ProjectPhase::Ejecucion` y devuelve `{tasks, work, incidents, deliverables}` (ver `data-model.md`). Se etiqueta en `AppServiceProvider`.

## Auditoría

`entity_type`: `execution_task`, `work_entry`, `incident`, `project_deliverable`. Cada acción guarda `old_values` y `new_values` con los campos modificados y el `project_id`.
