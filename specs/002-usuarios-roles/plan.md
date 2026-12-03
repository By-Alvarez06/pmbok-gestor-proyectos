# Implementation Plan: Usuarios, roles, aislamiento y auditoría

**Branch**: `002-usuarios-roles` | **Date**: 2026-12-02 | **Spec**: [spec.md](spec.md)

**Input**: Feature specification from `/specs/002-usuarios-roles/spec.md`

## Summary

Implementar el sistema completo de acceso, autorización y trazabilidad en **Laravel 13** (PHP 8.4, MVC simple con Blade y Tailwind CSS v4) sobre **MongoDB 8.0** (`mongodb/laravel-mongodb:^5.12`): autenticación por correo/contraseña sobre `MongoDB\Laravel\Auth\User`, middleware `EnsureUserIsActive`, recuperación de contraseña por token `SHA-256` de un solo uso con índice TTL (`60 min`), gestión administrativa de usuarios y roles exclusiva del **Superadmin** (con protección del último Superadmin activo y diálogo `<dialog>` accesible), aislamiento por proyecto mediante `ProjectPolicy` + scope `visibleTo()` (modo lectura para Superadmin y bloqueo `403` entre gerentes) y bitácora de auditoría inmutable (`AuditLog` + `AuditService`) consultable y filtrable por el Superadmin.

## Technical Context

**Language/Version**: PHP 8.4 (en contenedor Docker `app`) + Vite/Node 22 para compilación de Tailwind CSS v4.

**Primary Dependencies**: Laravel 13.x, `mongodb/laravel-mongodb:^5.12` (`MongoDB\Laravel\Auth\User`, `DocumentModel`, `Schema::connection('mongodb')`), Tailwind CSS v4, Laravel Pint, Larastan (`^3.0`, nivel 6), Pest (`^4.7`) + PCOV.

**Storage**: MongoDB 8.0 con 4 colecciones e índices declarativos mediante migraciones (`users`, `password_reset_tokens`, `audit_logs`, `projects`). Sesiones (`SESSION_DRIVER=file`) y caché (`CACHE_STORE=file`) permanecen en archivos locales para preservar la resiliencia de la página de estado degradado (`001`).

**Testing**: Pest con enfoque *Test-First* (unitarios + feature/integración contra MongoDB), cobertura `>= 80 %` en `app/Services/` y `app/Policies/`, más verificación automatizada de estructura HTML accesible (WCAG 2.2 AA).

**Target Platform**: Contenedores Docker Linux en local y `ubuntu-latest` en GitHub Actions; navegadores modernos en escritorio (`>= 1280px`) y tableta (`>= 768px`).

**Project Type**: Aplicación web monolítica MVC (Laravel + Blade + Tailwind CSS).

**Performance Goals**: Login y redirección `< 10 s`; consultas paginadas de usuarios y bitácora indexadas (`< 1 s` en volúmenes académicos); sin consultas N+1.

**Constraints**: Interfaz 100 % en español, WCAG 2.2 AA, cero exposición de contraseñas/tokens en vistas o `audit_logs`, inmutabilidad estricta en `AuditLog` y protección del último Superadmin activo.

**Scale/Scope**: 2 roles (`superadmin`, `administrador`), 4 modelos MongoDB, 3 Policies (`UserPolicy`, `ProjectPolicy`, `AuditLogPolicy`), 3 Services (`AuditService`, `UserManagementService`, `PasswordResetService`), 6 Controllers delgados, Form Requests dedicados y vistas Blade accesibles. Excluye motor de fases y CRUD completo de portafolio (`003-portafolio-fases`).

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| Principio | Evaluación Pre-Research y Post-Design | Estado |
|---|---|---|
| **I. Marco PMBOK 7.ª Ed. y Flujo por Fases** | Prepara el contexto mínimo `Project` (`manager_id`, `status`) compatible con el ciclo PMBOK 7 de `003` sin imponer estructuras de 6.ª ed. | ✅ PASA |
| **II. Aislamiento por Proyecto y Mínimo Privilegio** | Implementa `UserRole` (`superadmin`, `administrador`), `UserPolicy`, `ProjectPolicy`, `AuditLogPolicy` y `Project::visibleTo()`, cubiertos por tests de aislamiento entre gerentes y modo lectura del Superadmin. | ✅ PASA |
| **III. Trazabilidad, Auditoría e Inmutabilidad** | `AuditLog` bloquea `update`/`delete` en modelo y Policy; `AuditService` registra actor, acción, entidad, timestamp UTC y `old_values`/`new_values` sanitizados. | ✅ PASA |
| **IV. Test-First y Rigor en Métricas** | Todas las historias (`US1`–`US4`) inician con tests unitarios y de integración fallando antes de implementar, manteniendo cobertura `>= 80 %` en `Services` y `Policies`. | ✅ PASA |
| **V. Calidad Continua y Observabilidad CI/CD** | Toda nueva clase y vista pasará Pint, Larastan nivel 6, Pest (`--min=80`), SonarQube Cloud Quality Gate y reporte en el PR. | ✅ PASA |
| **VI. Usabilidad, Accesibilidad y Guía por Fases** | Formularios en español con `<label for>`, `aria-describedby`, `aria-invalid`, confirmación vía `<dialog>` nativo, estados vacíos claros y consulta previa a `modern-web-guidance`. | ✅ PASA |
| **VII. MVC Simple en Laravel y MongoDB** | Controllers delgados, Form Requests, Policies y Services sobre `mongodb/laravel-mongodb` con embebido vs. referencia e índices documentados en `data-model.md`, sin capas extra ni nuevas dependencias Composer/npm. | ✅ PASA |
| **VIII. Specs Pequeñas y Entrega Incremental** | Alcance acotado a acceso, roles, aislamiento y auditoría demostrable con seeder inicial del Superadmin y datos de ejemplo. | ✅ PASA |

**Resultado del Gate (Pre-Research y Post-Design)**: **APROBADO** — cero violaciones constitucionales.

## Arquitectura de referencia

```mermaid
flowchart TD
    User["Usuario (Navegador)"] --> Web["Rutas Web (Laravel 13)"]
    Web --> Guest["Login / Recuperación (RateLimiter)"]
    Web --> Auth["Middleware auth + EnsureUserIsActive"]

    Auth --> UC["UserController (Superadmin)"]
    Auth --> PC["ProjectAccessController (Aislamiento)"]
    Auth --> AC["AuditLogController (Superadmin)"]

    UC --> UP["UserPolicy + FormRequests"]
    PC --> PP["ProjectPolicy + FormRequests"]
    AC --> AP["AuditLogPolicy"]

    UC --> UMS["UserManagementService"]
    Guest --> PRS["PasswordResetService"]
    UMS --> AS["AuditService (Sanitización)"]
    PRS --> AS
    PC --> AS
    Auth -->|"403 AuthorizationException"| AS

    UMS --> MongoUsers[("MongoDB: users")]
    PRS --> MongoTokens[("MongoDB: password_reset_tokens (TTL)")]
    PC --> MongoProjects[("MongoDB: projects")]
    AS --> MongoAudit[("MongoDB: audit_logs (append-only)")]
```

## Project Structure

### Documentation (this feature)

```text
specs/002-usuarios-roles/
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── contracts/
│   ├── http-auth-and-users.md
│   └── authorization-and-audit.md
├── checklists/
│   └── requirements.md
└── tasks.md                       # Fase 2 (/speckit-tasks)
```

### Source Code (repository root)

```text
.
├── app/
│   ├── Enums/
│   │   └── UserRole.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Auth/
│   │   │   │   ├── LoginController.php
│   │   │   │   └── PasswordResetController.php
│   │   │   ├── Admin/
│   │   │   │   ├── AuditLogController.php
│   │   │   │   └── UserController.php
│   │   │   ├── DashboardController.php
│   │   │   └── ProjectAccessController.php
│   │   ├── Middleware/
│   │   │   └── EnsureUserIsActive.php
│   │   └── Requests/
│   │       ├── Auth/
│   │       │   ├── ForgotPasswordRequest.php
│   │       │   ├── LoginRequest.php
│   │       │   └── ResetPasswordRequest.php
│   │       ├── Admin/
│   │       │   ├── StoreUserRequest.php
│   │       │   └── UpdateUserRequest.php
│   │       └── UpdateProjectSummaryRequest.php
│   ├── Models/
│   │   ├── AuditLog.php
│   │   ├── PasswordResetToken.php
│   │   ├── Project.php
│   │   └── User.php
│   ├── Notifications/
│   │   └── PasswordResetNotification.php
│   ├── Policies/
│   │   ├── AuditLogPolicy.php
│   │   ├── ProjectPolicy.php
│   │   └── UserPolicy.php
│   ├── Providers/
│   │   └── AppServiceProvider.php
│   └── Services/
│       ├── AuditService.php
│       ├── PasswordResetService.php
│       └── UserManagementService.php
├── bootstrap/
│   └── app.php                    # Alias active.user + manejo 403 con auditoría
├── config/
│   └── auth.php
├── database/
│   ├── factories/
│   │   ├── ProjectFactory.php
│   │   └── UserFactory.php
│   ├── migrations/                # Reemplaza migraciones SQL por índices MongoDB
│   │   ├── 2026_12_02_000001_create_users_indexes.php
│   │   ├── 2026_12_02_000002_create_password_reset_tokens_indexes.php
│   │   ├── 2026_12_02_000003_create_audit_logs_indexes.php
│   │   └── 2026_12_02_000004_create_projects_indexes.php
│   └── seeders/
│       └── DatabaseSeeder.php     # Superadmin inicial reproducible
├── resources/
│   ├── js/
│   │   └── app.js                 # Control de diálogo nativo de confirmación
│   └── views/
│       ├── admin/
│       │   ├── audit/
│       │   │   └── index.blade.php
│       │   └── users/
│       │       ├── create.blade.php
│       │       ├── edit.blade.php
│       │       └── index.blade.php
│       ├── auth/
│       │   ├── forgot-password.blade.php
│       │   ├── login.blade.php
│       │   └── reset-password.blade.php
│       ├── dashboard.blade.php
│       ├── errors/
│       │   └── 403.blade.php
│       ├── layouts/
│       │   └── app.blade.php
│       └── projects/
│           ├── index.blade.php
│           └── show.blade.php
├── routes/
│   └── web.php
└── tests/
    ├── Concerns/
    │   └── RefreshesMongoDatabase.php
    ├── Feature/
    │   ├── Admin/
    │   │   ├── AuditLogTest.php
    │   │   └── UserManagementTest.php
    │   ├── Auth/
    │   │   ├── AuthenticationTest.php
    │   │   └── PasswordResetTest.php
    │   └── ProjectIsolationTest.php
    └── Unit/
        ├── AuditServiceTest.php
        ├── ProjectPolicyTest.php
        └── UserManagementServiceTest.php
```

**Structure Decision**: Se mantiene el monolito MVC simple de Laravel 13 en la raíz del repositorio sin agregar dependencias Composer/npm ni capas adicionales, reutilizando `App\Models\User` adaptado a `MongoDB\Laravel\Auth\User`.

## Complexity Tracking

> No existen violaciones a la Constitución que requieran justificación en `002-usuarios-roles`.

| Violation | Why Needed | Simpler Alternative Rejected Because |
|---|---|---|
| Ninguna | — | — |
