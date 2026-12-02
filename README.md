# Gestor de Proyectos de Software (PMBOK 7.ª edición)

Aplicación web académica (UTPL) para gestionar proyectos de desarrollo de software siguiendo la **7.ª edición del PMBOK** (*Inicio → Planificación → Ejecución → Seguimiento y control → Cierre*) y cuadros de mando integrales (CMI), construida bajo metodología **Spec-Driven Development (SDD)** con GitHub Spec Kit.

---

## Prerrequisitos

- **Docker** (`>= 24`) y **Docker Compose** (`>= 2.20`)
- **Git**

*(No se requiere PHP ni Composer instalados en el sistema anfitrión: todo el ciclo PHP/Laravel corre dentro del contenedor `app`.)*

---

## Arranque local en un comando

```bash
docker compose up -d
```

Al iniciar por primera vez, el *entrypoint* de `app` instala dependencias si faltan, crea `.env` desde `.env.example`, genera `APP_KEY` y compila los assets con Vite. Luego ejecuta migraciones de índices MongoDB y el *seeder* idempotente inicial:

```bash
docker compose exec -T -u 1000:1000 -e HOME=/tmp app php artisan migrate --seed
```

Credenciales iniciales configurables en `.env` (`SEED_SUPERADMIN_NAME`, `SEED_SUPERADMIN_EMAIL`, `SEED_SUPERADMIN_PASSWORD`, con valores base en `.env.example`: `admin@pmbok.local` / `CambioObligatorio2026!`).

Rutas principales:

- **Página de estado (ES / WCAG 2.2 AA):** `http://localhost:8000` y `http://localhost:8000/estado`
- **Diagnóstico JSON:** `http://localhost:8000/health` (`200 OK` operativo · `503 Service Unavailable` degradado si MongoDB no responde)
- **Autenticación y recuperación:** `http://localhost:8000/login` y `http://localhost:8000/contrasena/olvide` (`MAIL_MAILER=log` registra los enlaces de recuperación en `storage/logs/laravel.log`)
- **Panel privado:** `http://localhost:8000/panel`
- **Gestión de usuarios (solo Superadmin):** `http://localhost:8000/admin/usuarios`
- **Bitácora de auditoría (solo Superadmin):** `http://localhost:8000/admin/auditoria`
- **Proyectos (aislamiento estricto por gerente / lectura global Superadmin):** `http://localhost:8000/proyectos`
- **MongoDB 8.0:** puerto `27017` (configurable con `MONGODB_PORT`)

### Perfil opcional de calidad (SonarQube local)

```bash
docker compose --profile quality up -d
```

Expone SonarQube Community en `http://localhost:9000` respaldado por PostgreSQL.

---

## Comandos de calidad y pruebas

Ejecutar dentro del contenedor `app` (sin requerir PHP en el host):

```bash
# Formato de código (Laravel Pint)
docker compose exec -T -u 1000:1000 -e HOME=/tmp app ./vendor/bin/pint --test

# Análisis estático (Larastan nivel 6)
docker compose exec -T -u 1000:1000 -e HOME=/tmp app ./vendor/bin/phpstan analyse --memory-limit=512M

# Pruebas (Pest) con cobertura mínima del 80 % e informes CI
docker compose exec -T -u 1000:1000 -e HOME=/tmp app ./vendor/bin/pest --coverage --min=80 --coverage-clover=build/logs/clover.xml --log-junit=build/logs/junit.xml

# Compilación de assets frontend
npm run build

# Pruebas unitarias del formateador de comentarios de PR (Node 22+)
node --test .github/scripts/format-pr-comment.test.mjs
```

---

## Pipeline de CI/CD y protección de rama en GitHub

El flujo [`.github/workflows/ci.yml`](.github/workflows/ci.yml) se ejecuta en cada `pull_request` hacia `main` y cada `push` a `main` en cuatro etapas encadenadas:

1. **`static-analysis`**: `composer install`, `npm ci && npm run build`, Pint (`--test`) y Larastan (`analyse`).
2. **`tests`** (`needs: static-analysis`, servicio `mongo:8.0`): `node --test .github/scripts/format-pr-comment.test.mjs` y Pest con PCOV (`--min=80`, generando `clover.xml` y `junit.xml`).
3. **`quality-gate`** (`needs: tests`): exige `SONAR_TOKEN` y `SONAR_HOST_URL` en modo *fail-closed*, ejecuta `SonarSource/sonarqube-scan-action@v5` y evalúa el *Quality Gate* con `SonarSource/sonarqube-quality-gate-action`.
4. **`pr-comment`** (`needs: [static-analysis, tests, quality-gate]`, `if: always() && github.event_name == 'pull_request'`): crea o actualiza de forma idempotente el único comentario consolidado en español usando el marcador `<!-- pmbok-quality-report -->`.

### Configuración recomendada en GitHub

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
- Roadmap de especificaciones: [`plan.md`](plan.md)
- Constitución del proyecto: [`.specify/memory/constitution.md`](.specify/memory/constitution.md)
- Guía de desarrollo del repositorio: [`CLAUDE.md`](CLAUDE.md)
