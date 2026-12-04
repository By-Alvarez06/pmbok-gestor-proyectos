# Investigación: Seguimiento, control y cambios

| Tema | Decisión | Alternativa descartada |
|---|---|---|
| Cálculo de PV | BAC ponderado por duración de actividades transcurridas a la fecha de corte | Distribuir el presupuesto por partida y fecha: las partidas no tienen fechas (`006`) |
| EV y AC | Reutilizar `weightedProgressAt` y `actualCostTo` de la `007` | Recalcular desde tareas en el servicio de EVM: duplica reglas y desalinea cifras |
| Persistencia de EVM | Cálculo al vuelo y medición guardada solo a petición | Guardar cada cálculo: llena la base sin valor de decisión |
| Línea base | Versiones en colección propia, copia completa por versión; v1 sigue siendo la instantánea | Parches/diffs: reconstruir una versión exige replicar historial y es frágil |
| Cambios | Operaciones estructuradas por sección que se aplican solas al aprobar | Solo texto: obliga a editar la versión a mano y rompe la trazabilidad |
| Una sección por solicitud | `type` = alcance, cronograma o costo | Solicitud mixta: complica validación y decisión parcial |
| Aprobación | Superadmin, actualización condicionada a `pendiente` | Gerente autoaprueba: sin separación de funciones |
| Riesgos | Seguimiento materializado desde `plan.risks` + riesgos nuevos | Editar el riesgo del plan: viola la inmutabilidad de la línea base |
| Semáforos | Umbrales en `config/evm.php` y `HealthStatus` existente | Umbrales en base de datos: la edición por Superadmin llega con la `010` |
| Escritura por fase | `editControl` solo en `Seguimiento y control`; lecciones también en `Ejecución` | Permitir todo en ambas fases: las versiones de línea base en `Ejecución` desordenan el control |
| Dependencias | Ninguna nueva | Librería de gráficos: tabla y semáforo en texto bastan; los gráficos llegan con la `010` |
