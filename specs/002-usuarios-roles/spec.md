# Feature Specification: Usuarios, roles, aislamiento y auditoría

**Feature Branch**: `002-usuarios-roles`

**Created**: 2026-12-02

**Status**: Draft

**Input**: User description: "Necesitamos gestionar el acceso al sistema con dos roles. El Superadmin (líder de la PMO) administra usuarios: los crea, desactiva y asigna el rol de Administrador (gerente de proyecto). Los usuarios inician sesión con correo y contraseña y pueden recuperar la contraseña. Un gerente solo puede ver y gestionar los proyectos que tiene asignados y nunca los de otros gerentes; el Superadmin puede consultar todos. Toda acción relevante del sistema (inicios de sesión, cambios de usuarios y roles y, en el futuro, cambios en proyectos) debe quedar en una bitácora de auditoría con quién, qué, cuándo y los valores anterior y nuevo, consultable y filtrable por el Superadmin."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Inicio de sesión, cierre de sesión y recuperación de contraseña (Priority: P1)

Como usuario registrado (Superadmin o Administrador), quiero iniciar sesión con mi correo electrónico y contraseña, cerrar mi sesión al terminar y recuperar mi contraseña si la olvido, para acceder de forma segura únicamente a las funciones que me corresponden según mi rol.

**Why this priority**: Sin autenticación segura y recuperación de acceso no es posible identificar al usuario activo, aplicar permisos por rol ni atribuir acciones en la bitácora de auditoría.

**Independent Test**: Se puede probar de forma independiente intentando acceder a vistas protegidas sin sesión, iniciando sesión con credenciales válidas e inválidas, probando el acceso con una cuenta desactivada, ejecutando el flujo completo de recuperación con enlace temporal de un solo uso y cerrando sesión.

**Acceptance Scenarios**:

1. **Given** un usuario activo registrado con correo electrónico y contraseña válidos, **When** ingresa sus credenciales en la pantalla de inicio de sesión en español, **Then** el sistema autentica al usuario, lo redirige a la vista inicial acorde a su rol y registra el inicio de sesión en la bitácora de auditoría.
2. **Given** un intento de inicio de sesión con contraseña incorrecta, correo inexistente o cuenta desactivada, **When** envía el formulario, **Then** el sistema rechaza el acceso mostrando un mensaje de error claro en español sin revelar si el correo existe ni detalles internos, y registra el intento fallido en la bitácora.
3. **Given** un usuario activo que olvidó su contraseña, **When** solicita la recuperación ingresando su correo y utiliza el enlace temporal recibido dentro de su ventana de vigencia (60 minutos) para definir una nueva contraseña válida, **Then** la contraseña queda actualizada, el enlace queda invalidado para un segundo uso y puede iniciar sesión con la nueva contraseña.
4. **Given** un usuario con sesión iniciada, **When** selecciona cerrar sesión, **Then** su sesión se invalida, vuelve a la pantalla de inicio de sesión y cualquier intento posterior de abrir rutas protegidas exige autenticarse nuevamente.

---

### User Story 2 - Gestión de usuarios y roles por el Superadmin (Priority: P1)

Como Superadmin (líder de la PMO), quiero listar, buscar, crear, editar rol y desactivar o reactivar cuentas de usuario, para incorporar nuevos gerentes de proyecto y revocar accesos de manera oportuna y controlada.

**Why this priority**: La PMO necesita administrar el ciclo de vida de los usuarios y asignar el rol de Administrador (gerente de proyecto) antes de poder asignar proyectos en las siguientes especificaciones.

**Independent Test**: Se puede probar de forma independiente autenticándose como Superadmin, creando un usuario con rol Administrador, editando sus datos o rol, desactivándolo con confirmación previa y verificando que un Administrador no puede abrir ninguna pantalla ni acción de administración de usuarios.

**Acceptance Scenarios**:

1. **Given** un Superadmin autenticado en el módulo de gestión de usuarios, **When** crea un usuario ingresando nombre completo, correo único, contraseña inicial y rol (`Administrador` o `Superadmin`), **Then** el usuario queda registrado como activo, puede iniciar sesión con su rol asignado y la creación queda registrada en la bitácora de auditoría.
2. **Given** un usuario existente en la lista administrativa, **When** el Superadmin cambia su rol o solicita desactivar su cuenta confirmando la acción destructiva en un diálogo de confirmación, **Then** el cambio se aplica de inmediato (impidiendo nuevos accesos si fue desactivado) y se registra en la bitácora con el valor anterior y el valor nuevo.
3. **Given** un Superadmin autenticado que es el único Superadmin activo en el sistema, **When** intenta desactivar su propia cuenta o cambiar su rol a Administrador, **Then** el sistema bloquea la operación con un mensaje explicativo en español para evitar dejar la plataforma sin administración.
4. **Given** un usuario autenticado con rol Administrador, **When** intenta acceder directa o indirectamente a la lista, creación, edición o desactivación de usuarios, **Then** el sistema deniega el acceso, impide cualquier cambio y registra el intento no autorizado en la bitácora.

---

### User Story 3 - Aislamiento estricto por proyecto y mínimo privilegio (Priority: P1)

Como responsable de seguridad y gobernanza de la PMO, necesito que la regla de autorización por proyecto garantice desde su base que cada Administrador solo vea y gestione los proyectos que tiene asignados, mientras el Superadmin consulta todo el portafolio en modo lectura, para evitar accesos indebidos entre gerentes.

**Why this priority**: El aislamiento por proyecto es un principio constitucional no negociable y constituye la base obligatoria sobre la cual se construirán el portafolio, las fases PMBOK y los cuadros de mando en las siguientes especificaciones.

**Independent Test**: Se puede probar de forma independiente con dos gerentes (Gerente A y Gerente B), un Superadmin y proyectos de prueba asignados a cada uno, verificando que cada gerente accede y gestiona solo sus proyectos y recibe acceso denegado al consultar o intentar modificar proyectos de otro gerente, mientras el Superadmin consulta todos en modo lectura sin poder modificar entregables operativos del gerente.

**Acceptance Scenarios**:

1. **Given** un Administrador autenticado y dos proyectos registrados (uno asignado a él y otro asignado a un gerente distinto), **When** consulta su listado o intenta abrir o modificar directamente el proyecto asignado a otro gerente, **Then** únicamente accede a su propio proyecto y recibe acceso denegado (junto con registro en auditoría) al intentar consultar o alterar el proyecto ajeno.
2. **Given** un Superadmin autenticado, **When** consulta cualquier proyecto asignado a cualquier gerente, **Then** puede visualizarlo en modo lectura independientemente del gerente asignado, pero no puede ejecutar acciones operativas reservadas al gerente responsable sobre ese proyecto.
3. **Given** un cambio de asignación de gerente sobre un proyecto, **When** el proyecto pasa de Gerente A a Gerente B, **Then** Gerente A pierde inmediatamente el acceso al proyecto y Gerente B pasa a verlo y gestionarlo sin necesidad de reiniciar el sistema.

---

### User Story 4 - Bitácora de auditoría inmutable consultable por el Superadmin (Priority: P2)

Como Superadmin (líder de la PMO), quiero consultar y filtrar la bitácora de auditoría del sistema con el detalle de quién, qué, cuándo y los valores anterior y nuevo de cada evento relevante, para asegurar trazabilidad completa y rendición de cuentas.

**Why this priority**: Aunque depende de los eventos generados por la autenticación, gestión de usuarios y reglas de acceso (US1–US3), aporta trazabilidad gerencial indispensable y habilita un servicio reutilizable para auditar cambios futuros en proyectos.

**Independent Test**: Se puede probar de forma independiente ejecutando acciones auditables (inicio de sesión, fallo de acceso, alta de usuario, cambio de rol, desactivación y acceso denegado) y consultando la bitácora como Superadmin con filtros combinados, verificando además que no existe mecanismo para editar ni borrar registros y que un Administrador no puede acceder a la bitácora.

**Acceptance Scenarios**:

1. **Given** múltiples acciones relevantes registradas (inicios de sesión, creación/edición/desactivación de usuarios, cambios de rol e intentos de acceso denegado), **When** el Superadmin abre la bitácora de auditoría y filtra por usuario, tipo de acción, entidad afectada o rango de fechas, **Then** visualiza los registros ordenados del más reciente al más antiguo mostrando autor, fecha y hora, acción, entidad afectada, valor anterior y valor nuevo.
2. **Given** la bitácora de auditoría existente, **When** cualquier usuario (incluido el Superadmin) intenta modificar o eliminar un registro histórico, **Then** el sistema no ofrece acciones de edición ni eliminación y rechaza cualquier intento de alteración manteniendo la inmutabilidad de la bitácora.
3. **Given** un Administrador autenticado, **When** intenta consultar la bitácora de auditoría del sistema, **Then** recibe acceso denegado sin visualizar ningún evento de otros usuarios.

---

### Edge Cases

- ¿Qué ocurre si el Superadmin intenta crear o actualizar un usuario con un correo que ya existe con distinta combinación de mayúsculas y minúsculas (por ejemplo `Gerente@Org.com` frente a `gerente@org.com`)? El sistema normaliza los correos y rechaza el duplicado con validación en línea en español sin crear cuentas repetidas.
- ¿Qué sucede si un Superadmin desactiva a un usuario que en ese momento mantiene una sesión abierta? La sesión del usuario desactivado se invalida de inmediato y su siguiente petición queda bloqueada redirigiéndolo al inicio de sesión.
- ¿Cómo responde el flujo de recuperación de contraseña si se ingresa un correo no registrado o perteneciente a una cuenta desactivada? Muestra el mismo mensaje neutro en español indicando que, si la cuenta está activa y registrada, recibirá instrucciones, sin emitir enlace válido para cuentas desactivadas ni revelar qué correos existen.
- ¿Qué ocurre si alguien intenta usar un enlace de recuperación expirado (pasados 60 minutos) o ya utilizado previamente? El sistema rechaza el cambio de contraseña con un mensaje claro invitando a solicitar un nuevo enlace y sin alterar la contraseña vigente.
- ¿Cómo actúa el sistema si el único Superadmin activo intenta desactivarse o degradar su propio rol a Administrador? Bloquea la acción con un mensaje claro en español garantizando que siempre exista al menos un Superadmin activo.
- ¿Qué ocurre cuando un Administrador conoce o adivina el identificador de un proyecto ajeno o la dirección de gestión de usuarios o auditoría e intenta acceder directamente? El acceso es denegado de forma consistente antes de mostrar datos y el intento queda registrado en la bitácora.
- ¿Qué valores quedan en la bitácora cuando se crea un usuario, se inicia sesión o se cambia una contraseña? Los campos sensibles (contraseñas, credenciales ingresadas y enlaces o tokens de recuperación) nunca se almacenan en texto plano ni aparecen en `valor anterior` o `valor nuevo`; en su lugar se registra únicamente el hecho (por ejemplo, `"contraseña actualizada"`).

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: El sistema DEBE soportar exactamente dos roles de usuario: **Superadmin** (líder de la PMO) y **Administrador** (gerente de proyecto), con permisos diferenciados y explícitos.
- **FR-002**: El sistema DEBE permitir iniciar sesión mediante correo electrónico y contraseña, manteniendo la sesión activa de forma segura hasta que el usuario cierre sesión, expire por inactividad o su cuenta sea desactivada.
- **FR-003**: El sistema DEBE impedir el inicio de sesión y cerrar cualquier sesión activa de usuarios marcados como desactivados.
- **FR-004**: El sistema DEBE ofrecer un flujo de recuperación de contraseña por correo con enlaces temporales de un solo uso y expiración máxima de 60 minutos, respondiendo siempre de forma neutra para evitar enumeración de correos.
- **FR-005**: Al definir o restablecer una contraseña, el sistema DEBE exigir al menos 8 caracteres y confirmación coincidente, mostrando validaciones claras en línea en español.
- **FR-006**: El Superadmin DEBE poder listar y filtrar usuarios (por nombre/correo, rol y estado activo/inactivo), crear nuevos usuarios, editar nombre y rol, y desactivar o reactivar cuentas previa confirmación explícita del usuario.
- **FR-007**: El sistema DEBE garantizar la unicidad del correo electrónico de forma insensible a mayúsculas y minúsculas.
- **FR-008**: El sistema NO DEBE permitir desactivar ni cambiar de rol al último Superadmin activo del sistema.
- **FR-009**: El acceso al módulo de gestión de usuarios y a la bitácora de auditoría DEBE estar estrictamente restringido al rol Superadmin; cualquier intento de acceso por parte de un Administrador o usuario no autenticado DEBE ser denegado.
- **FR-010**: El sistema DEBE proveer una regla centralizada y verificable de autorización por proyecto que garantice que un Administrador solo consulte y gestione los proyectos que tiene asignados y reciba acceso denegado frente a proyectos asignados a otros gerentes.
- **FR-011**: Bajo la regla de autorización por proyecto, el Superadmin DEBE poder consultar todos los proyectos en modo lectura sin ejecutar acciones operativas exclusivas del gerente asignado.
- **FR-012**: El sistema DEBE registrar automáticamente en una bitácora de auditoría inmutable toda acción relevante: inicios de sesión exitosos y fallidos, cierres de sesión, solicitudes/completados de recuperación de contraseña, creación/edición/desactivación/reactivación de usuarios, cambios de rol, intentos de acceso denegado y un mecanismo reutilizable para futuras acciones sobre proyectos.
- **FR-013**: Cada registro de la bitácora de auditoría DEBE almacenar: quién realizó la acción (identificador y resumen del actor, o identificador anónimo en fallos de acceso), qué acción ocurrió, la entidad afectada, cuándo ocurrió (marca temporal precisa), la dirección o contexto de origen cuando aplique, el valor anterior y el valor nuevo.
- **FR-014**: La bitácora de auditoría DEBE ser estrictamente de solo anexado (inmutable): ningún rol puede editar ni eliminar registros históricos de auditoría, y nunca DEBEN registrarse contraseñas ni tokens secretos en sus campos.
- **FR-015**: El Superadmin DEBE poder consultar la bitácora de auditoría ordenada cronológicamente (del evento más reciente al más antiguo) con paginación y filtros por actor, tipo de acción, entidad afectada y rango de fechas.
- **FR-016**: Todas las pantallas (inicio de sesión, recuperación y restablecimiento de contraseña, panel inicial por rol, gestión de usuarios, vista de acceso denegado y bitácora de auditoría) DEBEN presentarse completamente en español, con diseño adaptable a escritorio y tableta y cumpliendo las pautas de accesibilidad WCAG 2.2 nivel AA (etiquetas asociadas a controles, navegación por teclado, foco visible, contraste suficiente y estados vacíos explicativos).
- **FR-017**: El sistema DEBE disponer de una cuenta Superadmin inicial reproducible mediante datos de inicialización para habilitar el primer acceso en entornos nuevos sin intervención manual directa en el almacenamiento.
- **FR-018**: El sistema DEBE incorporar pruebas automatizadas que verifiquen el aislamiento estricto entre proyectos de distintos gerentes, la autorización exclusiva del Superadmin sobre usuarios y auditoría, la inmutabilidad de la bitácora y el flujo completo de autenticación y recuperación de contraseña.

### Key Entities

- **Usuario**: Persona con acceso a la plataforma; posee nombre completo, correo electrónico normalizado único, credencial protegida de acceso, rol (`superadmin` o `administrador`), estado (`activo` o `inactivo`) y marcas temporales de creación y último acceso.
- **Solicitud de Recuperación de Contraseña**: Registro temporal de restablecimiento asociado al correo de un usuario activo, con credencial de un solo uso y fecha de expiración acotada (60 minutos).
- **Registro de Auditoría**: Evento histórico inmutable que documenta quién (`actor`), qué (`accion`), sobre qué (`entidad` e `identificador_entidad`), cuándo (`fecha_hora`), `valor_anterior` y `valor_nuevo` (sanitizados sin secretos).
- **Contexto de Proyecto Asignado (base de aislamiento)**: Representación mínima de propiedad/asignación (`gerente_asignado`) utilizada por esta especificación para establecer y probar el aislamiento entre gerentes y el modo lectura del Superadmin antes de introducir el ciclo completo de portafolio y fases.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Un usuario registrado inicia sesión y accede a su vista inicial correspondiente en menos de 10 segundos; los intentos inválidos o de cuentas desactivadas son rechazados el 100 % de las veces sin filtrar existencia de cuentas.
- **SC-002**: Un Superadmin puede crear un nuevo Administrador, cambiar su rol o desactivarlo (con confirmación previa) en menos de 1 minuto desde la interfaz administrativa.
- **SC-003**: El 100 % de las pruebas de aislamiento automatizadas confirman que ningún Administrador puede consultar ni modificar proyectos ajenos, ni acceder a la gestión de usuarios o a la bitácora de auditoría.
- **SC-004**: El 100 % de las acciones de autenticación, cambios de usuarios/roles e intentos denegados quedan reflejados en la bitácora de auditoría con autor, marca temporal, valor anterior y valor nuevo sanitizado, y un Superadmin puede localizar un evento específico mediante filtros en menos de 30 segundos.
- **SC-005**: El 100 % de los intentos de reutilizar o utilizar un enlace de recuperación de contraseña tras 60 minutos son rechazados sin modificar la cuenta.
- **SC-006**: Todas las nuevas vistas de autenticación, usuarios y auditoría superan la revisión automatizada de estructura accesible (WCAG 2.2 AA en español, foco visible y formularios etiquetados) sin errores críticos.

## Assumptions

- Existe una cuenta Superadmin inicial creada automáticamente mediante datos iniciales reproducibles (junto con su configuración documentada para entornos locales y pruebas), dado que el auto-registro público de usuarios no forma parte del sistema de gobernanza PMO.
- En entornos de desarrollo local o pruebas automatizadas, el envío de enlaces de recuperación de contraseña puede inspeccionarse mediante el canal de salida local configurado por el entorno sin requerir un proveedor externo de correo en Internet.
- La protección contra fuerza bruta en el inicio de sesión y en la solicitud de recuperación aplicará límites razonables de intentos por defecto para proteger la cuenta sin bloquear indefinidamente al usuario legítimo.
- **Límites de alcance (fuera de esta especificación)**: El alta y edición completa de proyectos del portafolio, las listas configurables de entregables obligatorios y el motor de transición de las 5 fases PMBOK se implementarán en la especificación `003-portafolio-fases` reutilizando las reglas de aislamiento y auditoría creadas aquí. Los cuadros de mando integrales completos por proyecto y portafolio comenzarán en `005-cmi-basico`.
