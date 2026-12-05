# Feature Specification: CMI completo (Balanced Scorecard)

**Feature Branch**: `010-cmi-completo`

**Created**: 2026-12-04

**Status**: Draft

**Input**: User description: "Los cuadros de mando deben organizarse en las cuatro perspectivas del cuadro de mando integral: financiera (índice de desempeño de costo, desviación del presupuesto, estimación a la conclusión frente al presupuesto), cliente e interesados (entregables aceptados, satisfacción del sponsor, incidentes del cliente), procesos internos (índice de desempeño del cronograma, hitos cumplidos, cambios aprobados y rechazados, riesgos altos abiertos) y aprendizaje y crecimiento (lecciones aprendidas, capacitación, rotación del equipo). Cada indicador tiene una meta y umbrales de semáforo configurables por el Superadmin y muestra su tendencia en el tiempo. El cuadro del portafolio incluye un ranking de salud de los proyectos y el presupuesto total frente al ejecutado. Ambos cuadros se pueden exportar a PDF y a Excel."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - CMI de proyecto en cuatro perspectivas (Priority: P1)

Como gerente asignado (o Superadmin en lectura), quiero ver el cuadro de mando de mi proyecto organizado en las cuatro perspectivas, cada indicador con su valor, meta, semáforo y explicación en texto, para detectar de un vistazo en qué dimensión el proyecto se desvía (dominio **Medición**).

**Why this priority**: Es el núcleo de la spec; las demás historias dependen de los indicadores.

**Independent Test**: Con un proyecto con línea base, avance y registros, `/proyectos/{id}/cmi` muestra las cuatro perspectivas con sus 13 indicadores; los valores de CPI, SPI, EAC y entregables coinciden con la spec 008; otro gerente recibe `403`.

**Acceptance Scenarios**:

1. **Given** un proyecto con medición de valor ganado, **When** su gerente abre el CMI, **Then** la perspectiva financiera muestra índice de desempeño de costo (CPI), desviación del presupuesto y estimación a la conclusión (EAC) frente al presupuesto (BAC), con meta y semáforo.
2. **Given** un proyecto con entregables, incidentes y datos del sponsor, **When** se abre el CMI, **Then** la perspectiva de cliente e interesados muestra entregables aceptados (aceptados/total), satisfacción del sponsor e incidentes del cliente abiertos.
3. **Given** un proyecto con cronograma, cambios y riesgos, **When** se abre el CMI, **Then** la perspectiva de procesos internos muestra SPI, hitos cumplidos (cumplidos/planificados), cambios aprobados y rechazados y riesgos altos abiertos.
4. **Given** un proyecto con lecciones, capacitación y movimientos de equipo, **When** se abre el CMI, **Then** la perspectiva de aprendizaje y crecimiento muestra lecciones registradas, horas de capacitación y rotación del equipo.
5. **Given** un indicador sin datos suficientes (p. ej. sin línea base), **When** se abre el CMI, **Then** muestra "Sin datos" y una explicación, sin semáforo, y no empeora la salud general.
6. **Given** un proyecto archivado, **When** se abre el CMI, **Then** se muestra en solo lectura con los últimos valores y salud "Archivado".

### User Story 2 - Metas y umbrales configurables (Priority: P1)

Como Superadmin, quiero definir la meta y los umbrales de semáforo (ámbar y rojo) de cada indicador, para adaptar la exigencia de la PMO sin cambiar código.

**Independent Test**: El Superadmin cambia el umbral rojo del CPI de 0,85 a 0,95; un proyecto con CPI 0,90 pasa de ámbar a rojo en su CMI y en el portafolio; un Administrador no puede editar.

**Acceptance Scenarios**:

1. **Given** el catálogo de indicadores, **When** el Superadmin abre la configuración, **Then** ve cada indicador con su meta, umbrales, sentido (mayor es mejor o menor es mejor) y valores por defecto.
2. **Given** valores válidos, **When** guarda un cambio, **Then** los semáforos de todos los CMI lo reflejan de inmediato y el cambio queda auditado (valor anterior y nuevo).
3. **Given** umbrales incoherentes (p. ej. rojo mejor que ámbar), **When** intenta guardar, **Then** se rechaza con un mensaje claro por campo.
4. **Given** un Administrador, **When** intenta editar umbrales, **Then** recibe `403` auditado.
5. **Given** la configuración, **When** el Superadmin restablece un indicador, **Then** vuelve a los valores por defecto.

### User Story 3 - Tendencia en el tiempo (Priority: P2)

Como gerente o Superadmin, quiero ver cómo evoluciona cada indicador a lo largo del tiempo, para saber si el proyecto mejora o empeora y no solo cómo está hoy.

**Independent Test**: Un proyecto con 3 mediciones guardadas muestra para CPI/SPI una serie de 3 puntos con flecha de tendencia (mejora, estable, empeora) y una tabla accesible con los mismos valores.

**Acceptance Scenarios**:

1. **Given** al menos dos puntos históricos de un indicador, **When** se abre el CMI, **Then** se muestra la serie, su tendencia en texto ("Mejora", "Estable", "Empeora") y la variación frente al punto anterior.
2. **Given** un solo punto o ninguno, **When** se abre el CMI, **Then** se indica "Aún no hay historial suficiente".
3. **Given** cualquier gráfico de tendencia, **Then** existe una tabla equivalente con los mismos datos y el estado no depende solo del color.

### User Story 4 - CMI del portafolio: ranking y presupuesto (Priority: P1)

Como Superadmin, quiero ver el ranking de salud de todos los proyectos y el presupuesto total frente al ejecutado, para priorizar la atención de la PMO y vigilar el gasto agregado.

**Independent Test**: Con 4 proyectos de distinta salud y presupuesto, `/cmi` los ordena de peor a mejor salud, y el total de presupuesto (BAC) y ejecutado (AC) coincide con la suma de los proyectos.

**Acceptance Scenarios**:

1. **Given** el portafolio, **When** el Superadmin abre `/cmi`, **Then** ve un ranking con puesto, proyecto, gerente, fase, salud y puntuación, con enlace al CMI de cada proyecto.
2. **Given** proyectos con presupuesto y costo real, **When** se abre el CMI, **Then** ve el presupuesto total frente al ejecutado, el porcentaje ejecutado y el desglose por proyecto.
3. **Given** proyectos sin línea base, **When** se calcula el presupuesto, **Then** se listan como "Sin presupuesto base" y no distorsionan los totales.
4. **Given** un Administrador, **When** abre `/cmi`, **Then** recibe `403` auditado.
5. **Given** un portafolio sin proyectos, **Then** se muestran estados vacíos explicativos.

### User Story 5 - Exportación a PDF y Excel (Priority: P2)

Como gerente (su proyecto) o Superadmin (proyecto y portafolio), quiero exportar el cuadro de mando a PDF y a Excel con exactamente los datos que veo en pantalla, para presentarlo en comités y analizarlo fuera del sistema.

**Independent Test**: El archivo exportado de un proyecto contiene los mismos indicadores, valores, metas, estados y tendencias que la pantalla en ese instante; la exportación del portafolio incluye ranking y presupuesto.

**Acceptance Scenarios**:

1. **Given** un CMI de proyecto, **When** el usuario elige exportar a PDF, **Then** descarga un documento legible con fecha de generación, proyecto, perspectivas, indicadores, metas, estados y tendencias.
2. **Given** un CMI de proyecto o de portafolio, **When** elige exportar a Excel, **Then** descarga una hoja de cálculo con los mismos datos, una hoja por perspectiva o sección, y valores numéricos reales (no texto).
3. **Given** un usuario sin permiso sobre el proyecto, **When** intenta exportar, **Then** recibe `403` auditado.
4. **Given** una exportación exitosa, **Then** queda registrada en la bitácora (quién, qué cuadro, formato).

### User Story 6 - Captura de datos de cliente y aprendizaje (Priority: P2)

Como gerente asignado, quiero registrar la satisfacción del sponsor, las horas de capacitación y los cambios en el equipo de mi proyecto, para que los indicadores que no se derivan de otros módulos tengan datos.

**Independent Test**: El gerente registra una satisfacción de 4/5, 8 horas de capacitación y una salida de equipo; el CMI refleja los tres indicadores; en un proyecto archivado no se puede registrar.

**Acceptance Scenarios**:

1. **Given** el proyecto no archivado, **When** el gerente registra una valoración de satisfacción del sponsor (1 a 5, fecha y comentario opcional), **Then** el indicador usa la última valoración y la serie alimenta la tendencia.
2. **Given** el gerente, **When** registra una sesión de capacitación (descripción, horas, fecha) **Then** las horas se acumulan en el indicador.
3. **Given** el gerente, **When** registra un movimiento de equipo (alta o baja, persona, fecha), **Then** la rotación se calcula como bajas del período entre el tamaño del equipo.
4. **Given** valores inválidos (satisfacción fuera de 1–5, horas ≤ 0), **When** guarda, **Then** se rechaza con mensaje claro.
5. **Given** un proyecto archivado, **When** se intenta registrar, **Then** se rechaza.

### Edge Cases

- Indicador con meta idéntica a umbral: se evalúa de forma inclusiva y se documenta en la explicación.
- Cambio de umbral con historial: la tendencia usa los valores históricos, pero el semáforo actual usa los umbrales vigentes.
- Proyecto en Inicio o Planificación (sin ejecución): los indicadores dependientes de ejecución muestran "Sin datos".
- Gerente desactivado: el ranking muestra "Sin gerente asignado".
- Exportación con muchos proyectos: debe completarse sin perder filas.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: El CMI de proyecto DEBE organizarse en cuatro perspectivas: financiera, cliente e interesados, procesos internos y aprendizaje y crecimiento.
- **FR-002**: La perspectiva financiera DEBE incluir CPI, desviación del presupuesto (costo real frente al valor ganado sobre el presupuesto: `(AC − EV) / BAC`, positiva cuando se gasta más de lo que vale el trabajo hecho) y EAC frente a BAC, calculados con los mismos valores que la spec 008.
- **FR-003**: La perspectiva de cliente e interesados DEBE incluir entregables aceptados, satisfacción del sponsor e incidentes del cliente abiertos.
- **FR-004**: La perspectiva de procesos internos DEBE incluir SPI, hitos cumplidos, cambios aprobados y rechazados y riesgos altos abiertos.
- **FR-005**: La perspectiva de aprendizaje y crecimiento DEBE incluir lecciones aprendidas, horas de capacitación y rotación del equipo.
- **FR-006**: Cada indicador DEBE mostrar valor, meta, estado (Verde, Ámbar, Rojo o Sin datos), explicación en texto y su sentido (mayor o menor es mejor).
- **FR-007**: El Superadmin DEBE poder configurar meta y umbrales de cada indicador, con validación de coherencia, restablecimiento a valores por defecto y auditoría del cambio.
- **FR-008**: Un cambio de umbral DEBE reflejarse de inmediato en todos los semáforos, sin recalcular ni reescribir datos históricos.
- **FR-009**: Cada indicador DEBE mostrar su tendencia (Mejora, Estable, Empeora) con serie histórica y tabla accesible equivalente.
- **FR-010**: La salud general del proyecto DEBE ser el peor estado entre las perspectivas, conservando los indicadores de la spec 005 como parte de la perspectiva de procesos internos o de una sección de salud operativa.
- **FR-011**: El CMI del portafolio DEBE incluir un ranking de salud de los proyectos, ordenado de peor a mejor, con criterio de desempate documentado.
- **FR-012**: El CMI del portafolio DEBE mostrar el presupuesto total frente al ejecutado, con desglose por proyecto, excluyendo de los totales los proyectos sin presupuesto base y señalándolos.
- **FR-013**: Ambos cuadros DEBEN poder exportarse a PDF y a Excel con los mismos datos que se ven en pantalla en ese instante.
- **FR-014**: El gerente asignado DEBE poder registrar valoraciones de satisfacción del sponsor, sesiones de capacitación y movimientos de equipo; estos registros son de solo lectura en proyectos archivados.
- **FR-015**: El CMI de proyecto y su exportación DEBEN ser visibles solo para el gerente asignado y el Superadmin; el del portafolio y la configuración, solo para el Superadmin; todo acceso denegado DEBE auditarse.
- **FR-016**: Toda exportación y todo cambio de configuración o de registros DEBE quedar en la bitácora.
- **FR-017**: La interfaz DEBE ser accesible (WCAG 2.2 AA): un solo `<h1 id="contenido-principal" tabindex="-1">`, tablas con `<caption>` y `<th scope="col">`, estado nunca solo por color, gráficos con alternativa en tabla.
- **FR-018**: Un indicador sin datos suficientes DEBE mostrarse como "Sin datos" y no contar para la salud general.

### Key Entities

- **Indicador del CMI**: clave, perspectiva, nombre, unidad, sentido, meta, umbral ámbar, umbral rojo. Catálogo con valores por defecto, sobrescribible por el Superadmin.
- **Configuración de indicador**: meta y umbrales vigentes definidos por el Superadmin, con quién y cuándo los cambió.
- **Punto de tendencia**: valor de un indicador en una fecha, derivado de mediciones y registros guardados.
- **Valoración de satisfacción**: proyecto, fecha, puntuación 1–5, comentario.
- **Sesión de capacitación**: proyecto, fecha, descripción, horas.
- **Movimiento de equipo**: proyecto, fecha, tipo (alta o baja), persona.
- **Ranking de salud**: posición, proyecto, gerente, fase, salud y puntuación.
- **Exportación**: documento PDF o Excel generado a partir del mismo cálculo que la pantalla.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Un gerente identifica en menos de 15 segundos qué perspectiva de su proyecto está en alerta y por qué.
- **SC-002**: El 100 % de los valores de CPI, SPI, EAC y entregables del CMI coincide con los cálculos de la spec 008 en las pruebas.
- **SC-003**: Tras cambiar un umbral, el 100 % de los semáforos afectados lo refleja en la siguiente carga de pantalla.
- **SC-004**: El 100 % de los datos de una exportación coincide con los de la pantalla en las pruebas.
- **SC-005**: Ningún usuario accede o exporta un CMI que no le corresponde.
- **SC-006**: El CMI del portafolio con 50 proyectos se muestra en menos de 5 segundos.
- **SC-007**: Un Superadmin cambia un umbral en menos de 1 minuto.

## Assumptions

- La satisfacción del sponsor, la capacitación y la rotación no existen en los módulos previos; se capturan manualmente por el gerente (historia 6). El rol de cliente sigue sin existir.
- Los "incidentes del cliente" son los incidentes del proyecto abiertos (spec 007).
- La tendencia se construye con las mediciones guardadas (spec 008) y con los registros fechados de esta spec; no se crean copias periódicas automáticas.
- Los cambios aprobados y rechazados se toman de las solicitudes de cambio (spec 008) y los hitos del cronograma de la línea base vigente (spec 006).
- Las metas y umbrales por defecto viven en configuración y el Superadmin los sobrescribe; los umbrales de la spec 005 se conservan para la salud operativa.
- Los PDF y Excel se generan en el servidor, sin servicios externos.
- Escala: decenas de proyectos; el cálculo se hace al abrir la pantalla.
