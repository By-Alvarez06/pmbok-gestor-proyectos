# Tasks: Seguimiento, control y cambios

Los tests de cada bloque se escriben y se ven fallar antes de su implementación. `[P]` = paralelizable.

## Fundación
- [x] T001 Enums `ChangeRequestType`, `ChangeRequestStatus`, `RiskTrackingStatus`, `LessonCategory`; modelos `PerformanceMeasurement`, `ChangeRequest`, `BaselineVersion`, `RiskTracking`, `LessonLearned` y factories; `config/evm.php`; migración de índices `000015`; registrar las 5 colecciones en `RefreshesMongoDatabase`
- [x] T002 [P] Tests de `ProjectPolicy::editControl` (gerente asignado, otro gerente, Superadmin, solo `Seguimiento y control`, archivado) y `decideChange` (solo Superadmin activo, fase y archivado)
- [x] T003 `ProjectPolicy::editControl` y `decideChange` + rama `project_control` en `bootstrap/app.php` (`proyectos/*/seguimiento*`), colocada antes de la rama genérica `proyectos*`
- [x] T004 [P] Tests de `BaselineService` versionado (sin versiones usa la instantánea, con versiones devuelve la mayor, `versions()` y `version($n)`, proyecto sin línea base)
- [x] T005 `BaselineService::current/versions/version` versionados; añadir `seg-valor-ganado-semaforos` y `seg-riesgos-cambios-lecciones` a `MANAGED_TEMPLATE_CODES` y adaptar los tests de la `003` que los usan como entregables manuales
- [x] T006 `ControlGuard` (proyecto activo, `Seguimiento y control`, sin solicitud de paso pendiente) con sus tests

## US1 – Valor ganado con fecha de corte (P1)
- [ ] T007 [P] Tests `EarnedValueServiceTest` con los casos numéricos del contrato (CV −500, SV −1 000, CPI 0,8889, SPI 0,8, EAC 11 250, ETC 6 750, VAC −1 250; PV 2 500 y 6 250; corte antes del inicio y después del fin; hito; divisor cero ⇒ `null`; EV = 0 ⇒ CPI 0 y EAC/ETC/VAC `null`; sin línea base ⇒ `null`; umbrales de semáforo)
- [ ] T008 `EarnedValueService` (lee `BaselineService`, `ExecutionMetricsService` y `config/evm.php`)
- [ ] T009 [P] Tests `PerformanceMeasurementServiceTest` (guardar con versión usada, fecha no futura, auditoría, bloqueos de fase/archivo/solicitud pendiente) y `ControlDeliverableSyncTest` (`seg-valor-ganado-semaforos`)
- [ ] T010 `PerformanceMeasurementService`, `ControlDeliverableSync` (parte de mediciones)
- [ ] T011 [P] Tests de integración `ProjectControlTest` (valores en pantalla, cambio de fecha de corte, «No calculable», semáforo con texto, `403` de otro gerente, Superadmin solo lectura)
- [ ] T012 `MeasurementRequest`, `ProjectControlController`, `PerformanceMeasurementController`, rutas, vistas `control/show` + parciales `subnav` y `semaforo`; enlace «Seguimiento» en `initiation-nav` y ficha del proyecto

## US2 – Solicitudes de cambio y versiones de línea base (P1)
- [ ] T013 [P] Tests `BaselineVersionServiceTest` (agregar/editar/quitar en alcance, cronograma y costo; versión 2 con la 1 intacta; validaciones: monto negativo, fin < inicio, `depends_on` limpiado, bloqueo de elemento con entregable presentado o aceptado, borrado del entregable en trabajo; versión consecutiva e índice único; dos solicitudes sobre el mismo elemento: la segunda se aplica sobre la versión vigente y falla con mensaje si el elemento ya no existe)
- [ ] T014 `BaselineVersionService::createFrom`
- [ ] T015 [P] Tests `ChangeRequestServiceTest` (crear en borrador, editar solo borrador, enviar exige impacto y ≥ 1 cambio, aprobar solo Superadmin, aprobación atómica y sin doble versión, rechazo exige motivo, el gerente no decide, aprobación fallida deja `pendiente`, borrar solo borrador, auditoría)
- [ ] T016 `ChangeRequestService`; sincronización de `seg-riesgos-cambios-lecciones` (regla 12) en `ControlDeliverableSync`
- [ ] T017 [P] Tests de integración `ChangeRequestFlowTest` (flujo completo gerente → Superadmin, versión 2 y BAC nuevo en el seguimiento, historial de versiones, solicitudes de otro proyecto ⇒ `404`, solo lectura con solicitud de paso pendiente, un elemento de alcance agregado por una versión nueva aparece en Entregables de la `007`)
- [ ] T018 `ChangeRequestRequest`, `ChangeDecisionRequest`, `ChangeRequestController`, `BaselineVersionController`, rutas y vistas `control/changes`, `control/change`, `control/baselines`

## US3 – Seguimiento de riesgos (P2)
- [ ] T019 [P] Tests `RiskTrackingServiceTest` (materialización idempotente desde `plan.risks`, riesgo nuevo, cambio de estado con historial, vínculo a incidente o solicitud, borrar solo nuevos, auditoría)
- [ ] T020 `RiskTrackingService`, `RiskTrackingRequest`, `RiskStatusRequest`, `RiskTrackingController`, rutas y vista `control/risks`; llamada a `ControlDeliverableSync` tras cada escritura; pruebas de integración

## US4 – Lecciones aprendidas (P2)
- [ ] T021 [P] Tests `LessonLearnedServiceTest` (crear en `Ejecución` y `Seguimiento y control`, filtro por categoría, editar, borrar, bloqueos, auditoría)
- [ ] T022 `LessonLearnedService`, `LessonRequest`, `LessonLearnedController`, rutas y vista `control/lessons`; llamada a `ControlDeliverableSync` tras cada escritura (regla 12 del plan); pruebas de integración

## Congelación y migración
- [ ] T023 [P] Tests `ControlSnapshotTest`, `ControlPhaseWorkflowTest` (de `Seguimiento y control` a `Cierre` con datos reales, solo lectura tras archivar y con solicitud pendiente) y `ControlMigrationTest`
- [ ] T024 `ControlSnapshot` etiquetado en `AppServiceProvider`; migración `000016` que recalcula proyectos en `Seguimiento y control`; resumen de control en la ficha del proyecto

## Polish
- [ ] T025 Documentación (`CLAUDE.md`, `README.md`), `npm run build`, Pint, Larastan, Pest `--min=80`, revisión de accesibilidad con teclado en el navegador (las cinco pantallas)

Commits sugeridos: `feat(008): base de seguimiento...`, `feat(008): valor ganado`, `feat(008): solicitudes de cambio y versiones de línea base`, `feat(008): seguimiento de riesgos`, `feat(008): lecciones aprendidas`, `feat(008): congelación y migración`, `docs(008): ...`.
