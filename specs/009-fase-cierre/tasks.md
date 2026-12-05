# Tasks: Fase de Cierre

Los tests de cada bloque se escriben y se ven fallar antes de su implementación. `[P]` = paralelizable.

## Fundación
- [x] T001 Modelos `ClosureReport` y `LessonConsolidation` con factories; campo `shared` en `LessonLearned` (cast bool, ausente = `false`); migración de índices `000017`; registrar las 2 colecciones en `RefreshesMongoDatabase`
- [x] T002 [P] Tests de `ProjectPolicy::editClosure` (solo `Cierre`), `editDeliverables` y `editLessons` (`Ejecución`, `Seguimiento y control` y `Cierre`); gerente asignado, otro gerente, Superadmin y archivado
- [x] T003 `ProjectPolicy::editClosure/editDeliverables/editLessons` + rama `project_closure` en `bootstrap/app.php` (`proyectos/*/cierre*`), antes de la rama genérica `proyectos*`
- [x] T004 [P] Tests del contrato `PhaseApprovalGuard` en `PhaseEngineService` (barrera de la fase actual en `requestTransition` y `approveTransition`, `DomainException` conserva la solicitud pendiente, sin barreras no cambia nada, constructor con tercer parámetro opcional)
- [x] T005 `PhaseApprovalGuard`, `APPROVAL_GUARDS_TAG` en `AppServiceProvider`, inyección en el motor; añadir `cie-aceptacion-informe-final` y `cie-lecciones-aprendidas` a `MANAGED_TEMPLATE_CODES` y adaptar `PhaseEngineServiceTest` (único test que marca a mano `cie-aceptacion-informe-final`)
- [x] T006 [P] Tests de `ClosureGuard` (activo, `Cierre`, sin solicitud pendiente) y `ExecutionGuard::assertWritableThroughClosure`
- [x] T007 `ClosureGuard` y `ExecutionGuard::assertWritableThroughClosure`; `DeliverableAcceptanceService` y `LessonLearnedService` pasan a usarla y la lista de entregables se materializa también en `Cierre`

## US1 – Condiciones de cierre (P1)
- [x] T008 [P] Tests `ClosureConditionsTest` (elemento sin entregable = pendiente; entregable presentado, en trabajo o rechazado incumple; alcance vacío cumple; solicitud pendiente incumple; informe y consolidación; riesgos solo aviso; huella de lecciones cambia con alta, edición, borrado y `shared`)
- [x] T009 `ClosureConditions` (solo modelos y `BaselineService`)
- [x] T010 [P] Tests `ClosureDeliverableSyncTest` (ambos `cie-*`, solo recalcula en `Cierre` activo, se invoca desde aceptación de entregables, cambios de lecciones y solicitudes de cambio) y `ClosureApprovalGuardTest` (rechaza con motivo listando condiciones, solo actúa en `Cierre`)
- [x] T011 `ClosureDeliverableSync` y `ClosureApprovalGuard` etiquetado; llamadas desde los servicios existentes
- [x] T012 [P] Tests de integración `ProjectClosureTest` (pantalla con estados en texto, `403` de otro gerente, Superadmin solo lectura, aceptar un entregable en `Cierre` cambia la condición)
- [x] T013 `ProjectClosureController`, rutas, vista `closure/show` con subnavegación y enlace «Cierre» en la ficha y navegación; entregables aceptables en `Cierre` (`ProjectDeliverableController` y requests con `editDeliverables`)

## US2 – Informe final (P1)
- [ ] T014 [P] Tests `ClosureReportBuilderTest` con los casos numéricos del contrato (presupuesto 12 000 / 15 000 / 14 000, CPI 1,07; 7 días de retraso; calidad `cumplido`, `no_cumplido`, `sin_entregable`; agregados y quitados frente a la v1; sin tareas; sin línea base)
- [ ] T015 `ClosureReportBuilder`
- [ ] T016 [P] Tests `ClosureReportServiceTest` (generar, regenerar incrementa `generation` y audita el valor anterior, bloqueos de fase, archivo y solicitud pendiente) y `ClosureReportTest` de integración
- [ ] T017 `ClosureReportService`, `ClosureReportController`, rutas y vista `closure/report`

## US3 – Consolidación de lecciones (P1)
- [ ] T018 [P] Tests `LessonConsolidationServiceTest` (confirmar exige resumen y ≥ 1 lección, huella, invalidación por cambio, `setShared` auditado, bloqueos) y `LessonConsolidationTest` de integración
- [ ] T019 `LessonConsolidationService`, `LessonLearnedService::setShared`, `ConfirmConsolidationRequest`, `LessonConsolidationController`, rutas y vista `closure/lessons`; `LessonRequest` acepta `shared`; `LessonLearnedController` y `ProjectDeliverableController` pasan de `editExecution` a `editLessons`/`editDeliverables` (también el cálculo de `canEdit` en sus vistas)

## US4 – Aprobación del cierre y archivo (P1)
- [ ] T020 [P] Tests `ClosureSnapshotTest`, `ClosurePhaseWorkflowTest` (flujo completo hasta archivar; no se puede solicitar ni aprobar con condiciones incumplidas; condición que se rompe entre solicitud y aprobación; rechazo del cierre; solo lectura tras archivar; el proyecto archivado sigue en el CMI; retroceso desde `Cierre` conserva informe y lecciones e invalida la consolidación) y `ClosureMigrationTest`
- [ ] T021 `ClosureSnapshot` etiquetado; migración `000018` que recalcula proyectos en `Cierre`; resumen de cierre en la ficha del proyecto

## US5 – Biblioteca de lecciones (P2)
- [ ] T022 [P] Tests `LessonLibraryServiceTest` (gerente solo `shared` y archivados; Superadmin todas de archivados; filtros por categoría, dominio y texto; proyecto retrocedido desaparece) y `LessonLibraryTest` de integración
- [ ] T023 `LessonLibraryService`, `LessonLibraryController`, ruta `/lecciones` y vista `lessons/library`; enlace en la navegación

## Polish
- [ ] T024 Documentación (`CLAUDE.md`, `README.md`: «specs 001–009», contrato `PhaseApprovalGuard`), `npm run build`, Pint, Larastan, Pest `--min=80`, revisión de accesibilidad con teclado en el navegador

Commits sugeridos: `feat(009): base de cierre y barrera de aprobación`, `feat(009): condiciones de cierre`, `feat(009): informe final`, `feat(009): consolidación de lecciones`, `feat(009): aprobación del cierre y congelación`, `feat(009): biblioteca de lecciones`, `docs(009): ...`.
