# Feature Specification: Observabilidad en CI/CD y producción

**Feature Branch**: `011-observabilidad`

**Created**: 2026-12-04

**Status**: Draft

## Clarifications

### Session 2026-12-04

- Q: ¿Quién puede leer las métricas de la aplicación? → A: Solo el sistema de monitoreo con un token de acceso configurable; sin token configurado el punto de métricas no existe (404). No se exponen datos de negocio ni de usuarios.
- Q: ¿Cómo se entiende «entorno temporal por PR»? → A: El pipeline levanta la aplicación y sus dependencias en un entorno efímero del propio ejecutor de CI, lo mide y lo destruye al terminar; no se publica ningún entorno accesible desde internet.
- Q: ¿Captura o enlace del panel? → A: El comentario del PR incluye el enlace al panel de producción (si está configurado) y adjunta el panel versionado y el resumen de métricas del PR como artefacto descargable.
- Q: ¿Cómo se generan las alertas en producción? → A: Reglas versionadas evaluadas por el sistema de monitoreo (tasa de errores y latencia p95 sobre umbrales); el panel las muestra. El envío a canales externos (correo, chat) queda configurable fuera de esta spec.

**Input**: User description: "Como equipo necesitamos ver el comportamiento en ejecución de la aplicación en cada Pull Request y en producción. En cada PR se despliega un entorno temporal, se ejecuta una prueba de carga corta y se recogen métricas de latencia (p95), tasa de errores, peticiones por segundo y consumo de memoria. El comentario automático del PR se amplía con esas métricas y con un enlace o captura del panel de monitoreo. En producción, el panel de monitoreo está siempre disponible y se generan alertas cuando la tasa de errores o la latencia superan los umbrales definidos."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - La aplicación expone sus métricas (Priority: P1)

Como equipo de operación, quiero que la aplicación publique métricas de su comportamiento (peticiones, latencia, errores, memoria, disponibilidad de la base de datos) en un formato estándar de monitoreo, para que un sistema de monitoreo las recoja sin tocar el código.

**Independent Test**: Tras generar tráfico, una petición autenticada con el token al punto de métricas devuelve contadores de peticiones por método y clase de estado, un histograma de latencia y la memoria; sin token o con token incorrecto recibe `401`; sin token configurado recibe `404`.

**Acceptance Scenarios**:

1. **Given** un token configurado, **When** el monitoreo lo presenta, **Then** recibe las métricas en texto de Prometheus con ayuda y tipo de cada una.
2. **Given** peticiones exitosas y con error, **When** se leen las métricas, **Then** los contadores distinguen las clases `2xx`, `3xx`, `4xx` y `5xx`.
3. **Given** peticiones con distinta duración, **When** se leen las métricas, **Then** el histograma de latencia permite calcular el percentil 95.
4. **Given** la base de datos caída, **When** se leen las métricas, **Then** la métrica de disponibilidad la muestra como no disponible sin fallar el punto de métricas.
5. **Given** que la petición es al propio punto de métricas o a la comprobación de salud, **Then** no distorsiona las métricas de uso.

### User Story 2 - Monitoreo con panel y alertas (Priority: P1)

Como equipo, quiero un sistema de monitoreo y un panel versionado que muestren latencia p95, tasa de errores, peticiones por segundo y memoria, y reglas de alerta cuando la tasa de errores o la latencia superan los umbrales, para detectar degradaciones en producción.

**Independent Test**: Levantar el perfil de monitoreo muestra el panel con los cuatro indicadores ya provisionado; las reglas de alerta existen con sus umbrales y se validan automáticamente.

**Acceptance Scenarios**:

1. **Given** el perfil de monitoreo levantado, **When** se abre el panel, **Then** ya existen la fuente de datos y el panel con latencia p95, tasa de errores, peticiones por segundo y memoria, sin pasos manuales.
2. **Given** una tasa de errores superior al umbral durante varios minutos, **When** se evalúan las reglas, **Then** se activa la alerta de errores con su gravedad y descripción en español.
3. **Given** una latencia p95 superior al umbral, **Then** se activa la alerta de latencia.
4. **Given** la aplicación caída, **Then** se activa la alerta de indisponibilidad.
5. **Given** cambios en el panel o en las reglas, **Then** están versionados en el repositorio y su estructura se valida en las pruebas.

### User Story 3 - Métricas del PR en el comentario automático (Priority: P1)

Como revisor de un Pull Request, quiero ver en el comentario automático la latencia p95, la tasa de errores, las peticiones por segundo y la memoria medidas en un entorno temporal con una prueba de carga corta, para detectar regresiones de rendimiento antes de fusionar.

**Independent Test**: El pipeline de un PR levanta la aplicación, ejecuta la prueba de carga, recoge las métricas y el comentario muestra una fila de observabilidad con los cuatro valores y el estado frente a los umbrales; si la medición falla, el comentario lo indica sin romper el resto.

**Acceptance Scenarios**:

1. **Given** un PR con las etapas de calidad aprobadas, **When** termina la medición, **Then** el comentario añade una sección con p95, tasa de errores, peticiones por segundo, memoria y el resultado frente a los umbrales.
2. **Given** una tasa de errores o latencia sobre el umbral, **Then** el comentario lo marca como fallido con el valor y el umbral.
3. **Given** que la medición no pudo ejecutarse, **Then** el comentario muestra «No disponible» con el motivo, sin ocultar las demás etapas.
4. **Given** un enlace al panel de producción configurado, **Then** el comentario lo incluye; si no, indica dónde descargar el resumen y el panel como artefacto.
5. **Given** valores de métricas con formato inesperado, **Then** el comentario los sanea y no rompe.

### User Story 4 - Prueba de carga corta y reproducible (Priority: P2)

Como equipo, quiero una prueba de carga corta, con parámetros fijos y ejecutable en local con un comando, para comparar mediciones entre PR de forma justa.

**Independent Test**: Un comando local arranca el perfil de monitoreo, lanza la carga y muestra el resumen de métricas.

**Acceptance Scenarios**:

1. **Given** el entorno levantado, **When** se ejecuta la prueba, **Then** genera peticiones a rutas públicas durante una duración y concurrencia fijas y termina con un resumen.
2. **Given** parámetros por variables, **Then** se pueden ajustar la duración y la concurrencia.

### Edge Cases

- Prometheus sin datos aún: el resumen indica «Sin datos» y no cuenta como fallo de umbral.
- Dos peticiones simultáneas actualizando métricas: no se pierden incrementos ni se corrompe el almacenamiento.
- Etiquetas de ruta con identificadores: se normalizan a la plantilla de la ruta para no multiplicar series.
- El almacén de métricas no escribible: la aplicación sigue respondiendo.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: La aplicación DEBE exponer un punto de métricas en formato de texto de Prometheus, protegido por token de portador configurable; sin token configurado NO DEBE existir (404).
- **FR-002**: DEBE medir peticiones por método y clase de estado, un histograma de duración por plantilla de ruta, la memoria usada y la disponibilidad de la base de datos.
- **FR-003**: El registro de métricas NO DEBE degradar ni romper una petición si el almacén falla, y DEBE ser seguro con peticiones concurrentes.
- **FR-004**: Las etiquetas DEBEN usar la plantilla de ruta (no la URL con identificadores) y DEBEN excluir el punto de métricas y la comprobación de salud.
- **FR-005**: El repositorio DEBE incluir un perfil de monitoreo (Prometheus y Grafana) con fuente de datos y panel provisionados, y reglas de alerta versionadas.
- **FR-006**: El panel DEBE mostrar latencia p95, tasa de errores, peticiones por segundo y memoria.
- **FR-007**: Las reglas DEBEN alertar por tasa de errores > 5 % durante 5 minutos, latencia p95 > 1 segundo durante 5 minutos y aplicación no disponible durante 1 minuto, con descripciones en español.
- **FR-008**: En cada PR el pipeline DEBE levantar un entorno temporal, ejecutar una prueba de carga corta, recoger p95, tasa de errores, peticiones por segundo y memoria, y destruir el entorno.
- **FR-009**: El comentario automático del PR DEBE incluir esas métricas, su resultado frente a los umbrales y el enlace o el artefacto del panel; DEBE seguir funcionando si la medición falla.
- **FR-010**: Los umbrales DEBEN ser configurables en un único lugar versionado y usados por las reglas, el comentario y la prueba.
- **FR-011**: La prueba de carga DEBE ser reproducible, con parámetros por defecto fijos y ajustables por variables.
- **FR-012**: La documentación DEBE explicar cómo levantar el monitoreo, leer el panel, ajustar umbrales y desplegarlo en producción.
- **FR-013**: El punto de métricas NO DEBE exponer datos de usuarios ni de proyectos.

### Key Entities

- **Métrica de aplicación**: contador, histograma o medidor con nombre, ayuda, tipo y etiquetas.
- **Registro de métricas**: almacén compartido entre procesos con actualización atómica.
- **Regla de alerta**: condición, duración, gravedad y descripción.
- **Resumen de medición del PR**: p95, tasa de errores, peticiones por segundo, memoria, umbrales y veredicto.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: El comentario de cada PR con etapas aprobadas incluye los cuatro valores en el 100 % de las ejecuciones donde la medición termina.
- **SC-002**: Un revisor identifica si el PR degrada el rendimiento en menos de 30 segundos desde el comentario.
- **SC-003**: Levantar el monitoreo local con el panel visible requiere un solo comando y ningún paso manual.
- **SC-004**: El registro de métricas añade menos de 5 ms de media por petición.
- **SC-005**: Una tasa de errores superior al umbral activa la alerta en menos de 6 minutos.
- **SC-006**: Ninguna petición falla por un error del registro de métricas.

## Assumptions

- Prometheus y Grafana se ejecutan como contenedores; la medición del PR usa el ejecutor de CI sin exponer nada públicamente.
- El envío de alertas a canales externos (correo, chat) se configura al desplegar y queda fuera de esta spec.
- Los umbrales por defecto son: tasa de errores 5 %, latencia p95 1 s, memoria informativa (sin umbral que falle el PR).
- El hospedaje de producción lo define el equipo; se entrega la configuración de monitoreo lista para añadirse a cualquier despliegue con Docker.
