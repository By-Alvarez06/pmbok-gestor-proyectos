---

description: "Lista de tareas ordenada y ejecutable para la especificación 002-usuarios-roles"
---

# Tasks: Usuarios, roles, aislamiento y auditoría

**Input**: Design documents from `/specs/002-usuarios-roles/`

**Prerequisites**: `plan.md` (requerido), `spec.md` (requerido), `research.md`, `data-model.md`, `contracts/`, `quickstart.md`

**Tests**: Los tests son **OBLIGATORIOS** conforme al Principio IV de la Constitución (*Test-First* / TDD). Escribe las pruebas fallando antes de implementar cada historia de usuario y mantén cobertura `>= 80 %` en `app/Services/` y `app/Policies/`.

**Organization**: Las tareas están agrupadas por fase e historia de usuario (`US1`–`US4`) para permitir implementación y validación independientes.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Puede ejecutarse en paralelo (archivos distintos, sin dependencias incompletas)
- **[Story]**: Historia de usuario a la que pertenece (`US1`, `US2`, `US3`, `US4`) — solo en fases de historias de usuario
- Todas las tareas incluyen rutas exactas de archivo desde la raíz del repositorio

## Path Conventions

- Monolito MVC estándar de Laravel 13 en la raíz del repositorio: `app/`, `bootstrap/`, `config/`, `database/`, `resources/`, `routes/`, `tests/`

---

## Phase 1: Setup & MongoDB Migrations

**Purpose**: Esquema e índices en MongoDB, enum de roles y servicio transversal de auditoría

- [X] T001 Reemplazar las migraciones SQL por defecto (`database/migrations/0001_01_01_*`) por migraciones declarativas `Schema::connection('mongodb')` en `database/migrations/2026_12_02_000001_create_users_indexes.php`, `database/migrations/2026_12_02_000002_create_password_reset_tokens_indexes.php`, `database/migrations/2026_12_02_000003_create_audit_logs_indexes.php` y `database/migrations/2026_12_02_000004_create_projects_indexes.php`, y crear el trait de limpieza e índices para pruebas en `tests/Concerns/RefreshesMongoDatabase.php`
- [X] T002 [P] Crear el enum `UserRole` (`superadmin`, `administrador` y etiquetas en español) en `app/Enums/UserRole.php`
- [X] T003 [P] Adaptar `User` a `MongoDB\Laravel\Auth\User` en `app/Models/User.php` implementando `User.name`, `User.email`, `User.password`, `User.role`, `User.is_active`, `User.last_login_at` y `User.remember_token` según `specs/002-usuarios-roles/data-model.md`, y actualizar `database/factories/UserFactory.php`
- [X] T004 [P] Crear el modelo inmutable *append-only* `AuditLog` en `app/Models/AuditLog.php` implementando `AuditLog.actor_id`, `AuditLog.actor_name`, `AuditLog.actor_email`, `AuditLog.actor_role`, `AuditLog.action`, `AuditLog.entity_type`, `AuditLog.entity_id`, `AuditLog.old_values`, `AuditLog.new_values`, `AuditLog.ip_address` y `AuditLog.occurred_at` según `specs/002-usuarios-roles/data-model.md`
- [X] T005 Implementar `AuditService` con sanitización recursiva de secretos conforme a `specs/002-usuarios-roles/contracts/authorization-and-audit.md` en `app/Services/AuditService.php` (depende de T004)

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Seeder inicial del Superadmin, middleware de cuenta activa, manejo de `403`, layout autenticado y panel inicial

**⚠️ CRITICAL**: Ninguna historia de usuario (`US1`–`US4`) puede implementarse antes de completar esta fase

- [X] T006 Configurar variables `SEED_SUPERADMIN_*` en `.env.example`, implementar el seeder idempotente del Superadmin inicial en `database/seeders/DatabaseSeeder.php`, añadir `php artisan migrate --force` previo a Pest en `.github/workflows/ci.yml`, y validar `php artisan migrate --seed` dentro de `app`
- [X] T007 [P] Implementar el middleware `EnsureUserIsActive` (invalidación inmediata de sesión desactivada y registro `auth.session_revoked`) en `app/Http/Middleware/EnsureUserIsActive.php`
- [X] T008 [P] Registrar *Policies* y limitadores de tasa (`login`, `password-reset`) en `app/Providers/AppServiceProvider.php` y validar la configuración de proveedores en `config/auth.php`
- [X] T009 Registrar el alias `active.user` y el manejador de `AuthorizationException` (`403` auditando `access.denied`) en `bootstrap/app.php` y crear la vista accesible en español `resources/views/errors/403.blade.php`
- [X] T010 Actualizar la navegación condicional por rol y sesión en `resources/views/layouts/app.blade.php` (conservando `/`, `/estado`, `/health`) e implementar `app/Http/Controllers/DashboardController.php` y `resources/views/dashboard.blade.php`

**Checkpoint**: Infraestructura de acceso, auditoría y navegación base lista — pueden iniciarse las historias de usuario

---

## Phase 3: User Story 1 - Inicio de sesión, cierre de sesión y recuperación de contraseña (Priority: P1) 🎯 MVP

**Goal**: Permitir acceso seguro por correo y contraseña según rol, bloqueo de cuentas desactivadas, cierre de sesión y recuperación temporal de un solo uso (60 minutos) con trazabilidad en auditoría.

**Independent Test**: Intentar abrir `/panel` sin sesión (redirige a `/login`), iniciar sesión válida e inválida, verificar rechazo y revocación de cuentas desactivadas, completar el flujo `/contrasena/olvide` → `/contrasena/restablecer/{token}` verificando expiración y uso único, y confirmar `tests/Feature/Auth/AuthenticationTest.php` + `tests/Feature/Auth/PasswordResetTest.php` en verde.

### Tests for User Story 1 (MANDATORY — Test-First) ⚠️

> **NOTE: Write these tests FIRST, ensure they FAIL before implementation**

- [X] T011 [P] [US1] Escribir pruebas de integración de login, credenciales inválidas, cuenta desactivada, revocación de sesión activa, logout y eventos en auditoría en `tests/Feature/Auth/AuthenticationTest.php`
- [X] T012 [P] [US1] Escribir pruebas de integración de recuperación de contraseña (respuesta neutra, expiración de 60 minutos, uso único y sanitización en auditoría) en `tests/Feature/Auth/PasswordResetTest.php`

### Implementation for User Story 1

- [X] T013 [P] [US1] Crear el modelo `PasswordResetToken` en `app/Models/PasswordResetToken.php` implementando `PasswordResetToken.email`, `PasswordResetToken.token_hash`, `PasswordResetToken.expires_at`, `PasswordResetToken.used_at` y `PasswordResetToken.created_at` según `specs/002-usuarios-roles/data-model.md`
- [X] T014 [P] [US1] Crear `app/Notifications/PasswordResetNotification.php` y los Form Requests `app/Http/Requests/Auth/LoginRequest.php`, `app/Http/Requests/Auth/ForgotPasswordRequest.php` y `app/Http/Requests/Auth/ResetPasswordRequest.php`
- [X] T015 [US1] Implementar `app/Services/PasswordResetService.php` (tokens `SHA-256` de un solo uso, ventana de 60 minutos, respuesta neutra y auditoría; depende de T013, T014)
- [X] T016 [US1] Implementar `app/Http/Controllers/Auth/LoginController.php` y `app/Http/Controllers/Auth/PasswordResetController.php`, y registrar las rutas de autenticación y `/panel` en `routes/web.php` conforme a `specs/002-usuarios-roles/contracts/http-auth-and-users.md` (depende de T015)
- [X] T017 [US1] Consultar la skill `modern-web-guidance` (guía `forms`) e implementar `resources/views/auth/login.blade.php`, `resources/views/auth/forgot-password.blade.php` y `resources/views/auth/reset-password.blade.php` (WCAG 2.2 AA en español)
- [X] T018 [US1] Ejecutar `tests/Feature/Auth/AuthenticationTest.php` y `tests/Feature/Auth/PasswordResetTest.php` dentro de `app` confirmando todas las pruebas de US1 en verde

**Checkpoint**: User Story 1 (MVP de autenticación y recuperación) funcional y verificable de forma independiente

---

## Phase 4: User Story 2 - Gestión de usuarios y roles por el Superadmin (Priority: P1)

**Goal**: Permitir al Superadmin listar, filtrar, crear, editar rol y desactivar/reactivar usuarios con confirmación en `<dialog>` nativo, protegiendo al último Superadmin activo y auditando cada cambio.

**Independent Test**: Autenticado como Superadmin, crear un Administrador, editar su rol, desactivar una cuenta previa confirmación, confirmar que el único Superadmin activo no puede desactivarse/degradarse, verificar que un Administrador recibe `403`, y confirmar `tests/Unit/UserManagementServiceTest.php` + `tests/Feature/Admin/UserManagementTest.php` en verde.

### Tests for User Story 2 (MANDATORY — Test-First) ⚠️

> **NOTE: Write these tests FIRST, ensure they FAIL before implementation**

- [X] T019 [P] [US2] Escribir pruebas unitarias de `UserManagementService` (alta, normalización de correo, cambio de rol, desactivación/reactivación, protección del último Superadmin activo y auditoría) en `tests/Unit/UserManagementServiceTest.php`
- [X] T020 [P] [US2] Escribir pruebas de integración de `/admin/usuarios` (filtros, creación, edición, desactivación, bloqueo al último Superadmin y `403` + `access.denied` para Administrador) en `tests/Feature/Admin/UserManagementTest.php`

### Implementation for User Story 2

- [X] T021 [P] [US2] Implementar `app/Policies/UserPolicy.php` conforme a `specs/002-usuarios-roles/contracts/authorization-and-audit.md` y los Form Requests `app/Http/Requests/Admin/StoreUserRequest.php` y `app/Http/Requests/Admin/UpdateUserRequest.php`
- [X] T022 [US2] Implementar `app/Services/UserManagementService.php` (gestión de cuentas, guarda del último Superadmin activo y auditoría; depende de T021)
- [X] T023 [US2] Implementar `app/Http/Controllers/Admin/UserController.php` y registrar `/admin/usuarios/*` en `routes/web.php` conforme a `specs/002-usuarios-roles/contracts/http-auth-and-users.md` (depende de T022)
- [X] T024 [US2] Consultar la skill `modern-web-guidance` (diálogo nativo `<dialog>` y tablas) e implementar `resources/views/admin/users/index.blade.php`, `resources/views/admin/users/create.blade.php`, `resources/views/admin/users/edit.blade.php` y el controlador JS de confirmación en `resources/js/app.js`
- [X] T025 [US2] Compilar assets (`npm run build`) y ejecutar `tests/Unit/UserManagementServiceTest.php` y `tests/Feature/Admin/UserManagementTest.php` en verde dentro de `app`

**Checkpoint**: User Stories 1 y 2 completas y verificables independientemente

---

## Phase 5: User Story 3 - Aislamiento estricto por proyecto y mínimo privilegio (Priority: P1)

**Goal**: Garantizar mediante `ProjectPolicy` y `Project::visibleTo()` que cada Administrador vea y gestione solo sus proyectos asignados mientras el Superadmin consulta todos en modo lectura.

**Independent Test**: Con dos proyectos asignados a dos Administradores distintos y un Superadmin, confirmar que cada gerente ve y edita solo su proyecto y recibe `403` (con registro `access.denied`) en proyectos ajenos, que la reasignación de gerente cambia el acceso de inmediato, y que el Superadmin ve todos sin permiso de edición operativa (`tests/Unit/ProjectPolicyTest.php` + `tests/Feature/ProjectIsolationTest.php`).

### Tests for User Story 3 (MANDATORY — Test-First) ⚠️

> **NOTE: Write these tests FIRST, ensure they FAIL before implementation**

- [X] T026 [P] [US3] Escribir pruebas unitarias de `ProjectPolicy` (`viewAny`, `view`, `manage`, `create` para gerente asignado, otro gerente y Superadmin) en `tests/Unit/ProjectPolicyTest.php`
- [X] T027 [P] [US3] Escribir pruebas de integración de aislamiento por proyecto (`GET /proyectos`, `GET /proyectos/{project}`, `PUT /proyectos/{project}`, reasignación de gerente y `403` + `access.denied`) en `tests/Feature/ProjectIsolationTest.php`

### Implementation for User Story 3

- [X] T028 [P] [US3] Crear `app/Models/Project.php` (con scope `visibleTo`) implementando `Project.code`, `Project.name`, `Project.manager_id`, `Project.status` y `Project.summary` según `specs/002-usuarios-roles/data-model.md`, junto con `database/factories/ProjectFactory.php` y `app/Policies/ProjectPolicy.php`
- [X] T029 [US3] Implementar `app/Http/Requests/UpdateProjectSummaryRequest.php`, `app/Http/Controllers/ProjectAccessController.php`, `resources/views/projects/index.blade.php` y `resources/views/projects/show.blade.php`, y registrar `/proyectos/*` en `routes/web.php` (depende de T028)
- [X] T030 [US3] Ejecutar `tests/Unit/ProjectPolicyTest.php` y `tests/Feature/ProjectIsolationTest.php` en verde dentro de `app`

**Checkpoint**: Aislamiento por proyecto probado y listo para reutilizarse en `003-portafolio-fases`

---

## Phase 6: User Story 4 - Bitácora de auditoría inmutable consultable por el Superadmin (Priority: P2)

**Goal**: Exponer al Superadmin la consulta paginada y filtrable de la bitácora inmutable `audit_logs` garantizando que ningún rol pueda alterarla ni borrarla y que nunca exponga secretos.

**Independent Test**: Verificar en `tests/Unit/AuditServiceTest.php` la sanitización de secretos y el bloqueo `\LogicException` ante `update`/`delete` de `AuditLog`; validar en `tests/Feature/Admin/AuditLogTest.php` orden cronológico inverso, filtros combinados y `403` para Administrador.

### Tests for User Story 4 (MANDATORY — Test-First) ⚠️

> **NOTE: Write these tests FIRST, ensure they FAIL before implementation**

- [X] T031 [P] [US4] Escribir pruebas unitarias de `AuditService` (sanitización recursiva de secretos) y de inmutabilidad de `AuditLog` (`\LogicException` ante `update`/`delete`) en `tests/Unit/AuditServiceTest.php`
- [X] T032 [P] [US4] Escribir pruebas de integración de `/admin/auditoria` (paginación, orden cronológico inverso, filtros por actor, acción, entidad y fechas, y rechazo `403` para Administrador) en `tests/Feature/Admin/AuditLogTest.php`

### Implementation for User Story 4

- [X] T033 [US4] Implementar `app/Policies/AuditLogPolicy.php`, `app/Http/Controllers/Admin/AuditLogController.php`, `resources/views/admin/audit/index.blade.php` y registrar `GET /admin/auditoria` en `routes/web.php`
- [X] T034 [US4] Ejecutar `tests/Unit/AuditServiceTest.php` y `tests/Feature/Admin/AuditLogTest.php` en verde dentro de `app`

**Checkpoint**: Todas las historias de usuario (`US1`–`US4`) están implementadas y verificadas independientemente

---

## Phase 7: Polish & Cross-Cutting Concerns

**Purpose**: Documentación actualizada, calidad integral y validación punta a punta de la especificación

- [X] T035 [P] Actualizar `README.md` y `CLAUDE.md` con las credenciales/variables de inicialización del Superadmin (`php artisan migrate --seed`), nuevas rutas y comandos verificados
- [X] T036 Ejecutar la batería completa de calidad (`npm run build`, `./vendor/bin/pint --test`, `./vendor/bin/phpstan analyse`, `./vendor/bin/pest --coverage --min=80 --coverage-clover=build/logs/clover.xml --log-junit=build/logs/junit.xml` y `node --test .github/scripts/format-pr-comment.test.mjs`) verificando cobertura `>= 80 %` en `Services` y `Policies`
- [X] T037 Ejecutar la validación integral de `specs/002-usuarios-roles/quickstart.md` (migraciones + seeder, Escenarios 1–4 y verificación automatizada de accesibilidad WCAG 2.2 AA en las nuevas vistas)

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: Sin dependencias — inicia de inmediato (`T001`–`T005`).
- **Foundational (Phase 2)**: Depende de Phase 1 (`T001`–`T005`) — **BLOQUEA** las historias `US1`–`US4`.
- **User Stories (`US1`, `US2`, `US3`, `US4`)**: Todas dependen de Phase 2 (`T006`–`T010`). `US1`, `US2` y `US3` pueden ejecutarse secuencialmente o en paralelo tras Phase 2; `US4` aprovecha los eventos emitidos por `US1`–`US3`.
- **Polish (Phase 7)**: Depende de completar `US1`, `US2`, `US3` y `US4`.

### Within Each User Story

- Los tests (`T011`–`T012`, `T019`–`T020`, `T026`–`T027`, `T031`–`T032`) **DEBEN** escribirse y fallar antes de implementar (*Test-First* / TDD).
- Modelos y Form Requests antes de Services; Services antes de Controllers y vistas.
- Compilar assets con Vite cuando se añada JS o nuevas vistas antes de validar en navegador/Feature tests.

### Parallel Opportunities

- **Phase 1**: `T002`, `T003` y `T004` en paralelo tras `T001`.
- **Phase 2**: `T007` y `T008` en paralelo tras `T006`.
- **Phase 3 (`US1`)**: `T011` y `T012` en paralelo (tests RED); `T013` y `T014` en paralelo tras verificar RED.
- **Phase 4 (`US2`)**: `T019` y `T020` en paralelo (tests RED) antes de `T021`–`T024`.
- **Phase 5 (`US3`)**: `T026` y `T027` en paralelo (tests RED) antes de `T028`–`T029`.
- **Phase 6 (`US4`)**: `T031` y `T032` en paralelo (tests RED) antes de `T033`.

---

## Parallel Example: User Story 2

```bash
# Lanzar en paralelo las pruebas Test-First de US2:
Task: "T019 [P] [US2] tests/Unit/UserManagementServiceTest.php"
Task: "T020 [P] [US2] tests/Feature/Admin/UserManagementTest.php"
```

---

## Implementation Strategy

### MVP First (User Story 1 Only)

1. Completar Phase 1 (`T001`–`T005`) y Phase 2 (`T006`–`T010`).
2. Completar Phase 3 (`T011`–`T018`) → Login, cierre de sesión y recuperación de contraseña listos.

### Incremental Delivery

1. Phase 1 + 2 → Índices MongoDB, Superadmin sembrado, `AuditService` y middleware activo.
2. Phase 3 (`US1`) → Autenticación y recuperación.
3. Phase 4 (`US2`) → Gestión de usuarios por Superadmin.
4. Phase 5 (`US3`) → Aislamiento por proyecto (`ProjectPolicy` + `visibleTo`).
5. Phase 6 (`US4`) → Bitácora de auditoría consultable y filtrable.
6. Phase 7 (`T035`–`T037`) → Documentación y validación integral de calidad y accesibilidad.

---

## Notes

- `[P]` indica tareas ejecutables en paralelo por operar sobre archivos distintos sin dependencias incompletas.
- `[USx]` vincula cada tarea con su historia de usuario en `specs/002-usuarios-roles/spec.md`.
- Toda ejecución PHP/Composer/Pint/Larastan/Pest corre dentro del contenedor `app` (`docker compose exec -T -u 1000:1000 app ...`).
