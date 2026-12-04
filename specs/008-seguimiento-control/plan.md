# Implementation Plan: Seguimiento, control y cambios

**Branch**: `008-seguimiento-control` | **Date**: `2026-12-04` | **Spec**: [spec.md](spec.md)

## Summary

Cinco colecciones nuevas (`performance_measurements`, `change_requests`, `baseline_versions`, `risk_trackings`, `lessons_learned`) gestionadas por servicios delgados; un cálculo de valor ganado puro y testeable (`EarnedValueService`) que lee la línea base vigente (`BaselineService`, ahora versionada) y las métricas de la `007` (`ExecutionMetricsService`); un servicio que aplica cambios estructurados y crea una versión nueva de la línea base (`BaselineVersionService`); sincronización automática de los dos entregables `seg-*` (patrón `ExecutionDeliverableSync`) y una instantánea de `Seguimiento y control` (`ControlSnapshot`). Sin dependencias nuevas.

## Technical Context

PHP 8.4 / Laravel 13, `mongodb/laravel-mongodb:^5.12`, Blade + Tailwind v4, Pest, Larastan nivel 6. La línea base v1 sigue siendo la instantánea congelada de `Planificación`; las versiones posteriores viven en `baseline_versions` (copia completa por versión, un documento por versión) y nunca se modifican. Los cálculos de EVM no se persisten salvo cuando el gerente guarda una medición.

## Constitution Check

| Principio | Evaluación | Estado |
|---|---|---|
| I. PMBOK 7 y fases | Dominios **Medición** (EVM, lecciones) e **Incertidumbre** (riesgos, cambios); entregables `seg-*` derivados de datos reales; el paso a `Cierre` sigue exigiendo aprobación de la PMO | PASA |
| II. Aislamiento | Nuevas habilidades `editControl` (gerente asignado, fase `Seguimiento y control`) y `decideChange` (solo Superadmin); `{changeRequest}`, `{tracking}`, `{lesson}` se validan contra el proyecto de la ruta; `403` auditado `project_control` | PASA |
| III. Trazabilidad | Auditoría de toda escritura y decisión; versiones de línea base inmutables con su solicitud de origen | PASA |
| IV. Test-First | Casos numéricos de EVM (BAC 10 000 / PV 5 000 / EV 4 000 / AC 4 500) y de versionado antes de las vistas | PASA |
| VI. Accesibilidad | Semáforo con texto y valor, formularios con errores en línea, tablas con `<caption>`, `<dialog>` nativo | PASA |
| VII. MVC simple | Un servicio por concepto; solo `EarnedValueService` y `BaselineVersionService` se separan por reutilización (`009`, `010`) | PASA |
| VIII. Specs pequeñas | Cuatro historias independientes; P2 (riesgos, lecciones) al final | PASA (spec grande, mitigado con historias independientes) |

## Decisiones de diseño

1. **Ventana de escritura**: `editControl` permite solo `Seguimiento y control`; las lecciones usan `editExecution` (`Ejecución` y `Seguimiento y control`) porque la spec las admite en ambas fases. Todo lo demás es de solo lectura fuera de `Seguimiento y control`, con el proyecto archivado o con solicitud de paso pendiente (`ControlGuard`, misma regla que `ExecutionGuard` pero solo para esa fase).
2. **Línea base versionada**: `BaselineService::current` devuelve la versión de mayor número de `baseline_versions` o, si no hay, la instantánea de `Planificación` (v1, con `version = 1` añadido a la lectura). Añade `versions()` (v1 + posteriores) y `version($n)`. Los consumidores de la `007` (`DeliverableAcceptanceService`, `BaselineService::quality`) no cambian: leen siempre la vigente.
3. **PV**: BAC × Σ(dᵢ × fᵢ) / Σ dᵢ, con dᵢ = duración de la actividad en días (fin − inicio + 1; hito = 1) y fᵢ = fracción transcurrida a la fecha de corte, limitada a 0–1. Es coherente con la ponderación de EV de la `007`.
4. **EV y AC**: EV = BAC × `weightedProgressAt(corte)`; AC = `actualCostTo(corte)`. No se recalcula nada en `EarnedValueService`.
5. **Índices**: CPI = EV/AC, SPI = EV/PV; con divisor 0 devuelven `null` («No calculable»). EAC = BAC/CPI (si CPI es `null` o 0, `null`), ETC = EAC − AC, VAC = BAC − EAC.
6. **Semáforos**: `config/evm.php` con umbrales por índice (`verde ≥ 0,95`, `ámbar ≥ 0,85`, `rojo` por debajo) y reutilización de `HealthStatus`; un índice `null` no tiene semáforo y se explica en texto.
7. **Mediciones guardadas**: el cálculo se muestra siempre al vuelo; «Registrar medición» guarda una copia histórica con la versión de línea base usada. `seg-valor-ganado-semaforos` = ≥ 1 medición guardada.
8. **Solicitud de cambio**: una sección por solicitud (`type` = `alcance`, `cronograma` o `costo`) con lista `changes` de operaciones `{op: add|update|remove, item_id?, fields}`. El análisis de impacto (alcance, cronograma, costo) es texto libre obligatorio al enviar. Estados: `borrador` → `pendiente` → `aprobada` | `rechazada`.
9. **Aprobación**: solo Superadmin; la aprobación es atómica (actualización condicionada a `status = pendiente`) y `BaselineVersionService::createFrom` aplica las operaciones sobre la versión vigente, valida el resultado y crea `baseline_versions` con número consecutivo (índice único `project_id + number`). Si la validación falla la solicitud queda `pendiente` y se informa el motivo.
10. **Validación de versión**: montos ≥ 0, `fin ≥ inicio`, nombres obligatorios, `depends_on` sin referencias a actividades eliminadas (se limpian) y no se elimina un elemento de alcance con entregable presentado o aceptado; si el entregable está «En trabajo» se elimina junto con el elemento (auditado).
11. **Riesgos**: `risk_trackings` se materializa de forma idempotente desde `plan.risks` de la línea base (índice único `project_id + risk_id`) y admite riesgos nuevos (`source = nuevo`) con sus propios campos. Estados `identificado`, `vigilado`, `mitigado`, `materializado`, `cerrado`; historial embebido; vínculo opcional a incidente o solicitud de cambio.
12. **Entregable `seg-riesgos-cambios-lecciones`**: completo cuando hay ≥ 1 lección, ≥ 1 solicitud resuelta o ≥ 1 riesgo con seguimiento, y ninguna solicitud `pendiente`.
13. **Cierre**: la regla 12 ya impide solicitar el paso a `Cierre` con solicitudes pendientes (ambos entregables `seg-*` son obligatorios); la `009` añadirá la comprobación al aprobar el cierre.
14. **Fuera de alcance**: panel PMO de solicitudes pendientes, exportaciones y edición de umbrales (`010`), y gestión de foco tras errores de validación (`012`).

## Entregables gestionados (se añaden a `MANAGED_TEMPLATE_CODES`)

`seg-valor-ganado-semaforos` (≥ 1 medición guardada) y `seg-riesgos-cambios-lecciones` (regla 12). `ControlDeliverableSync` solo recalcula en `Seguimiento y control`. Los tests de la `003` que usan `seg-valor-ganado-semaforos` como ejemplo manual se adaptan a un entregable de `Cierre`.

## Auditoría

`performance_measurement.recorded`; `change_request.created|updated|submitted|approved|rejected|deleted`; `baseline_version.created`; `risk_tracking.created|updated|status_changed|deleted`; `lesson_learned.created|updated|deleted`; `project.deliverable_synced` (motor). `access.denied` con `entity_type = project_control`.

## Rutas (`projects.` bajo `/proyectos/{project}`)

Ver [contracts/http-control.md](contracts/http-control.md).

## Código

```text
app/Enums/{ChangeRequestType,ChangeRequestStatus,RiskTrackingStatus,LessonCategory}.php
app/Models/{PerformanceMeasurement,ChangeRequest,BaselineVersion,RiskTracking,LessonLearned}.php + database/factories/*
config/evm.php
database/migrations/2026_12_07_000015_create_control_indexes.php
database/migrations/2026_12_07_000016_recalculate_control_deliverables.php
app/Services/{EarnedValueService,PerformanceMeasurementService,ChangeRequestService,BaselineVersionService,RiskTrackingService,LessonLearnedService,ControlGuard,ControlDeliverableSync,ControlSnapshot}.php
app/Services/BaselineService.php (+ versions, version, current versionado)
app/Http/Requests/{MeasurementRequest,ChangeRequestRequest,ChangeDecisionRequest,RiskTrackingRequest,RiskStatusRequest,LessonRequest}.php
app/Http/Controllers/{ProjectControlController,PerformanceMeasurementController,ChangeRequestController,BaselineVersionController,RiskTrackingController,LessonLearnedController}.php
app/Policies/ProjectPolicy.php (+ editControl, decideChange) · bootstrap/app.php · routes/web.php · AppServiceProvider (etiqueta ControlSnapshot)
resources/views/projects/control/{show,changes,change,baselines,risks,lessons}.blade.php (+ partials/subnav, semaforo)
tests/Unit/{EarnedValueServiceTest,BaselineVersionServiceTest,ChangeRequestServiceTest,PerformanceMeasurementServiceTest,RiskTrackingServiceTest,LessonLearnedServiceTest,ControlDeliverableSyncTest,ControlSnapshotTest}.php
tests/Feature/{ProjectControlTest,ChangeRequestFlowTest,ControlPhaseWorkflowTest,ControlMigrationTest}.php
tests/Concerns/RefreshesMongoDatabase.php (+ 5 colecciones)
```
