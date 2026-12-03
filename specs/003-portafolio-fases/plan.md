# Implementation Plan: Portafolio de proyectos y motor de fases

**Branch**: `003-portafolio-fases` | **Date**: `2026-12-02` | **Spec**: [spec.md](spec.md)

**Input**: Feature specification from `/specs/003-portafolio-fases/spec.md`

## Summary

Implementar el módulo de **portafolio de proyectos y motor secuencial de fases PMBOK 7.ª edición** reutilizando la autenticación, roles, aislamiento base (`ProjectPolicy` y `Project::visibleTo()`) y bitácora inmutable de `002-usuarios-roles`. Se incorporan: (1) gestión completa del portafolio por el **Superadmin** (alta, edición maestra, reasignación de gerente activo `Administrador` y filtros combinados por fase, gerente, estado y búsqueda); (2) catálogo configurable de entregables por fase vinculados a los 8 dominios de desempeño del PMBOK 7 con 15 entregables semilla iniciales; (3) motor secuencial estricto (`Inicio → Planificación → Ejecución → Seguimiento y control → Cierre`) mediante `PhaseEngineService` + `PhaseReadiness`, con bloqueo automático ante entregables obligatorios pendientes, flujo formal de solicitud/aprobación/rechazo, retroceso excepcional auditado, congelación de instantáneas por fase cerrada y archivo automático en solo lectura al aprobar `Cierre`; y (4) indicador guiado accesible del ciclo de vida en español cumpliendo **WCAG 2.2 AA**.

## Technical Context

**Language/Version**: PHP 8.4 (Laravel 13) + Node.js 22 (Vite + Tailwind CSS v4)  
**Primary Dependencies**: `laravel/framework:^13.0`, `mongodb/laravel-mongodb:^5.12`, Tailwind CSS v4 (sin nuevas dependencias externas)  
**Storage**: MongoDB 8.0 (`projects` ampliada con `deliverable_states` y `closed_phase_snapshots` embebidos; nuevas colecciones `phase_deliverable_templates` y `phase_transitions`; `audit_logs` existente)  
**Testing**: Pest (`pestphp/pest`) con driver PCOV (`>= 80 %` en `Services` y `Policies`), Laravel Pint y Larastan nivel 6 (`./vendor/bin/phpstan analyse --memory-limit=512M`)  
**Target Platform**: Aplicación web en contenedor Docker (`pmbok-app` PHP-FPM + `pmbok-web` Nginx + `pmbok-mongodb` 8.0)  
**Project Type**: Aplicación web monolítica modular MVC en Laravel 13  
**Performance Goals**: Evaluar elegibilidad de fase e historial en ficha de proyecto en 2–3 consultas indexadas de MongoDB; listado de portafolio y catálogo paginados sin cargas N+1  
**Constraints**: Interfaz 100 % en español, responsive, WCAG 2.2 AA, *Test-First* obligatorio, arquitectura MVC simple (Controllers delgados, Form Requests, Policies, Services), cero saltos ni retrocesos sin registro formal  
**Scale/Scope**: Portafolio institucional multi-proyecto con 2 roles, 5 fases fijas PMBOK 7, 8 dominios de desempeño, catálogo configurable y motor genérico reutilizable para las specs `004`–`009`

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| Principio | Evaluación pre y post diseño | Estado |
|---|---|---|
| **I. Marco PMBOK 7.ª Edición y Flujo Estricto por Fases** | `ProjectPhase` modela las 5 fases en orden estricto; `PerformanceDomain` exige vincular cada entregable a ≥ 1 de los 8 dominios PMBOK 7; `PhaseEngineService` impide solicitar/avanzar sin 100 % de entregables obligatorios activos ni aprobación registrada; bloquea saltos y exige registro formal en retrocesos excepcionales. | PASA |
| **II. Aislamiento por Proyecto y Mínimo Privilegio** | Se conservan y amplían `ProjectPolicy` y `Project::visibleTo()`; solo Superadmin accede a `/admin/proyectos/*`, `/admin/entregables/*` y a aprobar/rechazar/retroceder fases; cada Administrador ve y opera únicamente sus proyectos asignados y nunca proyectos ajenos ni funciones PMO. Cubierto por pruebas unitarias e integración. | PASA |
| **III. Trazabilidad, Auditoría e Inmutabilidad de Líneas Base** | `AuditService` registra toda creación/edición de proyecto, reasignación de gerente, cambios de catálogo, marcado de entregables, solicitudes/aprobaciones/rechazos/retrocesos y `access.denied`. Las `PhaseTransition` resueltas y los `closed_phase_snapshots` son inmutables (`LogicException` si se intentan alterar); al aprobar `Cierre`, el proyecto pasa a `archivado` (solo lectura). | PASA |
| **IV. Desarrollo Guiado por Pruebas (Test-First) y Rigor en Métricas** | Se planifican pruebas unitarias y de integración antes de la implementación por historia (`ProjectPolicyTest`, `DeliverableCatalogServiceTest`, `PhaseEngineServiceTest`, `PortfolioManagementTest`, `PhaseDeliverableCatalogTest`, `PhaseEngineWorkflowTest`) exigiendo cobertura `>= 80 %` en `Services` y `Policies`. | PASA |
| **V. Calidad Continua y Observabilidad en CI/CD** | Compatible con `.github/workflows/ci.yml` (`npm run build`, Pint, Larastan nivel 6 con `--memory-limit=512M`, Pest `--min=80`, SonarQube y comentario automático en PR). | PASA |
| **VI. Usabilidad, Accesibilidad y Navegación Guiada por Fases** | Parcial compartido `phase-stepper.blade.php` (`<ol>` + `aria-current="step"`), listado explícito de entregables faltantes, `<dialog>` nativo de confirmación, tablas semánticas con `<caption>` y `<th scope="col">`, estados vacíos claros e interfaz 100 % en español WCAG 2.2 AA (`modern-web-guidance` consultado antes de implementar UI). | PASA |
| **VII. Arquitectura MVC Simple en Laravel y Persistencia en MongoDB** | Controllers delgados (`Admin\ProjectController`, `Admin\PhaseDeliverableTemplateController`, `ProjectAccessController`, `ProjectPhaseController`), Form Requests dedicados, Rules personalizadas (`ActiveManagerRule`), Policies, Services y `data-model.md` con decisiones explícitas de embebido vs. referenciado e índices. Cero paquetes extra. | PASA |
| **VIII. Especificaciones Pequeñas y Entrega Incremental** | Sigue estrictamente el ciclo SDD (`specify → plan → tasks → analyze → implement`) acotado a portafolio, catálogo y motor genérico reutilizable en `004`–`009`. | PASA |

## Project Structure

### Documentation (this feature)

```text
specs/003-portafolio-fases/
├── spec.md                              # Requisitos funcionales, US1-US4 y criterios de éxito
├── checklists/requirements.md           # Validación de calidad (16/16 aprobados)
├── research.md                          # ADRs de modelo documental, Enums, motor de fases y UI
├── data-model.md                        # Esquema MongoDB, índices, catálogo semilla y estados
├── quickstart.md                        # Escenarios ejecutables de validación punta a punta
├── contracts/
│   ├── http-portfolio-and-phases.md     # Endpoints HTTP, Form Requests y reglas WCAG 2.2 AA
│   └── phase-engine-and-audit.md        # Policies, firmas de Services/DTOs y catálogo de auditoría
├── plan.md                              # Este plan técnico
└── tasks.md                             # Pendiente (/speckit-tasks)
```

### Source Code (repository root)

```text
app/
├── Enums/
│   ├── PerformanceDomain.php            # [NUEVO] 8 dominios de desempeño PMBOK 7
│   ├── PhaseTransitionStatus.php        # [NUEVO] pendiente | aprobada | rechazada
│   ├── PhaseTransitionType.php          # [NUEVO] avance | cierre_final | retroceso
│   ├── ProjectPhase.php                 # [NUEVO] 5 fases consecutivas + order/next/previous
│   ├── ProjectStatus.php                # [NUEVO] activo | archivado
│   └── UserRole.php                     # Existente (002)
├── Http/
│   ├── Controllers/
│   │   ├── Admin/
│   │   │   ├── AuditLogController.php                 # Existente (002)
│   │   │   ├── PhaseDeliverableTemplateController.php # [NUEVO] CRUD catálogo PMBOK 7
│   │   │   ├── ProjectController.php                  # [NUEVO] Alta/edición/reasignación PMO
│   │   │   └── UserController.php                     # Existente (002)
│   │   ├── DashboardController.php                    # [ACTUALIZAR] Conteo de transiciones pendientes y accesos rápidos
│   │   ├── ProjectAccessController.php                # [ACTUALIZAR] Filtros + carga de PhaseReadiness
│   │   └── ProjectPhaseController.php                 # [NUEVO] Entregables, solicitud, aprobación, rechazo, retroceso
│   └── Requests/
│       ├── Admin/
│       │   ├── StoreDeliverableTemplateRequest.php    # [NUEVO]
│       │   ├── StoreProjectRequest.php                # [NUEVO]
│       │   ├── UpdateDeliverableTemplateRequest.php   # [NUEVO]
│       │   └── UpdateProjectRequest.php               # [NUEVO]
│       ├── RequestPhaseTransitionRequest.php          # [NUEVO]
│       ├── ReviewPhaseTransitionRequest.php           # [NUEVO]
│       ├── RollbackPhaseRequest.php                   # [NUEVO]
│       ├── ToggleProjectDeliverableRequest.php        # [NUEVO]
│       └── UpdateProjectSummaryRequest.php            # Existente (002)
├── Models/
│   ├── PhaseDeliverableTemplate.php     # [NUEVO] Catálogo de entregables por fase
│   ├── PhaseTransition.php              # [NUEVO] Solicitudes/aprobaciones inmutables al resolverse
│   └── Project.php                      # [ACTUALIZAR] current_phase, casts, snapshots y transiciones
├── Policies/
│   ├── AuditLogPolicy.php               # Existente (002)
│   ├── PhaseDeliverableTemplatePolicy.php # [NUEVO] Solo Superadmin
│   ├── ProjectPolicy.php                # [ACTUALIZAR] update, manage (activo), reviewPhaseTransition, rollbackPhase
│   └── UserPolicy.php                   # Existente (002)
├── Providers/
│   └── AppServiceProvider.php           # [ACTUALIZAR] Registrar PhaseDeliverableTemplatePolicy
├── Rules/
│   └── ActiveManagerRule.php            # [NUEVO] Valida Usuario activo con rol Administrador
├── Services/
│   ├── DeliverableCatalogService.php    # [NUEVO] Alta/edición/activación de plantillas + auditoría
│   ├── PhaseEngineService.php           # [NUEVO] Evaluación, entregables, transiciones, snapshots y cierre
│   └── ProjectPortfolioService.php      # [NUEVO] Alta/edición/reasignación de proyectos + auditoría
└── Support/
    └── PhaseReadiness.php               # [NUEVO] DTO readonly del progreso y requisitos faltantes

bootstrap/
└── app.php                              # [ACTUALIZAR] Mapear admin/proyectos* y admin/entregables* en access.denied

database/
├── factories/
│   ├── PhaseDeliverableTemplateFactory.php # [NUEVO]
│   └── ProjectFactory.php                  # [ACTUALIZAR] current_phase y arrays por defecto
├── migrations/
│   ├── 2026_12_03_000005_extend_projects_indexes.php
│   ├── 2026_12_03_000006_create_phase_deliverable_templates_indexes.php
│   └── 2026_12_03_000007_create_phase_transitions_indexes.php
└── seeders/
    ├── DatabaseSeeder.php                  # [ACTUALIZAR] Llamar a PhaseDeliverableTemplateSeeder
    └── PhaseDeliverableTemplateSeeder.php  # [NUEVO] 15 entregables semilla PMBOK 7 idempotentes

resources/
└── views/
    ├── admin/
    │   ├── deliverables/
    │   │   ├── create.blade.php         # [NUEVO]
    │   │   ├── edit.blade.php           # [NUEVO]
    │   │   └── index.blade.php          # [NUEVO]
    │   └── projects/
    │       ├── create.blade.php         # [NUEVO]
    │       └── edit.blade.php           # [NUEVO]
    ├── layouts/
    │   └── app.blade.php                # [ACTUALIZAR] Enlace Entregables PMBOK (Superadmin)
    ├── dashboard.blade.php              # [ACTUALIZAR] Accesos rápidos PMO/gerente y pendientes de revisión
    └── projects/
        ├── partials/
        │   └── phase-stepper.blade.php  # [NUEVO] Stepper accesible 5 fases + pendientes
        ├── index.blade.php              # [ACTUALIZAR] Filtros por fase/gerente/estado/búsqueda
        └── show.blade.php               # [ACTUALIZAR] Ficha guiada, entregables, aprobación y bitácora de fase

routes/
└── web.php                              # [ACTUALIZAR] Rutas /admin/proyectos/*, /admin/entregables/* y /proyectos/*/transiciones

tests/
├── Concerns/
│   └── RefreshesMongoDatabase.php       # [ACTUALIZAR] Limpiar phase_deliverable_templates y phase_transitions
├── Feature/
│   ├── Admin/
│   │   ├── PhaseDeliverableCatalogTest.php # [NUEVO]
│   │   └── PortfolioManagementTest.php     # [NUEVO]
│   ├── PhaseEngineWorkflowTest.php      # [NUEVO]
│   └── ProjectIsolationTest.php         # [ACTUALIZAR/AMPLIAR] Validar aislamiento en rutas de fase
└── Unit/
    ├── DeliverableCatalogServiceTest.php # [NUEVO]
    ├── PhaseEngineServiceTest.php        # [NUEVO]
    └── ProjectPolicyTest.php             # [ACTUALIZAR] Nuevas habilidades (update, review, rollback, archivado)
```

**Structure Decision**: Se mantiene íntegramente la arquitectura MVC simple de Laravel 13 definida en la raíz del repositorio (`app/`, `database/`, `resources/`, `routes/`, `tests/`), evitando capas adicionales y reutilizando `AuditService`, `ProjectPolicy`, `RefreshesMongoDatabase` y el sistema de diseño Tailwind CSS v4 + `<dialog>` nativo de `002-usuarios-roles`.

## Complexity Tracking

No se identificaron violaciones ni excepciones a los principios I–VIII de la Constitución v1.0.0.
