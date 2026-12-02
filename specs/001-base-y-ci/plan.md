# Implementation Plan: Base técnica y pipeline de calidad

**Branch**: `001-base-y-ci` | **Date**: 2026-12-02 | **Spec**: [spec.md](spec.md)

**Input**: Feature specification from `/specs/001-base-y-ci/spec.md`

## Summary

Construir la base técnica ejecutable de la aplicación en **Laravel 13** (PHP 8.4, arquitectura MVC simple con Blade y Tailwind CSS v4) conectada a **MongoDB 8.0** (`mongodb/laravel-mongodb`), completamente reproducible en local mediante un único comando de **Docker Compose**, exponiendo una página pública de estado en español accesible (**WCAG 2.2 AA**) y un endpoint JSON `/health`. En paralelo, establecer el flujo de integración continua en **GitHub Actions** que ejecuta en orden análisis estático (Laravel Pint + Larastan), pruebas con cobertura (Pest + PCOV en Clover/JUnit), análisis y *Quality Gate* bloqueante en **SonarQube**, y publicación/actualización idempotente de un comentario consolidado en español en cada Pull Request.

## Technical Context

**Language/Version**: PHP 8.4 (en contenedor Docker `app`; el host no requiere PHP instalado) + JavaScript/Node 22 (build de assets con Vite).

**Primary Dependencies**: Laravel 13.x, `mongodb/laravel-mongodb` (`^5.12`, `ext-mongodb`), Tailwind CSS v4 (Vite), Laravel Pint, Larastan (`larastan/larastan:^3.0`), Pest (`pestphp/pest` + `pestphp/pest-plugin-laravel`) con driver `pcov`.

**Storage**: MongoDB 8.0 (servicio `mongodb` en Docker Compose). En `001-base-y-ci` solo se ejecuta `ping` de salud con *timeout* de `2000 ms` sin crear colecciones de negocio; PostgreSQL se incluye únicamente dentro del perfil opcional `quality` para SonarQube local.

**Testing**: Pest (sobre PHPUnit) con tests unitarios y de integración/feature escritos *Test-First*, cobertura mínima `>= 80 %` en `Services` y `Policies` e informes `build/logs/clover.xml` y `build/logs/junit.xml`.

**Target Platform**: Contenedores Linux (Docker Compose en local; `ubuntu-latest` en GitHub Actions) y navegadores modernos en escritorio (`>= 1280px`) y tableta (`>= 768px`).

**Project Type**: Aplicación web monolítica MVC (Laravel + Blade + Tailwind CSS) con pipeline CI/CD integrado.

**Performance Goals**: Arranque local completo con un solo comando en `< 5 minutos`; página de estado `/` y `/health` con respuesta `< 2 segundos`; ejecución completa del pipeline de PR en `< 10 minutos`.

**Constraints**: Interfaz 100 % en español, accesibilidad WCAG 2.2 nivel AA, modo *fail-closed* en errores de MongoDB (HTTP `503` sin fugas de credenciales/trazas) y en fallos o indisponibilidad del *Quality Gate*, y cero herramientas PHP requeridas en el host.

**Scale/Scope**: Spec `001` fundacional (1 controlador `StatusController`, 1 servicio `HealthCheckService`, 2 *Value Objects*, 1 vista Blade de estado, entorno Docker Compose y workflow `.github/workflows/ci.yml`). Excluye autenticación, usuarios, módulos PMBOK (specs `002+`) y Prometheus/Grafana (spec `011`).

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| Principio | Evaluación Pre-Research y Post-Design | Estado |
|---|---|---|
| **I. Marco PMBOK 7.ª Ed. y Flujo por Fases** | Spec `001` es base técnica transversal sin módulos funcionales PMBOK; prepara la aplicación sin introducir estructuras de PMBOK 6.ª ed. | ✅ PASA (N/A funcional en 001) |
| **II. Aislamiento por Proyecto y Mínimo Privilegio** | No hay usuarios ni proyectos aún; la página de estado es pública y no expone datos sensibles, secretos ni cadenas de conexión. | ✅ PASA (base preparada) |
| **III. Trazabilidad, Auditoría e Inmutabilidad** | Deja trazabilidad en cada PR mediante comentario automático único y versión/entorno en estado; la bitácora persistente inicia en spec `002`. | ✅ PASA |
| **IV. Test-First y Rigor en Métricas** | Se definen pruebas Pest unitarias y de integración antes de implementar (`HealthCheckService`, `StatusController`, rutas `/`, `/estado`, `/health`), con cobertura `>= 80 %` verificada por PCOV + SonarQube. | ✅ PASA |
| **V. Calidad Continua y Observabilidad CI/CD** | `.github/workflows/ci.yml` ejecuta Pint → Larastan → Pest + Clover → SonarQube Quality Gate bloqueante → comentario automático en PR. Prometheus/Grafana quedan diferidos por roadmap a spec `011`. | ✅ PASA |
| **VI. Usabilidad, Accesibilidad y Guía por Fases** | Vista Blade en español (`<html lang="es">`), semántica HTML5, contraste `>= 4.5:1`, foco visible, *responsive* escritorio/tableta y consulta previa a `modern-web-guidance` durante la implementación de UI. | ✅ PASA |
| **VII. MVC Simple en Laravel y MongoDB** | Controllers delgados (`StatusController`), Services (`HealthCheckService`), Blade + Tailwind CSS, MongoDB oficial (`mongodb/laravel-mongodb`) y Docker Compose, sin capas extra ni dependencias injustificadas. | ✅ PASA |
| **VIII. Specs Pequeñas y Entrega Incremental** | Alcance acotado a base ejecutable + CI; entregable independiente demostrable con un comando y PR verificado. | ✅ PASA |

**Resultado del Gate (Pre-Research y Post-Design)**: **APROBADO** — cero violaciones constitucionales.

## Arquitectura de referencia

```mermaid
flowchart TD
    Dev["Equipo de desarrollo"] -->|"docker compose up -d"| Web["Nginx (:8000)"]
    Web --> App["Laravel 13 MVC (PHP 8.4-FPM)"]
    App -->|"StatusController -> HealthCheckService"| View["Vista Blade + Tailwind (ES / WCAG 2.2 AA)"]
    App -->|"ping (timeout 2000 ms)"| Mongo[("MongoDB 8.0")]

    PR["Pull Request hacia main"] -->|"1. static-analysis"| SA["Laravel Pint + Larastan"]
    SA -->|"2. tests (servicio MongoDB 8.0)"| Tests["Pest + PCOV (clover.xml / junit.xml)"]
    Tests -->|"3. quality-gate"| Sonar["SonarQube Scan + Quality Gate"]
    SA -->|"if: always()"| Comment["4. pr-comment (comentario único ES)"]
    Tests -->|"if: always()"| Comment
    Sonar -->|"if: always()"| Comment
```

## Project Structure

### Documentation (this feature)

```text
specs/001-base-y-ci/
├── plan.md                        # Plan de implementación técnica
├── research.md                    # ADRs, compatibilidad y mitigación de casos borde
├── data-model.md                  # Entidades en memoria y convenciones MongoDB
├── quickstart.md                  # Guía de validación ejecutable de punta a punta
├── contracts/
│   ├── http-status-page.md        # Contrato de GET /, GET /estado y GET /health
│   └── ci-pr-comment.md           # Contrato del pipeline y comentario automático en PR
├── checklists/
│   └── requirements.md            # Checklist de calidad de especificación
└── tasks.md                       # Fase 2 (/speckit-tasks — generado)
```

### Source Code (repository root)

```text
.
├── .github/
│   ├── scripts/
│   │   ├── format-pr-comment.mjs
│   │   └── format-pr-comment.test.mjs
│   └── workflows/
│       └── ci.yml                 # Pipeline PR/main: Pint, Larastan, Pest, SonarQube, PR comment
├── app/
│   ├── Http/
│   │   └── Controllers/
│   │       └── StatusController.php
│   ├── Services/
│   │   └── HealthCheckService.php
│   └── Support/
│       ├── ServiceCheckResult.php
│       └── SystemHealthStatus.php
├── bootstrap/
├── config/
│   └── database.php               # Conexión 'mongodb' como conexión configurada
├── docker/
│   ├── nginx/
│   │   └── default.conf
│   └── php/
│       ├── Dockerfile             # PHP 8.4-FPM + ext-mongodb + pcov + Composer + Node
│       └── entrypoint.sh          # Arranque idempotente (vendor, .env, APP_KEY, assets)
├── public/
├── resources/
│   ├── css/
│   │   └── app.css                # Tailwind CSS v4
│   ├── js/
│   │   └── app.js
│   └── views/
│       ├── layouts/
│       │   └── app.blade.php      # Layout base WCAG 2.2 AA en español
│       └── status.blade.php       # Página de estado operativa/degradada
├── routes/
│   └── web.php                    # GET /, GET /estado, GET /health
├── tests/
│   ├── Feature/
│   │   ├── QualityPipelineConfigTest.php # Pruebas de contrato de configuración CI/calidad
│   │   └── StatusPageTest.php     # Pruebas de integración (/ , /estado, /health, 200 y 503)
│   └── Unit/
│       └── HealthCheckServiceTest.php
├── .dockerignore
├── .env.example
├── composer.json
├── docker-compose.yml             # Base (app, web, mongodb) + perfil opcional 'quality' (sonarqube)
├── package.json
├── phpstan.neon                   # Configuración Larastan nivel 6
├── phpunit.xml                    # Configuración Pest/PHPUnit con conexión mongodb de pruebas
├── pint.json                      # Reglas Laravel Pint
├── README.md                      # Guía breve de arranque local y pipeline
├── sonar-project.properties       # Configuración SonarQube + ruta de clover.xml
└── vite.config.js                 # Compilación de assets con Vite + Tailwind CSS v4
```

**Structure Decision**: Monolito MVC estándar de Laravel 13 en la raíz del repositorio (`app/`, `resources/`, `routes/`, `tests/`) respaldado por `docker/` y `.github/workflows/ci.yml`. Se evita cualquier carpeta de capas adicionales (como `Repositories/`) cumpliendo el Principio VII.

## Complexity Tracking

> No existen violaciones a la Constitución que requieran justificación en `001-base-y-ci`.

| Violation | Why Needed | Simpler Alternative Rejected Because |
|---|---|---|
| Ninguna | — | — |
