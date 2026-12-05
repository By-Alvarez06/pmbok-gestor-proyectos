# Feature Specification: Fase de Cierre

**Feature Branch**: `009-fase-cierre`

**Created**: 2026-12-04

**Status**: Clarified

**Input**: User description: "Para cerrar un proyecto el gerente debe confirmar que todos los entregables fueron aceptados y que no quedan solicitudes de cambio pendientes, generar un informe final que compare el resultado real con las líneas base de alcance, cronograma, costo y calidad, y consolidar las lecciones aprendidas. Tras la aprobación del cierre, el proyecto queda archivado en modo de solo lectura, se puede consultar y sus lecciones aprendidas quedan disponibles para otros proyectos del portafolio."

## Clarifications

### Session 2026-12-04

- Q: ¿Quién puede consultar las lecciones de proyectos archivados? → A: Todos los gerentes, pero solo las lecciones que el gerente marcó como «compartidas» al consolidar, y solo de proyectos archivados. El resto de lecciones sigue privado del proyecto (principio II, aislamiento). El Superadmin ve todas.
- Q: ¿Qué puede hacer el gerente con el informe final antes del cierre? → A: Generarlo y regenerarlo las veces que quiera mientras el proyecto está en `Cierre` y no hay solicitud de paso pendiente. Al pedir el cierre queda de solo lectura y al aprobarse se congela en la instantánea de `Cierre`. PDF y Excel quedan para la `010`.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Condiciones de cierre (Priority: P1)

Como gerente de un proyecto en `Cierre`, quiero ver en una sola pantalla qué condiciones faltan para poder cerrarlo (entregables sin aceptar, solicitudes de cambio pendientes, riesgos sin resolver), para corregirlas antes de pedir la aprobación (dominio **Entrega**).

**Why this priority**: sin esta verificación no se puede cumplir la regla central de la fase: no cerrar con trabajo sin aceptar ni con cambios sin decidir.

**Independent Test**: con un proyecto en `Cierre` con un entregable `presentado` y una solicitud pendiente, la pantalla lista ambas condiciones como incumplidas; al aceptar el entregable y resolver la solicitud pasan a cumplidas.

**Acceptance Scenarios**:

1. **Given** un proyecto en `Cierre`, **When** el gerente abre el cierre, **Then** ve cada condición con su estado en texto (cumplida / pendiente) y el detalle de lo que falta (nombre del entregable o título de la solicitud).
2. **Given** entregables del proyecto, **Then** la condición «todos los entregables aceptados» se cumple solo si cada entregable del proyecto está `aceptado`; un entregable `en trabajo`, `presentado` o `rechazado` la incumple.
3. **Given** solicitudes de cambio, **Then** la condición «sin solicitudes pendientes» se cumple solo si ninguna está en `pendiente`.
4. **Given** riesgos con seguimiento, **Then** los riesgos en estado `identificado`, `vigilado` o `materializado` se listan como aviso (no bloquean el cierre); el gerente puede cerrarlos desde el seguimiento.
5. **Given** que las condiciones bloqueantes se cumplen y el informe final está generado, **Then** el entregable `cie-aceptacion-informe-final` se completa solo y no puede marcarse a mano.
6. **Given** que cambia un entregable o una solicitud, **Then** el estado de las condiciones y del entregable se recalcula.

---

### User Story 2 - Informe final frente a las líneas base (Priority: P1)

Como gerente, quiero generar un informe final que compare el resultado real con las líneas base de alcance, cronograma, costo y calidad, para documentar cómo terminó el proyecto (dominios **Medición** y **Entrega**).

**Why this priority**: es el artefacto formal de cierre y la fuente del resumen congelado.

**Independent Test**: con un proyecto con línea base v1, un cambio de costo aprobado (v2) y datos de ejecución conocidos, generar el informe y comprobar cada comparación contra valores fijos; regenerar tras cambiar un dato y ver el cambio.

**Acceptance Scenarios**:

1. **Given** un proyecto en `Cierre` sin solicitud de paso pendiente, **When** el gerente genera el informe, **Then** se guarda con fecha, autor y número de generación, y se muestra en pantalla.
2. **Given** el alcance de la línea base, **Then** el informe lista cada elemento de alcance con el estado de su entregable (aceptado o no) y el total de elementos entregados frente a los planificados; los elementos agregados o quitados por cambios aprobados se señalan.
3. **Given** el cronograma, **Then** el informe compara el inicio y fin planificados del proyecto (línea base vigente) con el inicio y fin reales (primera y última fecha de las tareas) y muestra la variación en días.
4. **Given** el costo, **Then** el informe compara el presupuesto original (v1), el presupuesto vigente (BAC), el costo real total (AC) y la variación, e indica el índice de desempeño de costo final.
5. **Given** la calidad, **Then** el informe muestra cada criterio de calidad del plan con el resultado de aceptación del entregable asociado (cumplido / no cumplido).
6. **Given** que hubo versiones de la línea base, **Then** el informe muestra el historial de versiones con su solicitud de origen.
7. **Given** un informe ya generado, **When** el gerente lo regenera, **Then** se reemplaza el contenido, se incrementa el número de generación y la bitácora conserva el valor anterior.
8. **Given** una solicitud de paso pendiente o el proyecto archivado, **Then** el informe es de solo lectura y no se puede regenerar.

---

### User Story 3 - Consolidación de lecciones aprendidas (Priority: P1)

Como gerente, quiero revisar las lecciones registradas durante el proyecto, completar las que falten y marcar cuáles se comparten con el resto del portafolio, para dejar un aprendizaje organizacional formal (dominio **Trabajo del proyecto**).

**Why this priority**: es el segundo entregable obligatorio de la fase y alimenta la biblioteca.

**Independent Test**: con tres lecciones registradas, marcar dos como compartidas, confirmar la consolidación y comprobar que el entregable `cie-lecciones-aprendidas` se completa y que las lecciones quedan en la instantánea.

**Acceptance Scenarios**:

1. **Given** un proyecto en `Cierre`, **When** el gerente abre la consolidación, **Then** ve todas las lecciones del proyecto (de `Ejecución` y `Seguimiento y control`) con categoría, dominio, autor y fecha.
2. **Given** una lección, **Then** el gerente puede editarla, borrarla, registrar una nueva y marcarla o desmarcarla como «compartida con el portafolio»; por defecto no se comparte.
3. **Given** las lecciones revisadas, **When** el gerente confirma la consolidación indicando un resumen general (qué haría distinto), **Then** se guarda con fecha y autor.
4. **Given** al menos una lección y la consolidación confirmada, **Then** el entregable `cie-lecciones-aprendidas` se completa solo y no puede marcarse a mano.
5. **Given** que después de confirmar se edita o agrega una lección, **Then** la confirmación se invalida y el entregable vuelve a pendiente hasta confirmar de nuevo.
6. **Given** una solicitud de paso pendiente o el proyecto archivado, **Then** las lecciones son de solo lectura.

---

### User Story 4 - Aprobación del cierre y archivo (Priority: P1)

Como Superadmin, quiero aprobar el cierre solo cuando se cumplen las condiciones, para que el proyecto quede archivado en solo lectura con su informe y sus lecciones congelados (dominio **Entrega**).

**Why this priority**: es el resultado final de la fase y de todo el ciclo de vida.

**Independent Test**: llevar un proyecto a `Cierre` con todo cumplido, pedir y aprobar el cierre y comprobar que queda archivado, que la instantánea de `Cierre` contiene el informe y las lecciones y que ninguna escritura es posible.

**Acceptance Scenarios**:

1. **Given** un proyecto en `Cierre` con las condiciones cumplidas, **When** el gerente solicita el cierre, **Then** se crea la solicitud de paso de tipo cierre final con comentario, como en las demás fases.
2. **Given** una solicitud de cierre pendiente, **When** el Superadmin intenta aprobar y entre tanto dejó de cumplirse una condición bloqueante (p. ej., un entregable reabierto; una solicitud de cambio nueva solo es posible tras un retroceso de fase), **Then** la aprobación se rechaza con el motivo y la solicitud sigue pendiente.
3. **Given** una solicitud válida, **When** el Superadmin aprueba, **Then** el proyecto pasa a `archivado`, se registra la fecha de cierre y la instantánea de `Cierre` incluye el informe final (última generación), las lecciones consolidadas con su marca de compartidas y el resumen general.
4. **Given** un proyecto archivado, **Then** todo el sistema lo trata como solo lectura (fases, ejecución, seguimiento, cierre) y sigue siendo consultable por su gerente y por el Superadmin.
5. **Given** un proyecto archivado, **Then** sigue contando en el CMI del portafolio como archivado.
6. **Given** que el Superadmin rechaza el cierre, **Then** el proyecto sigue en `Cierre`, editable, con el motivo visible.

---

### User Story 5 - Biblioteca de lecciones del portafolio (Priority: P2)

Como gerente, quiero consultar las lecciones compartidas de proyectos ya cerrados, para aprovechar lo que aprendieron otros equipos (dominio **Incertidumbre**).

**Why this priority**: da valor organizacional al cierre, pero el cierre funciona sin ella.

**Independent Test**: archivar dos proyectos con lecciones compartidas y no compartidas; como gerente de un tercer proyecto, ver solo las compartidas, con filtro por categoría y dominio.

**Acceptance Scenarios**:

1. **Given** proyectos archivados con lecciones marcadas como compartidas, **When** cualquier gerente abre la biblioteca, **Then** ve esas lecciones con título, descripción, categoría, dominio, nombre y código del proyecto de origen y fecha de cierre.
2. **Given** lecciones no compartidas o de proyectos aún no archivados, **Then** no aparecen en la biblioteca para los gerentes.
3. **Given** el Superadmin, **Then** ve todas las lecciones de proyectos archivados, compartidas o no.
4. **Given** la biblioteca, **Then** se puede filtrar por categoría y por dominio y buscar por texto en el título y la descripción.
5. **Given** la biblioteca, **Then** es solo lectura: no se edita ni se borra desde ahí.

---

### Edge Cases

- Proyecto sin ningún entregable de proyecto (alcance vacío): la condición de entregables aceptados se cumple vacíamente solo si la línea base no tiene elementos de alcance; si los tiene y no hay entregables, se pide abrir la pantalla de entregables para crearlos.
- Proyecto sin línea base (llegó sin instantánea): el informe indica que no hay línea base y las comparaciones muestran «No disponible»; el cierre no se bloquea por eso.
- Proyecto sin tareas o sin horas: cronograma real y costo real se muestran como «Sin datos»; no es error.
- Entregable reabierto o solicitud de cambio nueva mientras hay solicitud de cierre pendiente: la aprobación se rechaza (US4, escenario 2) y el gerente debe corregir y volver a pedir.
- Retroceso de fase por el Superadmin desde `Cierre`: se conservan informe, lecciones y la consolidación; la confirmación de consolidación se invalida y el informe queda editable de nuevo.
- Lección compartida de un proyecto que luego se retrocede: la biblioteca solo muestra proyectos en estado archivado.
- Gerente desactivado o reasignado: las lecciones compartidas siguen mostrando el nombre del autor original.
- Dos pestañas regenerando el informe a la vez: gana la última; la bitácora conserva ambas generaciones.

## Requirements *(mandatory)*

- **FR-001**: El sistema DEBE evaluar las condiciones de cierre de un proyecto en `Cierre`: todos los entregables del proyecto `aceptado`, ninguna solicitud de cambio `pendiente`, informe final generado y consolidación de lecciones confirmada; y mostrar cada una con su estado y detalle en texto.
- **FR-002**: El sistema DEBE avisar, sin bloquear, de los riesgos con seguimiento en estado `identificado`, `vigilado` o `materializado`.
- **FR-003**: El sistema DEBE generar un informe final que compare el resultado real con las líneas base: alcance (entregables aceptados frente a elementos planificados y cambios de alcance aprobados), cronograma (inicio y fin planificados frente a reales, variación en días), costo (presupuesto original, presupuesto vigente, costo real, variación e índice de desempeño de costo final) y calidad (criterios del plan con su resultado de aceptación), más el historial de versiones de la línea base.
- **FR-004**: El sistema DEBE permitir generar y regenerar el informe mientras el proyecto esté en `Cierre` sin solicitud de paso pendiente, guardando fecha, autor y número de generación, y auditando cada generación con el valor anterior.
- **FR-005**: El sistema DEBE permitir consolidar las lecciones aprendidas en `Cierre`: editar, borrar, agregar y marcar cada lección como compartida o no (por defecto no), y confirmar la consolidación con un resumen general, fecha y autor.
- **FR-006**: El sistema DEBE invalidar la confirmación de consolidación cuando cambia cualquier lección después de confirmada, y recalcular el entregable `cie-lecciones-aprendidas`.
- **FR-007**: Los entregables `cie-aceptacion-informe-final` y `cie-lecciones-aprendidas` DEBEN sincronizarse con los datos reales y NO DEBEN poder marcarse a mano; se recalculan cuando cambia un entregable, una solicitud de cambio, el informe o las lecciones.
- **FR-008**: El sistema DEBE volver a comprobar las condiciones bloqueantes al aprobar el cierre y rechazar la aprobación, con motivo, si alguna dejó de cumplirse; la solicitud permanece pendiente.
- **FR-009**: Al aprobarse el cierre, el sistema DEBE congelar en la instantánea de `Cierre` el informe final (última generación), las lecciones consolidadas con su marca de compartidas y el resumen general, sin crear dependencias circulares con el motor de fases.
- **FR-010**: El sistema DEBE ofrecer una biblioteca de lecciones de proyectos `archivado`: los gerentes ven solo las marcadas como compartidas; el Superadmin ve todas; con filtro por categoría y dominio, búsqueda por texto y datos del proyecto de origen; solo lectura.
- **FR-011**: Solo el gerente asignado DEBE poder escribir en el cierre (informe, lecciones, confirmación) y solo en la fase `Cierre`, sin solicitud pendiente y con el proyecto activo; el gerente y el Superadmin DEBEN poder consultarlo; todo acceso no autorizado DEBE denegarse y auditarse.
- **FR-012**: Toda generación, edición, confirmación, invalidación y borrado DEBE auditarse con valores anterior y nuevo.
- **FR-013**: Un proyecto archivado DEBE ser de solo lectura en todos los módulos y seguir contando en el CMI del portafolio como archivado.
- **FR-014**: La interfaz DEBE estar en español, ser responsive y cumplir WCAG 2.2 AA (un `<h1>`, etiquetas, errores en línea, tablas con `<caption>`, estados en texto además de color, confirmaciones con `<dialog>` nativo). La gestión de foco tras un error de validación es transversal y se aborda en la `012`.

### Key Entities

- **Informe final** (`closure_reports`): `project_id` (único), número de generación, fecha, autor y secciones calculadas (alcance, cronograma, costo, calidad, versiones de la línea base).
- **Consolidación de lecciones** (`lesson_consolidations`): `project_id` (único), resumen general, confirmada por, fecha de confirmación, vigente o invalidada.
- **Lección aprendida** (`lessons_learned`, de la `008`): se amplía con el indicador `shared` (compartida con el portafolio).
- **Instantánea de `Cierre`** (`closed_phase_snapshots.cierre.artifacts`): informe final, lecciones consolidadas y resumen general.

## Success Criteria *(mandatory)*

- **SC-001**: El informe final coincide con casos numéricos documentados en los tests (p. ej., presupuesto original 12 000, vigente 15 000, costo real 14 000 ⇒ variación 1 000 y CPI 1,07; plan 2026-10-01 a 2026-12-15 y real 2026-10-01 a 2026-12-22 ⇒ 7 días de retraso).
- **SC-002**: Ningún proyecto con un entregable sin aceptar o una solicitud pendiente se puede archivar, ni solicitando ni aprobando.
- **SC-003**: En la biblioteca, un gerente nunca ve lecciones no compartidas ni de proyectos no archivados (las de su propio proyecto las consulta en la pantalla del proyecto).
- **SC-004**: El 100 % de las acciones de escritura quedan en la bitácora y el 100 % de los accesos no autorizados devuelven `403`.
- **SC-005**: Todas las pantallas se pueden usar solo con teclado y cumplen WCAG 2.2 AA.

## Assumptions

- El archivo en solo lectura lo hace el motor de fases (`CierreFinal`, spec `003`); la `009` aporta las condiciones, el informe, la consolidación y la biblioteca, sin duplicar la máquina de estados.
- El cierre se aprueba por el Superadmin como en las demás fases; no hay rol de cliente ni de sponsor aparte.
- Las lecciones nacen en la `008` y en `Ejecución`; en `Cierre` se pueden editar, agregar y borrar desde la pantalla de lecciones de la `008` (enlazada desde la consolidación), que ahí se habilita; la pantalla de consolidación solo marca como compartidas y confirma.
- PDF y Excel del informe quedan para la `010`; el informe se consulta en pantalla.
- El cronograma real se obtiene de las fechas de las tareas de la `007`; si no hay tareas, no hay comparación.
- El CMI de la `005` ya cuenta los proyectos archivados; la `010` añade sus indicadores de cierre.
