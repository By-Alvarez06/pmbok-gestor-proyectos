# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Estado del proyecto

Proyecto académico (UTPL) de gestión de proyectos alineado al PMBOK 7.ª edición, desarrollado bajo **Spec-Driven Development (SDD)** con GitHub Spec Kit (`.specify/memory/constitution.md` v1.0.0) y el roadmap en `plan.md`.

La spec `001-base-y-ci` está implementada con la base ejecutiva en **Laravel 13** (PHP 8.4-FPM en Docker), **MongoDB 8.0** (`mongodb/laravel-mongodb`), vistas Blade + Tailwind CSS v4, página pública de estado (`/`, `/estado`, `/health`) y el pipeline de CI en `.github/workflows/ci.yml` (Pint, Larastan, Pest + PCOV, SonarQube Quality Gate y comentario automático en PR).

## Estructura principal y comandos verificados

- `app/Http/Controllers/StatusController.php`, `app/Services/HealthCheckService.php`, `app/Support/` (`ServiceCheckResult`, `SystemHealthStatus`)
- `resources/views/layouts/app.blade.php`, `resources/views/status.blade.php` (español, WCAG 2.2 AA)
- `docker/` (`php/Dockerfile`, `php/entrypoint.sh`, `nginx/default.conf`), `docker-compose.yml`
- `.github/workflows/ci.yml`, `.github/scripts/format-pr-comment.mjs`, `sonar-project.properties`, `pint.json`, `phpstan.neon`
- `specs/001-base-y-ci/` (`spec.md`, `plan.md`, `research.md`, `data-model.md`, `contracts/`, `quickstart.md`, `tasks.md`)

```bash
# Levantar entorno base (app + Nginx en :8000 + MongoDB 8.0)
docker compose up -d

# Perfil opcional con SonarQube local (:9000)
docker compose --profile quality up -d

# Verificaciones de calidad dentro del contenedor app (no requiere PHP en host)
docker compose exec -T -u 1000:1000 app ./vendor/bin/pint --test
docker compose exec -T -u 1000:1000 app ./vendor/bin/phpstan analyse
docker compose exec -T -u 1000:1000 app ./vendor/bin/pest --coverage --min=80 --coverage-clover=build/logs/clover.xml --log-junit=build/logs/junit.xml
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
