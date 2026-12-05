# Arquitectura

## Visión general

Aplicación monolítica **Laravel 13** (PHP 8.4) con vistas **Blade + Tailwind CSS v4**, persistencia en **MongoDB 8.0** y observabilidad opcional con **Prometheus y Grafana**. Se despliega con Docker Compose.

```mermaid
flowchart LR
    U[Navegador] -->|HTTP :8000| N[Nginx]
    N -->|FastCGI| A[App Laravel PHP-FPM]
    A -->|mongodb/laravel-mongodb| M[(MongoDB 8.0)]
    A -.->|/metrics con token| P[Prometheus]
    P --> G[Grafana]
    subgraph Perfil observability
        P
        G
    end
    subgraph Perfil quality
        S[SonarQube]
    end
```

## Capas de la aplicación

```mermaid
flowchart TB
    R[routes/web.php] --> MW[Middleware: sesión, usuario activo, métricas]
    MW --> C[Controladores delgados]
    C --> FR[FormRequests: validación]
    C --> PO[Policies: ProjectPolicy, UserPolicy...]
    C --> SV[Servicios de dominio]
    SV --> MO[Modelos MongoDB]
    SV --> AU[AuditService: bitácora inmutable]
    SV --> PE[PhaseEngineService]
    PE --> GU[PhaseApprovalGuard]
    PE --> SN[PhaseSnapshotContributor]
    C --> V[Vistas Blade accesibles]
```

| Capa | Ubicación | Responsabilidad |
|---|---|---|
| Rutas y middleware | `routes/web.php`, `app/Http/Middleware/` | Acceso, usuario activo, registro de métricas por petición |
| Controladores | `app/Http/Controllers/` | Reciben la petición, autorizan y delegan; no contienen reglas de negocio |
| Validación | `app/Http/Requests/` | Reglas de entrada y mensajes en español |
| Autorización | `app/Policies/` | Aislamiento por rol y por gerente asignado; un proyecto archivado es de solo lectura |
| Servicios | `app/Services/` | Reglas de dominio; cada acción relevante se audita con `AuditService::record()` |
| Modelos | `app/Models/` | Colecciones MongoDB; subdocumentos como arrays nativos |
| Soporte | `app/Support/`, `app/Enums/`, `app/Contracts/` | Objetos de valor, enumeraciones y contratos de extensión |
| Observabilidad | `app/Observability/` | `MetricsRegistry` (archivo JSON con `flock`) y `PrometheusRenderer` |
| Vistas | `resources/views/` | Blade en español, WCAG 2.2 AA |

## Motor de fases

Las cinco fases del PMBOK avanzan en orden estricto: **Inicio → Planificación → Ejecución → Seguimiento y control → Cierre**. Un proyecto **archivado** queda en solo lectura.

```mermaid
stateDiagram-v2
    [*] --> Inicio
    Inicio --> Planificacion: aprobar paso
    Planificacion --> Ejecucion: aprobar paso
    Ejecucion --> SeguimientoControl: aprobar paso
    SeguimientoControl --> Cierre: aprobar paso
    Cierre --> Archivado: aprobar cierre
    Planificacion --> Inicio: retroceso excepcional
    Ejecucion --> Planificacion: retroceso excepcional
```

1. El gerente completa los entregables obligatorios de la fase y **solicita** el paso.
2. Las barreras (`PhaseApprovalGuard`) validan condiciones propias de la fase al solicitar y al aprobar (por ejemplo `ClosureApprovalGuard` en Cierre).
3. El Superadmin **aprueba o rechaza** con motivo. La transición (`PhaseTransition`) queda inmutable al resolverse.
4. Al aprobar, cada `PhaseSnapshotContributor` congela sus artefactos en `projects.closed_phase_snapshots.{fase}.artifacts`.

### Puntos de extensión

| Contrato / constante | Uso |
|---|---|
| `PhaseEngineService::MANAGED_TEMPLATE_CODES` + `syncManagedDeliverable()` | Entregables que el sistema marca solo (`ini-*`, `pla-*`, `eje-*`, `seg-*`, `cie-*`) mediante los `*DeliverableSync` |
| `PhaseSnapshotContributor` (etiqueta `SNAPSHOT_CONTRIBUTORS_TAG`) | Congelar artefactos al cerrar una fase |
| `PhaseApprovalGuard` (etiqueta `APPROVAL_GUARDS_TAG`) | Impedir una solicitud o aprobación si no se cumplen condiciones |

Los contribuyentes y barreras **no pueden depender de servicios que usen `PhaseEngineService`**: se crearía un ciclo de dependencias.

## Módulos por spec

| Spec | Módulo |
|---|---|
| 001 | Base, página de estado, CI |
| 002 | Autenticación, roles, usuarios, auditoría |
| 003 | Portafolio, catálogo de entregables, motor de fases |
| 004 | Acta de constitución, interesados |
| 005 | CMI básico (salud operativa, `CmiService`) |
| 006 | Plan: alcance, cronograma, presupuesto, equipo, RACI, riesgos |
| 007 | Ejecución: tareas, horas, incidentes, aceptación |
| 008 | Valor ganado, cambios, versiones de línea base, riesgos, lecciones |
| 009 | Cierre: informe final, consolidación, biblioteca de lecciones |
| 010 | CMI completo: cuatro perspectivas, portafolio, exportación PDF y Excel |
| 011 | Observabilidad: `/metrics`, Prometheus, Grafana, prueba de carga en CI |
| 012 | Auditoría UX y accesibilidad, datos de demostración, documentación |

## CMI (spec 010)

`ScorecardService` calcula 13 indicadores del catálogo `config/scorecard.php` en cuatro perspectivas (financiera, cliente, procesos internos, aprendizaje y crecimiento). CPI, SPI y EAC salen de `EarnedValueService`, por lo que coinciden con el seguimiento. `ScorecardEvaluator` (puro) calcula semáforo y tendencia; un indicador «Sin datos» no pesa en la salud. Las metas y umbrales los edita el Superadmin y se guardan en `cmi_indicator_settings`. `PortfolioScorecardService` ordena el portafolio de peor a mejor salud. `ScorecardExportService` genera PDF (dompdf) y Excel (openspout) desde los mismos objetos que la vista.

## Observabilidad (spec 011)

El middleware `RecordRequestMetrics` registra contadores e histogramas de latencia en `MetricsRegistry`. `/metrics` los publica en formato Prometheus y exige `METRICS_TOKEN` (sin token configurado responde 404). El detalle de dashboards, alertas y la prueba de carga está en [`observabilidad.md`](observabilidad.md).

## CI/CD

`.github/workflows/ci.yml` ejecuta, en este orden: **Build y análisis estático** (assets, Pint, Larastan nivel 6) → **Suite de pruebas y cobertura** (Pest con PCOV, mínimo 80 %) → **SonarQube Quality Gate** y, en pull requests, **Observabilidad** (prueba de carga corta). Un job final publica un comentario con el resumen en el PR.

## Decisiones clave

- **MongoDB sin ORM relacional**: los subdocumentos (entregables por proyecto, instantáneas, decisiones) se guardan embebidos, sin cast `'array'`.
- **Cálculo al vuelo del CMI**: no se guardan indicadores derivados; así nunca quedan desfasados respecto a sus fuentes.
- **Registro de métricas sin dependencias**: un archivo JSON con `flock` evita añadir Redis o una librería de terceros para un proyecto académico.
- **Bitácora inmutable**: `audit_logs` no admite edición ni borrado.
