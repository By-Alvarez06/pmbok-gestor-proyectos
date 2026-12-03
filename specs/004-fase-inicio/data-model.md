# Data Model: Fase de Inicio

**Feature**: `004-fase-inicio` · **Storage**: MongoDB 8.0 (`mongodb/laravel-mongodb:^5.12`)

## 1. Mapa de colecciones

| Colección | Rol | Embebido | Referencias |
|---|---|---|---|
| `project_charters` *(nueva)* | Acta de constitución, una por proyecto | `decisions` (historial de decisiones del sponsor) | `project_id` → `projects._id`; `created_by`, `updated_by`, `decisions[].recorded_by` → `users._id` |
| `stakeholders` *(nueva)* | Registro de interesados del proyecto | Ninguno | `project_id` → `projects._id`; `created_by`, `updated_by` → `users._id` |
| `projects` *(extendida)* | Nuevo campo `planned_end_date`; `closed_phase_snapshots.inicio.artifacts` | `artifacts` dentro de la instantánea de Inicio | — |
| `audit_logs` *(existente)* | Nuevas acciones y `entity_type` (ver contrato de auditoría) | — | — |

Las dos colecciones nuevas se registran en `tests/Concerns/RefreshesMongoDatabase.php`.

---

## 2. `project_charters`

| Campo | Tipo | Obligatorio para `lista_para_aprobacion` | Reglas |
|---|---|---|---|
| `_id` | `ObjectId` | — | Generado |
| `project_id` | `string` | Siempre | Único; proyecto existente |
| `status` | `string` (`CharterStatus`) | Siempre | `borrador` · `lista_para_aprobacion` · `aprobada`; lo calcula el servicio, nunca el formulario |
| `version` | `int` | Siempre | Empieza en 1; `+1` en cada guardado y decisión (bloqueo optimista, research R6) |
| `objective` | `string\|null` | Sí | Máx. 2000 |
| `success_criteria` | `string\|null` | Sí | Máx. 2000 |
| `business_case` | `string\|null` | Sí | Máx. 2000 |
| `high_level_scope` | `string\|null` | Sí | Máx. 2000 |
| `milestones` | `string\|null` | No | Máx. 2000 |
| `high_level_risks` | `string\|null` | No | Máx. 2000 |
| `preliminary_budget` | `float\|null` | Sí | `>= 0`, 2 decimales |
| `preliminary_start_date` | `date\|null` | Sí | — |
| `preliminary_end_date` | `date\|null` | Sí | `>= preliminary_start_date` |
| `sponsor_name` | `string\|null` | Sí | Máx. 160 |
| `sponsor_title` | `string\|null` | Sí | Máx. 160 |
| `assumptions` | `string\|null` | No | Máx. 2000 |
| `constraints` | `string\|null` | No | Máx. 2000 |
| `approved_at` | `date-time\|null` | — | Se fija al aprobar; `null` al volver a `borrador` |
| `decisions` | `list<object>` | — | Ver 2.1; solo se añaden elementos, nunca se editan |
| `created_by`, `updated_by` | `string` | — | `users._id` |
| `created_at`, `updated_at` | `date-time` | — | Eloquent |

Los campos opcionales y los vacíos se guardan como `null`. Las fechas sin hora se guardan como fecha (cast `date`), igual que `projects.planned_start_date`.

### 2.1 Elemento de `decisions`

| Campo | Tipo | Reglas |
|---|---|---|
| `type` | `string` (`CharterDecisionType`) | `aprobada` · `devuelta` · `anulada` |
| `sponsor_name` | `string\|null` | Obligatorio en `aprobada` y `devuelta`; `null` en `anulada` |
| `decided_on` | `date\|null` | Fecha de la decisión del sponsor; no futura; `null` en `anulada` |
| `comment` | `string` | Mín. 5, máx. 1000; en `anulada` lo genera el sistema |
| `charter_version` | `int` | Versión del acta sobre la que se decidió |
| `recorded_by`, `recorded_by_name` | `string` | Usuario que la registró (Superadmin, o el gerente en `anulada`) |
| `recorded_at` | `date-time` | UTC |

### 2.2 Transiciones de estado

```text
(sin acta) ──guardar incompleta──▶ borrador
(sin acta) ──guardar completa────▶ lista_para_aprobacion
borrador ◀──guardar incompleta / devolver── lista_para_aprobacion
borrador ──guardar completa──────▶ lista_para_aprobacion
lista_para_aprobacion ──aprobar (Superadmin)──▶ aprobada
aprobada ──editar con confirmación (gerente, aún en Inicio)──▶ borrador   [decisión 'anulada']
```

Reglas transversales: sin escrituras si el proyecto está `archivado`, si `current_phase ≠ inicio` o si hay una solicitud de paso pendiente.

**Índices** (`2026_12_04_000008_create_project_charters_indexes`): `unique('project_id')` (`pc_project_unique`), `['status' => 1]` (`pc_status_idx`, contador del panel).

---

## 3. `stakeholders`

| Campo | Tipo | Obligatorio | Reglas |
|---|---|---|---|
| `_id` | `ObjectId` | — | Generado |
| `project_id` | `string` | Sí | Proyecto existente |
| `name` | `string` | Sí | Mín. 2, máx. 160 |
| `role` | `string` | Sí | Rol en el proyecto, máx. 160 |
| `organization` | `string\|null` | No | Máx. 160 |
| `contact` | `string\|null` | No | Máx. 160; dato personal: no se copia a instantáneas ni a la bitácora (se audita como `'[modificado]'`) |
| `power` | `string` (`InfluenceLevel`) | Sí | `alto` · `bajo` |
| `interest` | `string` (`InfluenceLevel`) | Sí | `alto` · `bajo` |
| `engagement_strategy` | `string` | Sí | Máx. 500; si llega vacía se guarda la sugerida del cuadrante |
| `notes` | `string\|null` | No | Máx. 1000 |
| `created_by`, `updated_by` | `string` | Sí | `users._id` |
| `created_at`, `updated_at` | `date-time` | Sí | Eloquent |

**Cuadrante derivado** (`StakeholderQuadrant::from(power, interest)`):

| Poder | Interés | Cuadrante | Estrategia sugerida |
|---|---|---|---|
| alto | alto | `gestionar_de_cerca` | Gestionar de cerca: involucrar activamente en las decisiones clave. |
| alto | bajo | `mantener_satisfecho` | Mantener satisfecho: consultar en hitos y cuidar sus expectativas. |
| bajo | alto | `mantener_informado` | Mantener informado: comunicar avances con regularidad. |
| bajo | bajo | `monitorear` | Monitorear: seguimiento ocasional con mínimo esfuerzo. |

**Índices** (`2026_12_04_000009_create_stakeholders_indexes`): `['project_id' => 1, 'name' => 1]` (`sh_project_name_idx`).

---

## 4. Extensión de `projects`

| Campo | Cambio |
|---|---|
| `planned_end_date` | Nuevo, `date\|null`. Lo escribe solo la aprobación del acta (FR-013). |
| `closed_phase_snapshots.inicio.artifacts` | Nuevo, escrito por `InitiationSnapshot` al aprobar el paso `inicio → planificacion`: `{ charter: {campos del acta, status, version, approved_at, última decisión 'aprobada'}, stakeholders: [{name, role, organization, power, interest, quadrant, engagement_strategy}] }`. Sin `contact`. |

Sin índices nuevos en `projects`.

---

## 5. Enums nuevos (`app/Enums/`)

| Enum | Valores | Etiqueta en español |
|---|---|---|
| `CharterStatus` | `borrador`, `lista_para_aprobacion`, `aprobada` | Borrador · Lista para aprobación · Aprobada |
| `CharterDecisionType` | `aprobada`, `devuelta`, `anulada` | Aprobada por el sponsor · Devuelta con observaciones · Aprobación anulada por edición |
| `InfluenceLevel` | `alto`, `bajo` | Alto · Bajo |
| `StakeholderQuadrant` | `gestionar_de_cerca`, `mantener_satisfecho`, `mantener_informado`, `monitorear` | Ver tabla de la sección 3 |

---

## 6. Entregables gestionados por el sistema

| Código de plantilla (`003`) | Completado cuando | Fuente |
|---|---|---|
| `ini-acta-constitucion` | Acta en `lista_para_aprobacion` o `aprobada` | `ProjectCharterService` |
| `ini-registro-interesados` | `stakeholders.count(project_id) >= 1` | `StakeholderService` |
| `ini-aprobacion-sponsor` | Acta en `aprobada` | `ProjectCharterService` |

El estado se escribe en `projects.deliverable_states[template_id]` mediante `PhaseEngineService::syncManagedDeliverable()`, con `evidence_note` generada por el sistema (p. ej. "Acta aprobada por el sponsor el 2026-12-10") y `completed_by_name = 'Sistema'` cuando no hay actor. Si una plantilla está inactiva o no existe en el catálogo, la sincronización la omite sin error.
