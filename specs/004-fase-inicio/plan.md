# Implementation Plan: Fase de Inicio

**Branch**: `004-fase-inicio` | **Date**: `2026-12-03` | **Spec**: [spec.md](spec.md)

**Input**: Feature specification from `/specs/004-fase-inicio/spec.md`

## Summary

Implementar la fase de **Inicio** del PMBOK 7 sobre el motor de fases de la `003`: (1) acta de constitución por proyecto con estados `borrador` → `lista_para_aprobacion` → `aprobada`, bloqueo optimista por versión y copia del presupuesto y las fechas al proyecto al aprobarse; (2) registro de interesados con poder e interés `Alto/Bajo`, matriz 2×2 derivada y tabla accesible; (3) decisión del sponsor registrada por el Superadmin (aprobar o devolver), con historial embebido y contador en el panel PMO; y (4) sincronización automática de los 3 entregables semilla de Inicio mediante un nuevo `PhaseEngineService::syncManagedDeliverable()`, instantánea de acta e interesados al aprobar el paso a Planificación y migración que recalcula los proyectos ya en Inicio. Decisiones en [research.md](research.md).

## Technical Context

**Language/Version**: PHP 8.4 (Laravel 13) + Node.js 22 (Vite + Tailwind CSS v4)

**Primary Dependencies**: `laravel/framework:^13.0`, `mongodb/laravel-mongodb:^5.12`, Tailwind CSS v4. Sin dependencias nuevas (la matriz se dibuja con CSS, sin librería de gráficos).

**Storage**: MongoDB 8.0. Nuevas colecciones `project_charters` y `stakeholders`; `projects` gana `planned_end_date` y `closed_phase_snapshots.inicio.artifacts`. Ver [data-model.md](data-model.md).

**Testing**: Pest + PCOV (`>= 80 %` en Services y Policies), Laravel Pint, Larastan nivel 6 (`--memory-limit=512M`).

**Target Platform**: Contenedores Docker existentes (`pmbok-app`, `pmbok-web`, `pmbok-mongodb`).

**Project Type**: Aplicación web monolítica MVC en Laravel 13.

**Performance Goals**: Pantalla del acta en 2 consultas (proyecto + acta); interesados en 2 consultas sin N+1; contador del panel con una consulta indexada por `status`.

**Constraints**: Español, responsive, WCAG 2.2 AA, Test-First, MVC simple, sin transacciones multi-documento (consistencia por actualización condicional y orden de escrituras).

**Scale/Scope**: Un acta y decenas de interesados por proyecto; 4 historias, 23 requisitos funcionales, 2 colecciones nuevas, 2 controladores, 3 servicios nuevos, 1 servicio ampliado.

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| Principio | Evaluación (pre y post diseño) | Estado |
|---|---|---|
| **I. PMBOK 7 y flujo estricto por fases** | Acta e interesados ligados a los dominios *Enfoque de desarrollo y ciclo de vida* e *Interesados* vía las plantillas semilla. Los 3 entregables de Inicio dejan de marcarse a mano y se derivan de artefactos reales; el paso a Planificación sigue exigiendo aprobación registrada (`003`). | PASA |
| **II. Aislamiento y mínimo privilegio** | `ProjectPolicy::editCharter` y `recordSponsorDecision` nuevos; `view`/`manage` reutilizados; `{stakeholder}` validado contra `{project}` (404). Tests de aislamiento en `ProjectCharterTest` y `StakeholderRegistryTest`. | PASA |
| **III. Trazabilidad e inmutabilidad** | 10 acciones de auditoría nuevas ([contracts/services-and-audit.md](contracts/services-and-audit.md)); historial de decisiones solo de añadido; acta en solo lectura fuera de Inicio; instantánea congelada de acta e interesados al cerrar la fase. | PASA |
| **IV. Test-First** | Tests unitarios y de integración listados en el contrato de servicios, escritos antes de cada historia; cobertura `>= 80 %` en los servicios y la Policy tocados. Sin cálculos EVM en esta spec. | PASA |
| **V. Calidad continua** | Sin cambios al pipeline; la spec debe pasar Pint, Larastan, Pest `--min=80`, SonarQube y el comentario automático del PR. | PASA |
| **VI. Usabilidad y accesibilidad** | `phase-stepper` en las pantallas nuevas, validación en línea con resumen de faltantes, matriz con alternativa en tabla y sin depender del color, `<dialog>` nativo para acciones destructivas, estados vacíos. `modern-web-guidance` se consulta antes de implementar vistas. | PASA |
| **VII. MVC simple y MongoDB** | Controllers delgados, Form Requests, Policies y Services; embebido vs. referenciado documentado. Una interfaz nueva (`PhaseSnapshotContributor`) justificada en *Complexity Tracking*. | PASA (con justificación) |
| **VIII. Specs pequeñas e incrementales** | Alcance limitado a Inicio; demostrable con `InitiationDemoSeeder` (solo entorno local: 2 gerentes y 3 proyectos en `Inicio` sin acta, con acta lista y con acta aprobada) y el [quickstart.md](quickstart.md). Los datos de demostración completos del producto se consolidan en la `012`. | PASA |

## Project Structure

### Documentation (this feature)

```text
specs/004-fase-inicio/
├── spec.md                       # Qué y por qué (4 historias, FR-001…FR-023, 6 aclaraciones)
├── checklists/requirements.md    # 16/16
├── plan.md                       # Este archivo
├── research.md                   # Decisiones R1–R12
├── data-model.md                 # Colecciones, estados, enums, índices
├── quickstart.md                 # 13 escenarios de validación manual + comandos de CI
├── contracts/
│   ├── http-initiation.md        # Rutas, Form Requests, cambios en vistas existentes, reglas WCAG
│   └── services-and-audit.md     # Policy, firmas de servicios, catálogo de auditoría, tests
└── tasks.md                      # Pendiente (/speckit-tasks)
```

### Source Code (repository root)

```text
app/
├── Contracts/PhaseSnapshotContributor.php              # nuevo
├── Enums/{CharterStatus,CharterDecisionType,InfluenceLevel,StakeholderQuadrant}.php   # nuevos
├── Http/Controllers/{ProjectCharterController,StakeholderController}.php               # nuevos
├── Http/Controllers/DashboardController.php            # + actas pendientes
├── Http/Requests/{SaveProjectCharterRequest,RecordSponsorDecisionRequest,StakeholderRequest}.php  # nuevos
├── Models/{ProjectCharter,Stakeholder}.php             # nuevos
├── Models/Project.php                                  # + planned_end_date, relaciones charter()/stakeholders()
├── Policies/ProjectPolicy.php                          # + editCharter, recordSponsorDecision
├── Providers/AppServiceProvider.php                    # tag de PhaseSnapshotContributor
└── Services/
    ├── PhaseEngineService.php                          # + syncManagedDeliverable, contribuyentes, rechazo manual
    ├── ProjectCharterService.php                       # nuevo
    ├── StakeholderService.php                          # nuevo
    ├── InitiationDeliverableSync.php                   # nuevo
    └── InitiationSnapshot.php                          # nuevo
bootstrap/app.php                                       # + entity_type project_charter / stakeholder
database/
├── factories/{ProjectCharterFactory,StakeholderFactory}.php
├── seeders/InitiationDemoSeeder.php                 # solo local; llamado desde DatabaseSeeder
└── migrations/
    ├── 2026_12_04_000008_create_project_charters_indexes.php
    ├── 2026_12_04_000009_create_stakeholders_indexes.php
    └── 2026_12_04_000010_recalculate_initiation_deliverables.php
resources/views/
├── projects/charter/show.blade.php                     # acta + decisión + historial
├── projects/stakeholders/{index,create,edit,_form}.blade.php
├── projects/show.blade.php                             # enlaces, entregables gestionados, artifacts
└── dashboard.blade.php                                 # actas pendientes (Superadmin)
routes/web.php                                          # rutas de acta e interesados
tests/
├── Concerns/RefreshesMongoDatabase.php                 # + project_charters, stakeholders
├── Unit/{ProjectCharterServiceTest,StakeholderServiceTest,InitiationDeliverableSyncTest}.php
├── Unit/{PhaseEngineServiceTest,ProjectPolicyTest}.php # ampliados
└── Feature/{ProjectCharterTest,StakeholderRegistryTest,InitiationPhaseWorkflowTest,InitiationMigrationTest,InitiationDemoSeederTest}.php
```

**Structure Decision**: Se mantiene el monolito MVC de la `003`; las piezas nuevas siguen sus convenciones (Policy + `authorize()` del Form Request, servicios `final` con `AuditService` inyectado, vistas Blade bajo `resources/views/projects/`). `CLAUDE.md` y `README.md` se actualizan al implementar.

## Riesgos

| Riesgo | Impacto | Mitigación |
|---|---|---|
| Solicitudes de paso duplicadas en la `003` (research R7) | El bloqueo de FR-019 puede quedarse activo hasta que la PMO rechace la duplicada | PR previo con índice único parcial en `phase_transitions`; fuera del alcance de esta spec |
| Sin transacciones: el acta se guarda y la sincronización del entregable falla | Entregable desalineado hasta el siguiente guardado | Orden fijo (acta → entregables → auditoría) y `InitiationDeliverableSync::recalculate` idempotente, que reconcilia en cada escritura |
| Migración R8 sobre proyectos con solicitud pendiente | La PMO decide sobre un estado recalculado | Comportamiento aceptado en la spec (caso borde); queda auditado |
| `float` para montos (R12) | Redondeo en la `006` | Anotado para revisar en la `006` |

## Complexity Tracking

| Violation | Why Needed | Simpler Alternative Rejected Because |
|-----------|------------|-------------------------------------|
| Interfaz `PhaseSnapshotContributor` con inyección etiquetada | La instantánea de Inicio debe escribirse en la misma operación de aprobación del motor; `006` y `009` necesitarán lo mismo | Codificar Inicio dentro de `PhaseEngineService` acopla el motor a cada fase; llamarlo desde el controlador tras aprobar deja instantáneas incompletas si falla entre ambas escrituras |
