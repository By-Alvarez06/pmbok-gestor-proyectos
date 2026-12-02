# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Estado del proyecto

Proyecto académico (UTPL) de gestión de proyectos alineado al PMBOK 7.ª edición, desarrollado bajo **Spec-Driven Development (SDD)** con GitHub Spec Kit (`.specify/memory/constitution.md` v1.0.0) y el roadmap en `plan.md`.

La spec `001-base-y-ci` estableció la base ejecutiva en **Laravel 13** (PHP 8.4-FPM en Docker), **MongoDB 8.0** (`mongodb/laravel-mongodb`), vistas Blade + Tailwind CSS v4, página pública de estado (`/`, `/estado`, `/health`) y el pipeline de CI en `.github/workflows/ci.yml` (Pint, Larastan, Pest + PCOV, SonarQube Quality Gate y comentario automático en PR).

La spec `002-usuarios-roles` incorporó autenticación propia por sesión (`/login`, `/logout`, `/contrasena/olvide`, `/contrasena/restablecer/{token}`), roles estrictos (`UserRole`: `superadmin` y `administrador`), CRUD administrativo (`/admin/usuarios*`) con protección del último Superadmin activo, aislamiento por proyecto (`ProjectPolicy`, `Project::visibleTo()`, `/proyectos*`), bitácora inmutable `audit_logs` (`/admin/auditoria`) y el *seeder* idempotente inicial (`SEED_SUPERADMIN_*`).

## Estructura principal y comandos verificados

- `app/Enums/UserRole.php`, `app/Models/` (`User`, `PasswordResetToken`, `AuditLog`, `Project`), `app/Policies/` (`UserPolicy`, `ProjectPolicy`, `AuditLogPolicy`)
- `app/Services/` (`HealthCheckService`, `AuditService`, `PasswordResetService`, `UserManagementService`)
- `app/Http/Controllers/` (`StatusController`, `DashboardController`, `ProjectAccessController`, `Auth/*`, `Admin/*`), `app/Http/Middleware/EnsureUserIsActive.php`, `app/Http/Requests/`
- `app/Support/` (`ServiceCheckResult`, `SystemHealthStatus`)
- `resources/views/` (`layouts/app.blade.php`, `status.blade.php`, `dashboard.blade.php`, `errors/403.blade.php`, `auth/*`, `admin/users/*`, `admin/audit/*`, `projects/*`, todas en español y WCAG 2.2 AA)
- `database/migrations/` (índices MongoDB) y `database/seeders/DatabaseSeeder.php` (Superadmin inicial mediante `SEED_SUPERADMIN_NAME`, `SEED_SUPERADMIN_EMAIL`, `SEED_SUPERADMIN_PASSWORD`)
- `docker/` (`php/Dockerfile`, `php/entrypoint.sh`, `nginx/default.conf`), `docker-compose.yml`
- `.github/workflows/ci.yml`, `.github/scripts/format-pr-comment.mjs`, `sonar-project.properties`, `pint.json`, `phpstan.neon`
- `specs/001-base-y-ci/` y `specs/002-usuarios-roles/` (`spec.md`, `plan.md`, `research.md`, `data-model.md`, `contracts/`, `quickstart.md`, `tasks.md`)

```bash
# Levantar entorno base (app + Nginx en :8000 + MongoDB 8.0)
docker compose up -d

# Inicializar índices MongoDB y Superadmin por defecto (idempotente)
docker compose exec -T -u 1000:1000 -e HOME=/tmp app php artisan migrate --seed

# Perfil opcional con SonarQube local (:9000)
docker compose --profile quality up -d

# Verificaciones de calidad dentro del contenedor app (no requiere PHP en host)
npm run build
docker compose exec -T -u 1000:1000 -e HOME=/tmp app ./vendor/bin/pint --test
docker compose exec -T -u 1000:1000 -e HOME=/tmp app ./vendor/bin/phpstan analyse --memory-limit=512M
docker compose exec -T -u 1000:1000 -e HOME=/tmp app ./vendor/bin/pest --coverage --min=80 --coverage-clover=build/logs/clover.xml --log-junit=build/logs/junit.xml
node --test .github/scripts/format-pr-comment.test.mjs
```

## Marco de referencia: PMBOK 7.ª edición

Todos los entregables de gestión de proyectos siguen la **7.ª edición del PMBOK**: 12 principios, 8 dominios de desempeño (interesados, equipo, enfoque de desarrollo y ciclo de vida, planificación, trabajo del proyecto, entrega, medición, incertidumbre), modelos/métodos/artefactos y adaptación (tailoring). No estructurar el trabajo por los 49 procesos ni las 10 áreas de conocimiento de la 6.ª edición salvo petición expresa.

## Skills del proyecto

Las skills viven en `.claude/skills/` y se instalaron con el CLI `skills`; `skills-lock.json` fija el repositorio de origen, el commit y el hash de cada una. No edites a mano las carpetas de skills: reinstala o actualiza con el CLI.

```bash
# Instalar una skill para Claude Code en este proyecto
npx skills add <url-del-repo> --skill <nombre> -a claude-code -y
```

| Skill | Origen | Uso |
|---|---|---|
| `pmbok-project-management` | zzafergok/skills | Inicio, planificación, riesgos, cambios, seguimiento y cierre de proyectos |
| `senior-architect` | alirezarezvani/claude-skills | Decisiones de arquitectura, ADRs, diagramas Mermaid (incluye scripts Python en `scripts/`) |
| `modern-web-guidance` | GoogleChrome/modern-web-guidance | Buenas prácticas actuales de HTML/CSS/JS del lado del cliente |
| `chrome-extensions` | GoogleChrome/modern-web-guidance | Extensiones de Chrome con Manifest V3 |
