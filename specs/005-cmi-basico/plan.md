# Implementation Plan: CMI básico

**Branch**: `005-cmi-basico` | **Date**: `2026-12-03` | **Spec**: [spec.md](spec.md)

## Summary

Dos pantallas de solo lectura calculadas al vuelo: CMI de proyecto (`/proyectos/{project}/cmi`) y CMI de portafolio (`/cmi`, Superadmin). Un único servicio `CmiService` calcula los tres indicadores de salud con umbrales de `config/cmi.php` y devuelve objetos de valor inmutables (`ProjectCmi`, `PortfolioCmi`, `HealthIndicator`). Sin colecciones ni dependencias nuevas.

## Technical Context

PHP 8.4 / Laravel 13, MongoDB (solo lectura de `projects`, `phase_transitions`, `phase_deliverable_templates`, `users`), Blade + Tailwind v4, Pest + Larastan nivel 6. Rendimiento: el CMI del portafolio evalúa cada proyecto con `PhaseEngineService::evaluate()` (≈3 consultas por proyecto); aceptable para decenas de proyectos (ver Assumptions).

## Constitution Check

| Principio | Evaluación | Estado |
|---|---|---|
| I. PMBOK 7 | Dominio *Medición*; sin tocar el motor de fases | PASA |
| II. Aislamiento | `ProjectPolicy::view` para el proyecto; nueva habilidad `viewPortfolioCmi` solo Superadmin; `403` auditado (`entity_type = cmi`) | PASA |
| III. Trazabilidad | Solo lectura: no hay acciones de dominio que auditar; los accesos denegados sí | PASA |
| IV. Test-First | Tests unitarios del servicio (umbrales en los bordes) y de integración (aislamiento, conteos) antes de las vistas | PASA |
| VI. Accesibilidad | Estado con texto e icono, `<caption>`, un `<h1>` | PASA |
| VII. MVC simple | Controlador delgado, servicio, objetos de valor `readonly`; sin interfaces nuevas | PASA |
| VIII. Specs pequeñas | Dos pantallas y un servicio | PASA |

## Source Code

```text
config/cmi.php
app/Enums/HealthStatus.php                  # verde, ambar, rojo, archivado (+ severity())
app/Support/{HealthIndicator,ProjectCmi,PortfolioCmi}.php
app/Services/CmiService.php
app/Http/Controllers/CmiController.php      # project(), portfolio()
app/Policies/ProjectPolicy.php              # + viewPortfolioCmi
bootstrap/app.php                           # entity_type cmi
routes/web.php                              # projects.cmi.show, cmi.portfolio
resources/views/cmi/{project,portfolio}.blade.php
resources/views/components/health-badge.blade.php
resources/views/{dashboard,projects/show,layouts/app}.blade.php   # enlaces
tests/Unit/CmiServiceTest.php, tests/Feature/CmiTest.php
```

## Reglas de cálculo

- `daysInPhase = floor(now - enteredAt)`; `enteredAt` = `decided_at` de la última transición `aprobada` con `to_phase = fase actual` (retrocesos incluidos) o `created_at` del proyecto.
- Tiempo en fase: `> critical_days` rojo, `> warning_days` ámbar, si no verde.
- Avance: sin obligatorios → verde; si `daysInPhase < grace_days` → verde; `ratio < critical` rojo, `< warning` ámbar, si no verde.
- Solicitud pendiente: sin solicitud → verde; antigüedad en días `> critical_days` rojo, `> warning_days` ámbar.
- Salud general = indicador de mayor severidad; archivado → `HealthStatus::Archivado` sin indicadores.
