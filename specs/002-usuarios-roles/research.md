# Investigación Técnica y Decisiones de Arquitectura: Usuarios, roles, aislamiento y auditoría

**Feature Branch**: `002-usuarios-roles` | **Date**: 2026-12-02 | **Spec**: [spec.md](spec.md)

## 1. Decisiones de Arquitectura (ADRs)

### ADR-005: Autenticación con `MongoDB\Laravel\Auth\User`, enum `UserRole` y middleware `EnsureUserIsActive`

- **Decision**: Hacer que `App\Models\User` extienda `MongoDB\Laravel\Auth\User` (que utiliza el trait `DocumentModel` con `$keyType = 'string'`), modelar los dos roles en el enum respaldado por cadena `App\Enums\UserRole` (`superadmin`, `administrador`), aplicar limitación de tasa (`RateLimiter`) en `LoginController` e incorporar el middleware `EnsureUserIsActive` en todas las rutas autenticadas.
- **Rationale**: `MongoDB\Laravel\Auth\User` se integra directamente con el proveedor `eloquent` de `config/auth.php` y las sesiones por archivo ya configuradas en `001-base-y-ci`. Verificar `isActive()` en cada petición mediante `EnsureUserIsActive` garantiza que un usuario desactivado pierda acceso de inmediato incluso si tenía una sesión abierta (`FR-003`), invalidando la sesión, registrando `auth.session_revoked` en la auditoría y redirigiendo a `/login`.
- **Alternatives considered**:
  - *Almacenar sesiones dentro de MongoDB para revocar por consulta*: descartado en `002` porque `SESSION_DRIVER=file` mantiene la página de estado degradado (`001`) independiente de MongoDB y `EnsureUserIsActive` resuelve la invalidación inmediata sin acoplar sesiones a la base de datos.
  - *Usar paquetes externos de roles/permisos (p. ej. spatie/laravel-permission)*: descartado por incompatibilidad orientada a tablas SQL y por incumplir la regla de simplicidad (Principio VII) cuando solo existen exactamente dos roles.

### ADR-006: Recuperación de contraseña con `PasswordResetService` sobre colección MongoDB con índice TTL

- **Decision**: Implementar `PasswordResetService` respaldado por el modelo MongoDB `PasswordResetToken` (colección `password_reset_tokens`) almacenando únicamente el hash `SHA-256` del token temporal de un solo uso y `expires_at` (`+60 minutos`) con índice TTL automático en MongoDB (`Blueprint::expire('expires_at', 0)`), enviando el enlace mediante `PasswordResetNotification` (configurable con `MAIL_MAILER=log` en desarrollo y `Notification::fake()` en tests).
- **Rationale**: `mongodb/laravel-mongodb` `5.12` no reemplaza el `DatabaseTokenRepository` relacional de Laravel orientado a SQL. Un `PasswordResetService` dedicado sobre `PasswordResetToken` evita fallos de drivers SQL, garantiza atomicidad de un solo uso (`used_at`), responde siempre de forma neutra para correos inexistentes o cuentas desactivadas y permite auditar solicitud y restablecimiento sin almacenar secretos en texto plano.
- **Alternatives considered**:
  - *Usar el `PasswordBroker` SQL por defecto*: descartado porque depende de tablas relacionales SQL (`password_reset_tokens`) y `DB::table(...)` sobre SQL en lugar de MongoDB.
  - *Guardar el token en texto plano dentro del documento `users`*: descartado por menor higiene de seguridad y dificultad para invalidar tokens múltiples o auditar de forma limpia.

### ADR-007: Aislamiento estricto por proyecto mediante `ProjectPolicy`, scope `visibleTo()` y auditoría de `403`

- **Decision**: Introducir el modelo base `App\Models\Project` (colección `projects` con `code`, `name`, `manager_id`, `status`, extensible en `003-portafolio-fases`), el scope `scopeVisibleTo(Builder $query, User $user)` para filtrar consultas, `ProjectPolicy` (`viewAny`, `view`, `manage`, `create`) registrada explícitamente, y un manejador global para `AuthorizationException` en `bootstrap/app.php` que registra `access.denied` en `AuditService` y renderiza `resources/views/errors/403.blade.php` en español.
- **Rationale**: Centraliza tanto la autorización por acción (`Policy`) como el filtrado de listados (`visibleTo`) en reglas probables de forma unitaria e integrada (`FR-010`, `FR-011`, Principio II). Cualquier intento directo por URL de un Administrador hacia proyectos ajenos o rutas `/admin/*` dispara `AuthorizationException`, queda bloqueado con `403` y deja rastro automático en la bitácora sin duplicar lógica en los controladores.
- **Alternatives considered**:
  - *Validar `if ($project->manager_id !== auth()->id())` dentro de cada controlador*: descartado porque duplica lógica de autorización y viola la arquitectura definida en la Constitución (Policies obligatorias).
  - *Aplazar la colección `projects` hasta `003` usando mocks únicamente*: descartado porque `US3` exige demostrar y probar con tests de integración reales que dos gerentes están aislados entre sí y que el cambio de gerente revoca/concede acceso de inmediato.

### ADR-008: Bitácora de auditoría inmutable (*append-only*) con sanitización recursiva en `AuditService`

- **Decision**: Crear el modelo `App\Models\AuditLog` (colección `audit_logs`) con eventos de modelo `updating` y `deleting` que lanzan `\LogicException` para garantizar inmutabilidad a nivel de dominio, `AuditLogPolicy` (`viewAny` solo para `Superadmin`; `create`/`update`/`delete` denegados vía UI), y `AuditService::record(...)` que normaliza y redacta recursivamente cualquier clave sensible (`password`, `password_confirmation`, `token`, `token_hash`, `secret`, `remember_token`) antes de persistir.
- **Rationale**: Cumple de manera verificable el Principio III y `FR-012`–`FR-014`. `AuditService` queda listo como servicio transversal para que `003`–`009` auditen transiciones de fase, entregables, líneas base y solicitudes de cambio reutilizando el mismo contrato.
- **Alternatives considered**:
  - *Escribir logs de auditoría únicamente en archivos planos de Monolog*: descartado porque `FR-015` exige consultas paginadas y filtrables por actor, acción, entidad y rango de fechas desde la interfaz del Superadmin.

---

## 2. Mitigación de casos borde (`spec.md`)

| Caso borde | Estrategia técnica de mitigación |
|---|---|
| **Correo duplicado con distinta capitalización** | Mutador en `User::email` (`mb_strtolower(trim($value))`) + normalización previa en `StoreUserRequest`/`UpdateUserRequest`/`LoginRequest` + índice `unique` en `users.email`. |
| **Usuario desactivado con sesión activa** | Middleware `EnsureUserIsActive` en rutas autenticadas verifica `$user->isActive()` en cada request; si es `false`, ejecuta `Auth::logout()`, invalida sesión, registra `auth.session_revoked` y redirige a `/login`. |
| **Recuperación con correo inexistente o cuenta desactivada** | `PasswordResetService::requestReset()` solo genera token/notificación si el usuario existe **y** está activo, pero retorna siempre el mismo estado neutro al controlador para el mensaje en español. |
| **Enlace de recuperación expirado (`> 60 min`) o reutilizado** | `PasswordResetService::resetPassword()` verifica `used_at === null` y `expires_at->isFuture()` (además del índice TTL de MongoDB) y marca `used_at` atómicamente al completar el cambio. |
| **Último Superadmin activo intenta desactivarse o degradarse** | `UserManagementService` cuenta Superadmins activos distintos al usuario editado antes de desactivar o cambiar `role`; si el conteo es `0`, lanza `DomainException` traducida en error de validación en español. |
| **Acceso directo por URL a proyecto ajeno o ruta administrativa** | `UserPolicy`, `AuditLogPolicy` y `ProjectPolicy` retornan `false` -> `AuthorizationException` -> listener en `bootstrap/app.php` registra `access.denied` y responde `403` con vista en español. |
| **Exposición de contraseñas o tokens en auditoría** | `AuditService` pasa `old_values` y `new_values` por un sanitizador recursivo que oculta claves sensibles; los cambios de contraseña registran únicamente `['password' => 'actualizada']`. |
