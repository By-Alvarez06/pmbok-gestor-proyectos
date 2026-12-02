# Contrato HTTP y UI: Autenticación, Usuarios, Proyectos y Auditoría

**Feature Branch**: `002-usuarios-roles` | **Date**: 2026-12-02

## 1. Rutas públicas y de autenticación

*(Se mantienen intactas las rutas `GET /`, `GET /estado` y `GET /health` de `001-base-y-ci`.)*

| Método | Ruta | Middleware | Propósito | Códigos HTTP |
|---|---|---|---|---|
| `GET` | `/login` | `guest` | Formulario de inicio de sesión en español. | `200 OK` / `302` → `/panel` |
| `POST` | `/login` | `guest`, `throttle:login` | Valida correo y contraseña, verifica `is_active`, regenera sesión y registra auditoría. | `302` → `/panel` / `422` (errores en línea) / `429` |
| `POST` | `/logout` | `auth` | Cierra e invalida sesión, regenera token CSRF y registra `auth.logout`. | `302` → `/login` |
| `GET` | `/contrasena/olvide` | `guest` | Formulario para solicitar enlace de recuperación. | `200 OK` |
| `POST` | `/contrasena/olvide` | `guest`, `throttle:password-reset` | Genera token temporal si el usuario activo existe; responde siempre con mensaje neutro. | `302` con mensaje de estado neutro / `422` |
| `GET` | `/contrasena/restablecer/{token}` | `guest` | Formulario para ingresar nueva contraseña (`email` opcional por query, token en campo oculto). | `200 OK` |
| `POST` | `/contrasena/restablecer` | `guest` | Valida token vigente (`<= 60 min`, sin uso previo), correo y contraseña (`min:8`, `confirmed`). | `302` → `/login` / `422` (token inválido/expirado o validación) |

---

## 2. Rutas protegidas (`auth` + `active.user`)

Si un usuario autenticado tiene `is_active === false`, `EnsureUserIsActive` (`active.user`) invalida su sesión de inmediato y redirige a `/login` con mensaje en español (`"Tu cuenta ha sido desactivada. Contacta al líder de la PMO."`).

### 2.1 Panel inicial por rol

| Método | Ruta | Autorización | Propósito |
|---|---|---|---|
| `GET` | `/panel` | Cualquier usuario activo | Muestra bienvenida, rol activo y accesos permitidos según rol (`Superadmin`: usuarios, auditoría y proyectos en lectura; `Administrador`: sus proyectos asignados). |

### 2.2 Gestión de usuarios (exclusivo `Superadmin` — `UserPolicy`)

| Método | Ruta | Form Request / Reglas | Propósito | Códigos |
|---|---|---|---|---|
| `GET` | `/admin/usuarios` | `UserPolicy::viewAny` | Listado paginado con filtros (`search`, `role`, `status`) y estado vacío explicativo. | `200` / `403` |
| `GET` | `/admin/usuarios/crear` | `UserPolicy::create` | Formulario de alta de usuario. | `200` / `403` |
| `POST` | `/admin/usuarios` | `StoreUserRequest` (`name`, `email` único insensible a mayúsculas, `role`, `password` `min:8` + `confirmed`) | Crea usuario activo y registra `user.created`. | `302` → `/admin/usuarios` / `422` / `403` |
| `GET` | `/admin/usuarios/{user}/editar` | `UserPolicy::update` | Formulario de edición de nombre, correo y rol. | `200` / `403` / `404` |
| `PUT` | `/admin/usuarios/{user}` | `UpdateUserRequest` (`name`, `email`, `role`) | Actualiza usuario protegiendo al último Superadmin activo; registra `user.updated` y `user.role_changed`. | `302` → `/admin/usuarios` / `422` / `403` |
| `PATCH` | `/admin/usuarios/{user}/estado` | `UserPolicy::toggleStatus` | Activa o desactiva cuenta previa confirmación en `<dialog>`; impide desactivar al último Superadmin activo; registra `user.deactivated` / `user.activated`. | `302` → `/admin/usuarios` / `422` / `403` |

### 2.3 Proyectos asignados (aislamiento `ProjectPolicy`)

| Método | Ruta | Autorización | Propósito | Códigos |
|---|---|---|---|---|
| `GET` | `/proyectos` | `ProjectPolicy::viewAny` | Lista proyectos filtrados por `Project::visibleTo($user)` (Superadmin ve todos; Administrador ve solo donde `manager_id == $user->id`). | `200` |
| `GET` | `/proyectos/{project}` | `ProjectPolicy::view` | Muestra detalle del proyecto (`Superadmin` en modo lectura; `Administrador` asignado con edición habilitada; otro `Administrador` → `403`). | `200` / `403` / `404` |
| `PUT` | `/proyectos/{project}` | `ProjectPolicy::manage` (`UpdateProjectSummaryRequest`: `name`, `summary`) | Permite al `Administrador` asignado actualizar el resumen del proyecto; bloquea con `403` a otros gerentes y al `Superadmin` (solo lectura); audita `project.updated`. | `302` / `422` / `403` |

### 2.4 Bitácora de auditoría (exclusivo `Superadmin` — `AuditLogPolicy`)

| Método | Ruta | Autorización | Propósito | Códigos |
|---|---|---|---|---|
| `GET` | `/admin/auditoria` | `AuditLogPolicy::viewAny` | Consulta paginada (más reciente primero) con filtros: `actor_id`, `action`, `entity_type`, `date_from`, `date_to`. No existen rutas de edición ni borrado. | `200` / `403` |

---

## 3. Requisitos de UI y Accesibilidad (WCAG 2.2 AA)

- **Idioma y estructura**: `<html lang="es">`, regiones `<header>`, `<nav aria-label="...">`, `<main>`, `<footer>`, enlace de salto al contenido principal y un único `<h1>` por vista.
- **Formularios accesibles**: todo campo `<input>` y `<select>` tiene `<label for="...">` explícito, `autocomplete` apropiado (`email`, `current-password`, `new-password`, `name`), mensajes de error en línea vinculados con `aria-describedby` y `aria-invalid="true"` cuando hay error.
- **Confirmación de desactivación**: utiliza elemento nativo `<dialog>` con `.showModal()`, encabezado descriptivo, botón de cancelar y botón de confirmar con foco administrado y cierre por `Esc`.
- **Tablas de datos**: uso de `<table>`, `<caption>`, `<th scope="col">` y estados vacíos claros con enlace o instrucción del siguiente paso.
- **Responsive y foco**: usable en escritorio (`>= 1280px`) y tableta (`>= 768px`), contraste `>= 4.5:1` y foco `:focus-visible` de alto contraste.
