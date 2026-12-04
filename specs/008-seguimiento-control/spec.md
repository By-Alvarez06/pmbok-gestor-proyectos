# Feature Specification: Seguimiento, control y cambios

**Feature Branch**: `008-seguimiento-control`

**Status**: Pendiente de `/speckit.specify` (depende de la `007`).

**Input** (de `plan.md` §4):

> Durante el seguimiento y control el gerente necesita medir el desempeño del proyecto frente a sus líneas base con la técnica de valor ganado (valor planificado, valor ganado, costo real, variaciones, índices de desempeño de costo y cronograma y estimaciones a la conclusión) en una fecha de corte, con semáforos según umbrales. Cualquier cambio en alcance, cronograma o costo debe tramitarse como una solicitud de cambio con descripción, justificación y análisis de impacto; al aprobarse genera una nueva versión de la línea base y se conserva el historial de versiones. El gerente también actualiza el estado de los riesgos y registra lecciones aprendidas a medida que surgen.

## Notas para `clarify`

- Regla de cálculo de PV y EV: el presupuesto (`006`) no tiene fechas y el cronograma no tiene costos; propuesta: ponderar por duración de actividades hasta la fecha de corte.
- Quién aprueba las solicitudes de cambio: propuesta, el Superadmin como comité de cambios.
- Seguimiento de riesgos: estado, disparadores y riesgo materializado, usando el id del riesgo del plan congelado; permitir riesgos nuevos.
- Umbrales de semáforo: fijos en configuración; su edición por el Superadmin llega con la `010`.
