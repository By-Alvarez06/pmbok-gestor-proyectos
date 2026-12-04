# Feature Specification: Seguimiento, control y cambios

**Feature Branch**: `008-seguimiento-control`

**Created**: 2026-12-03

**Status**: Clarified

**Input**: User description: "Durante el seguimiento y control el gerente necesita medir el desempeño del proyecto frente a sus líneas base con la técnica de valor ganado (valor planificado, valor ganado, costo real, variaciones, índices de desempeño de costo y cronograma y estimaciones a la conclusión) en una fecha de corte, con semáforos según umbrales. Cualquier cambio en alcance, cronograma o costo debe tramitarse como una solicitud de cambio con descripción, justificación y análisis de impacto; al aprobarse genera una nueva versión de la línea base y se conserva el historial de versiones. El gerente también actualiza el estado de los riesgos y registra lecciones aprendidas a medida que surgen."

## Clarifications

### Session 2026-12-03

- Q: ¿Quién aprueba o rechaza las solicitudes de cambio? → A: El Superadmin, como comité de cambios/PMO (igual que los pasos de fase); el gerente asignado solo crea, edita en `borrador` y envía. Se mantiene la separación de funciones.
- Q: ¿Qué puede modificar una solicitud aprobada? → A: Cambios estructurados por tipo que se aplican solos al aprobar: **alcance** (agregar, editar o quitar un elemento de alcance), **cronograma** (nuevas fechas de una actividad) y **costo** (nuevo monto de una partida del presupuesto o partida nueva). Cada solicitud lleva una lista de cambios en ese formato y una única aprobación los aplica todos en una versión nueva de la línea base.
- Q: ¿Se divide la spec? → A: No; las 4 historias quedan en la `008`. Riesgos y lecciones (P2) se implementan al final y la `009` reutiliza las lecciones.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Valor ganado con fecha de corte (Priority: P1)

Como gerente asignado de un proyecto en `Seguimiento y control`, quiero ver el valor ganado a una fecha de corte (PV, EV, AC, CV, SV, CPI, SPI, EAC, ETC, VAC) con semáforos, para saber si voy bien en costo y cronograma frente a la línea base vigente (dominio **Medición**).

**Why this priority**: es el objetivo central de la fase y de la spec; las demás historias lo complementan.

**Independent Test**: con un proyecto con línea base y datos de ejecución conocidos, calcular las métricas a una fecha y comprobar contra un caso numérico fijo; cambiar la fecha de corte cambia los valores.

**Acceptance Scenarios**:

1. **Given** un proyecto en `Seguimiento y control` con línea base, **When** el gerente abre el seguimiento, **Then** ve las métricas a la fecha de hoy y puede elegir otra fecha de corte (no futura).
2. **Given** la línea base de costo (BAC) y el cronograma, **Then** PV se calcula ponderando el BAC por la duración de las actividades planificadas hasta la fecha de corte.
3. **Given** el avance real de las tareas (`ExecutionMetricsService`), **Then** EV = BAC × avance ponderado a la fecha de corte y AC es el costo real acumulado a esa fecha.
4. **Given** PV, EV y AC, **Then** se muestran CV = EV − AC, SV = EV − PV, CPI = EV / AC, SPI = EV / PV, EAC = BAC / CPI, ETC = EAC − AC y VAC = BAC − EAC.
5. **Given** AC o PV iguales a cero, **Then** los índices que dividen entre ellos se muestran como «No calculable» sin error.
6. **Given** los índices, **Then** CPI y SPI muestran un semáforo (verde / ámbar / rojo) con el valor, el umbral y una explicación en texto, no solo color.
7. **Given** el cálculo, **Then** el entregable `seg-valor-ganado-semaforos` se completa cuando el gerente registra al menos una medición.

---

### User Story 2 - Solicitudes de cambio y versiones de la línea base (Priority: P1)

Como gerente, quiero tramitar cualquier cambio de alcance, cronograma o costo como una solicitud con descripción, justificación e impacto, que al aprobarse genere una nueva versión de la línea base, para controlar los cambios sin perder el historial (dominio **Incertidumbre** y **Medición**).

**Why this priority**: las líneas base son inmutables por regla de la `006`; este es el único camino para modificarlas.

**Independent Test**: crear una solicitud de cambio de costo, enviarla, aprobarla como Superadmin y comprobar que existe la versión 2 de la línea base con el cambio y que la versión 1 sigue consultable.

**Acceptance Scenarios**:

1. **Given** un proyecto en `Seguimiento y control`, **When** el gerente crea una solicitud, **Then** indica tipo (alcance, cronograma o costo), descripción, justificación y análisis de impacto en alcance, cronograma y costo, y queda en `borrador`.
2. **Given** una solicitud en `borrador`, **When** el gerente la envía, **Then** pasa a `pendiente` y deja de ser editable.
3. **Given** una solicitud `pendiente`, **When** el aprobador la aprueba o la rechaza, **Then** se registra decisión, autor, fecha y nota; el rechazo exige motivo.
4. **Given** una solicitud aprobada, **Then** se crea una nueva versión de la línea base que aplica el cambio propuesto y las versiones anteriores permanecen intactas y consultables.
5. **Given** versiones de la línea base, **Then** `BaselineService::current` devuelve la versión vigente y el sistema ofrece el historial de versiones con su solicitud de origen.
6. **Given** una solicitud pendiente, **Then** el entregable `seg-riesgos-cambios-lecciones` no se completa, de modo que no puede solicitarse el paso a `Cierre`; la comprobación definitiva al aprobar el cierre la hace la `009`.

---

### User Story 3 - Seguimiento de riesgos (Priority: P2)

Como gerente, quiero actualizar el estado de los riesgos del plan y registrar riesgos nuevos con disparadores y materialización, para gestionar la incertidumbre durante el proyecto.

**Independent Test**: marcar un riesgo del plan como «Materializado», agregar un riesgo nuevo y verificar que el historial de estados queda registrado.

**Acceptance Scenarios**:

1. **Given** los riesgos de la línea base congelada, **Then** se muestran con su severidad inicial y un estado de seguimiento (identificado, vigilado, mitigado, materializado, cerrado).
2. **Given** un riesgo, **When** el gerente cambia su estado, **Then** puede registrar disparador y nota; el cambio queda en el historial y se audita.
3. **Given** un riesgo nuevo surgido durante la ejecución, **Then** se registra con descripción, probabilidad, impacto, respuesta y responsable sin alterar la línea base.
4. **Given** un riesgo materializado, **Then** puede vincularse a un incidente o a una solicitud de cambio.

---

### User Story 4 - Lecciones aprendidas en curso (Priority: P2)

Como gerente, quiero registrar lecciones aprendidas a medida que surgen, para consolidarlas luego en el cierre (la `009` las reutiliza).

**Independent Test**: registrar dos lecciones con categoría y verlas listadas con fecha y autor.

**Acceptance Scenarios**:

1. **Given** un proyecto en `Seguimiento y control` (o `Ejecución`), **When** el gerente registra una lección, **Then** indica título, descripción, categoría (qué funcionó, qué no, recomendación) y dominio PMBOK relacionado opcional.
2. **Given** lecciones registradas, **Then** se listan con filtro por categoría y se pueden editar o eliminar con auditoría.
3. **Given** al menos una solicitud de cambio resuelta o riesgo revisado y una lección registrada, **Then** `seg-riesgos-cambios-lecciones` se completa solo.

---

### Edge Cases

- Proyecto sin línea base (llegó sin instantánea): el seguimiento muestra un aviso y no calcula métricas.
- Sin tareas o sin avance: EV = 0, SPI = 0, CPI = 0 y EAC/ETC/VAC «No calculable», con aviso de que no hay avance registrado.
- BAC = 0: los índices se muestran «No calculable».
- Fecha de corte anterior al inicio del cronograma: PV = 0; posterior al fin: PV = BAC.
- Dos solicitudes pendientes sobre el mismo elemento: se permiten; al aprobar la segunda se aplica sobre la versión vigente en ese momento y el análisis de impacto debe revisarse.
- Solicitud aprobada que deja inconsistente la línea base (p. ej., costo negativo): se rechaza la aprobación con un mensaje.
- Proyecto archivado o con solicitud de paso pendiente: seguimiento en solo lectura.
- Retroceso de fase por el Superadmin: se conserva el historial de mediciones, cambios, riesgos y lecciones.

## Requirements *(mandatory)*

- **FR-001**: El sistema DEBE calcular PV, EV, AC, CV, SV, CPI, SPI, EAC, ETC y VAC a una fecha de corte no futura a partir de la línea base vigente y de los datos de ejecución, sin duplicar el cálculo de avance y costo real de `ExecutionMetricsService`.
- **FR-002**: El sistema DEBE ponderar PV por la duración de las actividades del cronograma de la línea base hasta la fecha de corte, y tratar los índices no calculables sin errores.
- **FR-003**: El sistema DEBE mostrar semáforos de CPI y SPI con umbrales definidos en `config/` (y no solo por color), con el valor, el umbral y una explicación en texto.
- **FR-004**: El sistema DEBE permitir guardar una medición (fecha, valores y semáforos) como registro histórico del proyecto.
- **FR-005**: El sistema DEBE permitir solicitudes de cambio de alcance, cronograma o costo con descripción, justificación, análisis de impacto, una lista estructurada de cambios aplicables (agregar/editar/quitar elemento de alcance, fechas de actividad, monto de partida) y estados `borrador` → `pendiente` → `aprobada` / `rechazada`.
- **FR-006**: Solo el Superadmin DEBE poder aprobar o rechazar (el gerente asignado no puede decidir sus propias solicitudes); el rechazo DEBE exigir motivo; toda decisión DEBE quedar registrada con autor, fecha y nota.
- **FR-007**: Al aprobarse una solicitud, el sistema DEBE crear una nueva versión de la línea base con el cambio aplicado, conservar todas las versiones anteriores sin modificarlas y exponer la vigente a través de `BaselineService`.
- **FR-008**: El sistema DEBE registrar el estado de seguimiento de los riesgos del plan y permitir riesgos nuevos, con disparador, nota e historial de estados.
- **FR-009**: El sistema DEBE registrar lecciones aprendidas con categoría, descripción y autor, disponibles para la `009`.
- **FR-010**: Los entregables `seg-valor-ganado-semaforos` y `seg-riesgos-cambios-lecciones` DEBEN sincronizarse con los datos reales y NO DEBEN poder marcarse a mano.
- **FR-011**: Al aprobarse el paso a `Cierre`, el sistema DEBE congelar en la instantánea de `Seguimiento y control` la última medición, las versiones de línea base, las solicitudes de cambio, el estado de los riesgos y las lecciones.
- **FR-012**: Solo el gerente asignado DEBE poder escribir; el gerente y el Superadmin DEBEN poder consultar; todo acceso no autorizado DEBE denegarse y auditarse.
- **FR-013**: Fuera de la fase `Seguimiento y control`, con proyecto archivado o con solicitud de paso pendiente, el módulo DEBE ser de solo lectura, salvo las lecciones aprendidas, que también se pueden registrar en `Ejecución`.
- **FR-014**: Toda alta, modificación, decisión y borrado DEBE auditarse con valores anterior y nuevo.
- **FR-015**: La interfaz DEBE estar en español, ser responsive y cumplir WCAG 2.2 AA (un `<h1>`, etiquetas, errores en línea, tablas con `<caption>`, estados en texto además de color, confirmaciones con `<dialog>` nativo). La gestión de foco tras un error de validación es transversal a todo el proyecto y se aborda en la `012`.

### Key Entities

- **Medición de desempeño** (`performance_measurements`): `project_id`, `cutoff_date`, `baseline_version`, PV/EV/AC/CV/SV/CPI/SPI/EAC/ETC/VAC/BAC, semáforos, autor.
- **Solicitud de cambio** (`change_requests`): `project_id`, tipo, descripción, justificación, impacto (alcance, cronograma, costo), cambio propuesto, estado, decisión embebida.
- **Versión de línea base** (`baseline_versions`): `project_id`, número, origen (planificación o solicitud), contenido congelado, fecha, autor.
- **Seguimiento de riesgo** (`risk_trackings`): `project_id`, `risk_id` del plan o riesgo nuevo, estado, disparador, historial.
- **Lección aprendida** (`lessons_learned`): `project_id`, título, descripción, categoría, dominio, autor, fecha.

## Success Criteria *(mandatory)*

- **SC-001**: Las métricas de valor ganado coinciden con casos numéricos conocidos documentados en los tests (p. ej., BAC 10 000, PV 5 000, EV 4 000, AC 4 500 ⇒ CV −500, SV −1 000, CPI 0,89, SPI 0,80).
- **SC-002**: Una solicitud aprobada crea exactamente una nueva versión de la línea base y las anteriores quedan idénticas.
- **SC-003**: El 100 % de las acciones de escritura quedan en la bitácora y el 100 % de los accesos no autorizados devuelven `403`.
- **SC-004**: Todas las pantallas se pueden usar solo con teclado y cumplen WCAG 2.2 AA.

## Assumptions

- La línea base `v1` es la instantánea de `Planificación` (spec `006`); no se crean versiones previas.
- El presupuesto de la línea base no tiene fechas y el cronograma no tiene costos; PV se pondera por duración de actividades.
- La medición se ejecuta en `Seguimiento y control`; los datos de `Ejecución` siguen disponibles porque la `007` permite escribir en ambas fases.
- Umbrales de semáforo fijos en `config/` por ahora; su edición por el Superadmin llega con la `010`.
- No existe rol de cliente ni comité de cambios: el Superadmin actúa como comité de cambios.
