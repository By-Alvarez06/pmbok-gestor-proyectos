# Contrato HTTP: Fase de Cierre

Todas las rutas están bajo `auth` + `active.user`. Las de proyecto cuelgan de `/proyectos/{project}` (nombre `projects.`). Lectura: `ProjectPolicy::view`. Escritura del informe y la consolidación: `editClosure` (gerente asignado, fase `Cierre`). Compartir lecciones y mantenerlas: `editLessons`; aceptar o reabrir entregables: `editDeliverables`. Si falla, `403` con `access.denied` (`entity_type = project_closure` para `/cierre*`).

| Método | Ruta | Nombre | Descripción |
|---|---|---|---|
| GET | `/cierre` | `closure.show` | Condiciones de cierre (bloqueantes y avisos) con detalle, estado de los dos entregables `cie-*` y accesos al informe y a la consolidación |
| GET | `/cierre/informe` | `closure.report.show` | Informe final guardado (secciones y número de generación) o estado vacío |
| POST | `/cierre/informe` | `closure.report.generate` | Genera o regenera el informe con datos reales |
| GET | `/cierre/lecciones` | `closure.lessons.show` | Lecciones del proyecto con marca de compartida, resumen y estado de la consolidación |
| PATCH | `/cierre/lecciones/{lesson}/compartir` | `closure.lessons.share` | Marca o desmarca una lección como compartida (`shared`) |
| POST | `/cierre/lecciones/confirmar` | `closure.lessons.confirm` | Confirma la consolidación con `summary` (obligatorio) |

Ruta global (sin proyecto):

| Método | Ruta | Nombre | Descripción |
|---|---|---|---|
| GET | `/lecciones` | `lessons.library` | Biblioteca de lecciones de proyectos archivados; filtros `?categoria=`, `?dominio=`, `?q=`; solo lectura |

Notas:
- `{lesson}` se resuelve contra el proyecto de la ruta; si no pertenece, `404`.
- El cierre se solicita y se aprueba con las rutas de transición de fase existentes (`POST /proyectos/{project}/transiciones` y su revisión); el motor aplica la barrera de aprobación y devuelve el error en la clave `transition`.
- La biblioteca la ve cualquier usuario autenticado y activo; el contenido se filtra por rol en el servicio.
- Los errores de dominio vuelven en la clave `closure`.
