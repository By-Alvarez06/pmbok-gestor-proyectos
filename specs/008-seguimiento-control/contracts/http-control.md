# Contrato HTTP: Seguimiento y control

Todas las rutas están bajo `auth` + `active.user`, prefijo `/proyectos/{project}`, nombre `projects.`. Lectura: `ProjectPolicy::view`. Escritura: `editControl` (gerente asignado, `Seguimiento y control`; lecciones: `editExecution`); decisión de cambios: `decideChange` (Superadmin). Si falla, `403` con `access.denied` (`entity_type = project_control`).

| Método | URI | Nombre | Descripción |
|---|---|---|---|
| GET | `/seguimiento` | `control.show` | Valor ganado a la fecha de corte (`?corte=Y-m-d`) con semáforos y mediciones guardadas |
| POST | `/seguimiento/mediciones` | `control.measurements.store` | Guarda la medición de la fecha de corte |
| GET | `/seguimiento/cambios` | `control.changes.index` | Lista de solicitudes y formulario |
| POST | `/seguimiento/cambios` | `control.changes.store` | Crea solicitud en `borrador` |
| GET | `/seguimiento/cambios/{change}` | `control.changes.show` | Detalle, cambios propuestos, decisión |
| PUT | `/seguimiento/cambios/{change}` | `control.changes.update` | Edita (solo `borrador`) |
| POST | `/seguimiento/cambios/{change}/items` | `control.changes.items.store` | Agrega un cambio propuesto estructurado (`op`, `item_id` y campos según el tipo; solo `borrador`) |
| DELETE | `/seguimiento/cambios/{change}/items/{index}` | `control.changes.items.destroy` | Quita un cambio propuesto (solo `borrador`) |
| PATCH | `/seguimiento/cambios/{change}/enviar` | `control.changes.submit` | `borrador → pendiente` (exige impacto y ≥ 1 cambio) |
| PATCH | `/seguimiento/cambios/{change}/decision` | `control.changes.decide` | Superadmin: `decision` (`aprobada`/`rechazada`), `note`; rechazo exige `note` |
| DELETE | `/seguimiento/cambios/{change}` | `control.changes.destroy` | Solo `borrador` |
| GET | `/seguimiento/lineas-base` | `control.baselines.index` | Historial de versiones con su solicitud de origen |
| GET | `/seguimiento/lineas-base/{number}` | `control.baselines.show` | Contenido de una versión (solo lectura) |
| GET | `/seguimiento/riesgos` | `control.risks.index` | Riesgos del plan y nuevos con su estado |
| POST | `/seguimiento/riesgos` | `control.risks.store` | Riesgo nuevo |
| PATCH | `/seguimiento/riesgos/{tracking}/estado` | `control.risks.status` | Cambia estado, disparador y nota |
| DELETE | `/seguimiento/riesgos/{tracking}` | `control.risks.destroy` | Solo riesgos nuevos |
| GET | `/seguimiento/lecciones` | `control.lessons.index` | Lecciones con filtro `?categoria=` |
| POST | `/seguimiento/lecciones` | `control.lessons.store` | Crea lección |
| PUT | `/seguimiento/lecciones/{lesson}` | `control.lessons.update` | Edita |
| DELETE | `/seguimiento/lecciones/{lesson}` | `control.lessons.destroy` | Borra |

## Reglas comunes

- `{change}`, `{tracking}`, `{lesson}` se resuelven con `where('project_id', $project)`; si no pertenecen, `404`.
- Fecha de corte: `Y-m-d`, no futura, por defecto hoy; inválida → error en línea y se usa hoy.
- Errores en línea por campo con `aria-describedby`; un único `<h1 id="contenido-principal" tabindex="-1">`; borrados con `<dialog>` nativo (Cancelar con `autofocus`).
- Archivado o fase no habilitada: `403`. Solicitud de paso pendiente: mensaje de error (clave `control`) y pantalla en solo lectura.
