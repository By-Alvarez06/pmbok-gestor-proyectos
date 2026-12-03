# Research & Architectural Decisions: Portafolio de proyectos y motor de fases

**Feature**: `003-portafolio-fases` · **Date**: `2026-12-02`  
**Inputs**: [`specs/003-portafolio-fases/spec.md`](spec.md), [`.specify/memory/constitution.md`](../../.specify/memory/constitution.md), [`plan.md`](../../plan.md)

## ADR-01: Modelo documental en MongoDB (embebido vs. referenciado)

- **Decision**: Mantener una arquitectura híbrida en tres colecciones principales de MongoDB (`mongodb/laravel-mongodb:^5.12`):
  1. `phase_deliverable_templates`: colección maestra independiente para el catálogo configurable por el Superadmin (referenciada por `template_id` desde cada proyecto).
  2. `projects` (extensión compatible hacia atrás del modelo base introducido en `002-usuarios-roles`): referencia a `manager_id` (`users._id`) y embebe dos mapas acotados por proyecto: `deliverable_states` (estado de cumplimiento vigente por `template_id` para fases abiertas) y `closed_phase_snapshots` (instantáneas congeladas de los entregables y decisión al cerrarse cada fase).
  3. `phase_transitions`: colección independiente para solicitudes de paso, aprobaciones, rechazos y retrocesos excepcionales, referenciada por `project_id` (`projects._id`), `requested_by` y `reviewed_by` (`users._id`).
- **Rationale**:
  - Embeber `deliverable_states` y `closed_phase_snapshots` dentro de `projects` garantiza lecturas atómicas en una sola consulta al abrir la ficha de proyecto (`phaseReadiness`) y protege el historial histórico: cuando el Superadmin edita el catálogo en `phase_deliverable_templates`, las fases ya aprobadas leen su instantánea congelada en `closed_phase_snapshots` sin reabrir ni alterar el pasado, mientras las fases abiertas evalúan dinámicamente los entregables obligatorios activos del catálogo.
  - Separar `phase_transitions` evita crecimiento ilimitado de documentos de proyecto con muchos rechazos o auditorías, habilita índices directos para listar solicitudes pendientes del portafolio y permite aplicar bloqueo de inmutabilidad (`LogicException` cuando `status !== 'pendiente'`).
- **Alternatives considered**:
  - *Embeber `phase_transitions` en `projects`*: descartado porque dificulta consultas globales de solicitudes pendientes y mezcla un historial inmutable de auditoría de decisiones con datos mutables del proyecto.
  - *Clonar todas las plantillas de todas las fases en una colección aparte `project_deliverables` al crear cada proyecto*: descartado porque ante cambios futuros del catálogo de una fase aún abierta obligaría a sincronizaciones masivas en cascada por cada proyecto activo.

## ADR-02: Enums PHP 8.4 para el ciclo de vida y los 8 dominios PMBOK 7

- **Decision**: Modelar en `app/Enums/` cinco *backed enums* estrictos (`string`):
  - `ProjectPhase`: `inicio` (`Inicio`), `planificacion` (`Planificación`), `ejecucion` (`Ejecución`), `seguimiento_control` (`Seguimiento y control`), `cierre` (`Cierre`), con helpers `order(): int`, `next(): ?self`, `previous(): ?self`, `label(): string` y `values(): array`.
  - `PerformanceDomain`: los 8 dominios oficiales de la 7.ª edición del PMBOK (`interesados`, `equipo`, `enfoque_desarrollo`, `planificacion`, `trabajo_proyecto`, `entrega`, `medicion`, `incertidumbre`) con etiquetas en español y agrupación ordenada.
  - `ProjectStatus`: `activo` (`Activo`) y `archivado` (`Archivado`).
  - `PhaseTransitionStatus`: `pendiente` (`Pendiente`), `aprobada` (`Aprobada`), `rechazada` (`Rechazada`).
  - `PhaseTransitionType`: `avance` (`Avance de fase`), `cierre_final` (`Cierre del proyecto`), `retroceso` (`Retroceso excepcional`).
- **Rationale**: Centraliza las reglas de secuencia (`Inicio → Planificación → Ejecución → Seguimiento y control → Cierre`) en código tipado y verificable por Larastan nivel 6, eliminando cadenas mágicas en controladores, vistas y políticas.
- **Alternatives considered**:
  - *Almacenar el orden de fases únicamente en base de datos*: descartado porque el flujo de las 5 fases PMBOK es fijo por Constitución (Principio I) y reutilizado directamente por las specs `004` a `009`.

## ADR-03: Motor genérico de fases (`PhaseEngineService`) reutilizable por `004`–`009`

- **Decision**: Encapsular la evaluación de requisitos y las transiciones en `app/Services/PhaseEngineService.php` junto con un objeto de valor inmutable `app/Support/PhaseReadiness.php` (fases completadas/actual/pendientes, total obligatorio, completados, pendientes por nombre y dominio PMBOK 7, solicitud activa y bloqueos).
- **Rationale**: Desacopla la verificación genérica ("todos los entregables obligatorios activos de la fase actual están completados y no hay solicitud pendiente ni proyecto archivado") del origen concreto del cumplimiento. En `003`, el gerente marca entregables manualmente con evidencia textual; en `004`–`009`, servicios especializados (acta de constitución, matriz de interesados, líneas base, Kanban, EVM, informe de cierre) invocarán el mismo contrato para actualizar el estado del entregable en `deliverable_states` sin reescribir la máquina de estados.
- **Alternatives considered**:
  - *Validar transición directamente en `ProjectAccessController` o en hooks Eloquent*: descartado porque incumpliría Controllers delgados (Principio VII) y acoplaría el flujo de fases a peticiones HTTP en lugar de hacerlo testable unitariamente.

## ADR-04: Gobernanza de aprobación y compatibilidad total con `002-usuarios-roles`

- **Decision**: Conservar íntegramente las rutas y pruebas existentes de `002` (`GET /proyectos`, `GET /proyectos/{project}`, `PUT /proyectos/{project}` con `UpdateProjectSummaryRequest` para el resumen operativo por el gerente asignado) y ampliar `ProjectPolicy` y los controladores de forma aditiva:
  - El **Superadmin** gestiona el portafolio (`/admin/proyectos/*`: creación, edición maestra, reasignación de gerente), administra el catálogo (`/admin/entregables/*`), consulta todos los proyectos en modo lectura operativa, aprueba/rechaza solicitudes de paso de fase y autoriza retrocesos excepcionales a la fase inmediatamente anterior con justificación obligatoria.
  - El **Administrador** solo ve y gestiona sus proyectos asignados (`/proyectos`, `/proyectos/{project}`), marca/desmarca entregables de la fase abierta cuando no existe solicitud pendiente ni proyecto archivado, y solicita el paso consecutivo de fase. Nunca puede crear proyectos, editar catálogo ni aprobar/rechazar/retroceder fases.
  - Todo `Project::factory()->create()` en pruebas heredadas de `002` mantiene valores por defecto compatibles (`current_phase = 'inicio'`, `status = 'activo'`, `deliverable_states = []`, `closed_phase_snapshots = []`).
- **Rationale**: Evita regresiones en la suite existente de `002` (`40` pruebas en verde) mientras separa con nitidez las acciones de gobernanza PMO (`/admin/*`) de la gestión aislada por proyecto (`/proyectos/*`).
- **Alternatives considered**:
  - *Mover todas las acciones del proyecto bajo `/admin/proyectos`*: descartado porque rompería la separación de roles y rutas probadas en `ProjectIsolationTest`.

## ADR-05: Interfaz guiada por fases, accesibilidad WCAG 2.2 AA y componentes compartidos

- **Decision**: Crear el parcial Blade reutilizable `resources/views/projects/partials/phase-stepper.blade.php` usando una lista ordenada semántica `<ol>` con `aria-current="step"`, iconos/texto explícito de estado (*Completada*, *Actual*, *Pendiente*, *Archivado*) sin depender únicamente del color, contraste alto sobre paleta `slate`/`emerald`/`amber`/`rose`/`blue`, tablas accesibles (`<caption>` + `<th scope="col">`) y confirmación mediante `<dialog>` nativo (`resources/js/app.js` existente) antes de acciones destructivas o formales (rechazar paso de fase, ejecutar retroceso excepcional, desactivar entregable del catálogo).
- **Rationale**: Cumple la Constitución (Principio VI) y las reglas de `modern-web-guidance` consultadas en `002`, sin agregar dependencias frontend externas.
- **Alternatives considered**:
  - *Usar pestañas o librerías JS externas para el stepper y modales*: descartado porque añade peso innecesario y complejiza la accesibilidad de teclado frente a HTML semántico nativo + `<dialog>`.
