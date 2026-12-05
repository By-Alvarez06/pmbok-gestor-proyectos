# Feature Specification: Auditoría de UX y accesibilidad, demo y documentación

**Feature Branch**: `012-ux-accesibilidad-entrega`

**Created**: 2026-12-04

**Status**: Draft

## Clarifications

### Session 2026-12-04

- Q: ¿Cómo se verifica la accesibilidad sin herramientas externas? → A: Una auditoría automática en la suite de pruebas recorre las pantallas de cada rol y comprueba los criterios verificables en el HTML (idioma, un solo `h1`, enlace de salto, etiquetas de formulario, tablas con título y encabezados, imágenes con texto alternativo, controles con nombre, sin manejadores en línea). Lo que exige juicio humano (contraste, orden de foco, lectores de pantalla) se revisa con una lista manual documentada.
- Q: ¿Qué cuentan como «estados de salud» de la demo? → A: Los cuatro del CMI: verde, ámbar, rojo y archivado; los cinco proyectos cubren las cinco fases y los cuatro estados.
- Q: ¿Cómo se levanta la demo «con un comando»? → A: Un comando de consola recrea la base (opcional), carga los datos semilla del sistema y los de demostración, y muestra las credenciales; es idempotente y se niega a ejecutarse en producción salvo confirmación explícita.
- Q: ¿Qué guía de uso se entrega? → A: Una guía breve por rol (Superadmin y Administrador/gerente) con los flujos principales, más documentación de instalación, arquitectura y modelo de datos.

**Input**: User description: "Antes de la entrega final necesitamos garantizar que la aplicación es fácil de usar y accesible: evaluarla con las heurísticas de Nielsen y con WCAG 2.2 nivel AA y corregir lo encontrado (contraste, navegación por teclado, etiquetas, foco visible, mensajes de error y estados vacíos). También necesitamos datos de demostración con un Superadmin, tres gerentes y cinco proyectos en distintas fases y estados de salud, una guía breve de uso para cada rol y la documentación de instalación, arquitectura y modelo de datos."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Auditoría automática de accesibilidad (Priority: P1)

Como equipo, quiero una auditoría automática repetible que recorra las pantallas de cada rol y falle si una regla de accesibilidad verificable se rompe, para que la accesibilidad no se degrade con cada spec.

**Independent Test**: Ejecutar la auditoría sobre la aplicación con datos de demostración no reporta errores críticos; introducir un campo sin etiqueta la hace fallar.

**Acceptance Scenarios**:

1. **Given** las pantallas públicas y las de cada rol con datos, **When** se ejecuta la auditoría, **Then** cada página declara el idioma español, tiene un único `h1` enfocable con el identificador de contenido principal y un enlace para saltar al contenido.
2. **Given** cualquier formulario, **Then** todo campo tiene una etiqueta asociada o nombre accesible y los campos obligatorios lo indican en texto.
3. **Given** cualquier tabla, **Then** tiene título y encabezados de columna con alcance.
4. **Given** botones, enlaces e imágenes, **Then** todos tienen nombre accesible, las imágenes tienen texto alternativo y no hay manejadores de eventos en línea.
5. **Given** que una pantalla incumple una regla, **Then** la auditoría falla indicando la página, la regla y el elemento.

### User Story 2 - Corrección de lo encontrado en la evaluación heurística (Priority: P1)

Como usuario, quiero que la aplicación cumpla las heurísticas de usabilidad de Nielsen y WCAG 2.2 AA en contraste, teclado, foco, mensajes de error y estados vacíos, para usarla sin fricción ni barreras.

**Independent Test**: Cada hallazgo de la evaluación queda registrado con su gravedad y su estado; los hallazgos críticos y altos están corregidos y verificados por prueba o por la lista manual.

**Acceptance Scenarios**:

1. **Given** la evaluación documentada, **Then** cubre las diez heurísticas con hallazgos, gravedad, pantalla afectada y corrección.
2. **Given** un formulario con errores de validación, **When** se envía, **Then** el foco o el anuncio lleva al resumen de errores, cada error está junto a su campo y el texto explica cómo corregirlo.
3. **Given** una lista o tablero sin datos, **Then** muestra un estado vacío que explica por qué está vacío y qué hacer.
4. **Given** navegación solo con teclado, **Then** todos los controles son alcanzables, el foco es visible y el orden es lógico, sin trampas de foco.
5. **Given** texto y componentes de interfaz, **Then** su contraste cumple 4.5:1 (texto) y 3:1 (componentes) según la lista manual.
6. **Given** una acción destructiva, **Then** pide confirmación con diálogo accesible.

### User Story 3 - Datos de demostración y arranque en un comando (Priority: P1)

Como evaluador, quiero levantar la demostración con un comando y encontrar un Superadmin, tres gerentes y cinco proyectos en distintas fases y estados de salud, para ver todos los estados sin preparar datos a mano.

**Independent Test**: Un comando carga la demo; el CMI del portafolio muestra cinco proyectos con salud verde, ámbar, roja y archivada, repartidos por las cinco fases, y repetirlo no duplica nada.

**Acceptance Scenarios**:

1. **Given** una base vacía, **When** se ejecuta el comando de demostración, **Then** existen 1 Superadmin y 3 gerentes activos y 5 proyectos asignados a los gerentes.
2. **Given** la demo cargada, **Then** hay proyectos en Inicio, Planificación, Ejecución, Seguimiento y control y Cierre/archivado, con al menos un proyecto en verde, uno en ámbar, uno en rojo y uno archivado.
3. **Given** la demo cargada, **Then** los proyectos avanzados tienen datos coherentes (plan, tareas, costos, incidentes, solicitudes de cambio, lecciones) para que los cuadros de mando muestren valores reales.
4. **Given** que se ejecuta de nuevo, **Then** no se duplican usuarios ni proyectos.
5. **Given** un entorno de producción, **Then** el comando se niega a ejecutarse sin confirmación explícita.
6. **Given** la demo cargada, **Then** el comando imprime las credenciales de los cuatro usuarios.

### User Story 4 - Documentación de entrega (Priority: P2)

Como evaluador o futuro mantenedor, quiero documentación de instalación, arquitectura, modelo de datos y guías breves de uso por rol, para entender, instalar y operar el sistema sin ayuda.

**Independent Test**: Un lector nuevo sigue el README y levanta la demo; la guía de su rol le permite completar un flujo principal.

**Acceptance Scenarios**:

1. **Given** el README final, **Then** explica requisitos, instalación, demo, pruebas, calidad, CI y observabilidad y enlaza el resto de la documentación.
2. **Given** la documentación de arquitectura, **Then** incluye un diagrama de capas y componentes y el flujo de las fases.
3. **Given** el modelo de datos, **Then** describe las colecciones, sus campos principales y sus relaciones con un diagrama.
4. **Given** las guías por rol, **Then** cada una describe en pasos los flujos principales del Superadmin y del gerente.
5. **Given** la documentación, **Then** sus rutas, comandos y credenciales coinciden con el sistema (verificado por prueba).

### Edge Cases

- Pantallas que solo existen en ciertos estados (proyecto archivado, solicitud pendiente): la auditoría las recorre con datos de la demo.
- Páginas de error (403, 404): también cumplen las reglas.
- Nuevas pantallas añadidas después: la auditoría las detecta si se añaden a su lista, y una prueba falla si una ruta de la aplicación no está cubierta ni excluida expresamente.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: El sistema DEBE incluir una auditoría automática de accesibilidad que recorra las pantallas públicas y las de cada rol y falle ante incumplimientos verificables.
- **FR-002**: La auditoría DEBE comprobar idioma, un único `h1` con `id="contenido-principal"` y `tabindex="-1"`, enlace de salto, etiquetas de campos, título y encabezados de tablas, nombre accesible de botones y enlaces, texto alternativo de imágenes y ausencia de manejadores en línea.
- **FR-003**: Una prueba DEBE fallar si una ruta GET de la aplicación no está cubierta por la auditoría ni excluida con motivo.
- **FR-004**: DEBE existir una evaluación documentada con las diez heurísticas de Nielsen y una lista manual de WCAG 2.2 AA (contraste, foco, teclado, objetivos táctiles, errores), con hallazgos, gravedad y estado.
- **FR-005**: Los hallazgos críticos y altos DEBEN estar corregidos al cierre de la spec.
- **FR-006**: Los formularios con errores DEBEN mostrar un resumen de errores anunciado a lectores de pantalla y mensajes junto a cada campo.
- **FR-007**: Toda lista o tablero sin datos DEBE mostrar un estado vacío explicativo.
- **FR-008**: DEBE existir un comando que cargue datos del sistema y de demostración (1 Superadmin, 3 gerentes, 5 proyectos con fases y salud variadas), idempotente y protegido en producción.
- **FR-009**: La demo DEBE producir salud verde, ámbar, roja y archivada en el CMI del portafolio y valores reales en los cuadros de los proyectos avanzados.
- **FR-010**: DEBE entregarse un README final, documentación de arquitectura con diagrama, modelo de datos con diagrama y una guía breve por rol.
- **FR-011**: Una prueba DEBE verificar que las rutas, comandos y credenciales citados en la documentación existen.

### Key Entities

- **Hallazgo de auditoría**: heurística o criterio, pantalla, gravedad, descripción, corrección y estado.
- **Escenario de demostración**: usuarios y proyectos semilla con sus datos asociados.
- **Regla de accesibilidad**: criterio verificable sobre el HTML de una pantalla.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: La auditoría automática recorre el 100 % de las rutas GET de la aplicación y reporta 0 errores críticos.
- **SC-002**: El 100 % de los hallazgos críticos y altos de la evaluación está corregido.
- **SC-003**: Un evaluador levanta la demo con un solo comando en menos de 2 minutos.
- **SC-004**: La demo muestra al menos 3 estados de salud distintos y las 5 fases en el portafolio.
- **SC-005**: Un lector nuevo completa un flujo principal siguiendo la guía de su rol sin ayuda.

## Assumptions

- La verificación de contraste y de lector de pantalla es manual (lista documentada); lo automático cubre la estructura del HTML.
- Los 3 gerentes demo se distribuyen los 5 proyectos; la contraseña de demostración es configurable.
- La demo usa los servicios del dominio para generar datos coherentes, no inserciones arbitrarias.
