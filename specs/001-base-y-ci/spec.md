# Feature Specification: Base técnica y pipeline de calidad

**Feature Branch**: `001-base-y-ci`

**Created**: 2026-12-02

**Status**: Draft

**Input**: User description: "Como equipo de desarrollo necesitamos una base del sistema y un flujo de integración continua para que cada Pull Request reciba de forma automática retroalimentación de calidad antes de integrarse. Cada PR debe ejecutar el análisis estático del código, la suite de tests con informe de cobertura y un análisis de calidad con un umbral (quality gate) que bloquee la integración si no se cumple. Al terminar, el PR debe recibir un comentario automático con el resumen de los tests, el porcentaje de cobertura y el estado del quality gate con un enlace al detalle. El sistema debe poder levantarse en local con un solo comando y mostrar una página de estado."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Arranque local reproducible y página de estado (Priority: P1)

Como integrante del equipo de desarrollo o evaluador del proyecto, quiero levantar todo el entorno local del sistema con un solo comando y consultar una página de estado en español, para confirmar de forma inmediata que la aplicación web y su servicio de almacenamiento están operativos antes de construir funcionalidades de negocio.

**Why this priority**: Sin una base ejecutable y reproducible en local ni verificación de conectividad con el almacenamiento, ninguna especificación posterior puede desarrollarse, probarse ni demostrarse de manera consistente.

**Independent Test**: Se puede probar de forma independiente ejecutando el comando único de arranque en un entorno limpio y abriendo la página de estado desde un navegador, comprobando el estado operativo y la accesibilidad básica en español, así como la respuesta ante la indisponibilidad del almacenamiento.

**Acceptance Scenarios**:

1. **Given** un entorno local limpio con las dependencias base del equipo instaladas, **When** una persona del equipo ejecuta el único comando documentado de arranque local, **Then** la aplicación web y su servicio de almacenamiento quedan en ejecución y listos para recibir solicitudes sin pasos manuales adicionales.
2. **Given** que la aplicación web y el servicio de almacenamiento están operativos, **When** un usuario abre la página de estado en su navegador, **Then** visualiza una interfaz en español y accesible que confirma el estado operativo del sistema, la disponibilidad de la conexión con el almacenamiento y la identificación de la versión o entorno activo.
3. **Given** que la aplicación web está activa pero el servicio de almacenamiento se encuentra detenido o inaccesible, **When** un usuario consulta la página de estado, **Then** el sistema muestra de forma clara un estado degradado en español indicando que el almacenamiento no está disponible, sin exponer trazas internas ni credenciales.

---

### User Story 2 - Verificación automática de calidad con bloqueo en Pull Requests (Priority: P1)

Como equipo de desarrollo, queremos que cada Pull Request ejecute automáticamente un flujo ordenado de verificación de calidad (análisis estático, suite de pruebas con informe de cobertura y evaluación frente a un umbral de calidad o *quality gate*), para impedir la integración de cambios con errores de estilo, defectos, vulnerabilidades o cobertura insuficiente.

**Why this priority**: Garantizar la calidad desde el primer Pull Request protege la base del código y cumple el principio constitucional de calidad continua y desarrollo guiado por pruebas antes de incorporar lógica de negocio.

**Independent Test**: Se puede probar de forma independiente abriendo dos Pull Requests de prueba: uno conforme a los estándares y otro que incumpla deliberadamente el análisis estático, una prueba o el umbral de calidad, verificando el orden de ejecución y el bloqueo efectivo de la integración cuando corresponda.

**Acceptance Scenarios**:

1. **Given** un Pull Request con código que cumple las reglas de análisis estático, aprueba todas las pruebas y alcanza o supera el umbral mínimo de cobertura (al menos 80 % en la lógica nueva) y las reglas del *quality gate*, **When** se abre o actualiza el Pull Request, **Then** el flujo de integración continua ejecuta secuencialmente el análisis estático, la suite de pruebas con informe de cobertura y el análisis de calidad, y marca todas las comprobaciones como aprobadas permitiendo la integración.
2. **Given** un Pull Request que contiene errores de formato o análisis estático, o pruebas fallidas, **When** se ejecuta el flujo de integración continua, **Then** la etapa afectada falla, la integración del Pull Request queda bloqueada y no se habilita la fusión hasta corregir el problema.
3. **Given** un Pull Request cuyas pruebas pasan pero cuya cobertura de lógica nueva es inferior al 80 % o que introduce defectos, vulnerabilidades o duplicación por encima de lo permitido por el *quality gate*, **When** finaliza el análisis de calidad, **Then** el *quality gate* falla y bloquea la integración del Pull Request.

---

### User Story 3 - Comentario automático consolidado en el Pull Request (Priority: P2)

Como revisor o autor de un Pull Request, quiero recibir automáticamente un comentario consolidado en español dentro del propio Pull Request al finalizar la verificación, con el resumen de las pruebas, el porcentaje de cobertura y el estado del *quality gate* junto con un enlace al detalle, para conocer el resultado sin navegar por múltiples pantallas ni revisar registros crudos.

**Why this priority**: Aporta visibilidad inmediata de la retroalimentación de calidad directamente en el punto de revisión; depende de la ejecución del flujo de verificación (US2), pero entrega valor propio de trazabilidad y revisión ágil.

**Independent Test**: Se puede probar de forma independiente observando el comentario publicado automáticamente en un Pull Request tras completarse la verificación y tras enviar una segunda actualización al mismo Pull Request.

**Acceptance Scenarios**:

1. **Given** que el flujo de integración continua ha finalizado en un Pull Request, **When** concluye el análisis de calidad, **Then** el Pull Request recibe un comentario automático en español que muestra: el estado del análisis estático, el resumen de pruebas (totales, aprobadas y fallidas), el porcentaje de cobertura, el estado del *quality gate* (aprobado o fallido) y un enlace directo al informe detallado.
2. **Given** un Pull Request que ya tiene un comentario automático de una ejecución previa, **When** el autor sube nuevos cambios y se completa una nueva ejecución, **Then** el comentario existente se actualiza con los resultados más recientes en lugar de crear comentarios duplicados.
3. **Given** un Pull Request en el que falla una etapa previa al análisis de calidad (por ejemplo, análisis estático o suite de pruebas), **When** termina la ejecución del flujo, **Then** el comentario automático del Pull Request refleja con claridad en qué etapa falló y qué comprobación quedó bloqueada.

---

### Edge Cases

- ¿Qué ocurre cuando el servicio de almacenamiento no está disponible al consultar la página de estado? La página informa en español un estado degradado identificando al almacenamiento como no disponible, sin mostrar mensajes técnicos internos, rutas del servidor ni credenciales.
- ¿Qué sucede si se ejecutan múltiples actualizaciones consecutivas sobre el mismo Pull Request en poco tiempo? Cada nueva ejecución actualiza el único comentario automático de calidad del Pull Request con la información de la última revisión, evitando duplicados o datos desactualizados.
- ¿Cómo se comporta el flujo si falla el análisis estático antes de llegar a las pruebas? Detiene la promoción hacia la integración, marca el estado como fallido, bloquea la fusión e informa en el resumen del Pull Request qué etapa impidió continuar.
- ¿Qué ocurre si el servicio de análisis de calidad se encuentra temporalmente indisponible o devuelve un error inesperado? El flujo falla de forma segura (*fail-closed*), bloquea la integración del Pull Request y reporta el incidente en el resumen sin ocultar el fallo ni aprobar erróneamente el *quality gate*.
- ¿Cómo actúa el sistema si un Pull Request proviene de una bifurcación externa sin permisos para publicar comentarios? La verificación de calidad se ejecuta igualmente y bloquea o habilita según sus comprobaciones, registrando un aviso controlado de permiso insuficiente sin exponer secretos de acceso.
- ¿Qué ocurre al volver a ejecutar el comando único de arranque local cuando el entorno ya está levantado? El entorno converge de forma idempotente al estado operativo sin duplicar servicios ni requerir limpieza manual previa.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: El sistema DEBE poder levantarse en entorno local mediante un único comando reproducible que inicie la aplicación web y su servicio de almacenamiento sin configuración manual por servicio.
- **FR-002**: El sistema DEBE exponer una página de estado pública inicial en español que informe si la aplicación web está operativa y si la conexión con el servicio de almacenamiento responde correctamente.
- **FR-003**: La página de estado DEBE distinguir explícitamente entre estado operativo completo y estado degradado cuando el servicio de almacenamiento no responda, sin revelar información sensible ni detalles internos de error.
- **FR-004**: La página de estado DEBE cumplir con diseño adaptable a escritorio y tableta y con los criterios básicos de accesibilidad (contraste adecuado, estructura semántica, navegación por teclado y foco visible).
- **FR-005**: Cada Pull Request dirigido a la rama principal DEBE disparar automáticamente un flujo de integración continua sin intervención manual.
- **FR-006**: El flujo de integración continua DEBE ejecutar, en estricto orden: (1) análisis estático del código, (2) suite de pruebas automatizadas con generación de informe de cobertura y (3) análisis de calidad con evaluación del *quality gate*.
- **FR-007**: El *quality gate* DEBE exigir al menos un 80 % de cobertura en la lógica de negocio nueva o modificada y la ausencia de incidencias bloqueantes de calidad o seguridad definidas por el proyecto.
- **FR-008**: El flujo de integración continua DEBE bloquear la integración (fusión) del Pull Request si falla el análisis estático, si falla cualquier prueba automatizada o si el *quality gate* resulta no aprobado.
- **FR-009**: Al finalizar el flujo de integración continua, el sistema DEBE publicar automáticamente en el Pull Request un comentario en español con: resumen del análisis estático, resumen de pruebas (totales, aprobadas y fallidas), porcentaje de cobertura, estado del *quality gate* y un enlace directo al informe detallado.
- **FR-010**: Cuando un Pull Request reciba nuevas actualizaciones y re-ejecuciones, el sistema DEBE actualizar el comentario automático existente para mantener un único resumen vigente por Pull Request.
- **FR-011**: Si el flujo falla antes de completar el análisis de calidad, el comentario automático DEBE indicar claramente la etapa fallida y el estado bloqueado de las comprobaciones posteriores.
- **FR-012**: La automatización del flujo NO DEBE exponer credenciales, tokens ni secretos en registros públicos ni en los comentarios de los Pull Requests.
- **FR-013**: El repositorio DEBE incluir una prueba automatizada base que verifique el comportamiento de la página de estado tanto en condición operativa como degradada, sirviendo de referencia inicial para la suite de pruebas y cobertura.

### Key Entities

- **Estado del Sistema**: Representación puntual de la salud operativa de la base de la aplicación, compuesta por el estado general (operativo o degradado), el estado de conectividad con el almacenamiento, la marca temporal de comprobación y el identificador del entorno o versión.
- **Ejecución de Verificación de Pull Request**: Registro de una corrida automática asociada a un Pull Request y a un cambio específico, que agrupa el resultado del análisis estático, las métricas de pruebas (totales, aprobadas, fallidas), el porcentaje de cobertura y el veredicto del *quality gate* (aprobado o fallido) junto con su enlace al informe detallado.
- **Comentario de Calidad del Pull Request**: Publicación única y actualizable dentro del Pull Request que sintetiza para el equipo los resultados de la última Ejecución de Verificación.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Cualquier integrante del equipo puede levantar el entorno local completo desde un estado limpio con un único comando y acceder a la página de estado operativa en menos de 5 minutos.
- **SC-002**: La página de estado responde con la confirmación operativa o degradada en menos de 2 segundos y supera una revisión automática de accesibilidad sin errores críticos ni bloqueantes.
- **SC-003**: El 100 % de los Pull Requests abiertos o actualizados hacia la rama principal ejecutan automáticamente las tres etapas de verificación (análisis estático, pruebas con cobertura y *quality gate*) y reciben o actualizan su comentario consolidado en menos de 10 minutos.
- **SC-004**: El 100 % de los Pull Requests que incumplen el análisis estático, fallan una prueba o quedan por debajo del *quality gate* (incluida cobertura inferior al 80 % en lógica nueva) quedan bloqueados para su integración.
- **SC-005**: El 100 % de los comentarios automáticos publicados en Pull Requests incluyen simultáneamente el resumen de pruebas, el porcentaje de cobertura, el estado del *quality gate* y un enlace funcional hacia el informe detallado, sin duplicarse tras múltiples envíos.
- **SC-006**: Un revisor puede identificar si un Pull Request está listo para integrarse y consultar la causa de cualquier fallo directamente desde el comentario automático en menos de 30 segundos, sin abrir registros crudos de ejecución.

## Assumptions

- El equipo trabaja sobre una plataforma de alojamiento de código que soporta Pull Requests, estados de comprobación requeridos y reglas de protección de rama para impedir fusiones cuando una verificación falla.
- Los administradores del repositorio proveerán los secretos y variables de configuración necesarios para autenticar el flujo de integración continua con el servicio de análisis de calidad y la publicación de comentarios en los Pull Requests.
- En esta primera especificación no existen aún módulos funcionales de negocio (autenticación, usuarios, roles, proyectos ni entregables PMBOK), por lo que la página de estado constituye la superficie visible mínima para validar el arranque, la conectividad con el almacenamiento, la accesibilidad base y la cobertura inicial de pruebas.
- **Límites de alcance (fuera de esta especificación)**: El despliegue de entornos efímeros por Pull Request, las pruebas de carga cortas, la recolección de métricas de rendimiento en ejecución (latencia, tasa de errores, peticiones por segundo y memoria) y la inclusión de paneles de monitoreo en el comentario del Pull Request se abordarán en la especificación dedicada de observabilidad (011). La gestión de usuarios, roles, proyectos y fases PMBOK comenzará a partir de la especificación 002.
