# Feature Specification: CMI básico

**Feature Branch**: `005-cmi-basico`

**Created**: 2026-12-03

**Status**: Draft

## Clarifications

### Session 2026-12-03

- Q: ¿Cómo se calcula el semáforo de salud con los datos que existen hasta la `004`? → A: Tres indicadores explicables (tiempo en la fase, avance de entregables obligatorios y antigüedad de la solicitud de paso pendiente); la salud general es el peor de los tres. Los umbrales viven en `config/cmi.php`.
- Q: ¿Los umbrales son configurables por el usuario? → A: No en esta spec; son valores por defecto en configuración (la spec `010` puede exponerlos).
- Q: ¿Cómo se mide el "tiempo en la fase"? → A: Días completos desde la última aprobación de paso que llevó al proyecto a la fase actual o, si no hay ninguna, desde la creación del proyecto.
- Q: ¿Qué ve el gerente del portafolio? → A: Nada: el CMI del portafolio es exclusivo del Superadmin; el gerente ve solo el CMI de cada uno de sus proyectos.
- Q: ¿Los proyectos archivados cuentan? → A: Sí, aparecen en el portafolio con salud "Archivado" (sin semáforo) y no cuentan como proyectos con alertas.

**Input**: User description: "Cada gerente necesita un cuadro de mando integral por proyecto que muestre de un vistazo la fase actual, el tiempo que lleva en ella, los entregables completos y pendientes y un semáforo de salud. El Superadmin necesita un cuadro de mando del portafolio con un resumen gerencial de todos los proyectos: distribución por fase y por gerente, proyectos con alertas y acceso al cuadro de mando de cada proyecto. Cada usuario solo ve los cuadros de mando que le corresponden según su rol."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - CMI de un proyecto (Priority: P1)

Como gerente asignado (o Superadmin en lectura), quiero ver en una pantalla la fase actual, los días en ella, los entregables obligatorios completos y pendientes y un semáforo de salud con su explicación, para saber de un vistazo si el proyecto necesita atención (dominio **Medición**).

**Independent Test**: Con un proyecto en `Inicio` creado hace 45 días y 1 de 3 entregables obligatorios completos, `/proyectos/{id}/cmi` muestra fase "Inicio", 45 días, 1 de 3, y semáforo amarillo por tiempo y rojo por avance; otro gerente recibe `403`.

**Acceptance Scenarios**:

1. **Given** un proyecto activo, **When** su gerente abre el CMI, **Then** ve fase actual, días en la fase, entregables obligatorios completos/pendientes con su lista, y la salud general con el estado y motivo de cada indicador (texto, no solo color).
2. **Given** un proyecto con una solicitud de paso pendiente desde hace más días que el umbral, **When** se abre el CMI, **Then** el indicador de solicitud pendiente se muestra en alerta.
3. **Given** un proyecto archivado, **When** se abre el CMI, **Then** se muestra la salud "Archivado" sin semáforo y todos los datos en lectura.
4. **Given** un Administrador que no es el gerente asignado, **When** intenta abrir el CMI, **Then** recibe `403` y el intento se audita.

### User Story 2 - CMI del portafolio (Priority: P1)

Como Superadmin, quiero un resumen gerencial de todos los proyectos con su distribución por fase y por gerente, los proyectos con alertas y acceso al CMI de cada uno, para priorizar la atención de la PMO.

**Independent Test**: Con 4 proyectos (2 en Inicio, 1 en Planificación, 1 archivado) de 2 gerentes, `/cmi` muestra los conteos por fase y por gerente que coinciden con los registros, lista solo los proyectos con alertas y enlaza al CMI de cada uno; un Administrador recibe `403`.

**Acceptance Scenarios**:

1. **Given** el portafolio, **When** el Superadmin abre el CMI del portafolio, **Then** ve el total de proyectos, su distribución por fase y por gerente (con cuántos tienen alertas) y las solicitudes de paso pendientes.
2. **Given** proyectos con salud ámbar o roja, **When** se abre el CMI, **Then** se listan como "Proyectos con alertas", ordenados de más a menos grave, con el motivo y un enlace a su CMI.
3. **Given** un portafolio sin proyectos o sin alertas, **When** se abre el CMI, **Then** se muestran estados vacíos explicativos.
4. **Given** un Administrador, **When** intenta abrir `/cmi`, **Then** recibe `403` auditado.

### Edge Cases

- Proyecto sin entregables obligatorios configurados en la fase: el indicador de avance es verde ("sin entregables obligatorios").
- Proyecto sin transiciones: los días en fase cuentan desde `created_at`.
- Gerente desactivado o eliminado: se muestra "Sin gerente asignado" y se cuenta en un grupo propio.

## Requirements *(mandatory)*

- **FR-001**: Cada proyecto DEBE tener una pantalla CMI con fase actual, días en la fase, entregables obligatorios completos y pendientes y salud general.
- **FR-002**: La salud general DEBE ser el peor de tres indicadores: tiempo en la fase, avance de entregables obligatorios y antigüedad de la solicitud de paso pendiente; cada indicador DEBE mostrar estado (Verde, Ámbar, Rojo), valor medido y umbral en texto.
- **FR-003**: Los umbrales DEBEN estar en `config/cmi.php` con estos valores por defecto: tiempo en fase ámbar `> 30` y rojo `> 60` días; avance ámbar `< 75 %` y rojo `< 40 %` (evaluado solo desde el día 7 en la fase); solicitud pendiente ámbar `> 7` y rojo `> 14` días.
- **FR-004**: Los proyectos archivados DEBEN mostrar salud "Archivado" sin semáforo y no contar como proyectos con alertas.
- **FR-005**: El Superadmin DEBE disponer de un CMI del portafolio con total, distribución por fase, distribución por gerente (con número de alertas), solicitudes de paso pendientes y lista de proyectos con alertas con enlace a su CMI.
- **FR-006**: El CMI de un proyecto DEBE ser visible solo para su gerente y el Superadmin (`ProjectPolicy::view`); el del portafolio solo para el Superadmin; todo acceso denegado DEBE auditarse.
- **FR-007**: El CMI DEBE ser accesible (WCAG 2.2 AA): un solo `<h1 id="contenido-principal" tabindex="-1">`, el estado nunca depende solo del color, tablas con `<caption>` y `<th scope="col">`.
- **FR-008**: Los datos del CMI DEBEN calcularse siempre desde los registros vigentes (sin copias ni cachés).
- **FR-009**: El panel (`/panel`) y la ficha del proyecto DEBEN enlazar al CMI que corresponda.

### Key Entities

- **Indicador de salud**: nombre, estado (verde/ámbar/rojo), valor medido, umbral y explicación. Se calcula; no se almacena.
- **CMI de proyecto** / **CMI de portafolio**: vistas calculadas sobre `projects`, `phase_transitions` y `phase_deliverable_templates`.

## Success Criteria

- **SC-001**: Un gerente identifica la salud de su proyecto y el motivo en menos de 10 segundos desde `/proyectos/{id}/cmi`.
- **SC-002**: Los conteos del CMI del portafolio coinciden al 100 % con los registros en las pruebas.
- **SC-003**: Ningún usuario accede a un CMI que no le corresponde (pruebas de aislamiento).

## Assumptions

- Sin datos de costo ni cronograma hasta la `006`/`007`; el CMI completo con valor ganado es la `010`.
- Escala del portafolio: decenas de proyectos; el cálculo se hace en memoria al abrir la pantalla.
