---

description: "Lista de tareas ordenada y ejecutable para la especificación 001-base-y-ci"
---

# Tasks: Base técnica y pipeline de calidad

**Input**: Design documents from `/specs/001-base-y-ci/`

**Prerequisites**: `plan.md` (requerido), `spec.md` (requerido), `research.md`, `data-model.md`, `contracts/`, `quickstart.md`

**Tests**: Los tests son **OBLIGATORIOS** conforme al Principio IV de la Constitución (*Test-First* / TDD). Escribe las pruebas fallando antes de implementar cada historia de usuario y exige cobertura `>= 80 %` en `app/Services/` y `app/Support/` (y futuras `Policies`).

**Organization**: Las tareas están agrupadas por fase e historia de usuario (`US1`, `US2`, `US3`) para permitir implementación y validación independientes.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Puede ejecutarse en paralelo (archivos distintos, sin dependencias incompletas)
- **[Story]**: Historia de usuario a la que pertenece (`US1`, `US2`, `US3`) — solo en fases de historias de usuario
- Todas las tareas incluyen rutas exactas de archivo desde la raíz del repositorio

## Path Conventions

- Monolito MVC estándar de Laravel 13 en la raíz del repositorio: `app/`, `config/`, `resources/`, `routes/`, `tests/`, `docker/`, `.github/`

---

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Inicialización de contenedores, esqueleto Laravel 13, dependencias MongoDB y herramientas base de calidad

- [X] T001 Crear la imagen PHP 8.4-FPM (`ext-mongodb`, `pcov`, Composer, Node 22) en `docker/php/Dockerfile` y el script de arranque idempotente (`vendor/`, `.env`, `APP_KEY`, build de assets) en `docker/php/entrypoint.sh`
- [X] T002 [P] Crear la configuración del servidor web Nginx sirviendo `public/` hacia `app:9000` en `docker/nginx/default.conf`
- [X] T003 [P] Crear la orquestación local (`app`, `web` en puerto `8000`, `mongodb` 8.0 con *healthcheck* y perfil opcional `quality` con SonarQube) en `docker-compose.yml` y actualizar exclusiones (`vendor/`, `node_modules/`, `public/build/`, `build/logs/`) en `.gitignore`
- [X] T004 Inicializar el esqueleto Laravel 13 MVC con Tailwind CSS v4 (Vite) dentro del contenedor `app` generando `composer.json`, `package.json`, `artisan`, `bootstrap/`, `config/`, `public/`, `routes/` y `.env.example` (`DB_CONNECTION=mongodb`, `APP_LOCALE=es`)
- [X] T005 Instalar y fijar dependencias PHP y de calidad (`mongodb/laravel-mongodb:^5.12`, `laravel/pint`, `larastan/larastan:^3.0`, `pestphp/pest`, `pestphp/pest-plugin-laravel`) en `composer.json` y `composer.lock`
- [X] T006 [P] Configurar las reglas de formato de Laravel Pint en `pint.json` y el análisis estático Larastan nivel 6 en `phpstan.neon`
- [X] T007 [P] Configurar Pest, la conexión de pruebas MongoDB y los directorios de cobertura sobre `app/` en `phpunit.xml`, `tests/Pest.php` y `tests/TestCase.php`

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Configuración transversal obligatoria antes de implementar cualquier historia de usuario

**⚠️ CRITICAL**: Ninguna tarea de `US1`, `US2` o `US3` puede comenzar hasta completar esta fase

- [X] T008 Configurar la conexión `mongodb` (con *timeout* de `2000 ms`, `MONGODB_URI`, `MONGODB_DATABASE`) en `config/database.php`, el campo `version` en `config/app.php` y las variables base en `.env.example`
- [X] T009 [P] Configurar la compilación de Tailwind CSS v4 con Vite en `vite.config.js`, `resources/css/app.css` y `resources/js/app.js`
- [X] T010 Validar el arranque único (`docker compose up -d`) y confirmar ejecución inicial limpia de `./vendor/bin/pint --test`, `./vendor/bin/phpstan analyse` y `./vendor/bin/pest` dentro del contenedor `app`

**Checkpoint**: Entorno base ejecutable — las historias de usuario pueden iniciar desde aquí

---

## Phase 3: User Story 1 - Arranque local reproducible y página de estado (Priority: P1) 🎯 MVP

**Goal**: Levantar la aplicación y MongoDB con un único comando y exponer una página de estado pública en español accesible (WCAG 2.2 AA) junto con `/health` en estado operativo (`200`) y degradado (`503`).

**Independent Test**: Ejecutar `docker compose up -d`, abrir `http://localhost:8000` y `http://localhost:8000/estado` y verificar `curl -i http://localhost:8000/health` (`200 OK`); detener `mongodb` con `docker compose stop mongodb` y confirmar estado degradado en español con `503 Service Unavailable` sin trazas ni credenciales; ejecutar `tests/Unit/HealthCheckServiceTest.php` y `tests/Feature/StatusPageTest.php` en verde.

### Tests for User Story 1 (MANDATORY — Test-First) ⚠️

> **NOTE: Write these tests FIRST, ensure they FAIL before implementation**

- [X] T011 [P] [US1] Escribir pruebas unitarias de `HealthCheckService` (estado operativo ante `ping` exitoso y degradado ante excepción o *timeout* sin exponer trazas ni credenciales) en `tests/Unit/HealthCheckServiceTest.php`
- [X] T012 [P] [US1] Escribir pruebas de integración/contrato para `GET /`, `GET /estado` y `GET /health` en escenarios `200 OK` y `503 Service Unavailable` (incluyendo `<html lang="es">`, regiones semánticas y ausencia de secretos) conforme a `specs/001-base-y-ci/contracts/http-status-page.md` en `tests/Feature/StatusPageTest.php`

### Implementation for User Story 1

- [X] T013 [P] [US1] Crear el *Value Object* inmutable `ServiceCheckResult` en `app/Support/ServiceCheckResult.php` implementando `ServiceCheckResult.name`, `ServiceCheckResult.label`, `ServiceCheckResult.status`, `ServiceCheckResult.message` y `ServiceCheckResult.latencyMs` según `specs/001-base-y-ci/data-model.md`
- [X] T014 [P] [US1] Crear el *Value Object* inmutable `SystemHealthStatus` en `app/Support/SystemHealthStatus.php` implementando `SystemHealthStatus.overallStatus`, `SystemHealthStatus.checkedAt`, `SystemHealthStatus.appVersion`, `SystemHealthStatus.environment` y `SystemHealthStatus.checks` según `specs/001-base-y-ci/data-model.md`
- [X] T015 [US1] Implementar `HealthCheckService` ejecutando `ping` con *timeout* de `2000 ms` sobre la conexión `mongodb`, registrando errores internamente sin exponer detalles al cliente y retornando `SystemHealthStatus` en `app/Services/HealthCheckService.php` (depende de T013, T014)
- [X] T016 [US1] Implementar `StatusController` (`show` y `health` con códigos `200` y `503`) en `app/Http/Controllers/StatusController.php` y registrar las rutas `GET /`, `GET /estado` y `GET /health` en `routes/web.php` (depende de T015)
- [X] T017 [US1] Consultar la skill `modern-web-guidance` e implementar el layout base WCAG 2.2 AA en español (`resources/views/layouts/app.blade.php`) y la vista de estado operativa/degradada (`resources/views/status.blade.php`) conforme a `specs/001-base-y-ci/contracts/http-status-page.md`
- [X] T018 [US1] Ejecutar `T011` y `T012` dentro del contenedor `app` verificando cobertura `>= 80 %` en `app/Services/` y `app/Support/` y validar los Escenarios 1 y 2 de `specs/001-base-y-ci/quickstart.md`

**Checkpoint**: User Story 1 (MVP) completamente funcional y verificable de forma independiente

---

## Phase 4: User Story 2 - Verificación automática de calidad con bloqueo en Pull Requests (Priority: P1)

**Goal**: Ejecutar automáticamente en cada Pull Request la cadena ordenada Pint + Larastan → Pest con cobertura PCOV (Clover/JUnit) → SonarQube *Quality Gate* bloqueante (*fail-closed* con cobertura `>= 80 %` en lógica nueva).

**Independent Test**: Verificar el contrato estructural y de umbrales mediante `tests/Feature/QualityPipelineConfigTest.php`, ejecutar la cadena completa equivalente dentro del contenedor `app` confirmando generación de `build/logs/clover.xml` y `build/logs/junit.xml` con cobertura `>= 80 %`, y validar en un PR hacia `main` que las tres comprobaciones bloquean el merge ante fallos.

### Tests for User Story 2 (MANDATORY — Test-First) ⚠️

> **NOTE: Write these tests FIRST, ensure they FAIL before implementation**

- [X] T019 [P] [US2] Escribir pruebas de verificación de configuración y contrato del pipeline (`sonar-project.properties`, `phpstan.neon`, `pint.json`, orden `static-analysis` → `tests` → `quality-gate` y validación *fail-closed* de secretos en `.github/workflows/ci.yml`) conforme a `specs/001-base-y-ci/contracts/ci-pr-comment.md` en `tests/Feature/QualityPipelineConfigTest.php`

### Implementation for User Story 2

- [X] T020 [P] [US2] Crear la configuración de SonarQube (`sonar.sources=app`, `sonar.tests=tests`, `sonar.php.coverage.reportPaths=build/logs/clover.xml`, `sonar.php.tests.reportPath=build/logs/junit.xml`) en `sonar-project.properties`
- [X] T021 [US2] Implementar el workflow de integración continua con concurrencia por PR y los jobs encadenados `static-analysis` (`composer install`, `npm ci && npm run build`, Pint y Larastan), `tests` (servicio `mongo:8.0`, Pest + PCOV generando `clover.xml` y `junit.xml` y outputs de métricas) y `quality-gate` (validación *fail-closed* de `SONAR_TOKEN`/`SONAR_HOST_URL` + `SonarSource/sonarqube-scan-action@v5` + `sonarqube-quality-gate-action`) en `.github/workflows/ci.yml`
- [X] T022 [US2] Ejecutar el flujo local equivalente (`pint --test`, `phpstan analyse`, `pest --coverage --min=80 --coverage-clover=build/logs/clover.xml --log-junit=build/logs/junit.xml`) dentro del contenedor `app` confirmando que `T019` pasa y los informes XML quedan generados

**Checkpoint**: User Stories 1 y 2 funcionales y verificables independientemente

---

## Phase 5: User Story 3 - Comentario automático consolidado en el Pull Request (Priority: P2)

**Goal**: Publicar y actualizar de forma idempotente en cada Pull Request un único comentario consolidado en español con análisis estático, resumen de pruebas, porcentaje de cobertura, estado del *Quality Gate* y enlace al informe detallado.

**Independent Test**: Ejecutar `node --test .github/scripts/format-pr-comment.test.mjs` verificando las 3 plantillas de respuesta y el marcador idempotente `<!-- pmbok-quality-report -->`, comprobar el job `pr-comment` en `tests/Feature/QualityPipelineConfigTest.php` y verificar en un PR con dos *pushes* consecutivos que el comentario se actualiza sin duplicarse.

### Tests for User Story 3 (MANDATORY — Test-First) ⚠️

> **NOTE: Write these tests FIRST, ensure they FAIL before implementation**

- [X] T023 [P] [US3] Escribir pruebas unitarias con `node --test` cubriendo los escenarios aprobado, fallo temprano en análisis estático/pruebas y fallo de *Quality Gate* (marcador `<!-- pmbok-quality-report -->`, enlace al detalle y ausencia de secretos) conforme a `specs/001-base-y-ci/contracts/ci-pr-comment.md` en `.github/scripts/format-pr-comment.test.mjs`

### Implementation for User Story 3

- [X] T024 [US3] Implementar el formateador ESM sin dependencias externas del comentario consolidado en español en `.github/scripts/format-pr-comment.mjs`
- [X] T025 [US3] Añadir `node --test .github/scripts/format-pr-comment.test.mjs` al job `tests` y agregar el job `pr-comment` (`needs: [static-analysis, tests, quality-gate]`, `if: always() && github.event_name == 'pull_request'`, actualización idempotente por marcador `<!-- pmbok-quality-report -->` y manejo controlado de HTTP `403` en *forks*) en `.github/workflows/ci.yml`
- [X] T026 [US3] Ampliar la validación de `pr-comment` en `tests/Feature/QualityPipelineConfigTest.php` y ejecutar `node --test .github/scripts/format-pr-comment.test.mjs` más `./vendor/bin/pest` para confirmar todas las pruebas en verde

**Checkpoint**: Todas las historias de usuario (`US1`, `US2`, `US3`) están implementadas y verificadas

---

## Phase 6: Polish & Cross-Cutting Concerns

**Purpose**: Documentación operativa, actualización de guías del repositorio y validación integral de cierre de la spec

- [X] T027 [P] Documentar prerrequisitos, arranque en un comando, comandos locales de calidad, perfil `quality` de SonarQube, secretos de CI y protección de rama en `README.md`
- [X] T028 [P] Actualizar la estructura real de archivos y los comandos verificados de Docker, Pint, Larastan y Pest en `CLAUDE.md`
- [X] T029 Ejecutar la validación integral de `specs/001-base-y-ci/quickstart.md` (Escenarios 1, 2 y 3, idempotencia de `docker compose up -d`, verificación automática de accesibilidad WCAG 2.2 AA sobre el HTML renderizado de `http://localhost:8000` mediante `StatusPageTest.php` + comprobación automatizada de estructura/atributos/contraste, y cobertura `>= 80 %`)

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: Sin dependencias — inicia de inmediato (`T001` → `T007`).
- **Foundational (Phase 2)**: Depende de Phase 1 — **BLOQUEA** todas las historias de usuario (`T008`–`T010`).
- **User Story 1 (Phase 3 — P1)**: Depende de Phase 2 — independiente de `US2` y `US3`.
- **User Story 2 (Phase 4 — P1)**: Depende de Phase 2 — independiente de `US1` (para `min=80` sobre código de aplicación usa las clases existentes de `US1` si ya está completada, o las pruebas del propio módulo).
- **User Story 3 (Phase 5 — P2)**: Depende de Phase 4 (`US2`), ya que amplía `.github/workflows/ci.yml` con el job `pr-comment` consumiendo los outputs de `static-analysis`, `tests` y `quality-gate`.
- **Polish (Phase 6)**: Depende de completar `US1`, `US2` y `US3`.

### User Story Dependencies

- **User Story 1 (`US1`)**: Inicia tras Phase 2; entrega el MVP ejecutable en local (`docker compose up -d` + página de estado).
- **User Story 2 (`US2`)**: Inicia tras Phase 2; entrega el pipeline de calidad bloqueante en PRs.
- **User Story 3 (`US3`)**: Inicia tras `T021` (`US2`); entrega el comentario automático consolidado e idempotente en PRs.

### Within Each User Story

- Los tests (`T011`–`T012`, `T019`, `T023`) **DEBEN** escribirse y fallar antes de la implementación (*Test-First* / TDD).
- *Value Objects* (`T013`, `T014`) antes del *Service* (`T015`).
- *Service* (`T015`) antes del *Controller* y rutas (`T016`).
- Validación completa de la historia antes de darla por terminada.

### Parallel Opportunities

- **Phase 1**: `T002` y `T003` en paralelo tras `T001`; `T006` y `T007` en paralelo tras `T005`.
- **Phase 3 (`US1`)**: `T011` y `T012` en paralelo (tests); `T013` y `T014` en paralelo (*Value Objects*); `T017` puede avanzar en paralelo una vez definido el contrato de `StatusController` (`T016`).
- **Phase 4 (`US2`)**: `T019` (test) se escribe y verifica fallando primero antes de crear `T020` y `T021` (siguiendo TDD).
- **Phase 6**: `T027` y `T028` en paralelo antes de `T029`.

---

## Parallel Example: User Story 1

```bash
# Lanzar en paralelo las pruebas Test-First de US1:
Task: "T011 [P] [US1] tests/Unit/HealthCheckServiceTest.php"
Task: "T012 [P] [US1] tests/Feature/StatusPageTest.php"

# Lanzar en paralelo los Value Objects de US1:
Task: "T013 [P] [US1] app/Support/ServiceCheckResult.php"
Task: "T014 [P] [US1] app/Support/SystemHealthStatus.php"
```

---

## Implementation Strategy

### MVP First (User Story 1 Only)

1. Completar Phase 1: Setup (`T001`–`T007`).
2. Completar Phase 2: Foundational (`T008`–`T010`).
3. Completar Phase 3: User Story 1 (`T011`–`T018`).
4. **STOP and VALIDATE**: Confirmar `docker compose up -d`, `http://localhost:8000`, `/health` (`200` y `503`) y cobertura `>= 80 %`.

### Incremental Delivery

1. Setup + Foundational → Entorno Docker + Laravel 13 + MongoDB listo.
2. User Story 1 (`T011`–`T018`) → Base ejecutable y página de estado (MVP local).
3. User Story 2 (`T019`–`T022`) → Calidad automatizada y *Quality Gate* bloqueante en CI.
4. User Story 3 (`T023`–`T026`) → Comentario consolidado e idempotente en cada PR.
5. Polish (`T027`–`T029`) → Documentación (`README.md`, `CLAUDE.md`) y validación final de `quickstart.md`.

---

## Notes

- `[P]` indica tareas ejecutables en paralelo por operar sobre archivos distintos sin dependencias abiertas.
- `[USx]` vincula cada tarea con su historia de usuario en `specs/001-base-y-ci/spec.md`.
- Toda ejecución PHP/Composer/Pint/Larastan/Pest corre dentro del contenedor `app` (`docker compose exec app ...`), sin requerir PHP en el host.
- La validación real de `quality-gate` y `pr-comment` contra GitHub Actions y SonarQube requiere configurar `SONAR_TOKEN`, `SONAR_HOST_URL` y protección de rama en el repositorio remoto antes del merge del primer PR.
