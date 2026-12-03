---
description: "Lista de tareas ordenada para la implementación de portafolio de proyectos y motor de fases PMBOK 7"
---

# Tasks: Portafolio de proyectos y motor de fases

**Input**: Design documents from `/specs/003-portafolio-fases/`

**Prerequisites**: `plan.md`, `spec.md`, `research.md`, `data-model.md`, `contracts/http-portfolio-and-phases.md`, `contracts/phase-engine-and-audit.md`, `quickstart.md`

**Tests**: Tests are MANDATORY under Constitution Principle IV (Test-First / TDD). Write failing tests before implementing each user story, and target ≥ 80 % coverage on business logic (Services) and authorization rules (Policies).

**Organization**: Tasks are grouped by user story to enable independent implementation and testing of each story.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Can run in parallel (different files, no dependencies)
- **[Story]**: Which user story this task belongs to (e.g., US1, US2, US3, US4)
- Include exact file paths in descriptions

## Path Conventions

- Proyecto monolítico Laravel 13 en la raíz del repositorio: `app/`, `bootstrap/`, `database/`, `resources/`, `routes/`, `tests/`

---

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Preparar índices MongoDB, enums PMBOK 7 y modelos documentales base compatibles con `002-usuarios-roles`

- [X] T001 Crear las migraciones MongoDB en `database/migrations/2026_12_03_000005_extend_projects_indexes.php`, `database/migrations/2026_12_03_000006_create_phase_deliverable_templates_indexes.php` y `database/migrations/2026_12_03_000007_create_phase_transitions_indexes.php`, y actualizar `tests/Concerns/RefreshesMongoDatabase.php` para limpiar `phase_deliverable_templates` y `phase_transitions`
- [X] T002 [P] Implementar los cinco backed enums en `app/Enums/ProjectPhase.php`, `app/Enums/PerformanceDomain.php`, `app/Enums/ProjectStatus.php`, `app/Enums/PhaseTransitionStatus.php` y `app/Enums/PhaseTransitionType.php`
- [X] T003 [P] Actualizar `app/Models/Project.php` y `database/factories/ProjectFactory.php` implementando `Project.code`, `Project.name`, `Project.manager_id`, `Project.status`, `Project.current_phase`, `Project.summary`, `Project.planned_start_date`, `Project.planned_budget`, `Project.deliverable_states`, `Project.closed_phase_snapshots` y `Project.closed_at` según `specs/003-portafolio-fases/data-model.md`
- [X] T004 [P] Crear `app/Models/PhaseDeliverableTemplate.php` (implementando `PhaseDeliverableTemplate.code`, `PhaseDeliverableTemplate.phase`, `PhaseDeliverableTemplate.name`, `PhaseDeliverableTemplate.description`, `PhaseDeliverableTemplate.performance_domains`, `PhaseDeliverableTemplate.is_required`, `PhaseDeliverableTemplate.is_active` y `PhaseDeliverableTemplate.sort_order` según `specs/003-portafolio-fases/data-model.md`), `database/factories/PhaseDeliverableTemplateFactory.php`, y `app/Models/PhaseTransition.php` (implementando `PhaseTransition.project_id`, `PhaseTransition.transition_type`, `PhaseTransition.from_phase`, `PhaseTransition.to_phase`, `PhaseTransition.status`, `PhaseTransition.requested_by`, `PhaseTransition.requested_by_name`, `PhaseTransition.request_comment`, `PhaseTransition.requested_at`, `PhaseTransition.reviewed_by`, `PhaseTransition.reviewed_by_name`, `PhaseTransition.decision_comment` y `PhaseTransition.decided_at` según `specs/003-portafolio-fases/data-model.md` con bloqueo `LogicException` al modificar o eliminar transiciones resueltas)

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Semilla PMBOK 7, reglas de autorización, captura `403` y DTO compartido de progreso antes de las historias de usuario

**⚠️ CRITICAL**: Ninguna historia de usuario (`US1`–`US4`) debe iniciar hasta completar esta fase

- [X] T005 Implementar el seeder idempotente `database/seeders/PhaseDeliverableTemplateSeeder.php` (15 entregables semilla PMBOK 7 de `specs/003-portafolio-fases/data-model.md`) e invocarlo desde `database/seeders/DatabaseSeeder.php`
- [X] T006 [P] Ampliar `app/Policies/ProjectPolicy.php` (`update`, `manage` solo en estado activo, `reviewPhaseTransition`, `rollbackPhase`), crear `app/Policies/PhaseDeliverableTemplatePolicy.php` y registrarla en `app/Providers/AppServiceProvider.php` conforme a `specs/003-portafolio-fases/contracts/phase-engine-and-audit.md`
- [X] T007 [P] Actualizar el mapeo `access.denied` (`admin/proyectos*` y `admin/entregables*`) en `bootstrap/app.php` y añadir el enlace de navegación `Entregables PMBOK` para Superadmin en `resources/views/layouts/app.blade.php`
- [X] T008 Implementar `app/Rules/ActiveManagerRule.php` y el DTO `app/Support/PhaseReadiness.php`, y verificar `php artisan migrate:fresh --seed --force`, `./vendor/bin/pint --test` y `./vendor/bin/phpstan analyse --memory-limit=512M` dentro del contenedor `app`

**Checkpoint**: Base documental, catálogo semilla PMBOK 7 y reglas de autorización listas para `US1`–`US4`

---

## Phase 3: User Story 1 - Alta, edición y consulta filtrada del portafolio por el Superadmin (Priority: P1) 🎯 MVP

**Goal**: Permitir al Superadmin registrar proyectos, asignar o reasignar gerentes activos (`Administrador`), editar datos maestros y consultar todo el portafolio filtrado por fase, gerente, estado y búsqueda manteniendo el aislamiento estricto de `002`.

**Independent Test**: Crear dos proyectos desde `/admin/proyectos/crear` asignados a dos Administradores distintos, editar y reasignar uno desde `/admin/proyectos/{project}/editar`, filtrar en `/proyectos` por fase, gerente, estado y búsqueda, y verificar `403` + auditoría `access.denied` cuando un Administrador intenta crear o editar datos PMO (`tests/Unit/ProjectPolicyTest.php` + `tests/Feature/Admin/PortfolioManagementTest.php`).

### Tests for User Story 1 (MANDATORY — Test-First) ⚠️

> **NOTE: Write these tests FIRST, ensure they FAIL before implementation**

- [X] T009 [P] [US1] Ampliar `tests/Unit/ProjectPolicyTest.php` con pruebas para `update`, `manage` sobre proyecto archivado, `reviewPhaseTransition` y `rollbackPhase`
- [X] T010 [P] [US1] Escribir pruebas de integración del portafolio PMO (alta en fase `Inicio`, normalización/unicidad de `code`, validación `ActiveManagerRule`, edición, reasignación de gerente con cambio inmediato de aislamiento, filtros combinados en `/proyectos`, bloqueo de proyectos archivados y `403` + `access.denied` para Administrador) en `tests/Feature/Admin/PortfolioManagementTest.php`

### Implementation for User Story 1

- [X] T011 [P] [US1] Implementar `app/Http/Requests/Admin/StoreProjectRequest.php` y `app/Http/Requests/Admin/UpdateProjectRequest.php` según `specs/003-portafolio-fases/contracts/http-portfolio-and-phases.md`
- [X] T012 [US1] Implementar `app/Services/ProjectPortfolioService.php` (`create`, `update`, guarda de proyecto archivado y auditoría `project.created`, `project.updated`, `project.manager_reassigned` usando `AuditService`)
- [X] T013 [US1] Implementar `app/Http/Controllers/Admin/ProjectController.php`, ampliar los filtros (`search`, `phase`, `manager_id`, `status`) en `app/Http/Controllers/ProjectAccessController.php` y registrar `/admin/proyectos/*` en `routes/web.php`
- [X] T014 [US1] Consultar la skill `modern-web-guidance` (formularios y tablas) e implementar `resources/views/admin/projects/create.blade.php`, `resources/views/admin/projects/edit.blade.php` y actualizar `resources/views/projects/index.blade.php` en español WCAG 2.2 AA
- [X] T015 [US1] Compilar assets (`npm run build`) y ejecutar en verde `tests/Unit/ProjectPolicyTest.php`, `tests/Feature/Admin/PortfolioManagementTest.php` y `tests/Feature/ProjectIsolationTest.php` dentro de `app`

**Checkpoint**: User Story 1 (MVP de portafolio PMO) completa y verificable independientemente

---

## Phase 4: User Story 2 - Catálogo configurable de entregables obligatorios por fase según PMBOK 7 (Priority: P1)

**Goal**: Permitir al Superadmin gestionar el catálogo de entregables por fase (`Inicio`, `Planificación`, `Ejecución`, `Seguimiento y control`, `Cierre`), vinculando cada entregable con uno o más de los 8 dominios de desempeño PMBOK 7 y preservando las instantáneas de fases ya cerradas.

**Independent Test**: Verificar en `tests/Unit/DeliverableCatalogServiceTest.php` y `tests/Feature/Admin/PhaseDeliverableCatalogTest.php` el alta, edición, validación de al menos un dominio PMBOK 7, activación/desactivación con auditoría y el rechazo `403` + `access.denied` para Administrador en `/admin/entregables/*`.

### Tests for User Story 2 (MANDATORY — Test-First) ⚠️

> **NOTE: Write these tests FIRST, ensure they FAIL before implementation**

- [X] T016 [P] [US2] Escribir pruebas unitarias de `DeliverableCatalogService` (creación con código normalizado, actualización de dominios PMBOK 7/obligatoriedad, activación/desactivación y auditoría) y `PhaseDeliverableTemplatePolicy` en `tests/Unit/DeliverableCatalogServiceTest.php`
- [X] T017 [P] [US2] Escribir pruebas de integración de `/admin/entregables` (listado por fase, creación, validación de dominios PMBOK 7, edición, activación/desactivación y rechazo `403` + `access.denied` para Administrador) en `tests/Feature/Admin/PhaseDeliverableCatalogTest.php`

### Implementation for User Story 2

- [X] T018 [P] [US2] Implementar `app/Http/Requests/Admin/StoreDeliverableTemplateRequest.php` y `app/Http/Requests/Admin/UpdateDeliverableTemplateRequest.php` conforme a `specs/003-portafolio-fases/contracts/http-portfolio-and-phases.md`
- [X] T019 [US2] Implementar `app/Services/DeliverableCatalogService.php` (`create`, `update`, `toggleActive` y registro en `AuditService`)
- [X] T020 [US2] Implementar `app/Http/Controllers/Admin/PhaseDeliverableTemplateController.php` y registrar `/admin/entregables/*` en `routes/web.php`
- [X] T021 [US2] Consultar la skill `modern-web-guidance` (checkboxes accesibles y `<dialog>`) e implementar `resources/views/admin/deliverables/index.blade.php`, `resources/views/admin/deliverables/create.blade.php` y `resources/views/admin/deliverables/edit.blade.php`
- [X] T022 [US2] Compilar assets (`npm run build`) y ejecutar en verde `tests/Unit/DeliverableCatalogServiceTest.php` y `tests/Feature/Admin/PhaseDeliverableCatalogTest.php` dentro de `app`

**Checkpoint**: User Stories 1 y 2 completas y verificables independientemente

---

## Phase 5: User Story 3 - Motor secuencial de fases, verificación de entregables y aprobación formal de paso (Priority: P1)

**Goal**: Garantizar que todo proyecto recorra en orden estricto las 5 fases PMBOK 7 sin saltos, bloqueando solicitudes de paso si faltan entregables obligatorios activos, registrando fecha/responsable/comentario en aprobaciones/rechazos/retrocesos excepcionales, congelando snapshots al cerrar cada fase y archivando el proyecto en solo lectura al aprobar `Cierre`.

**Independent Test**: En `tests/Unit/PhaseEngineServiceTest.php` y `tests/Feature/PhaseEngineWorkflowTest.php`, validar bloqueo con entregables pendientes, impacto de añadir un nuevo entregable obligatorio al catálogo sobre fases abiertas sin alterar fases ya cerradas, envío de solicitud, rechazo con motivo, aprobación y avance consecutivo, retroceso excepcional con justificación obligatoria, archivo en solo lectura al aprobar `Cierre` y aislamiento estricto de roles.

### Tests for User Story 3 (MANDATORY — Test-First) ⚠️

> **NOTE: Write these tests FIRST, ensure they FAIL before implementation**

- [X] T023 [P] [US3] Escribir pruebas unitarias de `PhaseEngineService` (evaluación de `PhaseReadiness`, bloqueo ante faltantes, bloqueo de edición con solicitud pendiente, rechazo, avance consecutivo con snapshot congelado, preservación ante cambios de catálogo en fases cerradas, retroceso excepcional, bloqueo al retroceder desde `Inicio`, cierre final archivado e inmutabilidad `LogicException` en `PhaseTransition`) en `tests/Unit/PhaseEngineServiceTest.php`
- [X] T024 [P] [US3] Escribir pruebas de integración del flujo completo de fases y aislamiento (`PATCH /proyectos/{project}/entregables/{template}`, `POST /proyectos/{project}/transiciones`, `aprobar`, `rechazar`, rechazo `404` por transición ajena al proyecto, `retroceder`, cierre en solo lectura y `403` + `access.denied` en cruces entre Administrador y Superadmin) en `tests/Feature/PhaseEngineWorkflowTest.php` y ampliar `tests/Feature/ProjectIsolationTest.php`

### Implementation for User Story 3

- [X] T025 [P] [US3] Implementar los Form Requests `app/Http/Requests/ToggleProjectDeliverableRequest.php`, `app/Http/Requests/RequestPhaseTransitionRequest.php`, `app/Http/Requests/ReviewPhaseTransitionRequest.php` y `app/Http/Requests/RollbackPhaseRequest.php`
- [X] T026 [US3] Implementar `app/Services/PhaseEngineService.php` conforme a `specs/003-portafolio-fases/contracts/phase-engine-and-audit.md` (depende de T008)
- [X] T027 [US3] Implementar `app/Http/Controllers/ProjectPhaseController.php`, inyectar `PhaseEngineService` en `app/Http/Controllers/ProjectAccessController.php` (`show`) y registrar las rutas `/proyectos/{project}/entregables/*` y `/proyectos/{project}/transiciones/*` en `routes/web.php`
- [X] T028 [US3] Actualizar `resources/views/projects/show.blade.php` para que el gerente marque entregables con nota de evidencia y envíe solicitudes de paso, y el Superadmin apruebe/rechace solicitudes o ejecute retrocesos excepcionales con confirmación `<dialog>`
- [X] T029 [US3] Ejecutar en verde `tests/Unit/PhaseEngineServiceTest.php`, `tests/Feature/PhaseEngineWorkflowTest.php` y `tests/Feature/ProjectIsolationTest.php` dentro de `app`

**Checkpoint**: Motor completo de portafolio y fases verificado extremo a extremo y reutilizable para `004`–`009`

---

## Phase 6: User Story 4 - Indicador guiado de progreso del ciclo de vida y visibilidad de pendientes (Priority: P2)

**Goal**: Exponer permanentemente en la ficha de proyecto un indicador ordenado accesible de las 5 fases (`aria-current="step"`), el conteo de entregables obligatorios, la lista explícita de faltantes para avanzar, el historial cronológico de transiciones y estados vacíos explicativos.

**Independent Test**: En `tests/Feature/PhaseProgressIndicatorTest.php`, renderizar la ficha de proyecto en fase inicial con pendientes, con solicitud pendiente, tras un rechazo con motivo, tras avanzar a `Planificación` con snapshot previo y en estado `Archivado`, validando presencia del stepper ordenado, textos de pendientes, historial cronológico y estado vacío.

### Tests for User Story 4 (MANDATORY — Test-First) ⚠️

> **NOTE: Write these tests FIRST, ensure they FAIL before implementation**

- [X] T030 [US4] Escribir pruebas de integración del indicador de progreso, lista de pendientes, historial cronológico de aprobaciones/rechazos y estado vacío en `tests/Feature/PhaseProgressIndicatorTest.php`

### Implementation for User Story 4

- [X] T031 [US4] Consultar la skill `modern-web-guidance` e implementar el parcial reutilizable `resources/views/projects/partials/phase-stepper.blade.php`, completar la sección de historial de fases/pendientes en `resources/views/projects/show.blade.php` y enlazar accesos rápidos desde `app/Http/Controllers/DashboardController.php` en `resources/views/dashboard.blade.php`
- [X] T032 [US4] Ajustar soporte de diálogos con formularios/comentarios en `resources/js/app.js` y estilos accesibles en `resources/css/app.css` si el flujo de rechazo o retroceso lo requiere
- [X] T033 [US4] Compilar assets (`npm run build`) y ejecutar en verde `tests/Feature/PhaseProgressIndicatorTest.php` dentro de `app`

**Checkpoint**: Todas las historias (`US1`–`US4`) implementadas y verificadas de manera independiente

---

## Phase 7: Polish & Cross-Cutting Concerns

**Purpose**: Documentación actualizada, auditoría integral de calidad (`>= 80 %`) y verificación punta a punta WCAG 2.2 AA

- [X] T034 [P] Actualizar `README.md` y `CLAUDE.md` con las nuevas rutas (`/admin/proyectos/*`, `/admin/entregables/*`, `/proyectos/*`), el catálogo semilla PMBOK 7 (`PhaseDeliverableTemplateSeeder`) y la estructura de `003-portafolio-fases`
- [X] T035 Ejecutar la batería completa de calidad (`npm run build`, `./vendor/bin/pint --test`, `./vendor/bin/phpstan analyse --memory-limit=512M`, `./vendor/bin/pest --coverage --min=80 --coverage-clover=build/logs/clover.xml --log-junit=build/logs/junit.xml` y `node --test .github/scripts/format-pr-comment.test.mjs`) verificando cobertura `>= 80 %` en cada `Service` y `Policy`
- [X] T036 Ejecutar la validación integral de `specs/003-portafolio-fases/quickstart.md` (migraciones + doble seed idempotente, Escenarios 1–4 y verificación automatizada estructural WCAG 2.2 AA en todas las vistas renderizadas)

---

## Dependencies & Execution Order

### Phase Dependencies

- **Phase 1 (Setup)**: Sin dependencias externas — parte de `main` fusionado tras `002-usuarios-roles`.
- **Phase 2 (Foundational)**: Depende de Phase 1 (`T001`–`T004`) — bloquea `US1`–`US4`.
- **Phase 3 (`US1` — P1 🎯 MVP)**: Depende de Phase 2. Habilita alta y gestión del portafolio para crear/editar proyectos reales.
- **Phase 4 (`US2` — P1)**: Depende de Phase 2 (`PhaseDeliverableTemplate`, `PhaseDeliverableTemplatePolicy`). Puede ejecutarse en paralelo con `US1`.
- **Phase 5 (`US3` — P1)**: Depende de Phase 2 (`PhaseReadiness`, `ProjectPolicy`) y aprovecha los proyectos y catálogo de `US1` y `US2`.
- **Phase 6 (`US4` — P2)**: Depende de `US3` (`PhaseReadiness`, historial `PhaseTransition`, vista `projects/show.blade.php`).
- **Phase 7 (Polish)**: Depende de `US1`–`US4` completadas.

### Within Each User Story

1. Tests unitarios y de integración escritos y verificados en **RED** antes de implementar.
2. Form Requests / Rules antes o junto con Services.
3. Services antes de Controllers.
4. Controllers y rutas antes de vistas Blade y assets Vite (`npm run build`).
5. Verificación Pint + Larastan + Pest en verde antes de pasar al siguiente bloque.

### Parallel Opportunities

- **Phase 1**: `T002`, `T003` y `T004` modifican archivos distintos y pueden implementarse en paralelo tras `T001`.
- **Phase 2**: `T006` y `T007` pueden implementarse en paralelo junto con `T005`.
- **Por historia (`US1`, `US2`, `US3`)**: las parejas de test (`T009`/`T010`, `T016`/`T017`, `T023`/`T024`) y Form Requests (`T011`, `T018`, `T025`) pueden crearse en paralelo.

---

## Parallel Example: User Story 1 & User Story 3

```bash
# Lanzar pruebas Test-First de US1 en paralelo:
Task: "Ampliar tests/Unit/ProjectPolicyTest.php (T009)"
Task: "Crear tests/Feature/Admin/PortfolioManagementTest.php (T010)"

# Lanzar pruebas Test-First de US3 en paralelo:
Task: "Crear tests/Unit/PhaseEngineServiceTest.php (T023)"
Task: "Crear tests/Feature/PhaseEngineWorkflowTest.php y ampliar ProjectIsolationTest.php (T024)"
```

---

## Implementation Strategy

### MVP First (Phase 1 + Phase 2 + User Story 1)

1. Completar Phases 1 y 2 (`T001`–`T008`: índices MongoDB, enums PMBOK 7, modelos, seeder de 15 entregables, policies y DTO).
2. Completar Phase 3 (`US1`, `T009`–`T015`): el Superadmin ya puede crear, editar, reasignar y filtrar proyectos en `/proyectos` y `/admin/proyectos/*` respetando el aislamiento de `002`.
3. Validar de forma independiente antes de continuar con `US2`–`US4`.

### Incremental Delivery

1. `Phase 1–2` → Infraestructura documental y catálogo base listos.
2. `US1` (`T009`–`T015`) → Portafolio gestionado y filtrable (**MVP**).
3. `US2` (`T016`–`T022`) → Catálogo configurable de entregables por fase y dominios PMBOK 7.
4. `US3` (`T023`–`T029`) → Motor secuencial de fases, aprobaciones, snapshots congelados y cierre en solo lectura.
5. `US4` (`T030`–`T033`) → Stepper accesible y trazabilidad visual de pendientes/historial.
6. `Phase 7` (`T034`–`T036`) → Documentación, cobertura `>= 80 %`, quickstart y verificación WCAG 2.2 AA.
