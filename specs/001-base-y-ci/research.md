# Investigación Técnica y Decisiones de Arquitectura: Base técnica y pipeline de calidad

**Feature Branch**: `001-base-y-ci` | **Date**: 2026-12-02 | **Spec**: [spec.md](spec.md)

## 1. Matriz de compatibilidad verificada

| Componente | Versión / Restricción | Notas de compatibilidad |
|---|---|---|
| **Entorno anfitrión** | Docker `29.10.1`, Docker Compose `5.8.1`, Node `v26.13.1`, Git `2.56.1` | Sin `php` ni `composer` en el host; toda ejecución PHP corre dentro del contenedor `app`. |
| **PHP** | `8.4` (`php:8.4-fpm-alpine` o `debian`) | Requerido `>= 8.3` por Laravel 13; incluye `ext-mongodb` (`^1.21` / `^2.0`) y `pcov` para cobertura rápida. |
| **Laravel** | `13.x` (última versión estable) | Arquitectura MVC simple con *Controllers* delgados, *Policies*, *Form Requests* y *Services*. |
| **MongoDB & ODM** | MongoDB `8.0` + `mongodb/laravel-mongodb:^5.12` | Soporte nativo para Laravel 13 (`illuminate/* ^13.0`) y PHP 8.4. |
| **Frontend base** | Blade + Tailwind CSS v4 (Vite) | Compilación de assets integrada en la imagen/entrypoint para evitar pasos manuales. |
| **Testing y cobertura** | Pest (`^3.x`/`^4.x` compatible con Laravel 13) + `pcov` | Genera `build/logs/clover.xml` (SonarQube) y `build/logs/junit.xml` (resumen en PR). |
| **Análisis estático** | Laravel Pint + Larastan (`larastan/larastan:^3.0`) | Larastan 3.x soporta Laravel 13 y PHP 8.4; nivel 6 configurado en `phpstan.neon`. |
| **Calidad en CI** | `SonarSource/sonarqube-scan-action@v5` + `sonarqube-quality-gate-action` | Ingesta de `clover.xml`, umbral bloqueante ≥ 80 % en código nuevo y cero defectos críticos. |

---

## 2. Decisiones de Arquitectura (ADRs)

### ADR-001: Laravel 13 MVC simple con Blade y Tailwind CSS v4

- **Decision**: Utilizar **Laravel 13** sobre **PHP 8.4** siguiendo estrictamente una arquitectura MVC simple (*Controllers* delgados, *Form Requests*, *Policies*, *Services* y vistas **Blade** con **Tailwind CSS v4** compilado con Vite), iniciando en esta spec con `StatusController`, `HealthCheckService` y `status.blade.php`.
- **Rationale**: Cumple de forma directa los Principios VI y VII de la Constitución sin introducir capas de indirección innecesarias (como *Repository Pattern*, *CQRS* o *API Gateway*) para una aplicación monolítica modular académica. Las vistas Blade garantizan renderizado rápido en servidor, control directo del HTML semántico para **WCAG 2.2 AA** e interfaz 100 % en español.
- **Alternatives considered**:
  - *Laravel como API pura + SPA en React/Vue*: descartado por duplicar repositorios/proyectos de build, incrementar complejidad y contradecir el stack definido en `plan.md` §5 y la Constitución.
  - *Arquitectura hexagonal o patrón Repository sobre `laravel-mongodb`*: descartado en `001` por añadir complejidad sin beneficio (YAGNI); los *Services* encapsulan directamente la lógica de negocio y el acceso a modelos/conexión.

### ADR-002: Persistencia en MongoDB 8.0 mediante `mongodb/laravel-mongodb:^5.12`

- **Decision**: Configurar **MongoDB 8.0** como base de datos principal mediante el driver oficial `mongodb/laravel-mongodb:^5.12` (extensión PHP `ext-mongodb`), estableciendo desde ahora las convenciones documentales en `data-model.md`. En la spec `001`, el `HealthCheckService` verifica la conectividad ejecutando un comando ligero `ping` con *timeout* acotado (`2000 ms`) sin crear colecciones de negocio.
- **Rationale**: `mongodb/laravel-mongodb` `5.12+` es el paquete oficial mantenido por MongoDB con soporte verificado para Laravel 13 y PHP 8.4. El uso de `ping` verifica la disponibilidad real del servidor y sus credenciales de red sin efectos secundarios en la base de datos.
- **Alternatives considered**:
  - *SQLite/PostgreSQL como almacenamiento primario*: descartado porque la Constitución exige MongoDB para todo el proyecto (PostgreSQL solo se usa de forma interna y aislada en el perfil opcional de SonarQube local).
  - *Verificación pasiva leyendo configuración o escribiendo documentos de prueba*: descartada porque no comprueba la red/autenticación real o introduce escrituras innecesarias en cada consulta de estado.

### ADR-003: Entorno local 100 % containerizado con perfiles opcionales en Docker Compose

- **Decision**: Proveer un entorno local reproducible con un único comando (`docker compose up -d`) compuesto por tres servicios base: `app` (PHP 8.4-FPM + Composer + Node/Vite con *entrypoint* idempotente que instala dependencias si faltan, compila assets si no existen, genera `APP_KEY` y limpia cachés), `web` (Nginx escuchando en `http://localhost:8000`) y `mongodb` (MongoDB 8.0 con *healthcheck*). Los servicios pesados de calidad (`sonarqube` + `sonarqube-db`) se ubican bajo el perfil opcional `quality` (`docker compose --profile quality up -d`), reservando el perfil `observability` para la spec `011`.
- **Rationale**: El host de desarrollo no dispone de `php` ni `composer` instalados localmente; ejecutar todo en `app` garantiza reproducibilidad idéntica entre desarrolladores y CI. Separar SonarQube en `--profile quality` permite que el arranque cotidiano con un comando complete muy por debajo de los 5 minutos exigidos por `SC-001` sin consumir varios GB de RAM innecesariamente.
- **Alternatives considered**:
  - *Requerir PHP/Composer locales en el host*: descartado porque falla en máquinas sin PHP instalado y rompe el requisito de arranque reproducible con un solo comando.
  - *Levantar SonarQube siempre en el arranque por defecto*: descartado por lentitud de arranque inicial (2–4 min extra) y alto consumo de memoria cuando solo se valida la aplicación.

### ADR-004: Pipeline de CI en GitHub Actions con 4 jobs encadenados y comentario idempotente

- **Decision**: Implementar `.github/workflows/ci.yml` activado en `pull_request` (hacia `main`) y `push` (a `main`) con 4 *jobs* dependientes en orden estricto:
  1. `static-analysis`: ejecuta `composer install`, `./vendor/bin/pint --test` y `./vendor/bin/phpstan analyse`.
  2. `tests` (`needs: static-analysis`, con contenedor de servicio `mongo:8.0`): ejecuta Pest con `pcov` generando `build/logs/clover.xml` y `build/logs/junit.xml`, extrae contadores (totales, aprobadas, fallidas, cobertura %) y sube artefactos de workflow.
  3. `quality-gate` (`needs: tests`): descarga `clover.xml`, valida la presencia de `SONAR_TOKEN` y `SONAR_HOST_URL` (fallando en modo *fail-closed* si faltan o si el servidor no responde), ejecuta `SonarSource/sonarqube-scan-action@v5` y bloquea con `SonarSource/sonarqube-quality-gate-action`.
  4. `pr-comment` (`needs: [static-analysis, tests, quality-gate]`, `if: always() && github.event_name == 'pull_request'`): usa `actions/github-script@v7` con un marcador HTML oculto (`<!-- pmbok-quality-report -->`) para crear o actualizar en español un único comentario consolidado en el PR.
- **Rationale**: Garantiza el orden estricto exigido por `FR-006`, impide la fusión cuando falla cualquier etapa (`FR-008`), satisface `FR-010` evitando spam de comentarios en múltiples *pushes* y asegura trazabilidad clara incluso si falla el análisis estático antes de llegar a las pruebas.
- **Alternatives considered**:
  - *Un único job monolítico*: descartado porque dificulta proteger la rama con comprobaciones independientes (`static-analysis`, `tests`, `quality-gate`) y mezcla responsabilidades.
  - *Publicar un comentario nuevo por cada commit del PR*: descartado porque incumple `FR-010` y `SC-005`.
  - *Omitir Quality Gate si no existen secretos configurados*: descartado porque viola el requisito *fail-closed* ante indisponibilidad o mala configuración del servicio de calidad.

---

## 3. Mitigación de casos borde (`spec.md`)

| Caso borde | Estrategia de diseño adoptada |
|---|---|
| **MongoDB indisponible al consultar `/` o `/health`** | `HealthCheckService` captura `\Throwable` tras *timeout* de `2000 ms`, marca `overallStatus = 'degraded'`, registra el detalle interno solo en el log del servidor y retorna HTTP `503` con mensaje seguro en español. |
| **Múltiples *pushes* consecutivos en el mismo PR** | `pr-comment` busca comentarios existentes con `<!-- pmbok-quality-report -->` y los actualiza (`issues.updateComment`) en lugar de crear uno nuevo; `concurrency` en el workflow cancela corridas obsoletas del mismo PR. |
| **Fallo temprano en análisis estático** | `tests` y `quality-gate` dependen (`needs:`) de las etapas previas y se omiten (`skipped`); `pr-comment` corre con `if: always()` e informa explícitamente la etapa fallida y el bloqueo de las posteriores. |
| **SonarQube caído o secretos faltantes** | `quality-gate` valida previamente los secretos y ejecuta el *Quality Gate* con *timeout* acotado; cualquier error falla el job (comportamiento *fail-closed*) y `pr-comment` reporta el bloqueo. |
| **PR desde fork sin permiso de escritura en comentarios** | `pr-comment` maneja el error HTTP `403` de la API de GitHub registrando un aviso controlado sin exponer tokens ni abortar falsamente los resultados de calidad ya evaluados en los *checks* requeridos. |
| **Re-ejecución de `docker compose up -d`** | El *entrypoint* del servicio `app` verifica existencia de `vendor/`, `public/build/manifest.json` y `APP_KEY` antes de actuar, logrando convergencia idempotente sin errores ni duplicación de contenedores. |
