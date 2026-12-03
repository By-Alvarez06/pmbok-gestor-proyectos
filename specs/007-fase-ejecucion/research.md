# Investigación: Fase de Ejecución

| Tema | Decisión | Alternativa descartada |
|---|---|---|
| Almacenamiento | Colecciones separadas por concepto | Un documento único como en la `006`: las entradas de trabajo crecen sin límite y se acercarían a los 16 MB |
| Entradas de trabajo | Colección propia con `task_id` | Embeberlas en la tarea: complica el cálculo por fecha para la `008` |
| Concurrencia | Una escritura por registro, sin control de versión | `version` por documento: innecesario, cada acción toca un solo registro |
| Kanban | Botones "Mover a…" con formulario por tarjeta | Arrastrar y soltar: requeriría JS adicional y alternativa accesible (WCAG 2.5.7) |
| Avance del proyecto | Ponderado por duración planificada | Promedio simple: sobrepondera tareas cortas; no sirve como EV |
| Costo real | Costo en dinero indicado en cada entrada | Horas × tarifa: el equipo de la `006` no tiene tarifa |
| Línea base | `BaselineService` de solo lectura | Leer la instantánea desde cada servicio: duplica la ruta y complica la versión de la `008` |
| Entregables a aceptar | Elementos de `baseline.scope`, materializados una vez | Plantillas de fase: son requisitos de la fase, no el producto del cliente |
| Aceptación | La registra el gerente con nombre de quien decide | Nuevo rol de cliente: contradice la constitución (II) |
| Fase habilitada | `Ejecución` y `Seguimiento y control` | Solo `Ejecución`: el control mediría sobre datos congelados |
| Dependencias | Ninguna nueva | Librería Kanban: no se justifica |
