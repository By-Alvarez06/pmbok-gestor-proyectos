---

description: "Lista de tareas de la spec 004-fase-inicio"
---

# Tasks: Fase de Inicio

**Input**: Design documents from `/specs/004-fase-inicio/`

**Prerequisites**: [plan.md](plan.md), [spec.md](spec.md), [research.md](research.md), [data-model.md](data-model.md), [contracts/](contracts/), [quickstart.md](quickstart.md)

**Tests**: OBLIGATORIOS (Constitución, principio IV). Cada test se escribe primero y se comprueba que falla antes de implementar. Cobertura ≥ 80 % en `ProjectCharterService`, `StakeholderService`, `InitiationDeliverableSync`, `PhaseEngineService` y `ProjectPolicy`.

**Organization**: Tareas agrupadas por historia de usuario. Comandos de verificación: ver [quickstart.md §3](quickstart.md). Commits: uno por bloque lógico (fundación, cada historia, pulido), en español, `tipo(004): resumen`.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Puede hacerse en paralelo (archivos distintos, sin dependencias pendientes)
- **[Story]**: Historia de usuario (US1–US4)

---

## Phase 1: Setup

**Purpose**: Dejar el entorno listo; no hay dependencias nuevas que instalar.

- [ ] T001 Partir de `main` actualizado en la rama `004-fase-inicio`, levantar `docker compose up -d`, ejecutar `migrate:fresh --seed` y confirmar que la suite actual pasa en verde antes de tocar código (línea base)
- [ ] T002 Consultar la skill `modern-web-guidance` (formularios, tablas, diálogos, accesibilidad) y anotar en el PR las guías aplicadas a las vistas de esta spec

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Modelos, enums, índices, permisos y la ampliación del motor de fases que usan todas las historias.

**⚠️ CRITICAL**: Ninguna historia empieza hasta cerrar esta fase.

### Tests de la fundación (escribir primero) ⚠️

- [ ] T003 [P] Ampliar `tests/Unit/ProjectPolicyTest.php` con `editCharter` (gerente asignado, activo, fase `Inicio`; falla en otra fase, archivado, Superadmin u otro gerente) y `recordSponsorDecision` (solo Superadmin activo, proyecto activo en `Inicio`) según [contracts/services-and-audit.md §1](contracts/services-and-audit.md)
- [ ] T004 [P] Ampliar `tests/Unit/PhaseEngineServiceTest.php`: `syncManagedDeliverable` marca y desmarca, omite plantillas inactivas o ausentes o de otra fase, no audita si no hay cambio, audita `project.deliverable_synced`; `toggleDeliverable` rechaza los 3 códigos de `MANAGED_TEMPLATE_CODES`; `approveTransition` guarda `artifacts` de un contribuyente falso de la fase cerrada; `hasPendingTransition` es público
- [ ] T005 [P] Crear `tests/Unit/InitiationDeliverableSyncTest.php`: las 3 condiciones de [data-model.md §6](data-model.md), idempotencia, recálculo que descarta marcas manuales previas y omisión de proyectos fuera de `Inicio`

### Implementación de la fundación

- [ ] T006 [P] Crear enums `app/Enums/CharterStatus.php`, `CharterDecisionType.php`, `InfluenceLevel.php` y `StakeholderQuadrant.php` con `label()` en español, `values()` y `StakeholderQuadrant::from(power, interest)` + `suggestedStrategy()` según [data-model.md §5](data-model.md) y la tabla de cuadrantes de §3
- [ ] T007 [P] Crear migraciones de índices `database/migrations/2026_12_04_000008_create_project_charters_indexes.php` (`ProjectCharter.project_id` único, `ProjectCharter.status`) y `2026_12_04_000009_create_stakeholders_indexes.php` (`Stakeholder.project_id` + `Stakeholder.name`) según [data-model.md §2–§3](data-model.md)
- [ ] T008 [P] Crear `app/Models/ProjectCharter.php` (conexión `mongodb`, tabla `project_charters`, casts de `ProjectCharter.status`, `ProjectCharter.preliminary_start_date`, `ProjectCharter.preliminary_end_date`, `ProjectCharter.approved_at`; `ProjectCharter.decisions` como array nativo sin cast `array`; relación `project()`) y `database/factories/ProjectCharterFactory.php` con estados `draft()`, `ready()`, `approved()` usando `function () {}` según [data-model.md §2](data-model.md)
- [ ] T009 [P] Crear `app/Models/Stakeholder.php` (casts de `Stakeholder.power` y `Stakeholder.interest` a `InfluenceLevel`, accesor `quadrant()`, relación `project()`) y `database/factories/StakeholderFactory.php` según [data-model.md §3](data-model.md)
- [ ] T010 Ampliar `app/Models/Project.php` con `Project.planned_end_date` (fillable, cast `date`) y relaciones `charter()` (hasOne) y `stakeholders()` (hasMany) según [data-model.md §4](data-model.md)
- [ ] T011 Registrar `project_charters` y `stakeholders` en `tests/Concerns/RefreshesMongoDatabase.php`
- [ ] T012 Añadir `editCharter` y `recordSponsorDecision` a `app/Policies/ProjectPolicy.php` (hace pasar T003)
- [ ] T013 Crear `app/Contracts/PhaseSnapshotContributor.php` y declarar la etiqueta `phase.snapshot_contributors` en `app/Providers/AppServiceProvider.php` (la inyección en el constructor se hace en T014)
- [ ] T014 Ampliar `app/Services/PhaseEngineService.php`: constructor que recibe los contribuyentes etiquetados en T013, constante `MANAGED_TEMPLATE_CODES`, `syncManagedDeliverable()`, extracción del método privado que escribe `deliverable_states` (compartido con `toggleDeliverable`), rechazo de códigos gestionados en `toggleDeliverable`, `artifacts` de los contribuyentes en `approveTransition` y `hasPendingTransition` público (hace pasar T004)
- [ ] T015 Crear `app/Services/InitiationDeliverableSync.php` con `recalculate(Project, ?User, string $source, ?string $ip)` según [contracts/services-and-audit.md §2](contracts/services-and-audit.md) (hace pasar T005)
- [ ] T016 Añadir al `match` de `bootstrap/app.php`, antes de `proyectos*`, `proyectos/*/acta*` → `project_charter` y `proyectos/*/interesados*` → `stakeholder`

**Checkpoint**: Pint, Larastan y Pest en verde; la suite previa de la `003` sigue pasando. Commit `feat(004): base de modelos, permisos y entregables gestionados por el motor de fases`.

---

## Phase 3: User Story 1 - Elaboración del acta de constitución (Priority: P1) 🎯 MVP

**Goal**: El gerente asignado redacta el acta, la guarda como borrador o completa, y el entregable "Acta de constitución" se actualiza solo.

**Independent Test**: Escenarios 1–3 y 10 de [quickstart.md](quickstart.md).

### Tests for User Story 1 (MANDATORY — Test-First) ⚠️

- [ ] T017 [P] [US1] Crear `tests/Unit/ProjectCharterServiceTest.php` (parte de guardado): precarga desde el proyecto, cálculo de `ProjectCharter.status` (borrador / lista), `missingFields()` con etiquetas en español, conflicto de `ProjectCharter.version`, rechazo con proyecto archivado, fuera de `Inicio` o con solicitud pendiente, sincronización de `ini-acta-constitucion` y auditoría `project_charter.created` / `project_charter.updated` solo con campos cambiados
- [ ] T018 [P] [US1] Crear `tests/Feature/ProjectCharterTest.php` (parte de edición): `GET` y `PUT /proyectos/{project}/acta` como gerente asignado; `403` + `access.denied` (`entity_type = project_charter`) para otro gerente; Superadmin ve en solo lectura y recibe `403` al guardar; tras reasignar el proyecto, el nuevo gerente puede editar el acta y el anterior recibe `403`; validaciones de `ProjectCharter.preliminary_budget` y `ProjectCharter.preliminary_end_date`

### Implementation for User Story 1

- [ ] T019 [US1] Crear `app/Http/Requests/SaveProjectCharterRequest.php` con las reglas de [contracts/http-initiation.md §1](contracts/http-initiation.md) para `ProjectCharter.objective`, `ProjectCharter.success_criteria`, `ProjectCharter.business_case`, `ProjectCharter.high_level_scope`, `ProjectCharter.milestones`, `ProjectCharter.high_level_risks`, `ProjectCharter.preliminary_budget`, `ProjectCharter.preliminary_start_date`, `ProjectCharter.preliminary_end_date`, `ProjectCharter.sponsor_name`, `ProjectCharter.sponsor_title`, `ProjectCharter.assumptions`, `ProjectCharter.constraints` y `ProjectCharter.version` (data-model.md §2), autorizando con `editCharter`
- [ ] T020 [US1] Crear `app/Services/ProjectCharterService.php` con `save()`, `isComplete()` y `missingFields()`, fijando `ProjectCharter.created_by` y `ProjectCharter.updated_by` (data-model.md §2): actualización condicional por `ProjectCharter.version` (research R6), orden acta → `InitiationDeliverableSync::recalculate` → auditoría (hace pasar T017; `confirmVoidApproval` se completa en US3)
- [ ] T021 [US1] Crear `app/Http/Controllers/ProjectCharterController.php` con `show` y `update` (delgado; `DomainException` → `withErrors(['initiation' => …])`) y registrar `projects.charter.show` y `projects.charter.update` en `routes/web.php`
- [ ] T022 [US1] Crear `resources/views/projects/charter/show.blade.php`: `phase-stepper`, insignia de estado, resumen de campos obligatorios faltantes, formulario con `<label for>` y `aria-describedby`, campo oculto `version`, modo solo lectura cuando no hay permiso (hace pasar T018)
- [ ] T023 [US1] Añadir en `resources/views/projects/show.blade.php` el enlace "Acta de constitución" con su estado

**Checkpoint**: US1 funcional sola. Commit `feat(004): acta de constitución del proyecto`.

---

## Phase 4: User Story 2 - Registro de interesados y matriz de poder e interés (Priority: P1)

**Goal**: El gerente registra interesados, los ve en la matriz 2×2 y en la tabla accesible, y el entregable "Registro de interesados" se actualiza solo.

**Independent Test**: Escenario 5 de [quickstart.md](quickstart.md) más eliminar al último interesado en `Inicio` (el entregable vuelve a pendiente).

### Tests for User Story 2 (MANDATORY — Test-First) ⚠️

- [ ] T024 [P] [US2] Crear `tests/Unit/StakeholderServiceTest.php`: los 4 cuadrantes, estrategia sugerida cuando `Stakeholder.engagement_strategy` llega vacía, `findDuplicate()` sin distinguir mayúsculas ni espacios, sincronización de `ini-registro-interesados` al crear el primero y al borrar el último, edición permitida fuera de `Inicio` sin sincronizar, rechazo con archivado o solicitud pendiente, auditoría `stakeholder.*` con `Stakeholder.contact` enmascarado
- [ ] T025 [P] [US2] Crear `tests/Feature/StakeholderRegistryTest.php`: CRUD HTTP como gerente, estado vacío, aviso de duplicado y `confirm_duplicate`, `404` con `{stakeholder}` de otro proyecto, `403` + `access.denied` (`entity_type = stakeholder`) para otro gerente, Superadmin en solo lectura

### Implementation for User Story 2

- [ ] T026 [US2] Crear `app/Http/Requests/StakeholderRequest.php` con reglas para `Stakeholder.name`, `Stakeholder.role`, `Stakeholder.organization`, `Stakeholder.contact`, `Stakeholder.power`, `Stakeholder.interest`, `Stakeholder.engagement_strategy` y `Stakeholder.notes` (data-model.md §3), más el aviso de duplicado de research R11, autorizando con `manage`
- [ ] T027 [US2] Crear `app/Services/StakeholderService.php` con `create`, `update`, `delete` y `findDuplicate`, fijando `Stakeholder.created_by` y `Stakeholder.updated_by` (data-model.md §3), según [contracts/services-and-audit.md §2](contracts/services-and-audit.md) (hace pasar T024)
- [ ] T028 [US2] Crear `app/Http/Controllers/StakeholderController.php` (`index`, `create`, `store`, `edit`, `update`, `destroy`, comprobando que el interesado pertenece al proyecto) y registrar las 6 rutas `projects.stakeholders.*` en `routes/web.php`
- [ ] T029 [P] [US2] Crear `resources/views/projects/stakeholders/index.blade.php`: `phase-stepper`, matriz 2×2 con `<section aria-labelledby>` por cuadrante (texto e icono, no solo color), tabla con `<caption>` y `<th scope="col">`, estado vacío y `<dialog>` de confirmación para eliminar
- [ ] T030 [P] [US2] Crear `resources/views/projects/stakeholders/_form.blade.php`, `create.blade.php` y `edit.blade.php` con la estrategia sugerida visible y la casilla "Registrar de todos modos" cuando hay posible duplicado (hace pasar T025)
- [ ] T031 [US2] Añadir en `resources/views/projects/show.blade.php` el enlace "Interesados" con el número registrado

**Checkpoint**: US1 y US2 funcionan por separado. Commit `feat(004): registro de interesados y matriz de poder e interés`.

---

## Phase 5: User Story 3 - Aprobación del acta por el sponsor (Priority: P1)

**Goal**: El Superadmin registra la aprobación o devolución del sponsor; el acta aprobada se bloquea, copia sus datos al proyecto y el panel PMO lista las actas pendientes.

**Independent Test**: Escenarios 6–9 de [quickstart.md](quickstart.md).

**Depends on**: US1 (necesita un acta "Lista para aprobación").

### Tests for User Story 3 (MANDATORY — Test-First) ⚠️

- [ ] T032 [P] [US3] Ampliar `tests/Unit/ProjectCharterServiceTest.php` (parte de decisión): aprobar y devolver solo desde `lista_para_aprobacion`, versión desactualizada rechazada, `ProjectCharter.decisions` solo de añadido, copia de `ProjectCharter.preliminary_budget` / fechas a `Project.planned_budget`, `Project.planned_start_date` y `Project.planned_end_date` con auditoría `project.preliminary_data_synced`, anulación al editar un acta aprobada solo con `confirmVoidApproval` (decisión `anulada`, sin revertir datos del proyecto), sincronización de `ini-aprobacion-sponsor`, y `decide()` rechazado mientras haya una solicitud de paso pendiente (FR-019)
- [ ] T033 [P] [US3] Ampliar `tests/Feature/ProjectCharterTest.php` (parte de decisión) y crear el caso del panel: `POST /proyectos/{project}/acta/decision` como Superadmin; `403` para cualquier Administrador; `decided_on` futura rechazada; `/panel` muestra contador y enlaces de actas listas y estado vacío con cero

### Implementation for User Story 3

- [ ] T034 [US3] Crear `app/Http/Requests/RecordSponsorDecisionRequest.php` con reglas para `decision`, `version` y los campos de `ProjectCharter.decisions[]` (`sponsor_name`, `decided_on`, `comment`; data-model.md §2.1), autorizando con `recordSponsorDecision`
- [ ] T035 [US3] Completar `app/Services/ProjectCharterService.php` con `decide()` y la rama `confirmVoidApproval` de `save()`, añadiendo a `ProjectCharter.decisions` elementos con `ProjectCharter.decisions[].type`, `ProjectCharter.decisions[].charter_version`, `ProjectCharter.decisions[].recorded_by`, `ProjectCharter.decisions[].recorded_by_name` y `ProjectCharter.decisions[].recorded_at` (data-model.md §2.1) y fijando `ProjectCharter.approved_at` (hace pasar T032)
- [ ] T036 [US3] Añadir `decide` a `app/Http/Controllers/ProjectCharterController.php` y la ruta `projects.charter.decide` en `routes/web.php`
- [ ] T037 [US3] Ampliar `resources/views/projects/charter/show.blade.php` con el formulario de decisión (solo Superadmin y acta lista), el historial de decisiones, el motivo de la última devolución visible para el gerente y el `<dialog>` de anulación al editar un acta aprobada
- [ ] T038 [US3] Ampliar `app/Http/Controllers/DashboardController.php` y `resources/views/dashboard.blade.php` con el contador y la lista de actas `lista_para_aprobacion` (consulta por `ProjectCharter.status`) (hace pasar T033)

**Checkpoint**: Ciclo completo del acta. Commit `feat(004): aprobación del acta por el sponsor y panel de la PMO`.

---

## Phase 6: User Story 4 - Fase de Inicio completa y paso a Planificación (Priority: P2)

**Goal**: Los 3 entregables se ven como gestionados, el paso a Planificación congela acta e interesados y los proyectos existentes se recalculan.

**Independent Test**: Escenarios 4, 11–13 de [quickstart.md](quickstart.md) y `migrate:fresh --seed` en local con los 3 proyectos de demostración.

**Depends on**: US1, US2 y US3.

### Tests for User Story 4 (MANDATORY — Test-First) ⚠️

- [ ] T039 [P] [US4] Crear `tests/Feature/InitiationPhaseWorkflowTest.php`: de proyecto nuevo a `Planificación` sin marcado manual; `PATCH` manual de un código gestionado rechazado; bloqueo de acta e interesados con solicitud pendiente; acta en solo lectura e interesados editables tras el paso; instantánea `closed_phase_snapshots.inicio.artifacts` sin `Stakeholder.contact`; tras un retroceso excepcional de `Planificación` a `Inicio` el acta vuelve a ser editable y conserva su aprobación hasta que se modifique; proyecto archivado bloquea todo
- [ ] T040 [P] [US4] Crear `tests/Feature/InitiationMigrationTest.php`: proyecto en `Inicio` con las 3 marcas manuales y sin acta queda con los 3 pendientes tras ejecutar la migración; proyecto en `Planificación` intacto; ejecución repetida idempotente

### Implementation for User Story 4

- [ ] T041 [US4] Crear `app/Services/InitiationSnapshot.php` (implementa `PhaseSnapshotContributor`, forma de [data-model.md §4](data-model.md)) y etiquetarlo en `app/Providers/AppServiceProvider.php`
- [ ] T042 [US4] Crear la migración de datos `database/migrations/2026_12_04_000010_recalculate_initiation_deliverables.php` que llama a `InitiationDeliverableSync::recalculate(…, source: 'migracion_004')` para proyectos activos en `Inicio` (hace pasar T040)
- [ ] T043 [US4] Ajustar `resources/views/projects/show.blade.php`: los entregables gestionados muestran "Se actualiza automáticamente" con enlace al acta o a interesados en lugar del formulario; mostrar `Project.planned_end_date`; resumen de `artifacts` en la instantánea de Inicio (hace pasar T039)

- [ ] T044 [P] [US4] Crear `tests/Feature/InitiationDemoSeederTest.php`: en entorno local `DatabaseSeeder` crea 2 gerentes y 3 proyectos del gerente A en `Inicio` (sin acta, con acta lista, con acta aprobada) con sus entregables coherentes; ejecutarlo dos veces no duplica datos; en `production` no se ejecuta
- [ ] T045 [US4] Crear `database/seeders/InitiationDemoSeeder.php` (idempotente, usa los servicios de la spec para que entregables y auditoría queden coherentes), llamarlo desde `database/seeders/DatabaseSeeder.php` solo en entorno local y añadir `SEED_DEMO_PASSWORD` a `.env.example` (hace pasar T044)

**Checkpoint**: Todas las historias funcionan y la spec es demostrable con datos semilla. Commit `feat(004): cierre de Inicio con instantánea, recálculo de proyectos existentes y semilla de demostración`.

---

## Phase 7: Polish & Cross-Cutting Concerns

- [ ] T046 [P] Revisión WCAG 2.2 AA manual de las pantallas nuevas (teclado, foco visible, contraste, lector de pantalla en la matriz) y corrección de lo encontrado
- [ ] T047 [P] Actualizar `CLAUDE.md` (estado de la `004`, colecciones nuevas, punto de extensión `syncManagedDeliverable` y `PhaseSnapshotContributor`) y `README.md` (tabla de specs y rutas nuevas)
- [ ] T048 Recorrer los 13 escenarios de [quickstart.md](quickstart.md) en local
- [ ] T049 Ejecutar Pint, Larastan y Pest con `--min=80` y confirmar cobertura ≥ 80 % por clase en los servicios y la Policy tocados; abrir el PR y verificar el comentario automático y el Quality Gate

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (1)** → **Foundational (2)** → historias.
- **US1 (3)** y **US2 (4)**: independientes entre sí; ambas solo dependen de la fundación.
- **US3 (5)**: depende de US1.
- **US4 (6)**: depende de US1, US2 y US3.
- **Polish (7)**: al final.

### Within Each User Story

- Tests primero (deben fallar) → Form Request → Service → Controller y rutas → vistas.
- Un commit por fase cerrada en verde.

### Parallel Opportunities

- Fundación: T003–T005 (tests) en paralelo; T006–T009 en paralelo; T010–T016 en serie (comparten `Project`, `PhaseEngineService` y el provider).
- US1 y US2 pueden avanzar a la vez (archivos disjuntos salvo `routes/web.php` y `projects/show.blade.php`, que se editan al final de cada una).
- Dentro de US2: T029 y T030 en paralelo.

---

## Parallel Example: User Story 2

```bash
# Tests a la vez:
Task: "T024 tests/Unit/StakeholderServiceTest.php"
Task: "T025 tests/Feature/StakeholderRegistryTest.php"

# Vistas a la vez, tras T028:
Task: "T029 resources/views/projects/stakeholders/index.blade.php"
Task: "T030 resources/views/projects/stakeholders/_form.blade.php, create.blade.php, edit.blade.php"
```

---

## Implementation Strategy

### MVP First

1. Setup + Fundación.
2. US1 (acta) → validar escenarios 1–3 y 10 → primer incremento demostrable.

### Incremental Delivery

1. US2 (interesados) → demostrable por sí sola.
2. US3 (sponsor y panel) → ciclo completo del acta.
3. US4 (paso a Planificación y migración) → Inicio cerrado de punta a punta.
4. Pulido y PR único `004-fase-inicio` contra `main`.

### Recomendación previa

Corregir antes, en un PR aparte, las solicitudes de paso duplicadas de la `003` (research R7), porque US3 y US4 dependen de que el bloqueo por solicitud pendiente se libere correctamente.
