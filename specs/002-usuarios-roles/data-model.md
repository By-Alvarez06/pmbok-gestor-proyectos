# Modelo de Datos MongoDB: Usuarios, roles, aislamiento y auditoría

**Feature Branch**: `002-usuarios-roles` | **Date**: 2026-12-02 | **Spec**: [spec.md](spec.md)

## 1. Estrategia documental: qué se embebe vs. qué se referencia

Siguiendo las convenciones establecidas en `001-base-y-ci` y el Principio VII de la Constitución:

| Estrategia | Aplicación en `002-usuarios-roles` | Justificación |
|---|---|---|
| **Colecciones independientes (referenciadas por `_id` string/`ObjectId`)** | `users`, `password_reset_tokens`, `audit_logs`, `projects` | Tienen ciclo de vida propio, consultas directas y filtros independientes (login, administración de usuarios, paginación ilimitada de auditoría y portafolio aislado por `manager_id`). |
| **Subdocumentos embebidos** | `AuditLog.old_values` y `AuditLog.new_values` (mapas clave/valor sanitizados) | Snapshots históricos inmutables y acotados al evento puntual; siempre se consultan junto al registro de auditoría y nunca requieren consulta independiente. |
| **Referencias desnormalizadas en auditoría** | `AuditLog.actor_name`, `AuditLog.actor_email`, `AuditLog.actor_role` junto a `actor_id` | Conserva quién ejecutó el evento incluso si el nombre o correo del usuario cambia posteriormente. |

*(Las migraciones SQL por defecto del esqueleto Laravel en `database/migrations/0001_01_01_*` se reemplazan por migraciones declarativas sobre `Schema::connection('mongodb')` para mantener una única fuente de verdad de esquema e índices en MongoDB.)*

---

## 2. Colecciones e índices

### 2.1 `users` (`App\Models\User`)

| Campo | Tipo | Restricciones | Descripción |
|---|---|---|---|
| `_id` | `ObjectId` (`string` en Eloquent) | Generado automáticamente | Identificador único del usuario. |
| `name` | `string` | Requerido, `min:2`, `max:120` | Nombre completo visible del usuario. |
| `email` | `string` | Requerido, formato email válido, `max:255`, normalizado en minúsculas, **único** | Correo de acceso al sistema. |
| `password` | `string` | Requerido al crear/restablecer (`min:8`), almacenado con hash (`hashed` cast), oculto en serialización | Credencial de acceso protegida. |
| `role` | `string` (`UserRole`) | Requerido, enum `'superadmin'` \| `'administrador'` | Rol funcional en la plataforma. |
| `is_active` | `bool` | Requerido, por defecto `true` | Indica si la cuenta puede iniciar y mantener sesión. |
| `last_login_at` | `UTCDateTime\|null` | Nullable | Fecha y hora UTC del último inicio de sesión exitoso. |
| `remember_token` | `string\|null` | Nullable, oculto en serialización | Token opcional de sesión persistente de Laravel. |
| `created_at` | `UTCDateTime` | Automático | Fecha de creación del registro. |
| `updated_at` | `UTCDateTime` | Automático | Fecha de última actualización. |

- **Índices (`users`)**:
  - `unique('email')` (`users_email_unique`)
  - `index(['role', 'is_active'])` (`users_role_active_idx`)

---

### 2.2 `password_reset_tokens` (`App\Models\PasswordResetToken`)

| Campo | Tipo | Restricciones | Descripción |
|---|---|---|---|
| `_id` | `ObjectId` (`string`) | Generado automáticamente | Identificador del registro de restablecimiento. |
| `email` | `string` | Requerido, formato email válido, `max:255`, minúsculas | Correo asociado al usuario solicitante. |
| `token_hash` | `string` | Requerido, exactamente 64 caracteres hex (`SHA-256`), **único**, oculto | Hash del token temporal de un solo uso. |
| `expires_at` | `UTCDateTime` | Requerido (`created_at + 60 minutos`) | Límite temporal de validez del enlace. |
| `used_at` | `UTCDateTime\|null` | Nullable; `null` mientras no haya sido consumido | Marca temporal de uso único exitoso. |
| `created_at` | `UTCDateTime` | Requerido | Fecha y hora UTC de emisión. |

- **Índices (`password_reset_tokens`)**:
  - `unique('token_hash')` (`prt_token_hash_unique`)
  - `index('email')` (`prt_email_idx`)
  - `expire('expires_at', 0)` (`prt_expires_ttl_idx` — índice TTL de MongoDB)

---

### 2.3 `audit_logs` (`App\Models\AuditLog`)

Registro estrictamente *append-only*: cualquier operación `update` o `delete` sobre el modelo lanza `LogicException`.

| Campo | Tipo | Restricciones | Descripción |
|---|---|---|---|
| `_id` | `ObjectId` (`string`) | Generado automáticamente | Identificador único del evento de auditoría. |
| `actor_id` | `string\|null` | Nullable (ej. fallo de login de usuario inexistente) | Identificador del usuario que ejecutó la acción. |
| `actor_name` | `string\|null` | Nullable, `max:120` | Nombre capturado del actor en el momento del evento. |
| `actor_email` | `string\|null` | Nullable, `max:255` | Correo normalizado capturado del actor (o correo intentado en fallo de login). |
| `actor_role` | `string\|null` | Nullable, `'superadmin'` \| `'administrador'` \| `null` | Rol del actor en el momento del evento. |
| `action` | `string` | Requerido, `max:80`, catálogo definido en `authorization-and-audit.md` | Tipo de evento (`auth.login_succeeded`, `user.created`, `access.denied`, etc.). |
| `entity_type` | `string` | Requerido, `'auth'` \| `'user'` \| `'project'` | Tipo de entidad afectada. |
| `entity_id` | `string\|null` | Nullable, `max:64` | Identificador de la entidad afectada. |
| `old_values` | `array<string, mixed>\|null` | Embebido, nullable, sanitizado (sin claves secretas) | Estado previo relevante antes del cambio. |
| `new_values` | `array<string, mixed>\|null` | Embebido, nullable, sanitizado (sin claves secretas) | Estado resultante tras el cambio o contexto del evento. |
| `ip_address` | `string\|null` | Nullable, `max:45` | Dirección IP de origen cuando proviene de una petición HTTP. |
| `occurred_at` | `UTCDateTime` | Requerido | Fecha y hora UTC exacta del evento. |

- **Índices (`audit_logs`)**:
  - `index(['occurred_at' => -1])` (`audit_occurred_at_desc_idx`)
  - `index(['actor_id' => 1, 'occurred_at' => -1])` (`audit_actor_occurred_idx`)
  - `index(['action' => 1, 'occurred_at' => -1])` (`audit_action_occurred_idx`)
  - `index(['entity_type' => 1, 'entity_id' => 1, 'occurred_at' => -1])` (`audit_entity_occurred_idx`)

---

### 2.4 `projects` (`App\Models\Project` — contexto mínimo de aislamiento, extensible en `003`)

| Campo | Tipo | Restricciones | Descripción |
|---|---|---|---|
| `_id` | `ObjectId` (`string`) | Generado automáticamente | Identificador único del proyecto. |
| `code` | `string` | Requerido, `max:32`, mayúsculas/alfanumérico con guiones, **único** | Código único de identificación del proyecto. |
| `name` | `string` | Requerido, `min:3`, `max:160` | Nombre del proyecto de software. |
| `manager_id` | `string` | Requerido, referencia válida a `users._id` con rol `administrador` | Gerente responsable asignado al proyecto. |
| `status` | `string` | Requerido, `'activo'` \| `'archivado'`, por defecto `'activo'` | Estado operativo base del proyecto (en `003` se ampliará con fases). |
| `summary` | `string\|null` | Nullable, `max:500` | Descripción breve editable por el gerente asignado para validar gestión aislada. |
| `created_at` | `UTCDateTime` | Automático | Fecha de creación. |
| `updated_at` | `UTCDateTime` | Automático | Fecha de última actualización. |

- **Índices (`projects`)**:
  - `unique('code')` (`projects_code_unique`)
  - `index(['manager_id', 'status'])` (`projects_manager_status_idx`)

---

## 3. Transiciones de estado

```text
Usuario (is_active):
  [Activo: true] ──(Superadmin desactiva con confirmación; no es último Superadmin)──▶ [Inactivo: false]
  [Inactivo: false] ──(Superadmin reactiva)──▶ [Activo: true]

Solicitud de Recuperación (PasswordResetToken):
  [Pendiente: used_at=null, now < expires_at]
    ├──(Restablecimiento válido dentro de 60 min)──▶ [Consumido: used_at=now] (no reutilizable)
    └──(Pasan 60 min sin uso)─────────────────────▶ [Expirado: now >= expires_at] (rechazado y purgado por TTL)
```
