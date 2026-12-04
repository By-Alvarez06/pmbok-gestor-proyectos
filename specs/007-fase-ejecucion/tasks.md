# Tasks: Fase de Ejecución

Los tests de cada bloque se escriben y se ven fallar antes de su implementación. `[P]` = paralelizable.

## Fundación
- [x] T001 Enums `TaskStatus`, `IncidentPriority`, `IncidentStatus`, `DeliverableAcceptanceStatus`; modelos `ProjectTask`, `WorkEntry`, `Incident`, `ProjectDeliverable` y factories; migración de índices `000013`; registrar las 4 colecciones en `RefreshesMongoDatabase`
- [x] T002 [P] Tests de `ProjectPolicy::editExecution` (gerente asignado, otro gerente, Superadmin, fases `Ejecución` y `Seguimiento y control`, resto de fases, archivado)
- [x] T003 `ProjectPolicy::editExecution` + rama `project_execution` en `bootstrap/app.php`
- [x] T004 [P] Tests de `BaselineService` (con y sin instantánea)
- [x] T005 `BaselineService`; añadir los 3 códigos `eje-*` a `MANAGED_TEMPLATE_CODES` y adaptar los tests de la `003`

## US1 – Tareas y Kanban (P1)
- [x] T006 [P] Tests unitarios `TaskServiceTest` (crear con vínculo a línea base, mover, hecha ⇒ 100, salir de hecha, borrar con entradas, bloqueos de fase/archivo/solicitud pendiente, auditoría)
- [x] T007 `TaskService` y `ExecutionDeliverableSync` (`eje-seguimiento-tareas`)
- [x] T008 [P] Tests de integración `ProjectExecutionTest` (tablero, `403` de otro gerente, mover con teclado/botones)
- [x] T009 Requests, `ProjectExecutionController`, `ProjectTaskController`, rutas y vistas `execution/show` + parcial `kanban`

## US2 – Horas y costos reales (P1)
- [x] T010 [P] Tests `WorkEntryServiceTest` y `ExecutionMetricsServiceTest` con los casos numéricos del contrato (62,5 % y 350,50)
- [x] T011 `WorkEntryService`, `ExecutionMetricsService` y sincronización de `eje-horas-costos-reales`
- [x] T012 `WorkEntryRequest`, `WorkEntryController`, vista `execution/entries`

## US4 – Presentación y aceptación (P1)
- [x] T013 [P] Tests `DeliverableAcceptanceServiceTest` (materialización idempotente, presentar, aceptar, rechazar con motivo, reabrir, sin línea base)
- [x] T014 `DeliverableAcceptanceService` y sincronización de `eje-incidentes-aceptacion`
- [x] T015 `AcceptanceDecisionRequest`, `ProjectDeliverableController`, vista `execution/deliverables`

## US3 – Incidentes (P2)
- [x] T016 [P] Tests `IncidentServiceTest` (resolver exige texto, reabrir con historial, crítico abierto bloquea el entregable)
- [x] T017 `IncidentService`, requests, `IncidentController`, vista `execution/incidents`

## Congelación y migración
- [x] T018 [P] Tests `ExecutionSnapshot`, `ExecutionPhaseWorkflowTest` (solo lectura tras archivar y con solicitud pendiente) y `ExecutionMigrationTest`
- [x] T019 `ExecutionSnapshot` etiquetado en `AppServiceProvider`; migración `000014` que recalcula proyectos en `Ejecución`; enlaces en la ficha del proyecto y el menú

## Polish
- [ ] T020 Documentación (`CLAUDE.md`, `README.md`), Pint, Larastan, Pest `--min=80`, revisión de accesibilidad con teclado en el navegador

Commits sugeridos: `feat(007): base de ejecución...`, `feat(007): tareas y Kanban`, `feat(007): horas, costos y métricas`, `feat(007): aceptación de entregables`, `feat(007): incidentes`, `feat(007): congelación y migración`, `docs(007): ...`.
