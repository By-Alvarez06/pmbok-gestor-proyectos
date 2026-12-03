# Contract: Autorización, Motor de Fases y Auditoría

**Feature**: `003-portafolio-fases`

## 1. Matrices de autorización (`Policies`)

### 1.1 `App\Policies\ProjectPolicy` (ampliación compatible de `002`)

| Habilidad | Superadmin activo | Administrador asignado (proyecto activo) | Administrador no asignado | Usuario inactivo / Proyecto `archivado` |
|---|---|---|---|---|
| `viewAny` | `true` | `true` | `true` (solo ve los suyos) | `false` (inactivo) |
| `view` | `true` | `true` | `false` (`403`) | `false` (inactivo); `true` en lectura si `archivado` y tiene vista |
| `create` | `true` | `false` (`403`) | `false` (`403`) | `false` |
| `update` *(datos maestros PMO)* | `true` si proyecto `activo` | `false` (`403`) | `false` (`403`) | `false` si `archivado` o inactivo |
| `manage` *(resumen, entregables, solicitar paso)* | `false` (`403`, consulta en solo lectura) | `true` si proyecto `activo` | `false` (`403`) | `false` si `archivado` o inactivo |
| `reviewPhaseTransition` *(aprobar / rechazar paso)* | `true` si proyecto `activo` | `false` (`403`) | `false` (`403`) | `false` |
| `rollbackPhase` *(retroceso excepcional)* | `true` si proyecto `activo` y `current_phase !== inicio` | `false` (`403`) | `false` (`403`) | `false` |

### 1.2 `App\Policies\PhaseDeliverableTemplatePolicy`

| Habilidad | Superadmin activo | Administrador | Usuario inactivo |
|---|---|---|---|
| `viewAny`, `create`, `update`, `toggleActive` | `true` | `false` (`403`) | `false` (`403`) |

---

## 2. Contratos de Services y DTOs

### 2.1 `App\Support\PhaseReadiness` (Value Object `readonly`)
Propiedades expuestas a controladores y vistas:
- `ProjectPhase $currentPhase`
- `ProjectStatus $projectStatus`
- `int $requiredTotal`
- `int $requiredCompleted`
- `array $deliverables` (lista de elementos con `PhaseDeliverableTemplate`, `bool $completed`, `?string $evidenceNote`, `?string $completedAt`, `?string $completedByName`)
- `array $missingRequired` (subconjunto obligatorio activo pendiente)
- `?PhaseTransition $pendingTransition`
- `?PhaseTransition $latestRejectedTransition`
- `bool $canRequestAdvance` (`$projectStatus === Activo && $pendingTransition === null && count($missingRequired) === 0`)
- `array $phasesSummary` (las 5 fases ordenadas con estado `completed | current | pending`, enlace a snapshot cerrado si existe)

### 2.2 `App\Services\ProjectPortfolioService`
- `create(User $actor, array $data, ?string $ipAddress = null): Project`
- `update(User $actor, Project $project, array $data, ?string $ipAddress = null): Project` *(lanza `DomainException` si el proyecto está archivado o si el gerente destino no es un `Administrador` activo)*

### 2.3 `App\Services\DeliverableCatalogService`
- `create(User $actor, array $data, ?string $ipAddress = null): PhaseDeliverableTemplate`
- `update(User $actor, PhaseDeliverableTemplate $template, array $data, ?string $ipAddress = null): PhaseDeliverableTemplate`
- `toggleActive(User $actor, PhaseDeliverableTemplate $template, ?string $ipAddress = null): PhaseDeliverableTemplate`

### 2.4 `App\Services\PhaseEngineService`
- `evaluate(Project $project): PhaseReadiness`
- `toggleDeliverable(User $actor, Project $project, PhaseDeliverableTemplate $template, bool $completed, ?string $evidenceNote = null, ?string $ipAddress = null): Project` *(lanza `DomainException` si proyecto archivado, plantilla inactiva o de otra fase, o existe solicitud pendiente)*
- `requestTransition(User $actor, Project $project, string $comment, ?string $ipAddress = null): PhaseTransition` *(lanza `DomainException` si hay entregables obligatorios pendientes, si existe solicitud pendiente o proyecto archivado)*
- `approveTransition(User $actor, PhaseTransition $transition, string $comment, ?string $ipAddress = null): PhaseTransition` *(en controlador verifica primero `$transition->project_id === (string) $project->getKey()` → `404`; el servicio valida estado `pendiente`, proyecto `activo` y secuencia exacta; promueve fase o archiva si es `cierre_final`, guarda `closed_phase_snapshots`)*
- `rejectTransition(User $actor, PhaseTransition $transition, string $comment, ?string $ipAddress = null): PhaseTransition` *(en controlador verifica primero `$transition->project_id === (string) $project->getKey()` → `404`; marca `rechazada` manteniendo `current_phase`)*
- `rollbackPhase(User $actor, Project $project, string $comment, ?string $ipAddress = null): PhaseTransition` *(retrocede exactamente a `current_phase->previous()` si proyecto `activo` y no hay solicitud pendiente, registra `PhaseTransition` con tipo `retroceso` y estado `aprobada`)*

---

## 3. Catálogo de acciones de auditoría nuevas (`AuditService`)

| Acción | `entity_type` | Campos clave registrados (`old_values` / `new_values`) |
|---|---|---|
| `project.created` | `project` | `code`, `name`, `manager_id`, `current_phase`, `status` |
| `project.updated` | `project` | Campos modificados (`code`, `name`, `summary`, fechas/presupuesto) |
| `project.manager_reassigned` | `project` | `manager_id` anterior/nuevo y nombre del gerente |
| `deliverable_template.created` | `deliverable_template` | `code`, `phase`, `name`, `is_required`, `performance_domains`, `is_active` |
| `deliverable_template.updated` | `deliverable_template` | Cambios de definición, obligatoriedad o dominios PMBOK 7 |
| `deliverable_template.activated` / `deactivated` | `deliverable_template` | `is_active` anterior/nuevo |
| `project.deliverable_updated` | `project` | `template_id`, `deliverable_name`, `phase`, `completed`, `evidence_note` |
| `phase_transition.requested` | `phase_transition` | `project_id`, `from_phase`, `to_phase`, `transition_type`, `request_comment` |
| `phase_transition.approved` | `phase_transition` | `project_id`, `from_phase`, `to_phase`, `status`, `decision_comment` |
| `phase_transition.rejected` | `phase_transition` | `project_id`, `from_phase`, `to_phase`, `status`, `decision_comment` |
| `phase_transition.rolled_back` | `phase_transition` | `project_id`, `from_phase`, `to_phase`, `decision_comment` |
| `access.denied` | `project` / `deliverable_template` | `path`, `method`, `reason` (`bootstrap/app.php` añade `admin/proyectos*` → `'project'` y `admin/entregables*` → `'deliverable_template'`) |
