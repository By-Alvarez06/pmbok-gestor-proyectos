<!--
Sync Impact Report:
- Version change: template (unversioned) -> 1.0.0 (initial ratification)
- Modified principles: N/A (initial creation: Principles I through VIII established)
- Added sections:
  - Principios Fundamentales (I–VIII)
  - Restricciones Técnicas y Uso de Skills
  - Flujo de Trabajo y Definición de Terminado (DoD)
  - Gobernanza
- Templates requiring updates:
  - .specify/templates/tasks-template.md (✅ updated — aligned mandatory Test-First discipline per Principle IV)
  - .specify/templates/plan-template.md (✅ aligned — Constitution Check delegates gates to this constitution)
  - .specify/templates/spec-template.md (✅ aligned — technology-agnostic requirements and testable user stories)
  - CLAUDE.md (✅ updated — project status reflects Spec Kit initialization and constitution v1.0.0)
- Follow-up TODOs: None
-->

# Constitución de Gestor de proyectos de software PMBOK

## Principios Fundamentales

### I. Marco PMBOK 7.ª Edición y Flujo Estricto por Fases

Todo entregable y flujo funcional DEBE adherirse exclusivamente a la **7.ª edición del PMBOK** (12 principios, 8 dominios de desempeño: Interesados, Equipo, Enfoque de desarrollo y ciclo de vida, Planificación, Trabajo del proyecto, Entrega, Medición e Incertidumbre; modelos, métodos, artefactos y *tailoring*). NO DEBE estructurarse el sistema ni los entregables según los 49 procesos ni las 10 áreas de conocimiento de la 6.ª edición, salvo petición expresa del usuario. El ciclo de vida de cada proyecto DEBE avanzar estrictamente en orden: `Inicio → Planificación → Ejecución → Seguimiento y control → Cierre`. Cada entregable DEBE vincularse explícitamente a uno o más de los 8 dominios de desempeño. El sistema NO DEBE permitir avanzar de fase sin completar todos los entregables obligatorios de la fase actual ni sin una aprobación registrada (fecha, responsable y comentario), ni retroceder o saltar fases sin registro formal.

*Justificación:* Garantizar el rigor académico (UTPL) y la gobernanza estricta de proyectos de software conforme al estándar vigente del PMI.

### II. Aislamiento por Proyecto y Mínimo Privilegio

El acceso al sistema DEBE regirse por dos roles estrictamente delimitados: **Superadmin** (líder de la PMO), quien administra usuarios y roles, crea proyectos, asigna gerentes, configura catálogos/umbrales y consulta todo el portafolio y los proyectos en modo lectura; y **Administrador** (gerente de proyecto), quien gestiona de forma completa e independiente únicamente los proyectos que tiene asignados y sus cuadros de mando. Un Administrador NO DEBE ver, consultar ni modificar proyectos asignados a otros gerentes. Toda consulta y acción sobre proyectos o sus artefactos DEBE autorizarse explícitamente mediante *Policies* o *Gates* por proyecto y DEBE quedar cubierta por tests automatizados de aislamiento.

*Justificación:* Prevenir fugas de información o modificaciones cruzadas entre gerentes dentro de un entorno multi-proyecto.

### III. Trazabilidad, Auditoría e Inmutabilidad de Líneas Base

Toda acción relevante del sistema (inicios de sesión, altas/bajas/cambios de rol de usuarios, cambios en proyectos, aprobaciones de fase, aprobaciones de actas o entregables, y solicitudes de cambio) DEBE registrarse en una bitácora de auditoría inmutable con quién, qué, cuándo, valor anterior y valor nuevo, consultable y filtrable por el Superadmin. Una vez aprobada la fase de Planificación, las líneas base de alcance, cronograma y costo DEBEN quedar congeladas y NO DEBEN editarse directamente; cualquier modificación posterior DEBE tramitarse mediante una solicitud de cambio con análisis de impacto y aprobación registrada, generando una nueva versión de la línea base y conservando el historial. Al aprobarse el Cierre, el proyecto DEBE pasar a modo de solo lectura.

*Justificación:* Asegurar integridad histórica, rendición de cuentas y control formal de cambios frente a las líneas base.

### IV. Desarrollo Guiado por Pruebas (Test-First) y Rigor en Métricas

El desarrollo DEBE seguir disciplina *Test-First* (TDD): los tests unitarios y de integración (Pest o PHPUnit) DEBEN escribirse antes de la implementación y verificarse fallando antes de implementar la solución. La cobertura de pruebas DEBE ser mayor o igual al **80 %** en la lógica de negocio (*Services*) y en las reglas de autorización (*Policies*). Todos los cálculos de Valor Ganado (`PV`, `EV`, `AC`, `CV`, `SV`, `CPI`, `SPI`, `EAC`, `ETC`, `VAC`) y los KPIs del Cuadro de Mando Integral (CMI) DEBEN validarse con tests sobre casos numéricos conocidos y verificables.

*Justificación:* Prevenir regresiones en reglas críticas de autorización, transiciones de fase y fórmulas financieras o de desempeño.

### V. Calidad Continua y Observabilidad en CI/CD

Cada *Pull Request* (PR) DEBE ejecutar en GitHub Actions, en orden: (1) build y análisis estático (Laravel Pint y PHPStan/Larastan), (2) suite de tests con informe de cobertura, (3) análisis de SonarQube con *Quality Gate* bloqueante si falla, y (4) cuando corresponda al alcance (spec 011 en adelante), despliegue en entorno efímero con prueba de carga corta y recolección de métricas con Prometheus y panel de Grafana. Cada PR DEBE recibir un comentario automático con el resumen de tests, cobertura, estado del *Quality Gate* con enlace y, tras la spec 011, métricas de latencia (`p95`), tasa de errores, peticiones por segundo, memoria y enlace o captura del panel de Grafana. En `main`, el despliegue DEBE mantener paneles y alertas básicas en producción.

*Justificación:* Detectar defectos, vulnerabilidades y degradaciones de rendimiento antes de integrar cambios.

### VI. Usabilidad, Accesibilidad y Navegación Guiada por Fases

La interfaz DEBE cumplir las 10 heurísticas de Nielsen y el estándar **WCAG 2.2 nivel AA** (contraste, navegación por teclado, etiquetas en formularios y foco visible), estar completamente en **español** y ser *responsive* (escritorio y tableta como mínimo). La interfaz DEBE mostrar en todo momento un indicador de progreso del ciclo de vida que señale la fase actual y qué entregables o aprobaciones faltan para avanzar, ofrecer validaciones en línea, mensajes de error claros, confirmación antes de acciones destructivas y estados vacíos explicativos. Antes de escribir o modificar vistas HTML, estilos CSS o JavaScript del lado del cliente, DEBE consultarse la skill `modern-web-guidance`.

*Justificación:* Asegurar una experiencia guiada, comprensible y accesible para líderes de PMO, gerentes y evaluadores.

### VII. Arquitectura MVC Simple en Laravel y Persistencia en MongoDB

La aplicación DEBE construirse con **Laravel** (última versión estable) siguiendo una arquitectura MVC simple: *Controllers* delgados, *Policies* para la autorización por proyecto, *Form Requests* para la validación, *Services* para la lógica de negocio (cálculos de EVM, KPIs, motor de fases y auditoría), y vistas **Blade** con **Tailwind CSS** y una librería de gráficos en JavaScript para los CMI. La persistencia DEBE utilizar **MongoDB** mediante el paquete oficial `mongodb/laravel-mongodb`, documentando explícitamente en `data-model.md` qué subdocumentos se embeben, qué se referencia y qué índices se crean. El entorno local DEBE ser reproducible con **Docker Compose**. NO DEBEN añadirse dependencias externas ni capas arquitectónicas adicionales sin justificación explícita en el `plan.md` de la spec correspondiente.

*Justificación:* Mantener el sistema simple, mantenible y alineado al stack definido sin sobreingeniería.

### VIII. Especificaciones Pequeñas y Entrega Incremental

El producto DEBE desarrollarse mediante *Spec-Driven Development* (SDD) dividido en especificaciones pequeñas e independientes, recorriendo sin saltar pasos el ciclo `specify → clarify → plan → [checklist] → tasks → analyze → implement`. Cada especificación DEBE producir un incremento utilizable y demostrable con datos semilla, y finalizar con un *Pull Request* que cumpla la Definición de Terminado (DoD).

*Justificación:* Reducir riesgo técnico, mantener trazabilidad entre requisitos y código y entregar valor verificable desde el MVP.

## Restricciones Técnicas y Uso de Skills

- **Stack obligatorio:** PHP / Laravel (MVC), Blade, Tailwind CSS, librería JS de gráficos para los CMI, MongoDB (`mongodb/laravel-mongodb`), Pest o PHPUnit, Laravel Pint, Larastan/PHPStan, Docker Compose, GitHub Actions, SonarQube, Prometheus y Grafana.
- **Uso de skills del proyecto:**
  - `pmbok-project-management`: DEBE consultarse en `/speckit.specify` y `/speckit.clarify` (especialmente specs `004` a `010`) para validar entregables, terminología y dominios de la 7.ª edición.
  - `senior-architect`: DEBE consultarse en `/speckit.plan` (especialmente specs `001`, `003`, `008` y `011`) para decisiones de arquitectura, ADRs y diseño documental/índices en MongoDB.
  - `modern-web-guidance`: DEBE consultarse antes de implementar vistas, formularios, tablas, diálogos, accesibilidad y rendimiento web en cualquier spec con UI y en la auditoría `012`.
  - Los directorios bajo `.claude/skills/` y el archivo `skills-lock.json` NO DEBEN editarse manualmente; cualquier actualización DEBE realizarse mediante el CLI `skills`.
- **Datos de demostración y exportación:** Los CMI completos DEBEN soportar exportación a PDF y Excel con fidelidad respecto a los datos mostrados en pantalla, y el sistema DEBE contar con *seeders* reproducibles (al menos 1 Superadmin, 3 gerentes y 5 proyectos en distintas fases y estados de salud).

## Flujo de Trabajo y Definición de Terminado (DoD)

1. **Separación Qué vs. Cómo:** `spec.md` describe únicamente el qué y el por qué (actores, historias independientes, criterios de aceptación, casos borde), sin mencionar tecnologías ni implementación; todas las marcas `[NEEDS CLARIFICATION]` DEBEN resolverse en `clarify` antes de planificar.
2. **Diseño Técnico Trazable:** `plan.md` y sus artefactos (`research.md`, `data-model.md`, `contracts/`, `quickstart.md`) definen el cómo, superan el *Constitution Check* y justifican cualquier excepción en *Complexity Tracking*.
3. **Tareas Ordenadas y Consistencia:** `tasks.md` agrupa tareas por historia de usuario con las tareas de test antes de las de implementación; `analyze` DEBE ejecutarse antes de implementar y no DEBE haber inconsistencias críticas abiertas.
4. **Definición de Terminado (DoD) por spec:**
   - Todos los criterios de aceptación cubiertos por tests que pasan en local y en CI.
   - Cobertura ≥ 80 % en *Services* y *Policies* nuevos o modificados.
   - Análisis estático (Pint y Larastan/PHPStan) sin errores y *Quality Gate* de SonarQube en verde.
   - Comentario automático del pipeline publicado en el PR (incluyendo métricas de Prometheus/Grafana desde la spec 011).
   - Sin regresiones de accesibilidad (WCAG 2.2 AA) ni ruptura de la interfaz en español.
   - `CLAUDE.md` o `README.md` actualizados cuando cambie la estructura, comandos o entregables relevantes.

## Gobernanza

- **Supremacía:** Esta Constitución prevalece sobre cualquier otro documento de diseño, plantilla o práctica ad-hoc del repositorio. Todo `plan.md` DEBE incluir un *Constitution Check* explícito y cada revisión de PR DEBE verificar el cumplimiento de los principios I–VIII.
- **Enmiendas:** Toda modificación a esta Constitución DEBE realizarse mediante *Pull Request* documentando la motivación, el impacto sobre specs y plantillas existentes (`plan-template.md`, `spec-template.md`, `tasks-template.md`, `CLAUDE.md`) y actualizando el *Sync Impact Report*.
- **Versionado semántico (`MAJOR.MINOR.PATCH`):**
  - `MAJOR`: cambios incompatibles hacia atrás, eliminación o redefinición sustancial de principios.
  - `MINOR`: incorporación de un nuevo principio o sección, o ampliación material de reglas existentes.
  - `PATCH`: aclaraciones de redacción, correcciones tipográficas o refinamientos no semánticos.
- **Guía de ejecución en tiempo de desarrollo:** Consultar [CLAUDE.md](../../CLAUDE.md) para el estado actual del proyecto, marco PMBOK y referencia de skills, y [plan.md](../../plan.md) para el roadmap detallado de especificaciones (001–012).

**Versión**: 1.0.0 | **Ratificada**: 2026-12-02 | **Última enmienda**: 2026-12-02
