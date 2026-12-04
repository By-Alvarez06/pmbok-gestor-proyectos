# Contrato de servicios y auditoría: Seguimiento y control

## `BaselineService` (extendido)

- `current(Project): ?array` devuelve la versión vigente: la de mayor `number` en `baseline_versions` o la instantánea de `Planificación`; incluye la clave `version`.
- `versions(Project): list` v1 (origen `planificacion`) + posteriores en orden; `version(Project, int): ?array`.

## `EarnedValueService`

`measure(Project, CarbonInterface $cutoff): ?array` → `{baseline_version, bac, pv, ev, ac, cv, sv, cpi, spi, eac, etc, vac, cpi_status, spi_status}`; `null` si no hay línea base. Índices no calculables = `null`.

Casos numéricos: BAC 10 000, PV 5 000, EV 4 000, AC 4 500 ⇒ CV −500, SV −1 000, CPI 0,8889, SPI 0,8, EAC 11 250, ETC 6 750, VAC −1 250. Actividades de 10 y 30 días con corte al final de la primera: PV = 10 000 × 10/40 = 2 500; a mitad de la segunda: 6 250. Corte anterior al inicio: PV = 0; posterior al fin: PV = BAC.

## `BaselineVersionService`

`createFrom(Project, ChangeRequest, User): BaselineVersion` aplica `changes` sobre `BaselineService::current`, valida el resultado (decisión 10) y crea la versión siguiente; falla con `DomainException` sin efectos parciales.

## Servicios de escritura

Reciben `(User $actor, Project $project, …, ?string $ip)` y verifican `ControlGuard::assertWritable` (proyecto activo, `Seguimiento y control`, sin solicitud de paso pendiente → `DomainException`); `LessonLearnedService` usa `ExecutionGuard`. Todos llaman a `ControlDeliverableSync::recalculate` al terminar.

- `PerformanceMeasurementService`: `record(actor, project, cutoff)`, `list`.
- `ChangeRequestService`: `create`, `update` (solo `borrador`), `submit`, `approve` (solo Superadmin), `reject`, `delete` (solo `borrador`).
- `RiskTrackingService`: `ensureForProject`, `create`, `changeStatus`, `delete` (solo nuevos), `list`.
- `LessonLearnedService`: `create`, `update`, `delete`, `list(?categoria)`.

## Sincronización e instantánea

`ControlDeliverableSync::recalculate(Project, ?User, string $source, ?string $ip)` solo actúa en `Seguimiento y control` y sincroniza los dos códigos `seg-*`. `ControlSnapshot` implementa `PhaseSnapshotContributor` para `ProjectPhase::SeguimientoControl`; se etiqueta en `AppServiceProvider`.

## Auditoría

`entity_type`: `performance_measurement`, `change_request`, `baseline_version`, `risk_tracking`, `lesson_learned`. Cada acción guarda `old_values`, `new_values` y `project_id`.
