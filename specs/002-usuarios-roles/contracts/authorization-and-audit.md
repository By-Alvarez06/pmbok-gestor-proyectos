# Contrato de Autorización por Proyecto y Auditoría Inmutable

**Feature Branch**: `002-usuarios-roles` | **Date**: 2026-12-02

## 1. Matriz de Policies

### 1.1 `UserPolicy` (`App\Policies\UserPolicy`)

| Capacidad | Superadmin (activo) | Administrador (activo) | Regla adicional |
|---|---|---|---|
| `viewAny` | Permitido | Denegado (`403`) | — |
| `create` | Permitido | Denegado (`403`) | — |
| `update` | Permitido | Denegado (`403`) | No degradar al último Superadmin activo (`422` en servicio) |
| `toggleStatus` | Permitido | Denegado (`403`) | No desactivar al último Superadmin activo (`422` en servicio) |

### 1.2 `ProjectPolicy` (`App\Policies\ProjectPolicy`)

| Capacidad | Superadmin (activo) | Administrador asignado (`manager_id === user.id`) | Otro Administrador (`manager_id !== user.id`) |
|---|---|---|---|
| `viewAny` | Permitido (todos) | Permitido (solo los propios vía `visibleTo`) | Permitido (solo los propios vía `visibleTo`) |
| `view` | Permitido (solo lectura) | Permitido | **Denegado (`403`)** |
| `manage` | **Denegado (`403`)** (solo lectura en `002`) | Permitido | **Denegado (`403`)** |
| `create` | Permitido (habilitación de creación en `003`) | Denegado (`403`) | Denegado (`403`) |

### 1.3 `AuditLogPolicy` (`App\Policies\AuditLogPolicy`)

| Capacidad | Superadmin (activo) | Administrador (activo) |
|---|---|---|
| `viewAny` | Permitido | Denegado (`403`) |
| `create` / `update` / `delete` | Denegado (`false` siempre) | Denegado (`false` siempre) |

*(Además, `AuditLog` bloquea `updating` y `deleting` en sus eventos de modelo Eloquent lanzando `\LogicException`.)*

---

## 2. Catálogo de acciones de auditoría (`AuditLog.action`)

| Acción | `entity_type` | `old_values` | `new_values` | Cuándo se registra |
|---|---|---|---|---|
| `auth.login_succeeded` | `auth` | `null` | `['role' => ..., 'last_login_at' => ...]` | Login válido completado |
| `auth.login_failed` | `auth` | `null` | `['reason' => 'invalid_credentials' \| 'inactive_account']` | Login rechazado (sin registrar contraseña) |
| `auth.logout` | `auth` | `null` | `null` | Cierre voluntario de sesión |
| `auth.session_revoked` | `auth` | `['is_active' => true]` | `['is_active' => false]` | Sesión cerrada por cuenta desactivada |
| `auth.password_reset_requested` | `auth` | `null` | `['status' => 'issued']` | Solicitud de recuperación para usuario activo |
| `auth.password_reset_completed` | `auth` | `['credential_status' => 'anterior']` | `['credential_status' => 'actualizada']` | Contraseña restablecida con éxito |
| `user.created` | `user` | `null` | `['name', 'email', 'role', 'is_active']` | Alta de usuario por Superadmin |
| `user.updated` | `user` | Campos modificados previos | Campos modificados nuevos | Edición de nombre o correo |
| `user.role_changed` | `user` | `['role' => anterior]` | `['role' => nuevo]` | Cambio de rol explícito |
| `user.deactivated` | `user` | `['is_active' => true]` | `['is_active' => false]` | Desactivación de usuario |
| `user.activated` | `user` | `['is_active' => false]` | `['is_active' => true]` | Reactivación de usuario |
| `access.denied` | `user` \| `project` \| `auth` | `null` | `['path' => ..., 'method' => ..., 'reason' => 'forbidden']` | Excepción `AuthorizationException` (`403`) |
| `project.updated` | `project` | Campos modificados previos | Campos modificados nuevos | Edición permitida sobre proyecto asignado |

---

## 3. Contrato de `AuditService` y redacción de secretos

Firma pública del servicio transversal (`app/Services/AuditService.php`):

```text
AuditService::record(
    ?User $actor,
    string $action,
    string $entityType,
    ?string $entityId = null,
    ?array $oldValues = null,
    ?array $newValues = null,
    ?string $ipAddress = null,
    ?string $fallbackEmail = null,
): AuditLog
```

**Reglas obligatorias de sanitización:**
- Antes de persistir `old_values` y `new_values`, cualquier clave que coincida (insensible a mayúsculas) con `password`, `password_confirmation`, `current_password`, `token`, `token_hash`, `remember_token`, `secret`, `api_key` o contenga `secret`/`password`/`token` DEBE reemplazarse por `'[REDACTADO]'` (o eliminarse si es credencial pura de creación/login).
- En `auth.login_failed`, solo se registra `actor_email` normalizado e `ip_address`; nunca la contraseña enviada.
