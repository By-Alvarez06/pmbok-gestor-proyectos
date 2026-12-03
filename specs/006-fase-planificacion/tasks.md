# Tasks: Fase de Planificación y líneas base

## Fundación
- [x] T001 Enums `DevelopmentApproach`, `PlanSection` (campos, reglas y etiquetas por sección), `RiskLevel`; modelo `ProjectPlan`, factory, migración de índices; registrar `project_plans` en `RefreshesMongoDatabase`
- [x] T002 `ProjectPolicy::editPlan` + `bootstrap/app.php` (`project_plan`) + tests de política
- [x] T003 Añadir los 5 códigos `pla-*` a `MANAGED_TEMPLATE_CODES` y adaptar tests de la `003`

## US1 – Enfoque y alcance
- [x] T004 [P] Tests unitarios `ProjectPlanServiceTest` (enfoque, alcance por enfoque, auditoría, bloqueos)
- [x] T005 `ProjectPlanService` (`find`, `setApproach`, `addItem`, `updateItem`, `deleteItem`, mutación con reintento) y `PlanningDeliverableSync`
- [x] T006 Requests, `ProjectPlanController`, rutas, vistas `show` y `section` genérica (enfoque y alcance)

## US2 – Cronograma, Gantt y presupuesto
- [x] T007 [P] Tests: fechas, hitos, dependencias circulares/inexistentes, borrado con dependientes, total y aviso de presupuesto
- [x] T008 Reglas de cronograma y presupuesto en el servicio; parcial `gantt` accesible

## US3 – Equipo, RACI, riesgos y comunicaciones
- [x] T009 [P] Tests: severidad y niveles, orden, RACI válida, borrado de miembro usado
- [x] T010 Reglas de equipo, RACI, riesgos y comunicaciones

## US4 – Calidad y congelación
- [x] T011 [P] Tests de calidad, `PlanningSnapshot`, solo lectura tras el paso y con solicitud pendiente, migración de recálculo
- [x] T012 `PlanningSnapshot` (etiquetado), migración de datos, enlaces en nav y ficha del proyecto (entregables gestionados `pla-*`)

## Polish
- [x] T013 Documentación (`CLAUDE.md`, `README.md`), Pint, Larastan, Pest `--min=80`, verificación en navegador

Commits: `feat(006): base del plan...`, `feat(006): enfoque y alcance...`, `feat(006): cronograma, Gantt y presupuesto`, `feat(006): equipo, RACI, riesgos y comunicaciones`, `feat(006): congelación de líneas base`, `docs(006): ...`.
