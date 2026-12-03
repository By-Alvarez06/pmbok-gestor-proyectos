# Contract: Rutas HTTP de la fase de Inicio

**Feature**: `004-fase-inicio` · **Middleware**: `['web', 'auth', 'active.user']` · **Idioma**: español · **Accesibilidad**: WCAG 2.2 AA

Todas las rutas cuelgan del grupo `projects.` existente (`/proyectos/{project}`). Los errores de dominio (`DomainException`) vuelven a la página anterior con `withErrors(['initiation' => mensaje])` y `withInput()`, como hace `ProjectPhaseController`. Un `{stakeholder}` que no pertenece a `{project}` devuelve `404`.

## 1. Acta de constitución

| Método | Ruta | Nombre | Acción | Autorización | Comportamiento |
|---|---|---|---|---|---|
| `GET` | `/proyectos/{project}/acta` | `projects.charter.show` | `ProjectCharterController@show` | `ProjectPolicy::view` | Muestra el acta (o el formulario vacío precargado si no existe y el usuario puede editar). Incluye `phase-stepper`, estado, historial de decisiones y, para el Superadmin con acta `lista_para_aprobacion`, el formulario de decisión. Solo lectura fuera de `Inicio` o si el proyecto está archivado. |
| `PUT` | `/proyectos/{project}/acta` | `projects.charter.update` | `ProjectCharterController@update` | `SaveProjectCharterRequest` → `ProjectPolicy::editCharter` | Crea o actualiza el acta. Calcula el estado (`borrador` / `lista_para_aprobacion`), sincroniza los entregables gestionados y audita. Si el acta está `aprobada` exige `confirm_void_approval=1` (si falta, vuelve con el aviso de anulación). Redirige a `projects.charter.show` con mensaje. |
| `POST` | `/proyectos/{project}/acta/decision` | `projects.charter.decide` | `ProjectCharterController@decide` | `RecordSponsorDecisionRequest` → `ProjectPolicy::recordSponsorDecision` | Registra `aprobar` o `devolver`. Rechaza si la versión no coincide (R6), si el acta no está `lista_para_aprobacion` o si hay solicitud de paso pendiente. Al aprobar copia presupuesto y fechas al proyecto. |

### `SaveProjectCharterRequest`
- `version`: `['nullable', 'integer', 'min:1']` (obligatorio si el acta ya existe; lo comprueba el servicio).
- `objective`, `success_criteria`, `business_case`, `high_level_scope`, `milestones`, `high_level_risks`, `assumptions`, `constraints`: `['nullable', 'string', 'max:2000']`.
- `preliminary_budget`: `['nullable', 'numeric', 'min:0', 'decimal:0,2']`.
- `preliminary_start_date`: `['nullable', 'date']`.
- `preliminary_end_date`: `['nullable', 'date', 'after_or_equal:preliminary_start_date']`.
- `sponsor_name`, `sponsor_title`: `['nullable', 'string', 'max:160']`.
- `confirm_void_approval`: `['sometimes', 'boolean']`.
- Todos los campos son `nullable` a propósito: el borrador puede guardarse incompleto (FR-003). La completitud la decide el servicio y la vista muestra en línea qué falta.

### `RecordSponsorDecisionRequest`
- `decision`: `['required', Rule::in(['aprobar', 'devolver'])]`.
- `version`: `['required', 'integer', 'min:1']`.
- `sponsor_name`: `['required', 'string', 'max:160']` (precargado con `charter.sponsor_name`).
- `decided_on`: `['required', 'date', 'before_or_equal:today']`.
- `comment`: `['required', 'string', 'min:5', 'max:1000']` (en `devolver` se rotula "Motivo de la devolución").

## 2. Interesados

| Método | Ruta | Nombre | Acción | Autorización | Comportamiento |
|---|---|---|---|---|---|
| `GET` | `/proyectos/{project}/interesados` | `projects.stakeholders.index` | `StakeholderController@index` | `ProjectPolicy::view` | Matriz 2×2 + tabla accesible (nombre, rol, poder, interés, cuadrante, estrategia). Estado vacío explicativo. Botones de alta/edición/eliminación solo si `manage` y sin solicitud pendiente. |
| `GET` | `/proyectos/{project}/interesados/crear` | `projects.stakeholders.create` | `StakeholderController@create` | `ProjectPolicy::manage` | Formulario de alta. |
| `POST` | `/proyectos/{project}/interesados` | `projects.stakeholders.store` | `StakeholderController@store` | `StakeholderRequest` → `manage` | Crea, sincroniza `ini-registro-interesados` si la fase es `Inicio`, audita y redirige al índice. |
| `GET` | `/proyectos/{project}/interesados/{stakeholder}/editar` | `projects.stakeholders.edit` | `StakeholderController@edit` | `ProjectPolicy::manage` | Formulario de edición. |
| `PUT` | `/proyectos/{project}/interesados/{stakeholder}` | `projects.stakeholders.update` | `StakeholderController@update` | `StakeholderRequest` → `manage` | Actualiza y audita el diff. |
| `DELETE` | `/proyectos/{project}/interesados/{stakeholder}` | `projects.stakeholders.destroy` | `StakeholderController@destroy` | `ProjectPolicy::manage` | Elimina tras `<dialog>` de confirmación; si era el último y la fase es `Inicio`, el entregable vuelve a pendiente. |

### `StakeholderRequest`
- `name`: `['required', 'string', 'min:2', 'max:160']` + aviso de duplicado salvo `confirm_duplicate=1` (R11).
- `role`: `['required', 'string', 'max:160']`.
- `organization`, `contact`: `['nullable', 'string', 'max:160']`.
- `power`, `interest`: `['required', Rule::enum(InfluenceLevel::class)]`.
- `engagement_strategy`: `['nullable', 'string', 'max:500']` (vacío → sugerida).
- `notes`: `['nullable', 'string', 'max:1000']`.
- `confirm_duplicate`: `['sometimes', 'boolean']`.

## 3. Cambios en rutas y vistas existentes

| Elemento | Cambio |
|---|---|
| `PATCH /proyectos/{project}/entregables/{template}` | Rechaza (mensaje en español) los 3 códigos gestionados (FR-018). En la vista, esos entregables muestran "Se actualiza automáticamente" y un enlace al acta o a interesados, en lugar del formulario de marcado. |
| `GET /proyectos/{project}` | Enlaces a "Acta de constitución" e "Interesados". Muestra `planned_end_date` si existe. La instantánea de Inicio muestra el resumen de `artifacts`. |
| `GET /panel` | Para el Superadmin: contador de actas `lista_para_aprobacion` y lista con enlace a `projects.charter.show` (estado vacío si no hay). |
| `bootstrap/app.php` | `match` de `access.denied`: `proyectos/*/acta*` → `project_charter`, `proyectos/*/interesados*` → `stakeholder`, antes de `proyectos*`. |

## 4. Reglas de UI (WCAG 2.2 AA)

- Un solo `<h1 id="contenido-principal" tabindex="-1">` por página e `@include('projects.partials.phase-stepper', …)` en acta e interesados.
- `<label for>` en todos los campos; errores enlazados con `aria-describedby`; resumen de campos obligatorios faltantes al inicio del formulario.
- Matriz: cuatro `<section aria-labelledby>` con `<h3>` y conteo; el cuadrante se indica por texto, no solo por color. Tabla con `<caption>` y `<th scope="col">`.
- `<dialog>` nativo para eliminar interesado y anular aprobación (Cancelar con `autofocus`, sin `role="dialog"` ni `onclick` en línea).
