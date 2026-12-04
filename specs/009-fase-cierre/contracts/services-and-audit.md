# Contrato de servicios y auditoría: Fase de Cierre

## `PhaseApprovalGuard` (nuevo contrato)

`phase(): ProjectPhase` y `assertCanLeave(Project): void` (lanza `DomainException` con el motivo). Etiquetado con `AppServiceProvider::APPROVAL_GUARDS_TAG` e inyectado en `PhaseEngineService` (`iterable $approvalGuards = []`). El motor ejecuta las barreras de la fase actual en `requestTransition` y `approveTransition`, antes de modificar nada.

## `ClosureConditions` (solo consultas; sin dependencias del motor)

`evaluate(Project): array` → `{deliverables: {met, pending: [{name, status}]}, changes: {met, pending: [{title}]}, report: {met}, lessons: {met, count, confirmed}, risks: {warning: [{description, status}]}, blocking_met: bool}`.
`fingerprint(Project): string` huella de las lecciones. Alcance: cada elemento de `BaselineService::scopeItems` debe tener un `ProjectDeliverable` `aceptado`.

## `ClosureApprovalGuard`

Fase `Cierre`; falla si `ClosureConditions::evaluate(...)['blocking_met']` es falso, listando las condiciones incumplidas.

## `ClosureReportBuilder`

`build(Project, CarbonInterface $today): array` secciones del informe sin escribir nada. Casos numéricos: presupuesto original 12 000, vigente 15 000, costo real 14 000 ⇒ variación 1 000 y CPI 1,07 (avance 100 %); plan 2026-10-01 a 2026-12-15 y real 2026-10-01 a 2026-12-22 ⇒ `variance_days` = 7 (positivo = retraso); criterio de calidad con su entregable aceptado ⇒ `cumplido`, sin aceptar ⇒ `no_cumplido`, sin emparejar ⇒ `sin_entregable`; elemento de la línea base vigente ausente en la v1 ⇒ `change = agregado`, y presente en la v1 pero no en la vigente ⇒ lista `removed`.

## Servicios de escritura

- `ClosureReportService`: `current(Project): ?ClosureReport`, `generate(User, Project, ?ip): ClosureReport`.
- `LessonConsolidationService`: `current(Project)`, `isValid(Project): bool`, `confirm(User, Project, string $summary, ?ip)`; la compartición la hace `LessonLearnedService::setShared(User, Project, LessonLearned, bool, ?ip)`.
- `LessonLibraryService`: `list(User, ?string $category, ?string $domain, ?string $search): list<array>` (lección + proyecto de origen + fecha de cierre).
- `ClosureGuard::assertWritable(Project)`: proyecto activo, fase `Cierre`, sin solicitud pendiente. `ExecutionGuard::assertWritableThroughClosure(Project)`: igual pero en `Ejecución`, `Seguimiento y control` o `Cierre`.
- `ClosureDeliverableSync::recalculate(Project, ?User, string $source, ?string $ip)`: solo en `Cierre` activo; `cie-aceptacion-informe-final` = condiciones de entregables y cambios + informe; `cie-lecciones-aprendidas` = ≥ 1 lección + consolidación válida.
- `ClosureSnapshot` (contribuyente de `Cierre`): informe, lecciones y resumen, solo con consultas.

## Auditoría

`entity_type`: `closure_report`, `lesson_consolidation`, `lesson_learned`. Acciones: `closure_report.generated` (con generación y datos anteriores si regenera), `lesson_consolidation.confirmed`, `lesson_learned.updated` (incluye `shared`). Cada acción guarda `old_values`, `new_values` y `project_id`.
