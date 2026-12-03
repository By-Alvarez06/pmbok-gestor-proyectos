# Contract: Rutas HTTP de portafolio, catálogo y motor de fases

**Feature**: `003-portafolio-fases` · **Prefix Middleware**: `['web', 'auth', 'active.user']` · **Idioma**: Español (`es`) · **Accesibilidad**: WCAG 2.2 AA

## 1. Endpoints de Portafolio PMO (`/admin/proyectos/*` — Solo Superadmin)

| Método | Ruta | Nombre de ruta | Acción | Autorización | Comportamiento / Respuesta |
|---|---|---|---|---|---|
| `GET` | `/admin/proyectos/crear` | `admin.projects.create` | `Admin\ProjectController@create` | `ProjectPolicy::create` | Formulario para registrar proyecto (`code`, `name`, `manager_id`, `summary`, `planned_start_date`, `planned_budget`). Solo lista gerentes activos con rol `administrador`. `403` + `access.denied` si no es Superadmin. |
| `POST` | `/admin/proyectos` | `admin.projects.store` | `Admin\ProjectController@store` | `StoreProjectRequest` (`create`) | Valida, normaliza `code`, crea proyecto en `inicio`/`activo`, audita `project.created` y redirige a `projects.show` con flash en español. |
| `GET` | `/admin/proyectos/{project}/editar` | `admin.projects.edit` | `Admin\ProjectController@edit` | `ProjectPolicy::update` | Edita datos maestros y gerente del proyecto (`code`, `name`, `manager_id`, `summary`, fechas/presupuesto). Devuelve `403` mediante `ProjectPolicy::update` si el proyecto está `archivado` (ocultando el enlace *Editar* en UI). |
| `PUT` | `/admin/proyectos/{project}` | `admin.projects.update` | `Admin\ProjectController@update` | `UpdateProjectRequest` (`update`) | Actualiza datos maestros, audita `project.updated` y `project.manager_reassigned` si cambió `manager_id`, y redirige a `projects.index`. |

### Validación de `StoreProjectRequest` / `UpdateProjectRequest`
- `code`: `['required', 'string', 'max:32', Rule::unique('mongodb.projects', 'code')->ignore($id, '_id')]` (preparado con `mb_strtoupper(trim(...))`).
- `name`: `['required', 'string', 'min:3', 'max:160']`.
- `manager_id`: `['required', 'string', new ActiveManagerRule]` (verifica existencia en `users`, `role === 'administrador'` e `is_active === true`).
- `summary`: `['nullable', 'string', 'max:500']`.
- `planned_start_date`: `['nullable', 'date']`.
- `planned_budget`: `['nullable', 'numeric', 'min:0']`.

---

## 2. Endpoints de Catálogo de Entregables (`/admin/entregables/*` — Solo Superadmin)

| Método | Ruta | Nombre de ruta | Acción | Autorización | Comportamiento |
|---|---|---|---|---|---|
| `GET` | `/admin/entregables` | `admin.deliverables.index` | `Admin\PhaseDeliverableTemplateController@index` | `PhaseDeliverableTemplatePolicy::viewAny` | Listado agrupado/filtrable por fase (`phase`), obligatoriedad y estado (`active` / `inactive`). |
| `GET` | `/admin/entregables/crear` | `admin.deliverables.create` | `Admin\PhaseDeliverableTemplateController@create` | `PhaseDeliverableTemplatePolicy::create` | Formulario con fases (`ProjectPhase`), multiselección/checkboxes de los 8 `PerformanceDomain`, `is_required` y `sort_order`. |
| `POST` | `/admin/entregables` | `admin.deliverables.store` | `Admin\PhaseDeliverableTemplateController@store` | `StoreDeliverableTemplateRequest` | Crea plantilla y audita `deliverable_template.created`. |
| `GET` | `/admin/entregables/{template}/editar` | `admin.deliverables.edit` | `Admin\PhaseDeliverableTemplateController@edit` | `PhaseDeliverableTemplatePolicy::update` | Edita definición, dominios PMBOK 7, obligatoriedad y orden. |
| `PUT` | `/admin/entregables/{template}` | `admin.deliverables.update` | `Admin\PhaseDeliverableTemplateController@update` | `UpdateDeliverableTemplateRequest` | Actualiza plantilla y audita `deliverable_template.updated`. |
| `PATCH` | `/admin/entregables/{template}/estado` | `admin.deliverables.toggle-status` | `Admin\PhaseDeliverableTemplateController@toggleStatus` | `PhaseDeliverableTemplatePolicy::toggleActive` | Activa/desactiva plantilla (con diálogo `<dialog>` de confirmación en UI) y audita `deliverable_template.activated`/`deactivated`. |

---

## 3. Endpoints de Portafolio Aislado y Motor de Fases (`/proyectos/*`)

| Método | Ruta | Nombre de ruta | Acción | Autorización | Comportamiento |
|---|---|---|---|---|---|
| `GET` | `/proyectos` | `projects.index` | `ProjectAccessController@index` | `ProjectPolicy::viewAny` | Mantiene aislamiento `Project::visibleTo($actor)`. Añade filtros GET `search`, `phase`, `status` y (solo Superadmin) `manager_id`, además de columna de fase actual y avance obligatorio. |
| `GET` | `/proyectos/{project}` | `projects.show` | `ProjectAccessController@show` | `ProjectPolicy::view` | Muestra el **indicador guiado de las 5 fases**, entregables obligatorios completos vs. pendientes (con dominios PMBOK 7), acciones según rol (`manage` para gerente; `reviewPhaseTransition` / `rollbackPhase` para Superadmin) e historial cronológico de transiciones. |
| `PUT` | `/proyectos/{project}` | `projects.update` | `ProjectAccessController@update` | `UpdateProjectSummaryRequest` (`manage`) | Conserva contrato de `002` para editar `summary` por el gerente asignado (bloqueado si el proyecto está `archivado`). |
| `PATCH` | `/proyectos/{project}/entregables/{template}` | `projects.deliverables.toggle` | `ProjectPhaseController@toggleDeliverable` | `ProjectPolicy::manage` | Marca o desmarca un entregable de la fase abierta con `completed` (`boolean`) y `evidence_note` (`nullable|string|max:500`), verificando que pertenezca a `current_phase`, no haya transición pendiente y el proyecto siga `activo`. Audita `project.deliverable_updated`. |
| `POST` | `/proyectos/{project}/transiciones` | `projects.transitions.request` | `ProjectPhaseController@requestTransition` | `ProjectPolicy::manage` | Solicita el paso a la siguiente fase consecutiva (`RequestPhaseTransitionRequest`). Rechaza con error de dominio si faltan entregables obligatorios o ya hay solicitud pendiente. Audita `phase_transition.requested`. |
| `POST` | `/proyectos/{project}/transiciones/{transition}/aprobar` | `projects.transitions.approve` | `ProjectPhaseController@approveTransition` | `ProjectPolicy::reviewPhaseTransition` | Solo Superadmin (`ReviewPhaseTransitionRequest`, `comment` obligatorio mín. 5). Verifica que `$transition->project_id === (string) $project->getKey()` (`404` si no coincide), promueve el proyecto a `to_phase` o lo archiva en `cierre_final`, congela snapshot y audita `phase_transition.approved`. |
| `POST` | `/proyectos/{project}/transiciones/{transition}/rechazar` | `projects.transitions.reject` | `ProjectPhaseController@rejectTransition` | `ProjectPolicy::reviewPhaseTransition` | Solo Superadmin (`ReviewPhaseTransitionRequest`, `comment` obligatorio mín. 5). Verifica que `$transition->project_id === (string) $project->getKey()` (`404` si no coincide), deja la transición `rechazada` con motivo visible al gerente y audita `phase_transition.rejected`. |
| `POST` | `/proyectos/{project}/transiciones/retroceder` | `projects.transitions.rollback` | `ProjectPhaseController@rollback` | `ProjectPolicy::rollbackPhase` | Solo Superadmin (`RollbackPhaseRequest`, `comment` obligatorio mín. 10). Retrocede exclusivamente 1 fase hacia atrás registrando `PhaseTransition` aprobada de tipo `retroceso` y auditando `phase_transition.rolled_back`. |

---

## 4. Requisitos UI / WCAG 2.2 AA en las nuevas vistas

- **Stepper de ciclo de vida (`resources/views/projects/partials/phase-stepper.blade.php`)**:
  - Usa `<nav aria-label="Progreso del ciclo de vida del proyecto"><ol ...>`.
  - El paso activo incluye `aria-current="step"` y texto visible (*Completada*, *Actual*, *Pendiente*, *Proyecto archivado*), nunca solo color.
- **Tablas semánticas**: `<table>` con `<caption class="sr-only">` y `<th scope="col">` en `/proyectos`, `/admin/entregables` e historial de transiciones.
- **Diálogos `<dialog>` nativos**: confirmación previa para desactivar entregable del catálogo, rechazar una solicitud de paso y autorizar retroceso excepcional de fase, con botón **Cancelar** con `autofocus` y cero `onclick` en línea.
- **Navegación principal (`resources/views/layouts/app.blade.php`)**: añadir enlace **Entregables PMBOK** (`admin.deliverables.index`) visible únicamente para Superadmin.
