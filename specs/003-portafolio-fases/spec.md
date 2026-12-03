# Feature Specification: Portafolio de proyectos y motor de fases

**Feature Branch**: `003-portafolio-fases`

**Created**: 2026-12-02

**Status**: Draft

**Input**: User description: "El Superadmin necesita registrar los proyectos de software de la organización y asignar a cada uno un gerente responsable, y consultar el portafolio completo con filtros por fase, gerente y estado. Cada proyecto recorre en orden las fases Inicio, Planificación, Ejecución, Seguimiento y control y Cierre. Cada fase tiene entregables obligatorios configurables por el Superadmin. El gerente solo puede solicitar el paso a la siguiente fase cuando todos los entregables obligatorios de la fase actual están completos; el paso queda registrado con fecha, responsable y comentario de aprobación. La interfaz debe mostrar en todo momento en qué fase está el proyecto y qué falta para avanzar."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Alta, edición y consulta filtrada del portafolio por el Superadmin (Priority: P1)

Como Superadmin (líder de la PMO), quiero registrar los proyectos de software de la organización, editar sus datos generales, asignar o reasignar al gerente responsable (Administrador activo) y consultar el portafolio completo filtrando por fase actual, gerente asignado y estado del proyecto, para mantener un inventario gobernado y centralizado de todos los proyectos.

**Why this priority**: Sin un registro gobernado de proyectos y una asignación clara de gerente responsable no es posible activar el ciclo de vida por fases ni aplicar el aislamiento por proyecto para los gerentes.

**Independent Test**: Se puede probar de forma independiente autenticándose como Superadmin, registrando dos proyectos asignados a dos gerentes activos distintos, editando la información y reasignando uno de ellos, filtrando el portafolio por fase, gerente, estado y búsqueda textual, y verificando que un Administrador nunca puede crear proyectos, editar datos maestros del portafolio ni ver proyectos ajenos.

**Acceptance Scenarios**:

1. **Given** un Superadmin autenticado en el módulo de portafolio y al menos un usuario activo con rol Administrador, **When** registra un nuevo proyecto ingresando código único, nombre, gerente asignado y descripción ejecutiva (junto con fechas o presupuesto preliminares opcionales), **Then** el proyecto queda creado en estado activo dentro de la fase inicial (`Inicio`), pasa a ser visible inmediatamente para ese gerente asignado y la operación queda registrada en la bitácora de auditoría.
2. **Given** múltiples proyectos existentes en el portafolio en distintas fases, estados y asignados a diferentes gerentes, **When** el Superadmin aplica filtros por fase actual, gerente asignado, estado o término de búsqueda, **Then** el listado muestra únicamente los proyectos que cumplen todos los criterios activos e informa un estado vacío explicativo cuando no existen coincidencias.
3. **Given** un proyecto activo en el portafolio, **When** el Superadmin modifica su nombre, resumen o reasigna su gerente responsable a otro Administrador activo, **Then** los cambios se reflejan de inmediato en el acceso de ambos gerentes (el anterior pierde visibilidad y el nuevo la adquiere) y el cambio queda registrado en la bitácora de auditoría con valores anteriores y nuevos.
4. **Given** un usuario con rol Administrador autenticado, **When** intenta crear un nuevo proyecto o reasignar el gerente de un proyecto existente, **Then** el sistema deniega la acción y registra el intento no autorizado en la bitácora de auditoría.

---

### User Story 2 - Catálogo configurable de entregables obligatorios por fase según PMBOK 7 (Priority: P1)

Como Superadmin (líder de la PMO), quiero configurar los entregables requeridos y opcionales de cada una de las cinco fases del ciclo de vida, indicando el dominio de desempeño del PMBOK 7.ª edición al que contribuye cada entregable, para estandarizar los criterios mínimos de avance en toda la organización.

**Why this priority**: El motor secuencial de fases depende de reglas configurables y trazables de qué entregables son obligatorios por fase y cómo se alinean con los 8 dominios de desempeño de la 7.ª edición del PMBOK.

**Independent Test**: Se puede probar de forma independiente consultando el catálogo inicial por defecto de las 5 fases, creando un nuevo entregable obligatorio vinculado a un dominio de desempeño de PMBOK 7, activando o desactivando un entregable del catálogo, verificando que los proyectos ya cerrados conservan su historial intacto y comprobando que un Administrador no puede modificar el catálogo.

**Acceptance Scenarios**:

1. **Given** un entorno recién inicializado del sistema, **When** el Superadmin consulta la configuración de entregables por fase, **Then** encuentra definidas en orden las cinco fases (`Inicio`, `Planificación`, `Ejecución`, `Seguimiento y control` y `Cierre`) con una plantilla base de entregables obligatorios asociados a los dominios de desempeño correspondientes del PMBOK 7.
2. **Given** un Superadmin autenticado en la configuración de entregables de una fase, **When** agrega o edita un entregable especificando su nombre, descripción, si es obligatorio u opcional, su estado activo y uno o más dominios de desempeño del PMBOK 7 (`Interesados`, `Equipo`, `Enfoque de desarrollo y ciclo de vida`, `Planificación`, `Trabajo del proyecto`, `Entrega`, `Medición` e `Incertidumbre`), **Then** el cambio se guarda, queda auditado y pasa a regir como criterio de verificación en los proyectos con esa fase aún abierta.
3. **Given** proyectos que ya completaron y aprobaron una fase en el pasado, **When** el Superadmin agrega o modifica entregables obligatorios para esa fase en el catálogo, **Then** el historial de aprobación de las fases ya completadas permanece inalterado sin reabrir retrospectivamente transiciones aprobadas.
4. **Given** un usuario con rol Administrador autenticado, **When** intenta acceder a la configuración o modificación del catálogo de entregables por fase, **Then** el sistema rechaza la operación y registra el evento de acceso denegado en la bitácora.

---

### User Story 3 - Motor secuencial de fases, verificación de entregables y aprobación formal de paso (Priority: P1)

Como Administrador (gerente asignado) y Superadmin (líder de la PMO), quiero que cada proyecto avance estrictamente fase por fase verificando que todos los entregables obligatorios de la fase actual estén completos antes de solicitar el paso, y que toda transición (avance o retroceso excepcional) requiera una aprobación formal registrada con fecha, responsable y comentario, para garantizar el control de calidad entre fases.

**Why this priority**: Esta regla es el núcleo de gobernanza del producto: impide saltar fases o avanzar con trabajo obligatorio inconcluso y deja evidencia formal de cada decisión de paso.

**Independent Test**: Se puede probar de forma independiente tomando un proyecto en `Inicio`, comprobando que el sistema bloquea solicitar el paso mientras falte al menos un entregable obligatorio, completando todos los entregables obligatorios, enviando la solicitud de paso como gerente asignado, rechazándola primero con motivo y luego aprobándola con comentario como Superadmin, avanzando así a `Planificación` y validando que completar `Cierre` archiva el proyecto en modo lectura.

**Acceptance Scenarios**:

1. **Given** un proyecto en su fase actual con uno o más entregables obligatorios pendientes de completar, **When** el gerente asignado revisa la transición de fase o intenta solicitar el paso a la siguiente fase, **Then** el sistema impide registrar la solicitud y enumera explícitamente los entregables obligatorios faltantes.
2. **Given** un proyecto donde todos los entregables obligatorios de la fase actual están marcados como completados (con evidencia o nota de cumplimiento), **When** el gerente asignado solicita formalmente el paso a la siguiente fase ingresando un comentario de cierre de fase, **Then** la solicitud queda registrada en estado pendiente de aprobación, impide enviar solicitudes duplicadas simultáneas y genera un evento en la bitácora de auditoría.
3. **Given** una solicitud de paso pendiente de aprobación, **When** el Superadmin decide aprobarla registrando su comentario obligatorio, **Then** el sistema registra la fecha, el usuario responsable de la aprobación y el comentario, cierra formalmente la fase actual, promueve el proyecto exactamente a la siguiente fase en el orden establecido y registra la transición en auditoría.
4. **Given** una solicitud de paso pendiente de aprobación, **When** el Superadmin decide rechazarla registrando un motivo obligatorio, **Then** el proyecto permanece en su fase actual, el gerente visualiza el motivo del rechazo para subsanar observaciones y la decisión queda registrada con fecha y responsable.
5. **Given** un proyecto en fase de `Cierre` con todos sus entregables obligatorios completados, **When** el Superadmin aprueba formalmente el paso final de `Cierre`, **Then** el proyecto pasa a estado cerrado/archivado en modo de solo lectura (sin admitir nuevas ediciones operativas ni transiciones) conservando su trazabilidad íntegra.
6. **Given** cualquier intento de saltar directamente a una fase no consecutiva o de retroceder de fase sin una decisión formal registrada (responsable, fecha y justificación obligatoria), **When** algún usuario intenta ejecutar esa transición, **Then** el sistema la bloquea y conserva intacta la fase actual del proyecto.

---

### User Story 4 - Indicador guiado de progreso del ciclo de vida y visibilidad de pendientes (Priority: P2)

Como gerente asignado o Superadmin en consulta, quiero visualizar en todo momento una guía clara del ciclo de vida del proyecto que indique las cinco fases en orden, la fase actual, qué entregables obligatorios faltan para avanzar y el historial de aprobaciones de paso, para conocer con claridad el estado y los siguientes pasos del proyecto sin confusión.

**Why this priority**: Una navegación guiada y transparente materializa la usabilidad (heurísticas de Nielsen) y prepara la estructura visual compartida que utilizarán todas las fases detalladas posteriores (`004` a `009`).

**Independent Test**: Se puede probar de forma independiente abriendo la vista de detalle de un proyecto en distintas etapas (fase inicial con pendientes, con solicitud enviada, tras un rechazo, en fase intermedia con historial previo y en estado cerrado de solo lectura) y verificando que todos los textos, indicadores, advertencias y estados vacíos se comprendan en español cumpliendo criterios de accesibilidad.

**Acceptance Scenarios**:

1. **Given** cualquier proyecto abierto por su gerente asignado o por el Superadmin, **When** consulta la vista del proyecto, **Then** visualiza un indicador ordenado de las cinco fases (`Inicio` → `Planificación` → `Ejecución` → `Seguimiento y control` → `Cierre`) identificando cuáles están completadas, cuál es la fase actual y cuáles están pendientes.
2. **Given** un proyecto con fase abierta, **When** el usuario revisa la sección de progreso, **Then** ve el conteo de entregables obligatorios completos frente al total requerido, el listado claro de lo que falta para poder avanzar, el dominio PMBOK 7 de cada entregable y el estado actual de cualquier solicitud de paso (sin solicitud, pendiente de aprobación o rechazada con su motivo).
3. **Given** un proyecto que ya ha superado una o más fases o ha tenido decisiones formales previas, **When** consulta el historial de fases del proyecto, **Then** se muestra la línea cronológica de solicitudes, aprobaciones, rechazos y retrocesos excepcionales con fecha, responsable y comentario, mostrando un estado vacío explicativo cuando el proyecto aún no registra transiciones.

---

### Edge Cases

- **Código de proyecto duplicado**: Al crear o editar un proyecto con un código idéntico a otro cambiando solo mayúsculas, minúsculas o espacios extremos (p. ej. `pmbok-010` vs. `PMBOK-010`), el sistema normaliza el código y rechaza la duplicación con un mensaje claro en español.
- **Asignación de gerente inválido o inactivo**: Si se intenta asignar un proyecto a una cuenta desactivada o a un usuario con rol `Superadmin`, el sistema rechaza la asignación exigiendo seleccionar un usuario activo con rol `Administrador`.
- **Reasignación de gerente con solicitud de paso abierta**: Si el Superadmin reasigna el gerente responsable mientras existe una solicitud de paso pendiente, la solicitud conserva su solicitante histórico, el gerente saliente pierde acceso inmediato y el nuevo gerente heredará el estado vigente de la fase.
- **Actualización del catálogo con proyectos en curso**: Si el Superadmin añade un nuevo entregable obligatorio a una fase, los proyectos que actualmente se encuentren cursando esa fase abierta deben completar también ese nuevo requisito antes de poder solicitar el paso; los proyectos que ya aprobaron y cerraron esa fase no se ven afectados. Si un entregable obligatorio se desactiva, deja de bloquear el avance de fases abiertas.
- **Intento de autoaprobación o manipulación por Administrador**: Un Administrador nunca puede aprobar su propia solicitud de paso ni cambiar el estado de aprobación, aunque tenga asignado el proyecto.
- **Proyecto archivado / cerrado**: Una vez aprobado el `Cierre`, cualquier intento de marcar entregables, editar datos generales o solicitar nuevas transiciones de fase es bloqueado con mensaje claro indicando que el proyecto se encuentra en solo lectura.
- **Desactivación o salto de secuencia**: Si un proyecto en `Inicio` intenta solicitar paso a `Ejecución` o retroceder desde `Planificación` sin justificación formal registrada, el sistema bloquea la transición y registra el intento inválido o denegado según corresponda.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: El sistema DEBE permitir únicamente al **Superadmin** crear proyectos asignando como mínimo código único (normalizado sin distinguir mayúsculas/minúsculas), nombre, resumen ejecutivo opcional y gerente responsable activo con rol **Administrador**, además de permitir registrar fechas o presupuesto preliminares opcionales.
- **FR-002**: El sistema DEBE permitir únicamente al **Superadmin** editar la información maestra de los proyectos activos y reasignar su gerente responsable a otro Administrador activo, aplicando el cambio de aislamiento de inmediato.
- **FR-003**: Todo proyecto recién creado DEBE iniciar automáticamente en la fase `Inicio`, en estado `activo`, con la lista inicial de entregables correspondiente a las fases configuradas en el catálogo.
- **FR-004**: El listado de portafolio para el **Superadmin** DEBE mostrar todos los proyectos de la organización y permitir filtrarlos de forma combinada por fase actual, gerente asignado, estado (`activo`, `archivado`) y búsqueda por código o nombre.
- **FR-005**: El listado de proyectos para un **Administrador** DEBE mantener el aislamiento estricto mostrando exclusivamente sus proyectos asignados y denegando el acceso a proyectos ajenos, a la creación de proyectos y a la configuración del catálogo.
- **FR-006**: El sistema DEBE modelar el ciclo de vida estrictamente en las cinco fases consecutivas del PMBOK 7.ª edición: `Inicio` → `Planificación` → `Ejecución` → `Seguimiento y control` → `Cierre`.
- **FR-007**: El sistema DEBE contar con un catálogo de entregables por fase administrable únicamente por el **Superadmin** (crear, editar, activar/desactivar, definir obligatoriedad y orden), proveyendo un conjunto inicial por defecto al inicializar el sistema.
- **FR-008**: Cada entregable del catálogo y cada entregable de proyecto DEBE estar vinculado explícitamente al menos a uno de los ocho dominios de desempeño del PMBOK 7.ª edición: `Interesados`, `Equipo`, `Enfoque de desarrollo y ciclo de vida`, `Planificación`, `Trabajo del proyecto`, `Entrega`, `Medición` e `Incertidumbre`.
- **FR-009**: El gerente asignado a un proyecto activo DEBE poder marcar o desmarcar como completados los entregables de la fase actual del proyecto registrando una nota o referencia de evidencia opcional (y fecha/usuario responsable de la última actualización), quedando prohibido alterar entregables de fases ya cerradas o cuando exista una solicitud de paso pendiente de revisión.
- **FR-010**: El gerente asignado solo DEBE poder solicitar el paso a la siguiente fase cuando el 100 % de los entregables obligatorios activos de la fase actual estén completados y no exista ya una solicitud pendiente de aprobación.
- **FR-011**: Cada solicitud de paso de fase DEBE quedar registrada con fase origen, fase destino consecutiva, usuario solicitante, fecha de solicitud y comentario del gerente.
- **FR-012**: Únicamente el **Superadmin** DEBE poder aprobar o rechazar una solicitud de paso de fase pendiente, debiendo registrar obligatoriamente fecha de decisión, usuario aprobador y comentario de aprobación o motivo de rechazo.
- **FR-013**: Al aprobarse el paso de fase entre fases consecutivas (`Inicio` → `Planificación` → `Ejecución` → `Seguimiento y control` → `Cierre`), el sistema DEBE actualizar la fase actual del proyecto exactamente a la fase destino y congelar el resumen histórico de entregables de la fase aprobada.
- **FR-014**: Al aprobarse el paso de cierre sobre la fase `Cierre`, el sistema DEBE marcar el proyecto como `archivado` (modo de solo lectura permanente sobre su gestión operativa).
- **FR-015**: El sistema DEBE impedir todo salto de fases no consecutivas y todo retroceso de fase sin justificación formal; únicamente el **Superadmin** podrá autorizar un retroceso excepcional a la fase inmediatamente anterior registrando de forma obligatoria responsable, fecha y motivo justificativo.
- **FR-016**: Toda vista de detalle de proyecto DEBE mostrar de forma permanente un indicador de progreso del ciclo de vida en español que señale las 5 fases en orden, la fase actual, el conteo de entregables obligatorios completados frente al total, el listado específico de los entregables obligatorios pendientes para avanzar, el estado de la solicitud vigente y el historial de decisiones de fase.
- **FR-017**: Toda acción relevante del módulo (creación y edición de proyectos, reasignación de gerente, cambios en el catálogo de entregables por fase, marcado/desmarcado de entregables, envío, aprobación, rechazo y retroceso de paso de fase, y denegaciones de acceso) DEBE quedar registrada en la bitácora de auditoría inmutable indicando actor, acción, entidad, fecha y valores anterior y nuevo.
- **FR-018**: Todas las pantallas, mensajes de validación en línea, diálogos de confirmación (antes de archivar, rechazar paso o desactivar reglas críticas), indicadores de progreso y estados vacíos DEBEN presentarse íntegramente en español, responder de forma adaptable a escritorio y tableta y cumplir las pautas de accesibilidad **WCAG 2.2 nivel AA**.

### Key Entities *(include if feature involves data)*

- **Proyecto**: Representa una iniciativa de software gestionada bajo el marco PMBOK 7; contiene código único normalizado, nombre, descripción ejecutiva, referencia al gerente responsable asignado, fase actual del ciclo de vida, estado (`activo` o `archivado`) y atributos preliminares opcionales (fecha de inicio prevista y presupuesto preliminar).
- **Fase del Ciclo de Vida**: Cada una de las cinco etapas fijas y ordenadas (`Inicio`, `Planificación`, `Ejecución`, `Seguimiento y control`, `Cierre`) por las que avanza secuencialmente todo proyecto.
- **Plantilla de Entregable por Fase**: Definición configurable administrada por el Superadmin que establece nombre, descripción, fase a la que pertenece, si es obligatorio u opcional, estado activo, orden de presentación y los dominios de desempeño PMBOK 7 a los que contribuye.
- **Dominio de Desempeño PMBOK 7**: Catálogo cerrado de los 8 dominios de desempeño de la 7.ª edición del PMBOK (`Interesados`, `Equipo`, `Enfoque de desarrollo y ciclo de vida`, `Planificación`, `Trabajo del proyecto`, `Entrega`, `Medición`, `Incertidumbre`).
- **Entregable del Proyecto**: Instancia de verificación de un entregable dentro de una fase específica de un proyecto concreto, con su vínculo a plantilla, estado de cumplimiento (`pendiente` o `completado`), evidencia/nota registrada, usuario y fecha de cumplimiento, o instantánea congelada cuando la fase ya fue aprobada.
- **Transición / Aprobación de Fase**: Registro histórico e inmutable de toda solicitud de paso de fase, aprobación, rechazo o retroceso excepcional, que conserva proyecto, tipo de transición, fase origen, fase destino, solicitante, aprobador/revisor, fechas de solicitud y resolución, estado (`pendiente`, `aprobada`, `rechazada`) y comentarios obligatorios.
- **Registro de Auditoría**: Evento inmutable que deja constancia de todas las operaciones administrativas, de catálogo y de ciclo de vida realizadas sobre los proyectos y sus fases.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: El 100 % de los intentos de crear proyectos, editar datos maestros del portafolio, reasignar gerentes, configurar entregables por fase o aprobar/rechazar pasos de fase ejecutados por un usuario con rol Administrador son bloqueados y quedan registrados en la bitácora de auditoría.
- **SC-002**: El 100 % de los intentos de avanzar un proyecto con al menos un entregable obligatorio pendiente, de saltar a una fase no consecutiva o de retroceder de fase sin registro formal son rechazados automáticamente sin alterar la fase actual del proyecto.
- **SC-003**: Un Superadmin puede registrar un nuevo proyecto, asignarle un gerente responsable y verificar que aparece en su portafolio y en la vista del gerente asignado en menos de 2 minutos.
- **SC-004**: El 100 % de las transiciones aprobadas, rechazadas o retrocesos excepcionales conservan de forma verificable la fecha, el responsable y el comentario obligatorio, y quedan reflejadas en el historial de fase y en la bitácora de auditoría.
- **SC-005**: Cualquier usuario autorizado que abra un proyecto identifica en la primera pantalla, sin navegación adicional, la fase actual de las 5 del ciclo de vida y la lista exacta de entregables obligatorios pendientes para habilitar el paso de fase.
- **SC-006**: Todas las nuevas vistas de portafolio, catálogo de entregables, seguimiento de fases y aprobaciones operan íntegramente en español, ofrecen estados vacíos claros y superan la revisión de accesibilidad WCAG 2.2 nivel AA (etiquetas asociadas, navegación por teclado, foco visible y contraste adecuado) sin errores críticos.

## Assumptions

- **Reutilización de la especificación `002-usuarios-roles`**: Se asume que ya existen la autenticación, los roles `Superadmin` y `Administrador`, la gestión de usuarios, el aislamiento base por proyecto asignado y la bitácora de auditoría inmutable.
- **Rol aprobador de paso de fase en esta iteración**: Dado que el sistema cuenta únicamente con dos roles (`Superadmin` y `Administrador`) y no existe aún un perfil separado para patrocinador externo autenticado, el **Superadmin (líder de la PMO)** actúa como autoridad formal que aprueba o rechaza las solicitudes de paso de fase enviadas por el gerente asignado. En la especificación `004-fase-inicio` se incorporará además el registro específico de aprobación del sponsor dentro del acta de constitución.
- **Alcance genérico del motor de fases en `003` frente a `004`–`009`**: En esta especificación, el gerente puede marcar el cumplimiento de los entregables configurados con una nota o referencia de evidencia para validar el motor de fases de punta a punta; a partir de las especificaciones `004` a `009`, los entregables especializados (acta de constitución, matriz de interesados, líneas base, Kanban, valor ganado, informe final) podrán conectarse automáticamente al cumplimiento de sus respectivas fases.
- **Efecto de cambios en el catálogo sobre proyectos activos**: Las modificaciones al catálogo de entregables aplican sobre fases abiertas (pendientes o en curso) para garantizar cumplimiento normativo vigente, mientras que los registros de fases ya aprobadas conservan una instantánea histórica inalterable.
- **Retrocesos excepcionales**: Conforme a la Constitución (Principio I), no se permite retroceder de fase sin registro formal; cualquier corrección excepcional hacia la fase inmediatamente anterior solo puede ejecutarla el Superadmin registrando responsable, fecha y motivo justificativo.
