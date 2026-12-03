# Contrato HTTP: Ejecución

Todas las rutas están bajo `auth` + `active.user`, prefijo `/proyectos/{project}`, nombre `projects.`. Lectura: `ProjectPolicy::view`. Escritura: `ProjectPolicy::editExecution`; si falla, `403` con `access.denied` (`entity_type = project_execution`).

| Método | URI | Nombre | Descripción |
|---|---|---|---|
| GET | `/ejecucion` | `execution.show` | Resumen, totales, avance, tablero Kanban y enlaces |
| POST | `/ejecucion/tareas` | `execution.tasks.store` | Crea tarea |
| PUT | `/ejecucion/tareas/{task}` | `execution.tasks.update` | Edita tarea |
| PATCH | `/ejecucion/tareas/{task}/estado` | `execution.tasks.move` | "Mover a…" (`status`, `progress` opcional) |
| DELETE | `/ejecucion/tareas/{task}` | `execution.tasks.destroy` | Rechaza si tiene entradas |
| GET | `/ejecucion/horas` | `execution.entries.index` | Entradas y totales por tarea |
| POST | `/ejecucion/horas` | `execution.entries.store` | Crea entrada |
| PUT | `/ejecucion/horas/{entry}` | `execution.entries.update` | Edita entrada |
| DELETE | `/ejecucion/horas/{entry}` | `execution.entries.destroy` | Borra entrada |
| GET | `/ejecucion/incidentes` | `execution.incidents.index` | Lista y formulario |
| POST | `/ejecucion/incidentes` | `execution.incidents.store` | Crea incidente |
| PUT | `/ejecucion/incidentes/{incident}` | `execution.incidents.update` | Edita incidente |
| PATCH | `/ejecucion/incidentes/{incident}/resolver` | `execution.incidents.resolve` | Exige `resolution` |
| PATCH | `/ejecucion/incidentes/{incident}/reabrir` | `execution.incidents.reopen` | |
| DELETE | `/ejecucion/incidentes/{incident}` | `execution.incidents.destroy` | |
| GET | `/ejecucion/entregables` | `execution.deliverables.index` | Entregables y criterios de aceptación |
| PATCH | `/ejecucion/entregables/{deliverable}/presentar` | `execution.deliverables.present` | `en_trabajo → presentado` |
| PATCH | `/ejecucion/entregables/{deliverable}/decision` | `execution.deliverables.decide` | `decision` (`aceptado`/`rechazado`), `decided_by`, `note`; rechazo exige `note` |
| PATCH | `/ejecucion/entregables/{deliverable}/reabrir` | `execution.deliverables.reopen` | Exige `note` |

## Reglas de validación comunes

- `{task}`, `{entry}`, `{incident}`, `{deliverable}` se resuelven con `where('project_id', $project)`; si no pertenecen, `404`.
- Errores en línea por campo, con `aria-describedby`; un único `<h1 id="contenido-principal" tabindex="-1">`.
- Borrados con `<dialog>` nativo (Cancelar con `autofocus`).
- Proyecto archivado o fase no habilitada: `403` (política `editExecution`). Solicitud de paso pendiente: se rechaza con un mensaje de error (clave `execution`) y la pantalla se muestra en solo lectura, igual que en la `006`.
