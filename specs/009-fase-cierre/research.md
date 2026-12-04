# Research: Fase de Cierre

Sin NEEDS CLARIFICATION pendientes. Decisiones técnicas y alternativas descartadas:

- **Barrera de aprobación vs. recalcular entregables antes de aprobar**: recalcular exigiría que el motor dependa de `ClosureDeliverableSync` (que depende del motor): ciclo. Un contrato etiquetado, igual que `PhaseSnapshotContributor`, mantiene el motor sin conocer la fase y no crea ciclos. Descartado: validar solo en el controlador (se saltaría desde servicios y tests).
- **Huella de lecciones vs. bandera `invalidated`**: una bandera exige que cada punto de escritura de lecciones la apague (incluidos los de la `008` y retrocesos). La huella se compara al leer y es correcta aunque cambie una lección por cualquier camino. Coste: leer las lecciones del proyecto al evaluar (pocas decenas).
- **Condición de entregables por elemento de alcance, no por entregables existentes**: los entregables de la `007` se crean de forma perezosa al abrir su pantalla; un elemento sin entregable no puede considerarse aceptado.
- **Escritura de entregables y lecciones en `Cierre`**: la `007` y la `008` las cerraban en esa fase, pero la condición de cierre se exige ahí. Abrir solo esas dos habilidades evita reabrir tareas, horas e incidentes.
- **Biblioteca sin colección propia**: las lecciones ya viven en `lessons_learned`; la biblioteca es una consulta filtrada (`shared` y proyecto `archivado`). Una colección derivada duplicaría datos que se desfasan al retroceder un proyecto.
- **CPI final con `EarnedValueService`**: reutiliza la regla de la `008` (CPI = EV / AC); con avance completo EV = BAC, coherente con el caso SC-001.
- **Cronograma real desde fechas de tareas**: no existe otra fuente; con la `007` cada tarea tiene inicio y fin reales editables.
