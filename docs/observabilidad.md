# Observabilidad (spec 011)

La aplicación publica métricas en formato Prometheus y el repositorio incluye Prometheus, Grafana, un panel y reglas de alerta versionados.

## Qué se mide

| Métrica | Tipo | Descripción |
|---|---|---|
| `app_http_requests_total{method,status}` | contador | Peticiones por método y clase de estado (`2xx`…`5xx`). |
| `app_http_request_duration_seconds{route}` | histograma | Duración por plantilla de ruta (no por URL con identificadores). |
| `app_memory_peak_bytes` | medidor | Pico de memoria de la última petición. |
| `app_up`, `app_mongodb_up` | medidor | Disponibilidad de la aplicación y de MongoDB. |

`/metrics` y `/health` no se cuentan. El punto de métricas no expone datos de usuarios ni de proyectos.

## Levantar el monitoreo en local

```bash
export METRICS_TOKEN=un-token-largo-y-secreto   # en PowerShell: $env:METRICS_TOKEN = '...'
docker compose --profile observability up -d
```

- Aplicación: <http://localhost:8000> · Prometheus: <http://localhost:9090> · Grafana: <http://localhost:3000> (panel «Gestor PMBOK · Aplicación» ya provisionado, acceso de lectura anónimo; administrador con `GRAFANA_ADMIN_PASSWORD`).
- Sin `METRICS_TOKEN`, `/metrics` responde `404`; con un token incorrecto, `401`.

Prueba de carga corta y recogida del resumen:

```bash
DURATION=20 CONCURRENCY=4 ./observability/load-test.sh
node .github/scripts/collect-metrics.mjs --url http://localhost:9090 --window 1m
```

## Umbrales

`observability/thresholds.json` es la fuente de los valores que evalúa el comentario del PR (tasa de errores ≤ 5 %, p95 ≤ 1 s). Las reglas de `observability/prometheus/alerts.yml` usan los mismos números; una prueba automática verifica que coincidan. Al cambiar un umbral, edita ambos archivos.

## Alertas

| Alerta | Condición | Gravedad |
|---|---|---|
| `TasaDeErroresAlta` | errores 5xx > 5 % durante 5 min | crítica |
| `LatenciaP95Alta` | p95 > 1 s durante 5 min | aviso |
| `AplicacionNoDisponible` | Prometheus no lee la app durante 1 min | crítica |
| `BaseDeDatosNoDisponible` | `app_mongodb_up == 0` durante 2 min | crítica |

Prometheus las evalúa y Grafana/Prometheus las muestran. Para enviarlas a correo o chat, añade Alertmanager y sus receptores en el despliegue (fuera del alcance de la spec 011).

## Medición en cada Pull Request

El job `observability` de `.github/workflows/ci.yml` (solo en PR, tras las pruebas) levanta la aplicación, MongoDB, Prometheus y Grafana en el ejecutor, lanza la prueba de carga, recoge p95, tasa de errores, peticiones por segundo y memoria, publica el artefacto `observability-report` y destruye el entorno. El comentario automático añade la fila «Observabilidad (carga corta)» y una tabla con los valores frente a los umbrales. Si la medición falla, muestra «No disponible» sin ocultar las demás etapas.

Para que el comentario enlace al panel de producción, define la variable de repositorio `GRAFANA_URL`; si no existe, enlaza al artefacto.

## Producción

1. Despliega el mismo `docker-compose.yml` con `--profile observability` (o añade los servicios `prometheus` y `grafana` a tu orquestador) y define `METRICS_TOKEN` como secreto.
2. No publiques el puerto de Prometheus; expón Grafana detrás de HTTPS y desactiva el acceso anónimo (`GF_AUTH_ANONYMOUS_ENABLED=false`) cambiando `GRAFANA_ADMIN_PASSWORD`.
3. Los volúmenes `prometheus_data` y `grafana_data` conservan 15 días de métricas.

## Limitaciones conocidas

El registro de métricas usa un archivo con bloqueo (`storage/framework/metrics.json`): adecuado para decenas de peticiones por segundo en una sola instancia. Con varias réplicas, cada una expone sus propias métricas y Prometheus las agrega; si el tráfico crece, migra el registro a APCu o a un colector externo.
