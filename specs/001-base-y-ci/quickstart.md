# Guía Rápida de Validación: Base técnica y pipeline de calidad

**Feature Branch**: `001-base-y-ci` | **Date**: 2026-12-02 | **Plan**: [plan.md](plan.md)

Esta guía describe los escenarios ejecutables para comprobar que el entorno local, la página de estado, las pruebas con cobertura y el flujo de calidad en Pull Requests funcionan de punta a punta, conforme a los contratos de [http-status-page.md](contracts/http-status-page.md) y [ci-pr-comment.md](contracts/ci-pr-comment.md).

## Prerrequisitos

- **Docker** (`>= 24`) y **Docker Compose** (`>= 2.20`) instalados y con el demonio en ejecución.
- **Git** instalado (para validación de flujo en Pull Requests).
- No se requiere `php` ni `composer` instalados en el sistema anfitrión: toda ejecución PHP corre dentro del servicio `app`.

---

## Escenario 1: Arranque único y página de estado operativa

1. Levantar los servicios base en un solo comando desde la raíz del repositorio:

   ```bash
   docker compose up -d
   ```

2. Esperar a que los contenedores `app`, `web` y `mongodb` alcancen estado saludable:

   ```bash
   docker compose ps
   ```

3. Validar la página de estado en español y el endpoint JSON según [http-status-page.md](contracts/http-status-page.md):
   - Abrir `http://localhost:8000` (o `http://localhost:8000/estado`) en el navegador y comprobar que muestra **"Sistema operativo"**, ambos componentes en verde/texto explícito y accesibilidad básica por teclado.
   - Comprobar el código HTTP y la carga JSON:

   ```bash
   curl -i http://localhost:8000/health
   ```

   **Resultado esperado**: respuesta `HTTP/1.1 200 OK` con `"status": "operational"` y el check `"mongodb"` en `"ok"`.

4. Verificar idempotencia ejecutando nuevamente `docker compose up -d` y confirmando que no falla ni duplica contenedores.

---

## Escenario 2: Simulación de estado degradado (MongoDB no disponible)

1. Detener temporalmente el servicio de almacenamiento:

   ```bash
   docker compose stop mongodb
   ```

2. Consultar la página de estado y el endpoint `/health`:

   ```bash
   curl -i http://localhost:8000/health
   ```

   **Resultado esperado**:
   - `/health` responde `HTTP/1.1 503 Service Unavailable` con `"status": "degraded"` y `"mongodb.status": "error"` sin credenciales ni trazas internas.
   - `http://localhost:8000` y `http://localhost:8000/estado` muestran en español **"Estado degradado"** con el almacenamiento marcado como no disponible.

3. Restaurar el almacenamiento y confirmar recuperación:

   ```bash
   docker compose start mongodb
   ```

   **Resultado esperado**: `/health` vuelve a responder `200 OK`.

---

## Escenario 3: Validación local de análisis estático, tests y cobertura

Ejecutar dentro del contenedor `app` las mismas comprobaciones que corre el pipeline de CI:

1. Estilo de código (Laravel Pint):

   ```bash
   docker compose exec app ./vendor/bin/pint --test
   ```

2. Análisis estático de tipos (Larastan):

   ```bash
   docker compose exec app ./vendor/bin/phpstan analyse
   ```

3. Suite de pruebas (Pest) con cobertura mínima del 80 % e informes para CI:

   ```bash
   docker compose exec app ./vendor/bin/pest --coverage --min=80 --coverage-clover=build/logs/clover.xml --log-junit=build/logs/junit.xml
   ```

**Resultado esperado**: Pint y Larastan terminan con código `0`, todas las pruebas pasan (incluidas las pruebas de estado operativo y degradado definidas en [data-model.md](data-model.md)), la cobertura alcanza `>= 80 %` y se generan `build/logs/clover.xml` y `build/logs/junit.xml`.

---

## Escenario 4: SonarQube local (opcional) y validación en Pull Request

1. Para levantar la instancia local de SonarQube bajo demanda:

   ```bash
   docker compose --profile quality up -d
   ```

   Acceder a `http://localhost:9000` cuando el servicio esté listo para inspeccionar análisis locales contra `sonar-project.properties`.

2. En GitHub, tras configurar `SONAR_TOKEN`, `SONAR_HOST_URL` y las reglas de protección de `main` descritas en [ci-pr-comment.md](contracts/ci-pr-comment.md):
   - Abrir un Pull Request conforme hacia `main`: verificar que `static-analysis`, `tests` y `quality-gate` pasan en orden y se publica un único comentario consolidado en español con el enlace al detalle.
   - Subir un segundo *commit* al mismo PR: confirmar que el comentario existente se actualiza (sin duplicarse).
   - Probar un commit que falle estilo, una prueba o el umbral del 80 %: verificar que la etapa correspondiente falla y el merge queda bloqueado.
