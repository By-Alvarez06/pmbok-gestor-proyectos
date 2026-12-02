# Modelo de Datos y Convenciones MongoDB: Base técnica y pipeline de calidad

**Feature Branch**: `001-base-y-ci` | **Date**: 2026-12-02 | **Spec**: [spec.md](spec.md)

## 1. Alcance de datos en la spec `001-base-y-ci`

En esta especificación base **no se crean colecciones persistentes de negocio ni índices en MongoDB**. Los módulos de usuarios, roles, bitácora de auditoría y proyectos comenzarán a persistirse a partir de `002-usuarios-roles` y `003-portafolio-fases`.

La única interacción de datos de `001-base-y-ci` es la verificación de salud en memoria contra la conexión `mongodb` configurada en Laravel, ejecutando un comando ligero `ping` con *timeout* acotado (`2000 ms`) sin leer ni escribir documentos de negocio.

---

## 2. Entidades en memoria (`001-base-y-ci`)

Estas estructuras (*Value Objects* / DTOs simples de solo lectura en `app/Support/`) representan las entidades definidas en `spec.md` sin persistencia en base de datos:

### 2.1 `SystemHealthStatus`

Representación puntual de la salud operativa del sistema devuelta por `HealthCheckService`.

| Campo | Tipo | Reglas / Valores | Descripción |
|---|---|---|---|
| `overallStatus` | `string` | `'operational'` \| `'degraded'` | `'operational'` solo si todas las comprobaciones tienen estado `'ok'`; `'degraded'` si al menos una falla. |
| `checkedAt` | `CarbonImmutable` | Formato ISO-8601 UTC | Marca temporal exacta de la comprobación. |
| `appVersion` | `string` | No vacío (ej. `config('app.version', '0.1.0')`) | Versión de la aplicación mostrada en la página de estado. |
| `environment` | `string` | `local` \| `testing` \| `production` \| etc. | Entorno activo de ejecución (`app()->environment()`). |
| `checks` | `list<ServiceCheckResult>` | Mínimo 2 elementos (`application`, `mongodb`) | Detalle por componente verificado. |

### 2.2 `ServiceCheckResult`

Resultado individual de una comprobación de componente.

| Campo | Tipo | Reglas / Valores | Descripción |
|---|---|---|---|
| `name` | `string` | `'application'` \| `'mongodb'` | Identificador del componente comprobado. |
| `label` | `string` | Texto en español | Nombre visible para usuarios (ej. `"Aplicación web"`, `"Almacenamiento (MongoDB)"`). |
| `status` | `string` | `'ok'` \| `'error'` | Estado del componente. |
| `message` | `string` | Mensaje seguro en español | Descripción comprensible sin trazas, hostnames internos ni credenciales. |
| `latencyMs` | `int\|null` | `>= 0` o `null` si falló | Tiempo de respuesta medido en milisegundos. |

### 2.3 Transiciones de estado (en tiempo de consulta)

```text
Consulta de estado (GET / | GET /estado | GET /health)
  ├── Aplicación activa + MongoDB ping OK (<= 2000 ms)
  │     └── overallStatus = 'operational' → HTTP 200 OK
  └── Aplicación activa + MongoDB timeout / error de conexión
        └── overallStatus = 'degraded'    → HTTP 503 Service Unavailable
```

*(Las entidades `Ejecución de Verificación de Pull Request` y `Comentario de Calidad del Pull Request` de `spec.md` viven en la plataforma de CI/CD — GitHub Actions, SonarQube y comentarios del PR — y no requieren almacenamiento en MongoDB.)*

---

## 3. Convenciones de modelado MongoDB para todo el proyecto (Principio VII)

Para garantizar coherencia desde la spec `002` en adelante utilizando `mongodb/laravel-mongodb` (`^5.12`), todas las especificaciones futuras DEBEN respetar estas reglas al documentar su propio `data-model.md`:

### 3.1 Criterios: qué se embebe vs. qué se referencia

| Estrategia | Cuándo aplicarla | Ejemplos en el dominio PMBOK |
|---|---|---|
| **Embeber (subdocumentos)** | Datos con cardinalidad acotada, tamaño pequeño, sin ciclo de vida independiente y que siempre se consultan junto al documento padre. | `SystemHealthStatus.checks`, snapshots de aprobación de fase (`fecha`, `usuario_id`, `nombre_responsable`, `comentario`), criterios de aceptación dentro de un entregable, ítems de una matriz RACI por proyecto. |
| **Referenciar (`ObjectId`)** | Entidades de primer nivel con ciclo de vida propio, crecimiento potencialmente ilimitado o que requieren consultas transversales (portafolio, filtros por gerente, auditoría). | `users`, `projects`, `audit_logs`, `baselines` (versiones históricas), `change_requests`, `tasks`, `risks`, `incidents`, `lessons_learned`. |

### 3.2 Convenciones estructurales e índices

- **Identificadores**: claves primarias `_id` tipo `ObjectId` gestionadas por `MongoDB\Laravel\Eloquent\Model`; referencias externas almacenadas con tipo consistente (`ObjectId` o string UUID documentado por colección).
- **Fechas**: almacenadas en UTC (`UTCDateTime` vía casts de Laravel/MongoDB) y presentadas en la interfaz en la zona horaria configurada de la aplicación.
- **Índices declarativos**: todos los índices (`unique`, compuestos para aislamiento por `project_id` / `manager_id`, e índices de consulta en `audit_logs`) se definirán mediante migraciones de Laravel sobre la conexión `'mongodb'` (`Schema::connection('mongodb')`), nunca creados de forma manual ad-hoc en producción.
- **Seguridad y aislamiento**: toda colección vinculada a un proyecto incluirá `project_id` indexado para soportar las *Policies* de aislamiento exigidas por el Principio II.
- **Próximas colecciones**: las primeras colecciones persistentes (`users`, `password_reset_tokens`, `audit_logs`) se diseñarán en `002-usuarios-roles`.
