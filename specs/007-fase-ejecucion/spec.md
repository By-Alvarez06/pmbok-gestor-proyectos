# Feature Specification: Fase de Ejecución

**Feature Branch**: `007-fase-ejecucion`

**Created**: 2026-12-03

**Status**: Clarified

**Input**: User description: "En la fase de Ejecución el gerente y su equipo gestionan las tareas derivadas de la planificación en un tablero Kanban con responsable, estado, porcentaje de avance y fechas. Se registran las horas trabajadas y los costos reales por tarea, y los incidentes con su prioridad, responsable y resolución. Los entregables terminados se presentan al cliente, que los acepta o rechaza con un motivo; un entregable rechazado vuelve a trabajo. El avance y los costos reales deben quedar disponibles para medir el desempeño frente a las líneas base."

## Clarifications

### Session 2026-12-03

- Q: ¿Durante qué fases se pueden registrar tareas, horas, costos e incidentes? → A: En `Ejecución` y en `Seguimiento y control` (el control mide sobre datos que siguen cambiando); solo lectura en el resto de fases y con el proyecto archivado. Los entregables `eje-*` solo se recalculan mientras el proyecto está en `Ejecución`.
- Q: ¿Quién registra la aceptación o el rechazo del cliente? → A: El sistema solo tiene Superadmin y Administrador, así que el gerente asignado registra la decisión en nombre del cliente indicando quién decidió, la fecha y una nota de evidencia.
- Q: ¿Cómo se registra el costo real? → A: Cada registro de trabajo lleva fecha, horas y un costo en dinero que el gerente indica directamente (las personas del equipo no tienen tarifa en la `006`).
- Q: ¿Qué es un entregable que el cliente acepta? → A: Cada elemento de alcance de la línea base congelada (EDT o backlog) con sus criterios de aceptación de `quality`.
- Q: ¿Cómo se pondera el avance del proyecto? → A: Por la duración planificada en días de cada tarea (fin − inicio + 1); es la base para el EV de la `008`.
- Q: ¿Cómo se mueve una tarjeta sin arrastrar? → A: Con botones "Mover a…" (WCAG 2.2, criterio 2.5.7); el arrastre no se implementa.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Tareas en tablero Kanban (Priority: P1)

Como gerente asignado de un proyecto en `Ejecución`, quiero crear las tareas a partir de la planificación y moverlas por un tablero Kanban con responsable, estado, porcentaje de avance y fechas, para gestionar el trabajo diario (dominios **Trabajo del proyecto** y **Equipo**).

**Why this priority**: sin tareas no hay avance real que medir; es la base de las demás historias.

**Independent Test**: con un proyecto en `Ejecución` con plan congelado, crear una tarea desde una actividad del cronograma, moverla a "En curso" y "Hecha" y comprobar que el avance queda en 100 %; otro gerente recibe `403`.

**Acceptance Scenarios**:

1. **Given** un proyecto en `Ejecución` con líneas base congeladas, **When** el gerente abre `Ejecución`, **Then** ve el tablero con las columnas "Por hacer", "En curso", "Bloqueada" y "Hecha" y un aviso si no hay tareas.
2. **Given** las actividades del cronograma (o los elementos del backlog) de la línea base, **When** el gerente crea una tarea, **Then** puede vincularla a uno de ellos o dejarla sin vínculo, con nombre, responsable del equipo, fechas y avance 0–100.
3. **Given** una tarea, **When** el gerente la mueve de columna, **Then** el cambio se guarda y se audita; moverla a "Hecha" fija el avance en 100 y moverla desde "Hecha" exige un avance menor a 100.
4. **Given** el tablero, **Then** cada tarjeta se puede mover con botones "Mover a…" operables con teclado, sin depender de arrastrar (WCAG 2.2 AA).
5. **Given** una tarea con horas registradas, **When** se intenta borrar, **Then** se rechaza indicando que tiene registros.
6. **Given** al menos una tarea, **Then** el entregable `eje-seguimiento-tareas` se completa solo.

---

### User Story 2 - Horas y costos reales (Priority: P1)

Como gerente, quiero registrar las horas trabajadas y el costo real de cada tarea, para disponer del costo real (AC) acumulado que alimentará el valor ganado.

**Why this priority**: el costo real es insumo obligatorio de la `008`.

**Independent Test**: registrar dos entradas de trabajo en una tarea y comprobar los totales de horas y costo por tarea y del proyecto, con un caso numérico conocido.

**Acceptance Scenarios**:

1. **Given** una tarea, **When** el gerente registra una entrada (fecha, horas > 0, costo ≥ 0, persona del equipo, nota opcional), **Then** se suma al total de la tarea y del proyecto.
2. **Given** una fecha posterior a hoy, **Then** se rechaza la entrada.
3. **Given** entradas existentes, **When** se edita o borra una, **Then** los totales se recalculan y el cambio se audita con valor anterior y nuevo.
4. **Given** al menos una entrada de trabajo, **Then** el entregable `eje-horas-costos-reales` se completa solo.
5. **Given** entradas con fecha, **Then** el sistema puede entregar el costo real acumulado y el avance ponderado hasta una fecha dada.

---

### User Story 3 - Incidentes (Priority: P2)

Como gerente, quiero registrar incidentes con prioridad, responsable y resolución, para atender los bloqueos operativos.

**Independent Test**: crear un incidente crítico, comprobar que bloquea el entregable de aceptación y resolverlo con un texto de resolución.

**Acceptance Scenarios**:

1. **Given** un incidente (título, descripción, prioridad crítica/alta/media/baja, responsable, tarea opcional), **Then** queda "Abierto".
2. **Given** un incidente abierto, **When** el gerente lo resuelve, **Then** exige un texto de resolución y registra fecha y autor.
3. **Given** un incidente crítico abierto, **Then** `eje-incidentes-aceptacion` no puede completarse.
4. **Given** un incidente resuelto, **When** se reabre, **Then** vuelve a "Abierto" conservando el historial.

---

### User Story 4 - Presentación y aceptación de entregables (Priority: P1)

Como gerente, quiero presentar los entregables terminados al cliente y registrar si los acepta o rechaza con un motivo, para que lo rechazado vuelva a trabajo y quede constancia de lo aceptado (dominio **Entrega**).

**Independent Test**: presentar un entregable, rechazarlo con motivo y verlo de nuevo "En trabajo"; presentarlo otra vez y aceptarlo.

**Acceptance Scenarios**:

1. **Given** los elementos de alcance de la línea base, **Then** cada uno es un entregable con estado "En trabajo", "Presentado", "Aceptado" o "Rechazado" y se muestran sus criterios de aceptación de la planificación.
2. **Given** un entregable "En trabajo", **When** el gerente lo presenta, **Then** pasa a "Presentado" con fecha.
3. **Given** un entregable "Presentado", **When** se registra la decisión del cliente, **Then** "Aceptado" guarda quién decidió, la fecha y una nota; "Rechazado" exige un motivo y devuelve el entregable a "En trabajo".
4. **Given** un entregable aceptado, **Then** no admite nuevas decisiones salvo que se reabra con motivo auditado.
5. **Given** al menos un entregable aceptado y ningún incidente crítico abierto, **Then** `eje-incidentes-aceptacion` se completa solo.

---

### Edge Cases

- Proyecto archivado: todo el módulo es de solo lectura.
- Solicitud de paso pendiente: no se puede modificar nada hasta que la PMO la resuelva.
- Retroceso de fase por el Superadmin: los datos de ejecución se conservan.
- Sin líneas base (proyecto que llegó a `Ejecución` sin instantánea): se permiten tareas sin vínculo y se avisa de que no hay línea base.
- Responsable de tarea eliminado del equipo: se conserva su nombre como texto.
- Dos usuarios editando la misma tarea: gana la última escritura sin perder registros ajenos.

## Requirements *(mandatory)*

- **FR-001**: El sistema DEBE permitir crear tareas con nombre, responsable (miembro del equipo planificado), estado (por hacer, en curso, bloqueada, hecha), avance 0–100, fechas de inicio y fin (fin ≥ inicio) y vínculo opcional a una actividad o elemento de alcance de la línea base.
- **FR-002**: El sistema DEBE mostrar las tareas en un tablero Kanban operable con teclado y sin arrastre obligatorio, con el estado también en texto.
- **FR-003**: El sistema DEBE sincronizar el avance con el estado: "Hecha" implica 100 %.
- **FR-004**: El sistema DEBE registrar entradas de trabajo por tarea con fecha (no futura), horas > 0, costo ≥ 0 con dos decimales y persona del equipo.
- **FR-005**: El sistema DEBE ofrecer los totales de horas y costo real por tarea y por proyecto, y el costo real acumulado y el avance ponderado a una fecha dada, como interfaz de lectura para la `008`.
- **FR-006**: El sistema DEBE registrar incidentes con título, descripción, prioridad, responsable, estado y resolución obligatoria al resolver.
- **FR-007**: El sistema DEBE gestionar el ciclo de cada entregable (en trabajo, presentado, aceptado, rechazado) con decisión, fecha, autor y nota; el rechazo DEBE exigir motivo y devolver el entregable a "En trabajo".
- **FR-008**: Los tres entregables de Ejecución DEBEN sincronizarse con los datos reales y NO DEBEN poder marcarse a mano: `eje-seguimiento-tareas` (≥ 1 tarea), `eje-horas-costos-reales` (≥ 1 entrada de trabajo) y `eje-incidentes-aceptacion` (≥ 1 entregable aceptado y ningún incidente crítico abierto).
- **FR-009**: Al aprobarse el paso a `Seguimiento y control`, el sistema DEBE congelar en la instantánea de `Ejecución` el resumen de tareas, totales de horas y costo, incidentes y estado de los entregables.
- **FR-010**: El sistema DEBE leer las líneas base congeladas de la planificación a través de un único punto de acceso reutilizable por las specs `008` y `009`.
- **FR-011**: Solo el gerente asignado DEBE poder modificar los datos de ejecución; el gerente y el Superadmin DEBEN poder consultarlos; todo acceso no autorizado DEBE denegarse y auditarse.
- **FR-012**: Fuera de las fases habilitadas, con proyecto archivado o con solicitud de paso pendiente, los datos de ejecución DEBEN ser de solo lectura.
- **FR-013**: Toda alta, modificación, cambio de estado y borrado DEBE auditarse con valores anterior y nuevo.
- **FR-014**: Al desplegar, los proyectos en `Ejecución` DEBEN recalcular sus tres entregables.
- **FR-015**: La interfaz DEBE estar en español, ser responsive y cumplir WCAG 2.2 AA (un `<h1>`, etiquetas, errores en línea, tablas con `<caption>`, confirmaciones de borrado con `<dialog>` nativo).

### Key Entities

- **Tarea**: unidad de trabajo del proyecto con responsable, estado, avance, fechas y vínculo opcional a la línea base.
- **Entrada de trabajo**: horas y costo real de una persona en una fecha sobre una tarea.
- **Incidente**: problema operativo con prioridad, responsable, estado y resolución.
- **Entregable del proyecto**: elemento de alcance de la línea base con su ciclo de presentación y aceptación del cliente.
- **Línea base**: copia congelada de alcance, cronograma y costo de la `006`, solo lectura.

## Success Criteria

- **SC-001**: Un gerente crea una tarea y registra su primera entrada de trabajo en menos de 2 minutos.
- **SC-002**: Los totales de horas, costo real y avance coinciden al 100 % con los casos numéricos de las pruebas.
- **SC-003**: El 100 % de las escrituras fuera de las fases habilitadas, con proyecto archivado o con solicitud pendiente se rechazan en las pruebas.
- **SC-004**: Todo el tablero se puede operar solo con teclado.

## Assumptions

- El valor ganado se calcula en la `008`; esta spec solo expone avance y costo real.
- La aceptación del cliente la registra el gerente (ver aclaraciones).
- Escala: cientos de tareas y miles de entradas de trabajo por proyecto.
- La moneda es la misma que la del presupuesto de la `006`.
