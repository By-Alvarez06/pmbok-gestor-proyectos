# Data Model: Portafolio de proyectos y motor de fases

**Feature**: `003-portafolio-fases` · **Storage**: MongoDB 8.0 (`mongodb/laravel-mongodb:^5.12`)

## 1. Mapa de colecciones (embebido vs. referenciado)

| Colección | Rol en `003-portafolio-fases` | Documentos embebidos | Referencias externas |
|---|---|---|---|
| `projects` | Entidad raíz del portafolio y estado vigente del ciclo de vida | `deliverable_states` (mapa por `template_id` para fases abiertas), `closed_phase_snapshots` (resumen congelado al aprobar cada fase) | `manager_id` → `users._id` |
| `phase_deliverable_templates` | Catálogo maestro configurable de entregables por fase y dominios PMBOK 7 | `performance_domains` (array de valores del enum `PerformanceDomain`) | Referenciada por `template_id` desde `projects.deliverable_states` |
| `phase_transitions` | Historial inmutable una vez resuelto de solicitudes, aprobaciones, rechazos y retrocesos | Ninguno (campos planos + snapshots mínimos de nombres/roles) | `project_id` → `projects._id`, `requested_by` → `users._id`, `reviewed_by` → `users._id` |
| `audit_logs` *(de `002`)* | Trazabilidad transversal e inmutable de portafolio, catálogo y fases | `old_values`, `new_values` sanitizados | `actor_id` → `users._id` |

---

## 2. Esquema documental por colección

### 2.1 `projects` (extensión compatible de `002`)

| Campo | Tipo | Obligatorio | Valor por defecto / Reglas |
|---|---|---|---|
| `_id` | `ObjectId` / `string` | Sí | Clave primaria generada por MongoDB |
| `code` | `string` | Sí | Normalizado a mayúsculas sin espacios extremos (`trim` + `mb_strtoupper`), único, máx. 32 |
| `name` | `string` | Sí | Mín. 3, máx. 160 caracteres |
| `manager_id` | `string` | Sí | Referencia a `users._id` de un `User` activo con `role = 'administrador'` |
| `status` | `string` (`ProjectStatus`) | Sí | `'activo'` (por defecto) o `'archivado'` |
| `current_phase` | `string` (`ProjectPhase`) | Sí | `'inicio'` (por defecto); valores: `inicio`, `planificacion`, `ejecucion`, `seguimiento_control`, `cierre` |
| `summary` | `string\|null` | No | Resumen ejecutivo u operativo, máx. 500 caracteres |
| `planned_start_date` | `UTCDateTime\|null` | No | Fecha preliminar opcional de inicio |
| `planned_budget` | `float\|null` | No | Presupuesto preliminar opcional (`>= 0`) |
| `deliverable_states` | `array<string, array>` | Sí | Mapa `template_id => {completed: bool, evidence_note: ?string, completed_at: ?string, completed_by: ?string, completed_by_name: ?string}` |
| `closed_phase_snapshots` | `array<string, array>` | Sí | Mapa `phase_value => {transition_id: string, approved_at: string, approved_by: string, approved_by_name: string, comment: string, deliverables: list<array>}` |
| `closed_at` | `UTCDateTime\|null` | No | Fecha de archivo formal al aprobar la fase `cierre` |
| `created_at` / `updated_at` | `UTCDateTime` | Sí | Sellos de tiempo estándar de Eloquent |

**Índices en `projects`**:
- `2026_12_02_000004` (existente): `unique('code')`, `['manager_id' => 1, 'status' => 1]`.
- `2026_12_03_000005` (nuevo):
  - `['current_phase' => 1, 'status' => 1]` (`projects_phase_status_idx`)
  - `['manager_id' => 1, 'current_phase' => 1]` (`projects_manager_phase_idx`)

### 2.2 `phase_deliverable_templates`

| Campo | Tipo | Obligatorio | Reglas |
|---|---|---|---|
| `_id` | `ObjectId` / `string` | Sí | Clave primaria generada por MongoDB |
| `code` | `string` | Sí | Clave única normalizada en minúsculas (`^[a-z0-9\-]+$`, máx. 64), idempotente para *seeding* |
| `phase` | `string` (`ProjectPhase`) | Sí | `inicio`, `planificacion`, `ejecucion`, `seguimiento_control` o `cierre` |
| `name` | `string` | Sí | Mín. 3, máx. 160 caracteres |
| `description` | `string\|null` | No | Máx. 500 caracteres |
| `performance_domains` | `list<string>` | Sí | Mínimo 1 dominio válido de `PerformanceDomain` |
| `is_required` | `bool` | Sí | `true` (obligatorio para avanzar) o `false` (opcional) |
| `is_active` | `bool` | Sí | `true` por defecto; solo los activos aplican a fases abiertas |
| `sort_order` | `int` | Sí | Entero positivo (`>= 1`) para orden de presentación dentro de la fase |
| `created_at` / `updated_at` | `UTCDateTime` | Sí | Sellos de tiempo estándar |

**Índices en `phase_deliverable_templates`** (`2026_12_03_000006`):
- `unique('code')` (`pdt_code_unique`)
- `['phase' => 1, 'is_active' => 1, 'sort_order' => 1]` (`pdt_phase_active_order_idx`)

**Catálogo semilla inicial (`PhaseDeliverableTemplateSeeder` — 15 entregables PMBOK 7)**:

| Fase | Orden | Entregable | Obligatorio | Dominios PMBOK 7 |
|---|---|---|---|---|
| `inicio` | 1 | Acta de constitución del proyecto | Sí | `enfoque_desarrollo`, `interesados` |
| `inicio` | 2 | Registro de interesados y matriz poder/interés | Sí | `interesados` |
| `inicio` | 3 | Aprobación inicial del sponsor | Sí | `interesados`, `enfoque_desarrollo` |
| `planificacion` | 1 | Selección del enfoque de desarrollo (predictivo, ágil o híbrido) | Sí | `enfoque_desarrollo`, `planificacion` |
| `planificacion` | 2 | Alcance y estructura de desglose del trabajo (EDT/WBS o backlog) | Sí | `planificacion` |
| `planificacion` | 3 | Cronograma con hitos y presupuesto base | Sí | `planificacion` |
| `planificacion` | 4 | Matriz RACI, riesgos iniciales y plan de comunicaciones | Sí | `equipo`, `incertidumbre`, `interesados` |
| `planificacion` | 5 | Criterios de calidad y aceptación | No | `planificacion`, `entrega` |
| `ejecucion` | 1 | Seguimiento de tareas y avance del trabajo | Sí | `trabajo_proyecto`, `equipo` |
| `ejecucion` | 2 | Registro de horas y costos reales | Sí | `trabajo_proyecto`, `medicion` |
| `ejecucion` | 3 | Gestión de incidentes y aceptación parcial de entregables | Sí | `entrega`, `trabajo_proyecto` |
| `seguimiento_control` | 1 | Análisis de valor ganado y semáforos de desempeño | Sí | `medicion` |
| `seguimiento_control` | 2 | Seguimiento de riesgos, cambios y lecciones en curso | Sí | `incertidumbre`, `medicion` |
| `cierre` | 1 | Aceptación formal de entregables e informe final | Sí | `entrega`, `medicion` |
| `cierre` | 2 | Consolidación de lecciones aprendidas | Sí | `entrega`, `trabajo_proyecto` |

### 2.3 `phase_transitions`

| Campo | Tipo | Obligatorio | Reglas |
|---|---|---|---|
| `_id` | `ObjectId` / `string` | Sí | Clave primaria generada por MongoDB |
| `project_id` | `string` | Sí | Referencia a `projects._id` |
| `transition_type` | `string` (`PhaseTransitionType`) | Sí | `'avance'`, `'cierre_final'` o `'retroceso'` |
| `from_phase` | `string` (`ProjectPhase`) | Sí | Fase origen |
| `to_phase` | `string\|null` (`ProjectPhase\|null`) | No | Fase destino (`null` únicamente cuando `transition_type = 'cierre_final'`) |
| `status` | `string` (`PhaseTransitionStatus`) | Sí | `'pendiente'`, `'aprobada'` o `'rechazada'` |
| `requested_by` | `string` | Sí | Referencia a `users._id` |
| `requested_by_name` | `string` | Sí | Desnormalización histórica del solicitante |
| `request_comment` | `string` | Sí | Comentario o justificación obligatoria (mín. 5, máx. 1000) |
| `requested_at` | `UTCDateTime` | Sí | Fecha/hora UTC de solicitud o ejecución |
| `reviewed_by` | `string\|null` | No | Referencia a `users._id` del Superadmin resolutor |
| `reviewed_by_name` | `string\|null` | No | Desnormalización histórica del aprobador |
| `decision_comment` | `string\|null` | No | Comentario obligatorio de aprobación/rechazo (mín. 5, máx. 1000) o retroceso excepcional (mín. 10, máx. 1000) |
| `decided_at` | `UTCDateTime\|null` | No | Fecha/hora UTC de resolución |

**Invariante de inmutabilidad en `PhaseTransition`**:
- Una vez que `status !== 'pendiente'` (`aprobada` o `rechazada`), cualquier intento de modificar propiedades distintas en `updating` o llamar `deleting()` lanza `LogicException`.

**Índices en `phase_transitions`** (`2026_12_03_000007`):
- `['project_id' => 1, 'status' => 1, 'requested_at' => -1]` (`pt_project_status_requested_idx`)
- `['status' => 1, 'requested_at' => -1]` (`pt_status_requested_idx`)

---

## 3. Diagrama de estados del ciclo de vida y transiciones

```mermaid
stateDiagram-v2
    [*] --> inicio: Crear proyecto (Superadmin)
    inicio --> planificacion: Solicitud gerente + Aprobación Superadmin
    planificacion --> ejecucion: Solicitud gerente + Aprobación Superadmin
    ejecucion --> seguimiento_control: Solicitud gerente + Aprobación Superadmin
    seguimiento_control --> cierre: Solicitud gerente + Aprobación Superadmin
    cierre --> archivado: Aprobación final de cierre (Superadmin)

    planificacion --> inicio: Retroceso excepcional (Superadmin + motivo)
    ejecucion --> planificacion: Retroceso excepcional (Superadmin + motivo)
    seguimiento_control --> ejecucion: Retroceso excepcional (Superadmin + motivo)
    cierre --> seguimiento_control: Retroceso excepcional (Superadmin + motivo)

    state "Solicitud de paso" as req {
        pendiente --> aprobada: Superadmin aprueba con comentario
        pendiente --> rechazada: Superadmin rechaza con motivo
    }
```
