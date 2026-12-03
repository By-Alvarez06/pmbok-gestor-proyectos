# Research: Fase de Inicio

**Feature**: `004-fase-inicio` · **Fecha**: 2026-12-03

No quedaron marcas `NEEDS CLARIFICATION` en el contexto técnico: el stack lo fija la constitución y las 6 aclaraciones de `spec.md` cerraron las dudas funcionales. Este documento registra las decisiones de diseño y su porqué.

---

## R1. Dónde guardar el acta de constitución

- **Decision**: Colección propia `project_charters`, un documento por proyecto (`project_id` único), con el historial de decisiones del sponsor embebido (`decisions`).
- **Rationale**: El acta tiene ciclo de vida propio (estados, versión, decisiones) y se lee solo en su pantalla y en el panel PMO. Separarla mantiene ligero el documento `projects`, que se lee en cada listado del portafolio, y permite un índice por `status` para contar las actas pendientes (FR-015). Las decisiones son pocas por acta y siempre se leen con ella, por eso se embeben.
- **Alternatives considered**: Embeber el acta en `projects` (rechazado: engorda cada lectura del portafolio y complica el bloqueo optimista por versión); colección aparte para decisiones (rechazado: nunca se consultan sin el acta).

## R2. Dónde guardar los interesados

- **Decision**: Colección `stakeholders` referenciada por `project_id`. El cuadrante de la matriz **no se almacena**: se deriva de `power` + `interest`.
- **Rationale**: Los interesados se crean, editan y borran uno a uno y crecen durante todo el proyecto (siguen editables tras `Inicio`, FR-010). Derivar el cuadrante evita datos inconsistentes; con dos niveles es una tabla de 4 casos.
- **Alternatives considered**: Embeber la lista en `projects` o en el acta (rechazado: actualizaciones concurrentes de un array y crecimiento no acotado); guardar el cuadrante (rechazado: dato derivado).

## R3. Conexión con el motor de fases (entregables gestionados)

- **Decision**: Añadir a `PhaseEngineService` un método público `syncManagedDeliverable(Project, string $templateCode, bool $completed, ?User $actor, string $source)` y una lista de códigos gestionados por el sistema (`ini-acta-constitucion`, `ini-registro-interesados`, `ini-aprobacion-sponsor`). `toggleDeliverable()` rechaza esos códigos con un `DomainException` en español (FR-018). La escritura de `deliverable_states` se extrae a un método privado compartido por ambos caminos.
- **Rationale**: Es el punto de extensión que pide `CLAUDE.md` ("no dupliques la máquina de estados"). La lista de códigos es un mapa constante; las specs `006`–`009` añadirán los suyos sin otra infraestructura.
- **Alternatives considered**: Que los servicios de Inicio escriban `deliverable_states` directamente (rechazado: duplica reglas del motor y salta su auditoría); eventos de dominio y listeners (rechazado: indirección sin necesidad para 3 llamadas síncronas).

## R4. Instantánea de Inicio al aprobar el paso de fase (FR-020)

- **Decision**: Interfaz `App\Contracts\PhaseSnapshotContributor` (`phase(): ProjectPhase`, `snapshot(Project): array`). `PhaseEngineService` recibe los contribuyentes por inyección (`tagged` en `AppServiceProvider`) y, en `approveTransition()`, guarda su resultado en `closed_phase_snapshots.{fase}.artifacts`. En esta spec hay un único contribuyente: `InitiationSnapshot` (acta + interesados).
- **Rationale**: La aprobación vive en el motor; la instantánea debe tomarse en el mismo momento. Las specs `006` (líneas base) y `009` (informe final) necesitarán lo mismo, por eso se justifica una interfaz de un método (excepción registrada en *Complexity Tracking*).
- **Alternatives considered**: Llamar a un servicio de Inicio desde el controlador tras aprobar (rechazado: si falla entre ambas escrituras la instantánea queda incompleta y el orden depende del controlador); codificar Inicio dentro de `PhaseEngineService` (rechazado: el motor pasaría a conocer cada fase).

## R5. Copia del presupuesto y las fechas al proyecto (FR-013)

- **Decision**: Añadir `planned_end_date` (nullable) a `projects`. Al aprobarse el acta, `ProjectCharterService` copia `preliminary_budget`, `preliminary_start_date` y `preliminary_end_date` a `planned_budget`, `planned_start_date` y `planned_end_date`, y registra `project.preliminary_data_synced` con valores anterior y nuevo. Anular la aprobación no revierte.
- **Rationale**: Una sola fuente de verdad para `005` y `006`. El formulario PMO de la `003` no se cambia; `ProjectPortfolioService::update()` solo escribe los campos que recibe, así que no borra `planned_end_date`.
- **Alternatives considered**: Leer siempre del acta en `005`/`006` (rechazado por la aclaración del usuario).

## R6. Edición concurrente del acta y decisión del sponsor

- **Decision**: Campo entero `version` en `project_charters`. Cada guardado y cada decisión envían la versión que el usuario tenía en pantalla y se aplican con una actualización condicional (`where('version', $v)` + `$inc`), atómica en MongoDB. Si no coincide, `DomainException`: "El acta cambió mientras la revisabas; vuelve a cargarla".
- **Rationale**: Cubre el caso borde "acta modificada mientras se decide" sin transacciones multi-documento.
- **Alternatives considered**: Bloqueo pesimista (rechazado: MongoDB no lo ofrece de forma simple y no hace falta); "el último gana" (rechazado: el sponsor aprobaría un texto que no vio).

## R7. Bloqueo por solicitud de paso pendiente (FR-019)

- **Decision**: Hacer público `PhaseEngineService::hasPendingTransition()` y consultarlo en cada escritura de acta, decisión e interesados.
- **Riesgo conocido**: La `003` no impide crear dos solicitudes pendientes a la vez (comprobación y creación no atómicas, sin índice único). Si ocurre, el bloqueo no se libera hasta que la PMO rechace la duplicada. **Recomendación**: corregirlo en un PR pequeño previo (índice único parcial sobre `project_id` cuando `status = pendiente`). No forma parte del alcance de esta spec.

## R8. Recalcular proyectos existentes al desplegar

- **Decision**: Migración de datos `2026_12_04_000010_recalculate_initiation_deliverables` que, para cada proyecto `activo` en `inicio`, llama a `InitiationDeliverableSync::recalculate($project, actor: null)`. Es idempotente y deja auditoría con actor nulo y `source = 'migracion_004'`.
- **Rationale**: El despliegue ya ejecuta `php artisan migrate`; no hace falta un paso manual. La migración no toca proyectos fuera de `Inicio`.
- **Alternatives considered**: Comando artisan manual (rechazado: depende de que alguien lo recuerde); recalcular al abrir cada proyecto (rechazado: un proyecto podría pedir el paso sin abrirse antes).

## R9. Autorización

- **Decision**: Ampliar `ProjectPolicy` con `editCharter` (gerente asignado, proyecto activo, fase `inicio`), `recordSponsorDecision` (Superadmin activo, proyecto activo, fase `inicio`) y reutilizar `manage` (interesados) y `view` (consulta). Los Form Requests autorizan con estas habilidades, como en la `003`. Se añaden `project_charter` y `stakeholder` al `match` de `bootstrap/app.php` antes del comodín `proyectos*`.
- **Rationale**: Mantiene el patrón existente (Policy + `authorize()` del Form Request).

## R10. Interfaz y accesibilidad

- **Decision**: Sin librería de gráficos. La matriz es una cuadrícula CSS 2×2 de listas (`<section>` por cuadrante con `<h3>` y conteo), acompañada de una tabla con `<caption>` y `<th scope="col">` que indica el cuadrante de cada interesado (FR-009). Los cuadrantes se distinguen por texto e icono, no solo por color. Confirmaciones (eliminar interesado, anular aprobación) con el `<dialog>` nativo ya existente en `resources/js/app.js`. Consultar `modern-web-guidance` antes de escribir las vistas.
- **Rationale**: Cero dependencias nuevas y la matriz es comprensible sin depender de la posición visual.

## R11. Aviso de interesado duplicado

- **Decision**: Si existe otro interesado del mismo proyecto con igual nombre y organización (comparación sin mayúsculas ni espacios extremos), el Form Request devuelve un error en `name` salvo que llegue `confirm_duplicate=1`; la vista muestra el aviso y una casilla "Registrar de todos modos".
- **Rationale**: Advierte sin impedir, como pide la spec, sin JavaScript.

## R12. Montos

- **Decision**: `preliminary_budget` como número decimal no negativo con 2 decimales, guardado como `float` igual que `projects.planned_budget`.
- **Rationale**: Coherencia con la `003`. Si la `006` necesita aritmética exacta de costos, deberá migrar ambos campos a centavos enteros; queda anotado para esa spec.
