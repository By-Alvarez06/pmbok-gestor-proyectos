# Implementation Plan: Observabilidad en CI/CD y producción

**Branch**: `011-observabilidad` | **Date**: 2026-12-04 | **Spec**: [spec.md](spec.md)

## Summary

Un registro de métricas propio sin dependencias (`MetricsRegistry`, archivo JSON con `flock`) alimentado por un middleware de petición y publicado por `/metrics` en formato Prometheus con token de portador. Un perfil `observability` en `docker-compose.yml` con Prometheus (reglas de alerta) y Grafana (datasource y panel provisionados, versionados en `observability/`). Umbrales en `observability/thresholds.json`, fuente única para reglas, prueba de carga, comentario y PR. Un job de CI `observability` que levanta la aplicación, ejecuta `observability/load-test.sh`, consulta Prometheus con `.github/scripts/collect-metrics.mjs` y publica el resumen; `format-pr-comment.mjs` añade la fila.

## Technical Context

PHP 8.4 / Laravel 13, Docker Compose, Prometheus `prom/prometheus`, Grafana `grafana/grafana`, Node 22 (`node --test`) para los scripts de CI. Sin librerías PHP nuevas (se descartó `promphp/prometheus_client_php` por requerir APCu/Redis, no disponibles en la imagen).

## Constitution Check

| Principio | Evaluación | Estado |
|---|---|---|
| III. Trazabilidad | El punto de métricas no expone datos de negocio; el token no se registra | PASA |
| IV. Test-First | Pruebas del registro, el renderizado, el middleware y el endpoint; pruebas Node del comentario y del recolector | PASA |
| VII. MVC simple | Un registro, un renderizador, un middleware, un controlador | PASA |
| Stack obligatorio | Prometheus y Grafana en CI/CD (constitución) | PASA |

## Decisiones de diseño

1. **Almacenamiento (senior-architect)**: PHP-FPM tiene varios procesos; APCu/Redis no están. Se usa un único archivo JSON en `storage/framework/metrics.json` bajo `flock(LOCK_EX)`: lectura-modificación-escritura atómica. Para decenas de peticiones por segundo es suficiente (SC-004); la alternativa (APCu o un colector sidecar) se documenta como evolución. Un fallo de E/S se traga y se registra a nivel `debug`.
2. **Métricas**: `app_http_requests_total{method,status}` (clase `2xx`…), `app_http_request_duration_seconds` (histograma, buckets 0.025…5 s, etiqueta `route`), `app_memory_peak_bytes` (último pico por petición, medidor), `app_up` (siempre 1 cuando responde) y `app_mongodb_up` (ping al renderizar, 1/0). El middleware es terminable (no retrasa la respuesta); excluye `metrics` y `health`.
3. **Ruta**: `GET /metrics` con `MetricsController`; token en `config/observability.php` (`METRICS_TOKEN`); sin token → 404; token inválido → 401 con `WWW-Authenticate: Bearer`. Comparación en tiempo constante.
4. **Umbrales**: `observability/thresholds.json` (`error_rate_percent: 5`, `p95_seconds: 1`, `memory_mb: null`), leído por el recolector, el comentario y documentado en las reglas (las reglas de Prometheus no leen JSON: una prueba verifica que coincidan).
5. **Stack**: `docker-compose.yml` gana `prometheus` y `grafana` con `profiles: ["observability"]`; `observability/prometheus/prometheus.yml` (scrape de `web:80/metrics` con `authorization.credentials`), `observability/prometheus/alerts.yml`, `observability/grafana/provisioning/{datasources,dashboards}` y `observability/grafana/dashboards/pmbok-app.json`.
6. **Prueba de carga**: `observability/load-test.sh` (curl + `xargs -P`), parámetros `DURATION` (20 s), `CONCURRENCY` (4), `BASE_URL`; rutas públicas `/`, `/estado`, `/health` y `/login`; incluye una ruta inexistente a propósito en 0 de las muestras (la tasa de errores esperada es 0).
7. **Recolector**: `.github/scripts/collect-metrics.mjs` consulta la API HTTP de Prometheus (`histogram_quantile`, `rate`, memoria), compara con los umbrales y escribe `metrics-summary.json`; exporta `evaluateSummary` para pruebas.
8. **CI**: job `observability` (`needs: tests`, solo PR) con Docker Compose; sube `metrics-summary.json` y el panel como artefacto `observability-report`; `pr-comment` lo descarga y lo pasa a `formatPrComment`. `continue-on-error: true` en el job: si falla, el comentario muestra «No disponible».
9. **Comentario**: nueva fila «Observabilidad (carga corta)» y bloque con cuatro valores, veredicto y enlace (`GRAFANA_URL` variable del repositorio) o el artefacto.
10. **Producción**: `docker-compose.observability.prod.yml` no se crea; `docs/observabilidad.md` explica cómo añadir el perfil, persistir volúmenes y conectar Alertmanager.
11. **Fuera de alcance**: trazas distribuidas, logs centralizados, Alertmanager con canales.
