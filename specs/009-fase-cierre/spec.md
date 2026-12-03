# Feature Specification: Fase de Cierre

**Feature Branch**: `009-fase-cierre`

**Status**: Pendiente de `/speckit.specify` (depende de la `008`).

**Input** (de `plan.md` §4):

> Para cerrar un proyecto el gerente debe confirmar que todos los entregables fueron aceptados y que no quedan solicitudes de cambio pendientes, generar un informe final que compare el resultado real con las líneas base de alcance, cronograma, costo y calidad, y consolidar las lecciones aprendidas. Tras la aprobación del cierre, el proyecto queda archivado en modo de solo lectura, se puede consultar y sus lecciones aprendidas quedan disponibles para otros proyectos del portafolio.

## Notas para `clarify`

- La biblioteca de lecciones entre proyectos choca con el aislamiento del principio II: proponer que solo se compartan lecciones consolidadas de proyectos archivados.
- El informe se puede regenerar hasta la aprobación y se congela en la instantánea de `Cierre`; el PDF y Excel quedan para la `010`.
- Las condiciones de cierre se expresan como entregables gestionados `cie-*` que se recalculan cuando cambia un entregable aceptado o una solicitud de cambio.
