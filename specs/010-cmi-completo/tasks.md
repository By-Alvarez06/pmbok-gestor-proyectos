# Tasks: CMI completo

- [x] T001 Dependencias `dompdf/dompdf`, `openspout/openspout`; `config/scorecard.php`
- [x] T002 Enums `CmiPerspective`, `IndicatorStatus`; modelos y migración de índices (`cmi_indicator_settings`, `sponsor_satisfactions`, `training_sessions`, `team_movements`); registrar en `RefreshesMongoDatabase`
- [x] T003 [test] `ScorecardEvaluator` (higher/lower, sin datos, coherencia)
- [x] T004 `ScorecardEvaluator` + `ScorecardSettingsService` (+ tests, auditoría)
- [x] T005 [test] `ScorecardService` paridad con 008 (CPI/SPI/EAC), 13 indicadores
- [x] T006 `ScorecardService`, `ScorecardTrend`
- [x] T007 `ScorecardDataService` + políticas + requests + rutas (satisfacción, capacitación, equipo)
- [x] T008 `PortfolioScorecardService` (ranking, presupuesto)
- [x] T009 [test] exportaciones PDF/Excel (mismos datos que pantalla)
- [x] T010 `ScorecardExportService` + controlador + rutas + auditoría
- [x] T011 Vistas: CMI proyecto, configuración, portafolio, formularios (WCAG)
- [x] T012 Actualizar `bootstrap/app.php` (entity_type), CLAUDE.md, README
- [x] T013 Pint, PHPStan, Pest ≥ 80 %, `npm run build`
