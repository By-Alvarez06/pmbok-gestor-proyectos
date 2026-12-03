# Feature Specification: Fase de Planificación y líneas base

**Feature Branch**: `006-fase-planificacion`

**Created**: 2026-12-03

**Status**: Draft

## Clarifications

### Session 2026-12-03

- Q: ¿Quién aprueba la planificación y congela las líneas base? → A: La aprobación del paso `Planificación → Ejecución` que ya hace la PMO en el motor de fases (`003`); en ese momento se congelan las líneas base. No hay una segunda aprobación.
- Q: ¿Dónde viven las líneas base congeladas? → A: En la instantánea `closed_phase_snapshots.planificacion.artifacts` (mismo mecanismo que la `004`); las specs `007`/`008` las leen de ahí y la `008` generará versiones nuevas mediante solicitudes de cambio.
- Q: ¿Qué se puede editar tras salir de `Planificación`? → A: Nada del plan: queda en solo lectura (como el acta en la `004`). El seguimiento de riesgos y los cambios los traen la `008`.
- Q: ¿Qué estructura tiene la matriz RACI? → A: Una fila por actividad o responsabilidad con exactamente un Responsable (R) y un Aprobador (A) del equipo, y Consultados (C) e Informados (I) opcionales.
- Q: ¿Cómo se calcula la severidad de un riesgo? → A: Probabilidad (1–5) × impacto (1–5); nivel `Bajo` ≤ 7, `Medio` 8–14, `Alto` ≥ 15.
- Q: ¿Cómo se muestra el Gantt? → A: Con barras CSS sobre una tabla accesible (sin librerías); la tabla da las fechas y dependencias en texto.
- Q: ¿Qué hacen los proyectos que ya estaban en `Planificación` al desplegar? → A: Sus cinco entregables se recalculan según el plan real (migración de datos, como en la `004`).

**Input**: User description: "En la fase de Planificación el gerente debe elegir el enfoque de desarrollo (predictivo, ágil o híbrido) y, según el enfoque, descomponer el alcance en una estructura de desglose del trabajo o en un backlog priorizado. Debe construir el cronograma con actividades, dependencias e hitos en vista de diagrama de Gantt, estimar el presupuesto por partidas, definir la matriz RACI del equipo, registrar los riesgos con probabilidad, impacto, severidad calculada, respuesta y responsable, definir el plan de comunicaciones y los criterios de calidad y aceptación. Al aprobar la planificación se congelan las líneas base de alcance, cronograma y costo, que solo podrán cambiar más adelante mediante solicitudes de cambio aprobadas."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Enfoque y alcance (EDT o backlog) (Priority: P1)

Como gerente asignado de un proyecto en `Planificación`, quiero elegir el enfoque (predictivo, ágil o híbrido) y descomponer el alcance en paquetes de trabajo (EDT) o en un backlog priorizado, para dejar claro qué se va a entregar y cómo (dominios **Enfoque de desarrollo y ciclo de vida** y **Planificación**).

**Independent Test**: Elegir "ágil", añadir tres historias con prioridad y comprobar que `pla-enfoque-desarrollo` y `pla-alcance-edt-backlog` pasan a completados solos; con "predictivo" el código EDT es obligatorio; otro gerente recibe `403`.

**Acceptance Scenarios**:

1. **Given** un proyecto en `Planificación` sin plan, **When** el gerente abre `Planificación`, **Then** ve el resumen del plan con el selector de enfoque y las ocho secciones con su estado.
2. **Given** el enfoque no definido, **When** el gerente elige un enfoque y escribe su justificación, **Then** se guarda, el entregable de enfoque se completa y queda auditado.
3. **Given** enfoque predictivo, **When** añade un elemento de alcance sin código EDT, **Then** se rechaza con un mensaje en línea; con enfoque ágil se exige prioridad (alta/media/baja); con híbrido ambos son opcionales.
4. **Given** el primer elemento de alcance guardado, **Then** el entregable `pla-alcance-edt-backlog` se completa; al borrar el último vuelve a pendiente.

### User Story 2 - Cronograma con Gantt y presupuesto (Priority: P1)

Como gerente, quiero registrar actividades con fechas, dependencias e hitos, verlas en un diagrama de Gantt y estimar el presupuesto por partidas, para fijar las líneas base de cronograma y costo.

**Independent Test**: Crear tres actividades con una dependencia y un hito, ver las barras en el Gantt y la tabla equivalente, intentar crear una dependencia circular (rechazada), añadir dos partidas y ver el total.

**Acceptance Scenarios**:

1. **Given** una actividad con inicio y fin, **When** el gerente la guarda, **Then** aparece en la tabla y en el Gantt; el fin no puede ser anterior al inicio.
2. **Given** una actividad marcada como hito, **Then** su fin es igual a su inicio y se muestra con un rombo y el texto "Hito".
3. **Given** actividades ya creadas, **When** el gerente elige predecesoras, **Then** se rechaza una dependencia consigo misma o circular.
4. **Given** una actividad de la que otras dependen, **When** se intenta borrar, **Then** se rechaza indicando las dependientes.
5. **Given** partidas de presupuesto (nombre, categoría, monto ≥ 0), **Then** se muestra el total y, si supera el presupuesto preliminar del proyecto, un aviso (no bloquea).
6. **Given** al menos una actividad y una partida, **Then** el entregable `pla-cronograma-presupuesto` se completa solo.

### User Story 3 - Equipo, RACI, riesgos y comunicaciones (Priority: P1)

Como gerente, quiero definir el equipo y su matriz RACI, registrar riesgos con severidad calculada y acordar el plan de comunicaciones, para asignar responsabilidades y anticipar la incertidumbre (dominios **Equipo**, **Incertidumbre** e **Interesados**).

**Independent Test**: Añadir dos miembros, una fila RACI, un riesgo (probabilidad 4 × impacto 5 = 20, nivel Alto) y una comunicación; el entregable `pla-raci-riesgos-comunicaciones` se completa solo cuando existen los tres; no se puede borrar a un miembro usado en la RACI.

**Acceptance Scenarios**:

1. **Given** un riesgo con probabilidad y impacto entre 1 y 5, **Then** la severidad es su producto y el nivel se muestra con texto (Bajo/Medio/Alto), con los riesgos ordenados de mayor a menor severidad.
2. **Given** una fila RACI, **Then** exige un Responsable y un Aprobador que sean miembros del equipo; Consultados e Informados son opcionales.
3. **Given** un miembro del equipo referenciado en la RACI, **When** se intenta borrar, **Then** se rechaza indicando dónde se usa.
4. **Given** una entrada de comunicaciones (audiencia, información, frecuencia, canal, responsable), **Then** se lista y cuenta para el entregable.

### User Story 4 - Criterios de calidad y congelación de líneas base (Priority: P2)

Como gerente, quiero definir criterios de calidad y aceptación y, al aprobar la PMO el paso a Ejecución, que se congelen las líneas base de alcance, cronograma y costo, para medir después el desempeño frente a ellas.

**Independent Test**: Completar el plan, solicitar y aprobar el paso a Ejecución y comprobar que `closed_phase_snapshots.planificacion.artifacts` contiene alcance, cronograma y costo, y que el plan queda en solo lectura (edición `403`).

**Acceptance Scenarios**:

1. **Given** criterios de calidad (entregable, criterio, criterio de aceptación), **Then** se completa el entregable opcional `pla-criterios-calidad`.
2. **Given** los entregables obligatorios completos, **When** la PMO aprueba el paso a Ejecución, **Then** la instantánea guarda las líneas base (enfoque, alcance, cronograma, costo con total) y el resto del plan (equipo, RACI, riesgos, comunicaciones, calidad).
3. **Given** un proyecto fuera de `Planificación`, **Then** el plan es de solo lectura para todos y toda escritura devuelve `403`.
4. **Given** una solicitud de paso pendiente, **Then** no se puede modificar el plan hasta que la PMO la resuelva.

### Edge Cases

- Proyecto archivado: plan visible en solo lectura.
- Dos pestañas editando la misma sección: la última lectura gana sin perder elementos ajenos (se reintenta con control de versión; si falla, error entendible).
- Cambio de enfoque con elementos ya cargados: los elementos se conservan; las reglas del nuevo enfoque se aplican a los nuevos guardados.
- Eliminación de un proyecto/gerente reasignado: el nuevo gerente hereda el acceso inmediatamente (política por `manager_id`).

## Requirements *(mandatory)*

- **FR-001**: El sistema DEBE mantener un plan por proyecto con enfoque (predictivo, ágil, híbrido) y justificación obligatoria.
- **FR-002**: El alcance DEBE ser una lista de elementos (código EDT, nombre, descripción, prioridad); el código DEBE ser obligatorio en predictivo y la prioridad en ágil.
- **FR-003**: El cronograma DEBE ser una lista de actividades (nombre, inicio, fin ≥ inicio, hito sí/no, predecesoras); los hitos DEBEN tener fin = inicio; DEBE rechazarse toda dependencia circular o a una actividad inexistente.
- **FR-004**: La vista Gantt DEBE mostrar barras proporcionales y una tabla con las mismas fechas y dependencias en texto (WCAG 2.2 AA, sin depender del color).
- **FR-005**: El presupuesto DEBE ser una lista de partidas (nombre, categoría, monto ≥ 0 con 2 decimales) con total; DEBE avisar, sin bloquear, si supera el presupuesto del proyecto.
- **FR-006**: El equipo DEBE ser una lista de miembros (nombre, rol); un miembro usado en la RACI NO DEBE poder borrarse.
- **FR-007**: La matriz RACI DEBE tener, por fila, exactamente un Responsable y un Aprobador del equipo y opcionalmente Consultados e Informados.
- **FR-008**: El registro de riesgos DEBE guardar descripción, probabilidad 1–5, impacto 1–5, severidad calculada, nivel (Bajo ≤ 7, Medio 8–14, Alto ≥ 15), respuesta y responsable, ordenado por severidad.
- **FR-009**: El plan de comunicaciones DEBE guardar audiencia, información, frecuencia, canal y responsable.
- **FR-010**: Los criterios de calidad DEBEN guardar entregable, criterio y criterio de aceptación.
- **FR-011**: Los cinco entregables de Planificación DEBEN sincronizarse automáticamente con el plan mediante el motor de fases y NO DEBEN poder marcarse a mano: enfoque (definido con justificación), alcance (≥ 1 elemento), cronograma y presupuesto (≥ 1 actividad y ≥ 1 partida), RACI-riesgos-comunicaciones (≥ 1 de cada una) y calidad (≥ 1 criterio).
- **FR-012**: Al aprobar la PMO el paso `Planificación → Ejecución`, el sistema DEBE congelar en `closed_phase_snapshots.planificacion.artifacts` las líneas base de alcance, cronograma y costo y el resto del plan.
- **FR-013**: Fuera de `Planificación`, o con proyecto archivado, el plan DEBE ser de solo lectura; mientras haya una solicitud de paso pendiente NO DEBE poder modificarse.
- **FR-014**: Solo el gerente asignado DEBE poder modificar el plan; el gerente y el Superadmin DEBEN poder consultarlo; todo acceso no autorizado DEBE denegarse y auditarse (`entity_type = project_plan`).
- **FR-015**: Toda alta, modificación y borrado de un elemento y todo cambio de enfoque DEBEN auditarse con valores anterior y nuevo.
- **FR-016**: Al desplegar, los proyectos en `Planificación` DEBEN recalcular sus cinco entregables.
- **FR-017**: La interfaz DEBE estar en español, ser responsive y cumplir WCAG 2.2 AA (un `<h1>`, etiquetas, errores en línea, tablas con `<caption>`, confirmaciones de borrado con `<dialog>` nativo).

### Key Entities

- **Plan del proyecto** (`project_plans`): uno por proyecto, con enfoque y listas embebidas `scope`, `schedule`, `budget`, `team`, `raci`, `risks`, `communications`, `quality`; versión para control de concurrencia.
- **Línea base**: copia congelada (alcance, cronograma, costo) en la instantánea de la fase.

## Success Criteria

- **SC-001**: Un gerente completa el plan mínimo (1 elemento por sección obligatoria) en menos de 15 minutos.
- **SC-002**: El 100 % de las dependencias circulares se rechazan en las pruebas.
- **SC-003**: Tras la aprobación del paso, el plan no admite ninguna escritura (pruebas de integración).

## Assumptions

- Los costos reales y el avance llegan en la `007`; el valor ganado en la `008`.
- La numeración EDT es texto libre (no se valida jerarquía).
- Escala: decenas de elementos por sección; el plan se guarda en un único documento.
