# Gestor de Proyectos de Software (PMBOK 7.ª edición)

Aplicación web académica (UTPL) para gestionar proyectos de desarrollo de software siguiendo la **7.ª edición del PMBOK** (*Inicio → Planificación → Ejecución → Seguimiento y control → Cierre*) y cuadros de mando integrales (CMI), construida bajo metodología **Spec-Driven Development (SDD)** con GitHub Spec Kit.

---

## 1. Estado actual del proyecto (specs `001`–`012`)

| Spec | Rama / Estado | Alcance implementado |
|---|---|---|
| `001-base-y-ci` | Integrada en `main` | Esqueleto **Laravel 13** (PHP 8.4-FPM en Docker) + **MongoDB 8.0**, Tailwind CSS v4, vistas públicas de estado (`/`, `/estado`, `/health`), Pint, Larastan nivel 6, Pest + PCOV, SonarQube Quality Gate y comentario automático en PR. |
| `002-usuarios-roles` | Integrada en `main` | Autenticación propia por sesión (`/login`, `/logout`, `/contrasena/olvide`), roles (`Superadmin` / `Administrador`), gestión de usuarios (`/admin/usuarios*`) con protección al último Superadmin activo, aislamiento base por proyecto (`ProjectPolicy` + `Project::visibleTo()`), captura `403` (`access.denied`) y bitácora inmutable `audit_logs` (`/admin/auditoria`). |
| `003-portafolio-fases` | Implementada en `003-portafolio-fases` | Alta, edición y reasignación de gerente en proyectos (`/admin/proyectos/*`), filtros combinados del portafolio (`/proyectos`), catálogo configurable de entregables por fase vinculados a los 8 dominios de desempeño PMBOK 7 (`/admin/entregables/*` con 15 entregables semilla), motor secuencial estricto de las 5 fases (`PhaseEngineService`), aprobación/rechazo/retroceso excepcional con snapshot congelado, archivo en solo lectura al aprobar `Cierre` e indicador guiado WCAG 2.2 AA (`phase-stepper.blade.php`). |
| `004-fase-inicio` | Implementada en `004-fase-inicio` | Acta de constitución con estados `borrador` → `lista_para_aprobacion` → `aprobada` y bloqueo optimista por versión (`/proyectos/{id}/acta`), decisión del sponsor registrada por el Superadmin con historial y copia de presupuesto y fechas al proyecto, registro de interesados con matriz de poder e interés 2×2 accesible (`/proyectos/{id}/interesados`), entregables de Inicio sincronizados automáticamente por el motor de fases, instantánea de acta e interesados al pasar a Planificación y actas pendientes en el panel PMO. |
| `005-cmi-basico` | Implementada en `005-cmi-basico` | CMI de proyecto (`/proyectos/{id}/cmi`: fase, días en la fase, entregables obligatorios y semáforo de salud explicado) y CMI del portafolio para el Superadmin (`/cmi`: distribución por fase y gerente, solicitudes pendientes y proyectos con alertas). Umbrales por defecto en `config/cmi.php`. |
| `006-fase-planificacion` | Implementada en `006-fase-planificacion` | Plan del proyecto (`/proyectos/{id}/planificacion`): enfoque, alcance/EDT, cronograma con Gantt, presupuesto, equipo, RACI, riesgos, comunicaciones y calidad. Las líneas base se congelan al aprobar el paso a Ejecución. |
| `007-fase-ejecucion` | Implementada en `007-fase-ejecucion` | Tablero Kanban de tareas con botones «Mover a…» y avance (`/proyectos/{id}/ejecucion`), horas y costo real por tarea (`/ejecucion/horas`), incidentes con resolución (`/ejecucion/incidentes`) y presentación y aceptación de entregables por el cliente (`/ejecucion/entregables`). Los 3 entregables `eje-*` se sincronizan solos, el resumen se congela en la instantánea de `Ejecución` y `ExecutionMetricsService` deja avance y costo real listos para el valor ganado de la `008`. Editable en `Ejecución` y `Seguimiento y control`. |
| `008-seguimiento-control` | Implementada en `008-seguimiento-control` | Valor ganado a una fecha de corte con semáforos de costo y cronograma (`/proyectos/{id}/seguimiento`) y mediciones guardadas; solicitudes de cambio de alcance, cronograma o costo que decide el Superadmin y crean versiones inmutables de la línea base (`/seguimiento/cambios`, `/seguimiento/lineas-base`); seguimiento de riesgos (`/seguimiento/riesgos`) y lecciones aprendidas (`/seguimiento/lecciones`). Los 2 entregables `seg-*` se sincronizan solos y el resumen se congela al pasar a `Cierre`. |
| `009-fase-cierre` | Implementada en `009-fase-cierre` | Condiciones de cierre (entregables aceptados, sin cambios pendientes), informe final frente a las líneas base, consolidación de lecciones con marca de compartidas, aprobación del cierre por la PMO con archivo en solo lectura y biblioteca de lecciones de proyectos archivados (`/lecciones`). |
| `010-cmi-completo` | Implementada en `010-cmi-completo` | Cuadro de mando integral en cuatro perspectivas con 13 indicadores (`/proyectos/{id}/cmi`), metas y umbrales configurables por el Superadmin (`/admin/cmi/indicadores`), tendencia, captura manual de satisfacción, capacitación y rotación, ranking de salud y presupuesto del portafolio (`/cmi`) y exportación a PDF y Excel. |
| `011-observabilidad` | Implementada en `011-observabilidad` | Endpoint `/metrics` en formato Prometheus protegido por token, perfil Docker `observability` con Prometheus y Grafana, reglas de alerta, prueba de carga y job de CI con resultados en el comentario del PR. Ver [docs/observabilidad.md](docs/observabilidad.md). |
| `012-ux-accesibilidad-entrega` | Implementada en `012-ux-accesibilidad-entrega` | Auditoría automática de accesibilidad en la suite de pruebas, evaluación de Nielsen y WCAG 2.2 AA ([docs/auditoria-ux.md](docs/auditoria-ux.md)), páginas de error y resumen de errores, datos de demostración con `demo:cargar` y documentación de entrega. |

---

## 2. Prerrequisitos

- **Docker** (`>= 24`) y **Docker Compose** (`>= 2.20`)
- **Node.js** (`>= 22`, para compilar assets locales con Vite y probar el formateador JS de PR)
- **Git**

*(No se requiere PHP ni Composer instalados en el sistema anfitrión: todo el ciclo PHP/Laravel corre dentro del contenedor `app`.)*

---

## 3. Arranque local desde cero y carga de datos

```bash
# 1. Asegurar main actualizado (o crear/cambiar a tu rama de spec)
git checkout main && git pull --ff-only origin main

# 2. Levantar entorno base: PHP 8.4 (app), Nginx (:8000) y MongoDB 8.0 (:27017)
docker compose up -d

# 3. Compilar assets frontend (CSS Tailwind v4 + JS)
npm install && npm run build

# 4. Crear índices MongoDB y cargar datos semilla idempotentes
docker compose exec -T -u 1000:1000 -e HOME=/tmp app php artisan migrate --seed
```

Si necesitas restablecer la base de datos local desde cero en cualquier momento:

```bash
docker compose exec -T -u 1000:1000 -e HOME=/tmp app php artisan migrate:fresh --seed --force
```

### Datos iniciales creados por `--seed`

1. **Superadmin inicial** (`DatabaseSeeder`, configurable en `.env` con `SEED_SUPERADMIN_NAME`, `SEED_SUPERADMIN_EMAIL` y `SEED_SUPERADMIN_PASSWORD`):
   - **Correo por defecto:** `admin@pmbok.local`
   - **Contraseña por defecto:** `CambioObligatorio2026!`
2. **Catálogo base PMBOK 7** (`PhaseDeliverableTemplateSeeder`):
   - `15` entregables distribuidos en las 5 fases (`Inicio`, `Planificación`, `Ejecución`, `Seguimiento y control`, `Cierre`) vinculados a los 8 dominios de desempeño del PMBOK 7.ª edición.
   - Ejecutar `php artisan db:seed --force` nuevamente es idempotente y no duplica usuarios ni plantillas.
3. **Demostración del portafolio** (`DemoPortfolioSeeder`, **solo con `APP_ENV=local`** o con `php artisan demo:cargar`): tres gerentes `gerente.a@pmbok.local`, `gerente.b@pmbok.local` y `gerente.c@pmbok.local` (contraseña `SEED_DEMO_PASSWORD`, por defecto `DemoGerente2026!`) y cinco proyectos, descritos abajo.

*(Nota sobre permisos en Docker Linux: usar `-u 1000:1000 -e HOME=/tmp` evita generar caches o artefactos propiedad de `root` en la carpeta del proyecto.)*

### Perfil opcional de calidad (SonarQube local)

```bash
docker compose --profile quality up -d
```

Expone SonarQube Community en `http://localhost:9000` respaldado por PostgreSQL.

---

## 4. Mapa de rutas y guía rápida para probar la aplicación

| Rol requerido | Ruta | Descripción |
|---|---|---|
| Público | `http://localhost:8000` · `/estado` | Página de estado del sistema (ES / WCAG 2.2 AA) |
| Público | `http://localhost:8000/health` | Diagnóstico JSON (`200 OK` / `503` si falla MongoDB) |
| Invitado | `http://localhost:8000/login` | Inicio de sesión por correo y contraseña |
| Invitado | `http://localhost:8000/contrasena/olvide` | Solicitud de recuperación (enlace temporal en `storage/logs/laravel.log`) |
| Autenticado | `http://localhost:8000/panel` | Panel inicial según rol (y conteo de pasos pendientes para Superadmin) |
| Autenticado | `http://localhost:8000/proyectos` | Portafolio filtrado (`Superadmin` ve todos en lectura; `Administrador` solo los suyos) |
| Autenticado | `http://localhost:8000/proyectos/{id}` | Indicador de 5 fases, entregables activos, transiciones e historial |
| Autenticado | `http://localhost:8000/proyectos/{id}/acta` | Acta de constitución (edita el gerente en `Inicio`; el Superadmin registra la decisión del sponsor) |
| Autenticado | `http://localhost:8000/proyectos/{id}/interesados` | Registro de interesados y matriz de poder e interés |
| Autenticado | `http://localhost:8000/proyectos/{id}/cmi` | Cuadro de mando del proyecto (gerente asignado y Superadmin) |
| Superadmin | `http://localhost:8000/cmi` | Cuadro de mando del portafolio |
| Superadmin | `http://localhost:8000/admin/usuarios` | Alta, edición, cambio de rol y activación/desactivación de cuentas |
| Superadmin | `http://localhost:8000/admin/proyectos/crear` | Registro de proyecto en `Inicio` con asignación de gerente activo `Administrador` |
| Superadmin | `http://localhost:8000/admin/entregables` | Catálogo configurable de entregables por fase y dominios PMBOK 7 |
| Superadmin | `http://localhost:8000/admin/cmi/indicadores` | Metas y umbrales de los 13 indicadores del CMI |
| Autenticado | `http://localhost:8000/lecciones` | Biblioteca de lecciones de proyectos archivados |
| Superadmin | `http://localhost:8000/admin/auditoria` | Consulta filtrable de la bitácora inmutable `audit_logs` |

### Flujo recomendado para probar manualmente

1. **Crear un gerente (`Administrador`)**: inicia sesión en `/login` con `admin@pmbok.local` / `CambioObligatorio2026!`, ve a `/admin/usuarios/crear` y registra un usuario con rol **Administrador**.
2. **Registrar un proyecto**: abre `/admin/proyectos/crear`, asigna ese gerente y comprueba que el proyecto nace en fase **Inicio** y estado **Activo**.
3. **Probar el motor de fases e aislamiento**:
   - Inicia sesión como el **Administrador** asignado: en `/proyectos/{id}` verás los entregables pendientes y el botón de solicitar paso bloqueado hasta completar todos los obligatorios; intenta abrir `/admin/usuarios` o `/admin/entregables` para comprobar el `403` auditado.
   - Marca todos los entregables obligatorios de `Inicio` con una nota de evidencia y envía la solicitud de paso a `Planificación`.
   - Vuelve como **Superadmin** para probar rechazo con motivo o aprobación formal hacia `Planificación`, retroceso excepcional o consulta de todos los eventos en `/admin/auditoria`.
4. **Probar recuperación de contraseña en local**: como `MAIL_MAILER=log`, el enlace temporal de `/contrasena/olvide` se escribe en el log local:
   ```bash
   tail -n 40 storage/logs/laravel.log
   ```

---

## 4.1 Demostración en un solo comando

```bash
# Recrea la base, carga el Superadmin, el catálogo y la demostración, e imprime las credenciales
docker compose exec -T -u 1000:1000 -e HOME=/tmp app php artisan demo:cargar --fresh
```

Sin `--fresh` conserva los datos existentes y no duplica nada. En producción el comando se niega a ejecutarse salvo con `--force`.

| Usuario | Rol | Contraseña por defecto |
|---|---|---|
| `admin@pmbok.local` | Superadmin | `CambioObligatorio2026!` |
| `gerente.a@pmbok.local` | Administrador | `DemoGerente2026!` |
| `gerente.b@pmbok.local` | Administrador | `DemoGerente2026!` |
| `gerente.c@pmbok.local` | Administrador | `DemoGerente2026!` |

| Proyecto | Gerente | Fase | Salud en el CMI |
|---|---|---|---|
| `DEMO-VERDE` | A | Ejecución | Verde |
| `DEMO-AMBAR` | B | Seguimiento y control | Ámbar |
| `DEMO-ROJO` | C | Planificación | Rojo |
| `DEMO-INICIO` | A | Inicio (acta aprobada) | Verde |
| `DEMO-ARCHIVO` | B | Cierre (archivado) | Archivado |

Las fechas de la demostración son relativas al día de la carga, para que los semáforos sean estables. Guías de uso: [Superadmin](docs/guia-superadmin.md) y [gerente](docs/guia-gerente.md).

## 5. Comandos de calidad y pruebas

Ejecutar antes de cada *commit* y *Pull Request*:

```bash
# Compilar assets Vite (CSS/JS)
npm run build

# Formato de código (Laravel Pint)
docker compose exec -T -u 1000:1000 -e HOME=/tmp app ./vendor/bin/pint --test

# Análisis estático (Larastan nivel 6; requiere --memory-limit=512M en contenedor)
docker compose exec -T -u 1000:1000 -e HOME=/tmp app ./vendor/bin/phpstan analyse --memory-limit=512M

# Suite completa (Pest) con cobertura mínima del 80 % e informes CI
docker compose exec -T -u 1000:1000 -e HOME=/tmp app ./vendor/bin/pest --coverage --min=80 --coverage-clover=build/logs/clover.xml --log-junit=build/logs/junit.xml

# Ejecutar un archivo de prueba puntual durante el TDD
docker compose exec -T -u 1000:1000 -e HOME=/tmp app ./vendor/bin/pest tests/Feature/PhaseEngineWorkflowTest.php

# Pruebas unitarias del formateador de comentarios de PR (Node 22+)
node --test .github/scripts/format-pr-comment.test.mjs
```

---

## 6. Cómo continuar con las specs `004`–`012` siguiendo SDD

El roadmap completo y los prompts base están en [`plan.md`](plan.md) y los principios obligatorios en [`.specify/memory/constitution.md`](.specify/memory/constitution.md).

### Specs pendientes y dependencias

| ID | Rama | Spec | Depende de |
|---|---|---|---|
| `004` | `004-fase-inicio` | Fase de Inicio (acta de constitución, interesados, sponsor) — **implementada** | `003` |
| `005` | `005-cmi-basico` | CMI básico de proyecto y de portafolio — **implementada** | `004` |
| `006` | `006-fase-planificacion` | Fase de Planificación y líneas base — **implementada** | `004` |
| `007` | `007-fase-ejecucion` | Fase de Ejecución (Kanban, horas, costos reales, incidentes) — **implementada** | `006` |
| `008` | `008-seguimiento-control` | Seguimiento, control (EVM) y solicitudes de cambio — **implementada** | `007` |
| `009` | `009-fase-cierre` | Fase de Cierre e informe final — **implementada** | `008` |
| `010` | `010-cmi-completo` | CMI completo (Balanced Scorecard y exportación PDF/Excel) — **implementada** | `005`, `008` |
| `011` | `011-observabilidad` | Monitoreo con Prometheus y Grafana en CI/CD — **implementada** | `001`, `003` |
| `012` | `012-ux-accesibilidad-entrega` | Auditoría UX/WCAG, seeders de demostración y entrega — **implementada** | `009`, `010`, `011` |

### Ciclo de trabajo obligatorio por spec

1. Sincroniza `main` (`git checkout main && git pull --ff-only origin main`).
2. **`/speckit-specify`**: genera `specs/NNN-nombre/spec.md` y crea la rama `NNN-nombre` (solo qué y por qué, sin tecnología). Usa el prompt correspondiente de [`plan.md`](plan.md).
3. **`/speckit-clarify`**: resuelve ambigüedades antes de diseñar.
4. **`/speckit-plan`**: genera `plan.md`, `research.md`, `data-model.md`, `contracts/` y `quickstart.md` cumpliendo el *Constitution Check*.
5. *(Opcional recomendado en 004–010)* **`/speckit-checklist`**.
6. **`/speckit-tasks`**: genera `tasks.md` agrupado por historia de usuario con pruebas **antes** que implementación (*Test-First*).
7. **`/speckit-analyze`**: verifica consistencia cruzada antes de programar.
8. **`/speckit-implement`**: ejecuta en TDD estricto, verifica Pint, Larastan, Pest (`>= 80 %` en Services y Policies) y WCAG 2.2 AA en español.
9. Abre el Pull Request hacia `main` y verifica que pasen `static-analysis`, `tests`, `quality-gate` y el comentario automático.

### Reglas críticas del repositorio para el equipo

- **Test-First obligatorio**: escribe primero los tests unitarios y de integración en rojo, confirma que fallan y luego implementa.
- **Aislamiento estricto**: toda consulta o acción de proyecto debe pasar por `ProjectPolicy` y `Project::visibleTo()`, con pruebas de `403` para gerentes ajenos.
- **Auditoría inmutable**: registra eventos relevantes mediante `AuditService::record()` y protege contra edición/eliminación.
- **Base de datos MongoDB en pruebas**: si tu spec agrega nuevas colecciones MongoDB, añade sus nombres al listado de limpieza en [`tests/Concerns/RefreshesMongoDatabase.php`](tests/Concerns/RefreshesMongoDatabase.php).
- **Skills compartidas**: consulta `pmbok-project-management` (004–010), `senior-architect` (arquitectura/MongoDB) y `modern-web-guidance` (UI/WCAG). **No edites a mano** `.claude/skills/` ni `skills-lock.json`.

---

## 7. Pipeline de CI/CD y protección de rama en GitHub

La observabilidad (métricas, panel, alertas y medición por PR) está documentada en [docs/observabilidad.md](docs/observabilidad.md).

El flujo [`.github/workflows/ci.yml`](.github/workflows/ci.yml) se ejecuta en cada `pull_request` hacia `main` y cada `push` a `main` en cinco etapas encadenadas (la de observabilidad solo en pull requests):

1. **`static-analysis`**: `composer install`, `npm ci && npm run build`, Pint (`--test`) y Larastan (`./vendor/bin/phpstan analyse --memory-limit=512M`).
2. **`tests`** (`needs: static-analysis`, servicio `mongo:8.0`): `php artisan migrate --force`, `node --test .github/scripts/format-pr-comment.test.mjs` y Pest con PCOV (`--min=80`, generando `clover.xml` y `junit.xml`).
3. **`quality-gate`** (`needs: tests`): exige `SONAR_TOKEN` y `SONAR_HOST_URL` en modo *fail-closed*, ejecuta `SonarSource/sonarqube-scan-action@v5` y evalúa el *Quality Gate* con `SonarSource/sonarqube-quality-gate-action`.
4. **`observability`** (solo en PR): levanta un entorno temporal con Prometheus y Grafana, ejecuta una prueba de carga corta y comprueba los umbrales de latencia y errores.
5. **`pr-comment`** (`needs: [static-analysis, tests, quality-gate]`, `if: always() && github.event_name == 'pull_request'`): crea o actualiza de forma idempotente el único comentario consolidado en español usando el marcador `<!-- pmbok-quality-report -->`.

### Configuración en GitHub

1. Configurar en **Settings → Secrets and variables → Actions**:
   - Secret `SONAR_TOKEN`: token de análisis de SonarQube / SonarCloud.
   - Variable o Secret `SONAR_HOST_URL`: URL pública de la instancia de SonarQube (p. ej. `https://sonarcloud.io` o servidor propio).
2. Activar regla de protección de rama en `main` marcando como **Required status checks**:
   - `static-analysis`
   - `tests`
   - `quality-gate`

---

## Documentación SDD

- Requisitos generales: [`prompt.md`](prompt.md)
- Roadmap de especificaciones y prompts por spec: [`plan.md`](plan.md)
- Constitución del proyecto: [`.specify/memory/constitution.md`](.specify/memory/constitution.md)
- Guía técnica para el equipo y asistentes: [`CLAUDE.md`](CLAUDE.md)

## Documentación de entrega

- Arquitectura y diagramas: [`docs/arquitectura.md`](docs/arquitectura.md)
- Modelo de datos: [`docs/modelo-de-datos.md`](docs/modelo-de-datos.md)
- Guía del Superadmin: [`docs/guia-superadmin.md`](docs/guia-superadmin.md)
- Guía del gerente: [`docs/guia-gerente.md`](docs/guia-gerente.md)
- Auditoría de UX y accesibilidad: [`docs/auditoria-ux.md`](docs/auditoria-ux.md)
- Observabilidad: [`docs/observabilidad.md`](docs/observabilidad.md)
