# Modelo de datos (MongoDB)

Base de datos **MongoDB 8.0** con 24 colecciones. Las relaciones se hacen por el identificador del proyecto (`project_id`, texto del `_id`) o del usuario (`manager_id`, `created_by`). Las listas y subdocumentos se guardan **embebidos como arrays nativos**. Los índices se crean en `database/migrations/`.

## Diagrama de relaciones

```mermaid
erDiagram
    users ||--o{ projects : "gestiona (manager_id)"
    projects ||--o{ phase_transitions : tiene
    projects ||--o| project_charters : tiene
    projects ||--o{ stakeholders : tiene
    projects ||--o| project_plans : tiene
    projects ||--o{ project_tasks : tiene
    projects ||--o{ work_entries : tiene
    projects ||--o{ incidents : tiene
    projects ||--o{ project_deliverables : tiene
    projects ||--o{ performance_measurements : tiene
    projects ||--o{ change_requests : tiene
    projects ||--o{ baseline_versions : versiona
    projects ||--o{ risk_trackings : vigila
    projects ||--o{ lessons_learned : acumula
    projects ||--o| closure_reports : cierra
    projects ||--o| lesson_consolidations : consolida
    projects ||--o{ sponsor_satisfactions : mide
    projects ||--o{ training_sessions : mide
    projects ||--o{ team_movements : mide
    project_tasks ||--o{ work_entries : registra
    change_requests ||--o| baseline_versions : "origina"
    phase_deliverable_templates ||--o{ projects : "estado embebido por plantilla"
    users ||--o{ audit_logs : "actor"
```

## Colecciones del núcleo

| Colección | Campos principales | Notas |
|---|---|---|
| `users` | `name`, `email` (único), `password`, `role` (`superadmin` o `administrador`), `is_active`, `last_login_at` | Siempre debe quedar al menos un Superadmin activo |
| `password_reset_tokens` | `email`, `token_hash`, `expires_at`, `used_at` | Se guarda solo el hash del token |
| `audit_logs` | `actor_*`, `action`, `entity_type`, `entity_id`, `old_values`, `new_values`, `ip_address`, `occurred_at` | **Inmutable**; se sanitizan `password`, `token`, `secret`, `api_key` |
| `projects` | `code` (único), `name`, `manager_id`, `status`, `current_phase`, `planned_start_date`, `planned_end_date`, `planned_budget`, `deliverable_states`, `closed_phase_snapshots`, `closed_at` | `status` es `activo` o `archivado`; `deliverable_states` y `closed_phase_snapshots` son subdocumentos embebidos |
| `phase_deliverable_templates` | `code` (único), `phase`, `name`, `performance_domains`, `is_required`, `is_active`, `sort_order` | 15 plantillas semilla vinculadas a los 8 dominios PMBOK 7 |
| `phase_transitions` | `project_id`, `transition_type`, `from_phase`, `to_phase`, `status`, `requested_by`, `reviewed_by`, `decision_comment`, `decided_at` | Inmutable una vez resuelta |

## Fase de Inicio y Planificación

| Colección | Campos principales | Notas |
|---|---|---|
| `project_charters` | `project_id`, `status` (`borrador`, `lista_para_aprobacion`, `aprobada`), `version`, `decisions`, `approved_at` | `version` es el bloqueo optimista |
| `stakeholders` | `project_id`, `name`, `role`, `power`, `interest`, `engagement_strategy` | El cuadrante de la matriz se deriva de poder e interés |
| `project_plans` | `project_id`, `version`, `approach`, `scope`, `schedule`, `budget`, `team`, `raci`, `risks`, `communications`, `quality` | Cada sección es una lista embebida; solo lectura fuera de Planificación |

## Ejecución, seguimiento y cierre

| Colección | Campos principales | Notas |
|---|---|---|
| `project_tasks` | `project_id`, `name`, `source_id`, `assignee_name`, `status`, `progress`, `progress_history`, `start_date`, `end_date` | El avance se pondera por la duración planificada |
| `work_entries` | `project_id`, `task_id`, `date`, `hours`, `cost`, `member_name` | Origen del costo real (AC) |
| `incidents` | `project_id`, `title`, `priority`, `status`, `owner`, `resolution`, `history` | Alimenta el indicador de incidentes del cliente |
| `project_deliverables` | `project_id`, `scope_item_id`, `code`, `name`, `status`, `decisions` | Un entregable por elemento de alcance de la línea base |
| `performance_measurements` | `project_id`, `cutoff_date`, `baseline_version`, `bac`, `pv`, `ev`, `ac`, `cpi`, `spi`, `eac`, `etc`, `vac` | Mediciones guardadas de valor ganado |
| `change_requests` | `project_id`, `type` (`alcance`, `cronograma`, `costo`), `status`, `impact`, `changes`, `decision` | La decisión es atómica y solo del Superadmin |
| `baseline_versions` | `project_id`, `number`, `scope`, `schedule`, `cost`, `change_request_id` | **Inmutable**; la versión 1 es la instantánea de Planificación |
| `risk_trackings` | `project_id`, `risk_id`, `source`, `probability`, `impact`, `status`, `history` | Riesgos del plan y nuevos |
| `lessons_learned` | `project_id`, `title`, `category`, `domain`, `shared` | `shared` decide si las ve otro gerente en la biblioteca |
| `closure_reports` | `project_id`, `generation`, `scope`, `schedule`, `cost`, `quality`, `versions` | Regenerable hasta pedir el cierre |
| `lesson_consolidations` | `project_id`, `fingerprint` (SHA-256), `lessons_count`, `confirmed_by` | Cualquier cambio posterior en las lecciones invalida la huella |

## CMI completo

| Colección | Campos principales | Notas |
|---|---|---|
| `cmi_indicator_settings` | `key`, `target`, `warning`, `critical`, `updated_by` | Sobrescribe los valores por defecto de `config/scorecard.php` |
| `sponsor_satisfactions` | `project_id`, `date`, `score` (1 a 5), `comment` | Captura manual del gerente |
| `training_sessions` | `project_id`, `date`, `description`, `hours` | Sin sesiones el indicador es «Sin datos» |
| `team_movements` | `project_id`, `date`, `type` (`alta` o `baja`), `person` | Base de la rotación del equipo |

## Subdocumentos importantes

- **`projects.deliverable_states`**: mapa `id de plantilla → { completed, evidence_note, completed_at, completed_by, completed_by_name, managed }`.
- **`projects.closed_phase_snapshots.{fase}`**: instantánea congelada al aprobar la salida de la fase, con `artifacts` aportados por cada `PhaseSnapshotContributor`. Las líneas base de Planificación están en `closed_phase_snapshots.planificacion.artifacts`.

## Convenciones

- Toda colección nueva se registra en `tests/Concerns/RefreshesMongoDatabase.php` y sus índices en `database/migrations/`.
- La unicidad en validaciones usa la conexión explícita: `Rule::unique('mongodb.<coleccion>', '<campo>')`.
