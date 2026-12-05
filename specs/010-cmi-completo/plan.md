# Implementation Plan: CMI completo (Balanced Scorecard)

**Branch**: `010-cmi-completo` | **Date**: 2026-12-04 | **Spec**: [spec.md](spec.md)

## Summary

Un catálogo de 13 indicadores en 4 perspectivas (`config/scorecard.php`) con valores por defecto y una colección `cmi_indicator_settings` que el Superadmin usa para sobrescribir meta y umbrales. `ScorecardService` calcula el valor de cada indicador reutilizando `EarnedValueService`, `BaselineService`, `DeliverableAcceptanceService`/`ProjectDeliverable`, `Incident`, `ChangeRequest`, `RiskTracking` y `LessonLearnedService`; evalúa semáforo con `ScorecardEvaluator` (puro) y arma tendencias con `performance_measurements` y registros fechados. Tres colecciones nuevas de captura manual (`sponsor_satisfactions`, `training_sessions`, `team_movements`). `PortfolioScorecardService` produce ranking y presupuesto. `ScorecardExportService` genera PDF (dompdf) y Excel (openspout) desde el mismo DTO que renderiza la vista. El CMI básico (`CmiService`, spec 005) se conserva como "salud operativa" y sigue alimentando `/panel`.

## Technical Context

PHP 8.4 / Laravel 13, `mongodb/laravel-mongodb:^5.12`, Blade + Tailwind v4, Pest, Larastan nivel 6. Dependencias nuevas: `dompdf/dompdf` y `openspout/openspout`. Sin gráficos de JS externos: la tendencia se dibuja con SVG en línea (`<polyline>`) más tabla accesible equivalente.

## Constitution Check

| Principio | Evaluación | Estado |
|---|---|---|
| I. PMBOK 7 | Dominio **Medición**; las cuatro perspectivas mapean a Entrega, Interesados, Equipo y Aprendizaje | PASA |
| II. Aislamiento | `ProjectPolicy::view` para CMI y exportación del proyecto; `viewPortfolioCmi` y nueva `manageScorecard` solo Superadmin; captura con `editScorecardData` (gerente asignado, proyecto no archivado) | PASA |
| III. Trazabilidad | Auditoría de umbrales (antes/después), registros y exportaciones (`entity_type` `scorecard`) | PASA |
| IV. Test-First | Pruebas del evaluador, de paridad con la spec 008 y de exportación antes de las vistas | PASA |
| VI. Accesibilidad | Tablas con `<caption>`, estado en texto, SVG con `role="img"` y tabla equivalente | PASA |
| VII. MVC simple | Un servicio por concepto; el evaluador es puro | PASA |

## Decisiones de diseño

1. **Catálogo**: `config/scorecard.php` → `indicators.{key}` con `perspective`, `name`, `unit` (`ratio`, `percent`, `count`, `hours`, `score`), `direction` (`higher`|`lower`), `target`, `warning`, `critical`. En `higher`, verde si valor ≥ `warning`, ámbar si ≥ `critical`, rojo por debajo; en `lower`, verde si ≤ `warning`, ámbar si ≤ `critical`, rojo por encima. Coherencia: `higher` exige `critical ≤ warning ≤ target`; `lower` exige `target ≤ warning ≤ critical`. Los valores por defecto de `cpi` y `spi` leen `config/evm.php` para no duplicar.
2. **Claves** (13): financiera `cpi`, `budget_deviation` (% = (AC − EV)/BAC × 100, lower), `eac_vs_bac` (% = EAC/BAC × 100, lower); cliente `deliverables_accepted` (% aceptados/total, higher), `sponsor_satisfaction` (1–5, higher), `client_incidents_open` (count, lower); procesos `spi`, `milestones_met` (% hitos con fecha ≤ corte y tarea completa, higher), `changes_rejected_rate` (% rechazados/decididos, lower), `high_risks_open` (count, lower); aprendizaje `lessons_count` (count, higher), `training_hours` (hours, higher), `team_turnover` (% bajas/equipo, lower).
3. **Sin datos**: el valor es `null`; estado `sin_datos`; no cuenta para la salud (FR-018). Se añade el caso `SinDatos` a un enum propio `IndicatorStatus` (no se toca `HealthStatus`, usado por la 005 y la 008).
4. **Salud general** = peor `IndicatorStatus` de los indicadores con dato; si ninguno tiene dato, `Verde`... se mantiene la salud de la spec 005 combinada: `worst(health005, worst(scorecard))` y `Archivado` si archivado. Puntuación para ranking: rojo 3, ámbar 2, verde 1 por indicador, promedio; desempate: peor salud, más indicadores en rojo, nombre.
5. **Configuración**: colección `cmi_indicator_settings` (`key` único, `target`, `warning`, `critical`, `updated_by`, timestamps). `ScorecardSettingsService::effective(key)` mezcla config y override; `update` valida coherencia y audita `before/after`; `reset` borra el override.
6. **Tendencia**: `ScorecardTrend::from(series, direction)`. Puntos: para `cpi`, `spi`, `budget_deviation`, `eac_vs_bac` desde `performance_measurements` ordenadas por `cutoff_date`; `sponsor_satisfaction` desde sus valoraciones; `training_hours` acumulado por fecha; el resto, un punto "hoy" (historial insuficiente) salvo conteos con fecha (`lessons_count`, `client_incidents_open` no se reconstruyen). Estable si |Δ| ≤ 2 % del rango o 0,01 en ratios; mejora o empeora según `direction`.
7. **Captura**: modelos `SponsorSatisfaction`, `TrainingSession`, `TeamMovement`, servicios `ScorecardDataService` (alta/baja con auditoría y `ProjectPolicy::editScorecardData`), rutas bajo `/proyectos/{id}/cmi/{satisfaccion,capacitacion,equipo}`.
8. **Rotación**: bajas / tamaño de equipo (filas `team` de la línea base vigente; si es 0, bajas+altas; si no hay movimientos, 0 %; sin equipo ni movimientos → sin dato).
9. **Presupuesto del portafolio**: suma de `bac` y `ac` de cada proyecto con línea base (de `EarnedValueService::measure` a hoy); proyectos sin línea base se listan aparte.
10. **Exportación**: `ScorecardReport` (DTO) con `toArray()`; vista Blade `cmi/export-pdf` renderizada por dompdf; Excel con openspout (hoja por perspectiva y hoja de portafolio/presupuesto). Rutas `GET .../cmi/exportar/{pdf|excel}` y `/cmi/exportar/{pdf|excel}`.
11. **Rutas y vistas**: `/proyectos/{id}/cmi` pasa a mostrar las cuatro perspectivas y conserva la sección de salud operativa; `/admin/cmi/indicadores` (configuración); `/cmi` gana ranking y presupuesto.
12. **Fuera de alcance**: copias periódicas automáticas de indicadores, alertas por correo.
