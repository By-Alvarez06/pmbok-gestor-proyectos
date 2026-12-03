# Contract: Policies, Services y auditoría de la fase de Inicio

**Feature**: `004-fase-inicio`

## 1. `ProjectPolicy` (métodos nuevos)

| Método | Regla |
|---|---|
| `editCharter(User, Project)` | `manage($actor, $project)` y `current_phase === Inicio` |
| `recordSponsorDecision(User, Project)` | Actor activo y Superadmin, proyecto activo y `current_phase === Inicio` |

`view` y `manage` se reutilizan sin cambios. El bloqueo por solicitud pendiente no va en la Policy (no es un permiso): lo aplica el servicio con un `DomainException`.

## 2. Services

```text
PhaseEngineService (existente, ampliado)
  + public const MANAGED_TEMPLATE_CODES = ['ini-acta-constitucion', 'ini-registro-interesados', 'ini-aprobacion-sponsor']
  + syncManagedDeliverable(Project, string $templateCode, bool $completed, ?User $actor, string $evidenceNote, ?string $ip = null): void
      Omite si la plantilla no existe o está inactiva, si la fase de la plantilla ≠ fase actual o si el estado no cambia.
      Audita 'project.deliverable_synced'.
  ~ toggleDeliverable(...)  → DomainException si el código está en MANAGED_TEMPLATE_CODES
  ~ approveTransition(...)  → añade 'artifacts' de cada PhaseSnapshotContributor de la fase cerrada
  ~ hasPendingTransition(Project): bool  → pasa de private a public
  ~ __construct(AuditService, iterable<PhaseSnapshotContributor> $snapshotContributors)

ProjectCharterService (nuevo)
  save(User $actor, Project, array $data, ?int $version, bool $confirmVoidApproval, ?string $ip): ProjectCharter
  decide(User $actor, Project, CharterDecisionType $type, int $version, string $sponsorName, CarbonImmutable $decidedOn, string $comment, ?string $ip): ProjectCharter
  isComplete(array $attributes): bool          // campos obligatorios de FR-002
  missingFields(ProjectCharter|array): list<string>  // etiquetas en español para la vista

StakeholderService (nuevo)
  create(User, Project, array $data, ?string $ip): Stakeholder
  update(User, Project, Stakeholder, array $data, ?string $ip): Stakeholder
  delete(User, Project, Stakeholder, ?string $ip): void
  findDuplicate(Project, string $name, ?string $organization, ?string $ignoreId): ?Stakeholder

InitiationDeliverableSync (nuevo)
  recalculate(Project, ?User $actor, string $source, ?string $ip = null): void
      Evalúa las 3 condiciones de data-model §6 y llama a syncManagedDeliverable. La usan ambos servicios y la migración R8.

InitiationSnapshot implements PhaseSnapshotContributor (nuevo)
  phase(): ProjectPhase::Inicio
  snapshot(Project): array    // data-model §4, sin 'contact'
```

Precondiciones comunes de escritura (lanzan `DomainException` en español): proyecto `archivado`; solicitud de paso pendiente; para el acta, `current_phase ≠ Inicio`; versión desactualizada.

## 3. Auditoría (`AuditService::record`)

| Acción | `entity_type` | `old_values` / `new_values` |
|---|---|---|
| `project_charter.created` | `project_charter` | `null` / campos no vacíos + `status` |
| `project_charter.updated` | `project_charter` | Solo campos cambiados (anterior y nuevo) + `status` si cambió |
| `project_charter.approved` | `project_charter` | `{status}` / `{status, sponsor_name, decided_on, comment, charter_version}` |
| `project_charter.returned` | `project_charter` | `{status}` / `{status, sponsor_name, decided_on, comment, charter_version}` |
| `project_charter.approval_voided` | `project_charter` | `{status: aprobada}` / `{status: borrador}` |
| `project.preliminary_data_synced` | `project` | `{planned_budget, planned_start_date, planned_end_date}` anterior / nuevo |
| `stakeholder.created` | `stakeholder` | `null` / campos (con `contact` como `'[registrado]'` si viene) + `project_id` |
| `stakeholder.updated` | `stakeholder` | Diff; `contact` como `'[modificado]'` |
| `stakeholder.deleted` | `stakeholder` | Campos previos (sin `contact`) / `null` |
| `project.deliverable_synced` | `project` | `{template_id, completed}` / `{template_id, deliverable_name, phase, completed, source}` |
| `access.denied` *(existente)* | `project_charter` · `stakeholder` | Igual que en `002` |

## 4. Tests previstos (escritos antes de implementar)

| Archivo | Cubre |
|---|---|
| `tests/Unit/ProjectCharterServiceTest.php` | Completitud, estados, versión, anulación, copia al proyecto, precondiciones |
| `tests/Unit/StakeholderServiceTest.php` | Cuadrantes, estrategia sugerida, duplicados, sincronización del entregable |
| `tests/Unit/InitiationDeliverableSyncTest.php` | Las 3 condiciones, plantillas inactivas o ausentes, idempotencia |
| `tests/Unit/PhaseEngineServiceTest.php` *(ampliado)* | `syncManagedDeliverable`, rechazo manual de códigos gestionados, `artifacts` en la instantánea |
| `tests/Unit/ProjectPolicyTest.php` *(ampliado)* | `editCharter`, `recordSponsorDecision` |
| `tests/Feature/ProjectCharterTest.php` | Flujo HTTP del acta, decisión del sponsor, aislamiento y auditoría |
| `tests/Feature/StakeholderRegistryTest.php` | CRUD, matriz, aislamiento, bloqueo con solicitud pendiente |
| `tests/Feature/InitiationPhaseWorkflowTest.php` | De proyecto nuevo a `Planificación` sin marcado manual; acta en solo lectura después; panel PMO |
| `tests/Feature/InitiationMigrationTest.php` | Recalcular proyectos en `Inicio` con marcas manuales previas |
| `tests/Feature/InitiationDemoSeederTest.php` | Semilla de demostración local, idempotente y ausente en producción |
