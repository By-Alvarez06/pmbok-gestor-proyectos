# Tasks: CMI completo

- [ ] T001 Dependencias `dompdf/dompdf`, `openspout/openspout`; `config/scorecard.php`
- [ ] T002 Enums `CmiPerspective`, `IndicatorStatus`; modelos y migración de índices (`cmi_indicator_settings`, `sponsor_satisfactions`, `training_sessions`, `team_movements`); registrar en `RefreshesMongoDatabase`
- [ ] T003 [test] `ScorecardEvaluator` (higher/lower, sin datos, coherencia)
- [ ] T004 `ScorecardEvaluator` + `ScorecardSettingsService` (+ tests, auditoría)
- [ ] T005 [test] `ScorecardService` paridad con 008 (CPI/SPI/EAC), 13 indicadores
- [ ] T006 `ScorecardService`, `ScorecardTrend`
- [ ] T007 `ScorecardDataService` + políticas + requests + rutas (satisfacción, capacitación, equipo)
- [ ] T008 `PortfolioScorecardService` (ranking, presupuesto)
- [ ] T009 [test] exportaciones PDF/Excel (mismos datos que pantalla)
- [ ] T010 `ScorecardExportService` + controlador + rutas + auditoría
- [ ] T011 Vistas: CMI proyecto, configuración, portafolio, formularios (WCAG)
- [ ] T012 Actualizar `bootstrap/app.php` (entity_type), CLAUDE.md, README
- [ ] T013 Pint, PHPStan, Pest ≥ 80 %, `npm run build`
