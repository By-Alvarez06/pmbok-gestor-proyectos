# Feature Specification: Fase de Inicio

**Feature Branch**: `004-fase-inicio`

**Created**: 2026-12-03

**Status**: Draft

## Clarifications

### Session 2026-12-03

- Q: ¿Quién registra en el sistema la aprobación del sponsor? → A: El Superadmin (PMO), en nombre del sponsor.
- Q: ¿Qué escala usan el poder y el interés de los interesados? → A: Dos niveles, `Alto` y `Bajo`.
- Q: ¿El acta debe incluir criterios de éxito medibles, hitos principales y riesgos de alto nivel? → A: Sí, los tres; criterios de éxito obligatorio, hitos y riesgos opcionales.
- Q: Al aprobarse el acta, ¿su presupuesto y fechas preliminares se copian a los datos del proyecto? → A: Sí, se copian al aprobar y el cambio queda auditado.
- Q: ¿Cómo se entera el Superadmin de las actas que esperan aprobación? → A: Contador y lista con enlaces en su panel.
- Q: ¿Qué pasa con los proyectos en `Inicio` que ya tenían marcados a mano los tres entregables? → A: Se recalculan al desplegar según el acta y los interesados reales.

**Input**: User description: "En la fase de Inicio, el gerente de proyecto debe elaborar el acta de constitución del proyecto (objetivo, justificación de negocio, alcance de alto nivel, presupuesto y fechas preliminares, sponsor, supuestos y restricciones) y registrar a los interesados con su rol, nivel de poder e interés y estrategia de involucramiento, viéndolos en una matriz de poder e interés. El sponsor debe aprobar el acta y esa aprobación queda registrada. Con el acta aprobada y al menos un interesado registrado, la fase de Inicio se considera completa y el proyecto puede solicitar el paso a Planificación."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Elaboración del acta de constitución por el gerente asignado (Priority: P1)

Como Administrador (gerente asignado), quiero redactar dentro del proyecto el acta de constitución con su objetivo, criterios de éxito, justificación de negocio, alcance de alto nivel, hitos principales, riesgos de alto nivel, presupuesto y fechas preliminares, sponsor, supuestos y restricciones, para autorizar formalmente el proyecto y dejar por escrito el acuerdo inicial con el sponsor (dominio de desempeño **Enfoque de desarrollo y ciclo de vida**).

**Why this priority**: El acta es el artefacto que da origen formal al proyecto en el PMBOK 7; sin ella no existe base para la aprobación del sponsor ni para planificar.

**Independent Test**: Se puede probar de forma independiente autenticándose como gerente asignado de un proyecto en `Inicio`, guardando un borrador incompleto del acta, completándolo después con todos los campos obligatorios y verificando que el entregable "Acta de constitución del proyecto" pasa a completado de forma automática, que los cambios quedan en la bitácora y que otro gerente no puede ver ni editar el acta.

**Acceptance Scenarios**:

1. **Given** un proyecto activo en fase `Inicio` sin acta, **When** su gerente asignado abre la sección del acta, **Then** encuentra un formulario en español precargado con el nombre del proyecto y, si existen, la fecha de inicio y el presupuesto preliminares registrados por la PMO al crear el proyecto.
2. **Given** el formulario del acta con campos obligatorios vacíos, **When** el gerente guarda, **Then** el acta queda guardada como borrador, el sistema indica en línea qué campos obligatorios faltan y el entregable "Acta de constitución del proyecto" permanece pendiente.
3. **Given** un acta en borrador, **When** el gerente completa todos los campos obligatorios con valores válidos y guarda, **Then** el acta pasa a estado "Lista para aprobación", el entregable "Acta de constitución del proyecto" se marca como completado sin intervención manual y la operación queda en la bitácora de auditoría con los valores anterior y nuevo.
4. **Given** un acta que ya contiene datos, **When** el gerente cambia cualquier campo, **Then** la bitácora conserva el valor anterior y el nuevo de cada campo modificado junto con el autor y la fecha.
5. **Given** un Administrador que no es el gerente asignado, o un Superadmin, **When** intenta modificar el acta, **Then** el sistema deniega la acción y registra el intento en la bitácora; el Superadmin sí puede consultarla en modo lectura.

---

### User Story 2 - Registro de interesados y matriz de poder e interés (Priority: P1)

Como Administrador (gerente asignado), quiero registrar a los interesados del proyecto con su rol, nivel de poder, nivel de interés y estrategia de involucramiento, y verlos ubicados en una matriz de poder e interés, para decidir cómo involucrar a cada uno (dominio de desempeño **Interesados**).

**Why this priority**: Identificar y analizar a los interesados es la otra mitad obligatoria de la fase de Inicio y condiciona la comunicación y la gestión de expectativas durante todo el proyecto.

**Independent Test**: Se puede probar de forma independiente registrando tres interesados con distintas combinaciones de poder e interés, comprobando que cada uno aparece en el cuadrante correcto de la matriz con su estrategia sugerida, editando y eliminando uno, y verificando que el entregable "Registro de interesados y matriz poder/interés" se completa con el primer interesado y vuelve a pendiente si se eliminan todos.

**Acceptance Scenarios**:

1. **Given** un proyecto activo sin interesados, **When** el gerente abre el registro de interesados, **Then** ve un estado vacío que explica para qué sirve el registro y cómo añadir el primer interesado.
2. **Given** el formulario de alta de interesado, **When** el gerente registra nombre, rol en el proyecto, nivel de poder, nivel de interés y, opcionalmente, organización, datos de contacto y observaciones, **Then** el interesado queda guardado, aparece en el listado y en el cuadrante de la matriz que corresponde a su combinación de poder e interés, y la operación queda en la bitácora.
3. **Given** un interesado ubicado en un cuadrante, **When** el gerente no indica una estrategia de involucramiento, **Then** el sistema propone la estrategia del cuadrante (Gestionar de cerca, Mantener satisfecho, Mantener informado o Monitorear) y el gerente puede reemplazarla por una propia.
4. **Given** el primer interesado registrado en un proyecto en `Inicio`, **When** se guarda, **Then** el entregable "Registro de interesados y matriz poder/interés" se marca como completado sin intervención manual.
5. **Given** un interesado existente, **When** el gerente cambia su nivel de poder o interés, **Then** el interesado se mueve al cuadrante correspondiente y la bitácora guarda los valores anterior y nuevo.
6. **Given** un interesado existente, **When** el gerente decide eliminarlo, **Then** el sistema pide confirmación antes de borrarlo y, si era el último interesado del proyecto en `Inicio`, el entregable vuelve a pendiente.
7. **Given** la matriz de poder e interés, **When** la consulta un usuario de teclado o de lector de pantalla, **Then** la misma información está disponible como listado o tabla con el cuadrante de cada interesado, sin depender solo de la posición visual o del color.

---

### User Story 3 - Aprobación del acta por el sponsor (Priority: P1)

Como Superadmin (líder de la PMO), que registra la decisión del sponsor en su nombre, quiero dejar constancia formal de que el sponsor aprobó (o devolvió con observaciones) el acta de constitución, con su nombre, fecha y comentario, para que la autorización del proyecto quede trazable.

**Why this priority**: Sin la aprobación del sponsor el acta no autoriza el proyecto; es el tercer entregable obligatorio de `Inicio` y la condición que exige el roadmap para pasar a Planificación.

**Independent Test**: Se puede probar de forma independiente tomando un acta "Lista para aprobación", registrando primero una devolución con observaciones (el acta vuelve a borrador editable) y después una aprobación, y verificando que el entregable "Aprobación inicial del sponsor" se completa, que el acta queda bloqueada para edición y que ambas decisiones aparecen en el historial del acta y en la bitácora.

**Acceptance Scenarios**:

1. **Given** un acta en borrador o con campos obligatorios incompletos, **When** se intenta registrar la aprobación del sponsor, **Then** el sistema lo impide e indica que el acta debe estar completa.
2. **Given** un acta "Lista para aprobación", **When** se registra la aprobación indicando el nombre del sponsor que aprueba, la fecha de la decisión y un comentario, **Then** el acta pasa a estado "Aprobada", su presupuesto y fechas preliminares se copian a los datos del proyecto, el entregable "Aprobación inicial del sponsor" se marca como completado sin intervención manual y la decisión queda en el historial del acta y en la bitácora con quién la registró y cuándo.
3. **Given** uno o más proyectos con el acta "Lista para aprobación", **When** el Superadmin abre su panel, **Then** ve cuántas actas esperan la decisión del sponsor y un enlace directo a cada una.
4. **Given** un acta "Lista para aprobación", **When** se registra que el sponsor la devuelve indicando un motivo obligatorio, **Then** el acta vuelve a borrador editable, el gerente ve el motivo de la devolución y la decisión queda en el historial y en la bitácora.
5. **Given** un acta "Aprobada" en un proyecto que sigue en `Inicio`, **When** el gerente necesita corregirla, **Then** el sistema le advierte que la edición anula la aprobación vigente; si confirma, el acta vuelve a borrador, el entregable "Aprobación inicial del sponsor" vuelve a pendiente y el cambio queda auditado.
6. **Given** quien registra la aprobación, **When** se valida su permiso, **Then** solo el Superadmin (PMO) puede registrar la aprobación o la devolución en nombre del sponsor; un Administrador, incluido el gerente asignado, recibe acceso denegado y el intento queda en la bitácora.

---

### User Story 4 - Fase de Inicio completa y paso a Planificación (Priority: P2)

Como gerente asignado, quiero que la fase de Inicio se marque como completa en cuanto el acta esté aprobada y exista al menos un interesado, y poder solicitar desde ahí el paso a Planificación con el flujo de aprobación ya existente, para avanzar sin pasos manuales redundantes.

**Why this priority**: Conecta los artefactos de Inicio con el motor de fases de la especificación `003`; aporta valor solo cuando las historias 1 a 3 existen.

**Independent Test**: Se puede probar de forma independiente llevando un proyecto en `Inicio` a acta aprobada y un interesado registrado, comprobando que el indicador de fases muestra los entregables obligatorios de Inicio completos, que el gerente puede enviar la solicitud de paso, que la PMO la aprueba y que, ya en `Planificación`, el acta queda en solo lectura mientras el registro de interesados sigue editable.

**Acceptance Scenarios**:

1. **Given** un proyecto en `Inicio` con acta aprobada y al menos un interesado, **When** el gerente consulta el indicador de progreso del ciclo de vida, **Then** ve completos los entregables obligatorios de Inicio que gestiona esta fase y la opción de solicitar el paso a `Planificación` habilitada (salvo que existan otros entregables obligatorios configurados por la PMO aún pendientes).
2. **Given** los tres entregables de Inicio que gestiona esta especificación, **When** el gerente intenta marcarlos o desmarcarlos manualmente desde la lista genérica de entregables, **Then** el sistema no lo permite y le indica que su estado depende del acta, de la aprobación del sponsor y del registro de interesados.
3. **Given** una solicitud de paso a `Planificación` pendiente de aprobación, **When** el gerente intenta modificar el acta o el registro de interesados, **Then** el sistema lo bloquea hasta que la PMO resuelva la solicitud.
4. **Given** un proyecto que ya pasó a `Planificación` o a una fase posterior, **When** cualquier usuario consulta el acta, **Then** la ve en solo lectura con su aprobación y su historial, y la instantánea de la fase de Inicio conserva los datos del acta y la lista de interesados tal como estaban al aprobarse el paso.
5. **Given** un proyecto archivado, **When** cualquier usuario intenta modificar el acta o los interesados, **Then** el sistema lo bloquea indicando que el proyecto está en solo lectura.

---

### Edge Cases

- **Proyecto creado antes de esta especificación**: Al ponerse en marcha esta funcionalidad, el estado de los tres entregables de Inicio de todo proyecto activo en `Inicio` se recalcula según su acta y sus interesados reales; las marcas manuales previas se descartan y cada cambio queda en la bitácora. Si el proyecto tenía una solicitud de paso pendiente, la solicitud se conserva y la PMO decide sobre ella con el estado recalculado. Los proyectos que ya superaron `Inicio` no se ven afectados.
- **Retroceso excepcional a Inicio**: Si la PMO retrocede un proyecto de `Planificación` a `Inicio`, el acta vuelve a ser editable conservando su aprobación vigente hasta que el gerente la modifique (momento en que aplica la regla de anular la aprobación).
- **Entregables de Inicio desactivados por la PMO**: Si la PMO desactiva en el catálogo alguno de los tres entregables de Inicio, el acta y los interesados se siguen pudiendo gestionar, pero ese entregable deja de bloquear el paso de fase conforme a la especificación `003`.
- **Valores fuera de rango**: El presupuesto preliminar negativo o una fecha de fin preliminar anterior a la de inicio se rechazan con un mensaje claro en español.
- **Acta modificada mientras se decide**: Si el gerente modifica el acta después de que el Superadmin la abrió para registrar la decisión del sponsor, el sistema rechaza la decisión e indica que el acta cambió, para que se decida sobre la versión vigente.
- **Interesado duplicado**: Si se registra un interesado con el mismo nombre y organización que otro ya existente en el mismo proyecto, el sistema advierte del posible duplicado antes de guardar, sin impedirlo.
- **Reasignación de gerente**: Si la PMO reasigna el proyecto a otro gerente, el nuevo gerente hereda el acta y los interesados en su estado actual y el gerente saliente pierde el acceso de inmediato.
- **Datos de contacto de interesados**: Los datos de contacto son opcionales y solo los ven los usuarios con acceso al proyecto; nunca aparecen en el portafolio ni en vistas de otros proyectos.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: Cada proyecto DEBE tener como máximo un acta de constitución, que solo su gerente asignado puede crear y editar mientras el proyecto está activo y en fase `Inicio`.
- **FR-002**: El acta DEBE recoger: objetivo del proyecto, criterios de éxito medibles, justificación de negocio, alcance de alto nivel, hitos principales, riesgos de alto nivel, presupuesto preliminar, fecha de inicio preliminar, fecha de fin preliminar, nombre y cargo del sponsor, supuestos y restricciones. Para dejar el acta "Lista para aprobación" son obligatorios todos salvo hitos principales, riesgos de alto nivel, supuestos y restricciones, que pueden quedar vacíos.
- **FR-003**: El acta DEBE poder guardarse como borrador incompleto y DEBE tener uno de estos estados: `Borrador`, `Lista para aprobación` o `Aprobada`.
- **FR-004**: Al crear el acta, el sistema DEBE mostrar el nombre del proyecto como encabezado (no es un campo del acta) y precargar, si existen, la fecha de inicio y el presupuesto preliminares registrados por la PMO. Mientras el acta no esté aprobada, sus valores no modifican los datos maestros del proyecto.
- **FR-005**: El sistema DEBE validar que el presupuesto preliminar no sea negativo y que la fecha de fin preliminar no sea anterior a la de inicio.
- **FR-006**: El gerente asignado DEBE poder registrar, editar y eliminar (con confirmación previa) interesados de su proyecto activo, con nombre, rol en el proyecto, nivel de poder, nivel de interés y estrategia de involucramiento como datos obligatorios, y organización, datos de contacto y observaciones como opcionales.
- **FR-007**: Los niveles de poder e interés DEBEN registrarse en una escala de dos niveles (`Alto` o `Bajo`) y el sistema DEBE ubicar a cada interesado en uno de los cuatro cuadrantes de la matriz: poder alto e interés alto → Gestionar de cerca; poder alto e interés bajo → Mantener satisfecho; poder bajo e interés alto → Mantener informado; poder bajo e interés bajo → Monitorear.
- **FR-008**: Si el gerente no escribe una estrategia de involucramiento, el sistema DEBE proponer la del cuadrante del interesado; el gerente DEBE poder sustituirla por un texto propio.
- **FR-009**: El sistema DEBE mostrar la matriz de poder e interés del proyecto y, además, una vista equivalente en tabla o listado accesible que indique el cuadrante de cada interesado.
- **FR-010**: El registro de interesados DEBE seguir siendo editable en las fases posteriores a `Inicio` mientras el proyecto esté activo; el acta, en cambio, DEBE quedar en solo lectura una vez que el proyecto sale de `Inicio`.
- **FR-011**: El sistema DEBE permitir únicamente al **Superadmin** registrar, en nombre del sponsor, la decisión del sponsor sobre un acta "Lista para aprobación": aprobación (con nombre del sponsor, fecha de la decisión y comentario) o devolución (con nombre del sponsor, fecha y motivo obligatorio).
- **FR-012**: Una aprobación DEBE dejar el acta en estado `Aprobada` y bloqueada para edición directa; una devolución DEBE devolverla a `Borrador`.
- **FR-013**: Al aprobarse el acta, el sistema DEBE copiar su presupuesto preliminar y sus fechas preliminares de inicio y fin a los datos preliminares del proyecto, que pasan a ser la referencia para los cuadros de mando y la Planificación; el cambio DEBE quedar en la bitácora con los valores anterior y nuevo. Anular la aprobación no revierte esos datos; se vuelven a copiar en la siguiente aprobación.
- **FR-014**: Si el gerente decide editar un acta `Aprobada` mientras el proyecto sigue en `Inicio`, el sistema DEBE advertirle y pedir confirmación; al confirmar, el acta vuelve a `Borrador` y la aprobación deja de estar vigente, conservándose en el historial.
- **FR-015**: El panel del Superadmin DEBE mostrar cuántas actas están "Lista para aprobación" y una lista de esos proyectos con enlace directo a cada acta; con cero actas pendientes DEBE mostrar un estado vacío explicativo.
- **FR-016**: El sistema DEBE conservar el historial de decisiones del sponsor sobre el acta (aprobaciones, devoluciones y anulaciones por edición) con fecha, sponsor, comentario o motivo y usuario que la registró.
- **FR-017**: El sistema DEBE actualizar automáticamente, para la fase `Inicio` y sin intervención manual, el estado de los entregables del catálogo: "Acta de constitución del proyecto" completado cuando el acta está `Lista para aprobación` o `Aprobada`; "Registro de interesados y matriz poder/interés" completado cuando el proyecto tiene al menos un interesado; "Aprobación inicial del sponsor" completado cuando el acta está `Aprobada`. Cuando la condición deja de cumplirse, el entregable DEBE volver a pendiente.
- **FR-018**: Los tres entregables de FR-017 NO DEBEN poder marcarse ni desmarcarse manualmente; los demás entregables de `Inicio` que configure la PMO siguen el marcado manual definido en la especificación `003`.
- **FR-019**: Mientras exista una solicitud de paso de fase pendiente, el sistema DEBE impedir modificar el acta, registrar decisiones del sponsor y crear, editar o eliminar interesados.
- **FR-020**: Al aprobarse el paso de `Inicio` a `Planificación`, la instantánea congelada de la fase DEBE conservar los datos del acta aprobada, su aprobación y la lista de interesados vigente en ese momento.
- **FR-021**: Solo el gerente asignado y el Superadmin DEBEN poder consultar el acta y los interesados de un proyecto; el Superadmin en modo lectura, salvo para registrar la decisión del sponsor (FR-011). Todo intento de acceso o modificación no autorizado DEBE denegarse y registrarse.
- **FR-022**: DEBEN quedar en la bitácora de auditoría, con actor, fecha y valores anterior y nuevo: la creación y cada modificación del acta, cada decisión del sponsor, la copia del presupuesto y las fechas del acta aprobada a los datos del proyecto, cada anulación de aprobación por edición, y el alta, modificación y eliminación de interesados.
- **FR-023**: Todas las pantallas nuevas (acta, registro de interesados, matriz y decisiones del sponsor) DEBEN estar en español, mostrar el indicador de progreso del ciclo de vida, ofrecer validación en línea, estados vacíos explicativos y confirmación antes de eliminar interesados o anular una aprobación, funcionar en escritorio y tableta y cumplir WCAG 2.2 nivel AA.

### Key Entities *(include if feature involves data)*

- **Acta de constitución**: Documento único por proyecto con objetivo, criterios de éxito, justificación de negocio, alcance de alto nivel, hitos principales, riesgos de alto nivel, presupuesto preliminar, fechas preliminares de inicio y fin, sponsor (nombre y cargo), supuestos, restricciones y estado (`Borrador`, `Lista para aprobación`, `Aprobada`). Contribuye a los dominios **Enfoque de desarrollo y ciclo de vida** e **Interesados**.
- **Decisión del sponsor**: Registro histórico de cada aprobación, devolución o anulación de aprobación del acta, con fecha, nombre del sponsor, comentario o motivo y usuario que la registró.
- **Interesado**: Persona o grupo que afecta o se ve afectado por el proyecto; pertenece a un único proyecto y contiene nombre, rol en el proyecto, organización, datos de contacto opcionales, nivel de poder, nivel de interés, cuadrante derivado de la matriz, estrategia de involucramiento y observaciones. Contribuye al dominio **Interesados**.
- **Matriz de poder e interés**: Vista derivada (no se almacena por separado) que agrupa a los interesados del proyecto en cuatro cuadrantes según su poder e interés.
- **Entregable de fase (existente, especificación `003`)**: Su estado de cumplimiento para los tres entregables de Inicio pasa a calcularse a partir del acta, la decisión del sponsor y el registro de interesados.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Un gerente puede redactar un acta completa, registrar tres interesados y dejar el acta lista para aprobación en menos de 15 minutos sin ayuda externa.
- **SC-002**: En el 100 % de los casos, los tres entregables de Inicio cambian de estado de forma automática y coherente con el acta, la decisión del sponsor y el número de interesados, sin requerir marcado manual.
- **SC-003**: El 100 % de los intentos de solicitar el paso a `Planificación` sin acta aprobada o sin al menos un interesado son rechazados, y el gerente ve qué le falta en la misma pantalla.
- **SC-004**: El 100 % de las modificaciones del acta, decisiones del sponsor y cambios en interesados quedan en la bitácora con actor, fecha y valores anterior y nuevo.
- **SC-005**: El 100 % de los intentos de un gerente de consultar o modificar el acta o los interesados de un proyecto ajeno son denegados y registrados.
- **SC-006**: Cualquier usuario autorizado identifica, en la vista de la matriz o en su alternativa accesible, el cuadrante y la estrategia de cada interesado sin tener que abrir su ficha.
- **SC-007**: Las pantallas nuevas superan la revisión WCAG 2.2 nivel AA sin errores críticos (etiquetas asociadas, navegación por teclado, foco visible, contraste y matriz comprensible sin depender del color).

## Assumptions

- **Base existente**: Se reutilizan la autenticación, los roles, el aislamiento por proyecto y la bitácora de la especificación `002`, y el motor de fases, el catálogo de entregables (con los entregables semilla de Inicio) y el indicador de progreso de la especificación `003`.
- **Sponsor sin cuenta en el sistema**: El sponsor no tiene usuario propio; su nombre y cargo se registran como datos del acta y su decisión la registra en el sistema el Superadmin (PMO), coherente con la especificación `003`, donde la PMO ya aprueba los pasos de fase; así el gerente nunca valida su propio entregable.
- **Sponsor y registro de interesados**: Se recomienda, pero no se exige, que el sponsor figure también como interesado.
- **Aprobación de fase sin cambios**: La aprobación del paso de `Inicio` a `Planificación` sigue siendo la de la especificación `003` (solicitud del gerente y decisión de la PMO); la aprobación del sponsor sobre el acta es un requisito previo distinto.
- **Cambios posteriores del acta**: Una vez fuera de `Inicio`, el acta no se edita; los cambios de alcance, cronograma o costo posteriores se tramitarán con las solicitudes de cambio de la especificación `008`.
- **Fuera de alcance**: Adjuntar archivos al acta, firma electrónica, exportación del acta a PDF, notificaciones por correo al sponsor, plantillas de acta configurables y la matriz de evaluación del compromiso de los interesados (nivel actual frente a deseado).
