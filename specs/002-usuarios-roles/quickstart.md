# Guía Rápida de Validación: Usuarios, roles, aislamiento y auditoría

**Feature Branch**: `002-usuarios-roles` | **Date**: 2026-12-02 | **Plan**: [plan.md](plan.md)

Esta guía describe los escenarios ejecutables para validar autenticación, recuperación de contraseña, gestión de usuarios, aislamiento por proyecto y bitácora de auditoría conforme a [http-auth-and-users.md](contracts/http-auth-and-users.md) y [authorization-and-audit.md](contracts/authorization-and-audit.md).

## Prerrequisitos e inicialización

1. Entorno base en ejecución (`docker compose up -d`).
2. Ejecutar las migraciones de MongoDB (creación de índices en `users`, `password_reset_tokens`, `audit_logs`, `projects`) y el seeder inicial del Superadmin:

   ```bash
   docker compose exec -T -u 1000:1000 app php artisan migrate --seed
   ```

   **Resultado esperado**: se crean los índices declarativos en MongoDB y queda disponible la cuenta Superadmin inicial definida en las variables de entorno/documentación local (`README.md`).

---

## Escenario 1: Autenticación, cierre de sesión y recuperación de contraseña

1. Abrir `http://localhost:8000/panel` sin sesión iniciada → redirige a `http://localhost:8000/login`.
2. Intentar iniciar sesión con contraseña incorrecta → muestra error genérico en español sin revelar si el correo existe.
3. Iniciar sesión con la cuenta **Superadmin** inicial → accede a `/panel` viendo enlaces a **Usuarios**, **Auditoría** y **Proyectos**.
4. Probar recuperación de contraseña en `http://localhost:8000/contrasena/olvide`:
   - Ingresar un correo inexistente → muestra mensaje neutro.
   - Ingresar un correo activo e inspeccionar el enlace temporal generado en `storage/logs/laravel.log` (`MAIL_MAILER=log`).
   - Abrir el enlace `/contrasena/restablecer/{token}`, establecer nueva contraseña (`>= 8` caracteres), iniciar sesión con ella y verificar que reutilizar el mismo enlace falla.

---

## Escenario 2: Gestión de usuarios por el Superadmin

1. Como **Superadmin**, ir a `/admin/usuarios` y crear dos usuarios con rol **Administrador** (`gerente1@pmbok.local` y `gerente2@pmbok.local`).
2. Editar un usuario y comprobar el registro en `/admin/auditoria` con `old_values` y `new_values`.
3. Abrir el diálogo de confirmación para desactivar una cuenta, confirmar la desactivación y comprobar que:
   - El usuario desactivado no puede iniciar sesión (y si tenía sesión abierta, es expulsado en su siguiente petición).
   - Si el único **Superadmin** activo intenta desactivarse o cambiar su rol a `Administrador`, la operación es bloqueada con mensaje explicativo en español.

---

## Escenario 3: Aislamiento estricto por proyecto

1. Con dos proyectos de prueba asignados respectivamente a `gerente1` y `gerente2`:
   - Iniciar sesión como `gerente1` y abrir `/proyectos`: solo visualiza su proyecto asignado.
   - Intentar abrir o actualizar directamente la URL `/proyectos/{id_proyecto_de_gerente2}`: recibe `403 Acceso denegado` y el intento queda registrado en `audit_logs` como `access.denied`.
   - Intentar abrir `/admin/usuarios` o `/admin/auditoria` como `gerente1`: recibe `403 Acceso denegado`.
2. Iniciar sesión como **Superadmin** y abrir `/proyectos/{id_proyecto_de_gerente2}`: visualiza el proyecto en modo lectura sin acciones de edición operativa.

---

## Escenario 4: Bitácora de auditoría y verificación automatizada de calidad

1. Como **Superadmin**, abrir `/admin/auditoria` y aplicar filtros por actor, acción (`user.created`, `access.denied`, `auth.login_succeeded`), entidad y rango de fechas.
2. Confirmar que los registros muestran autor, fecha/hora UTC, acción, entidad, valor anterior y valor nuevo sin contraseñas ni tokens en texto plano, y que no existen controles para editar o borrar registros.
3. Ejecutar la batería de calidad y cobertura dentro del contenedor `app`:

   ```bash
   docker compose exec -T -u 1000:1000 app ./vendor/bin/pint --test
   docker compose exec -T -u 1000:1000 app ./vendor/bin/phpstan analyse
   docker compose exec -T -u 1000:1000 app ./vendor/bin/pest --coverage --min=80 --coverage-clover=build/logs/clover.xml --log-junit=build/logs/junit.xml
   ```

   **Resultado esperado**: Pint sin incidencias, Larastan nivel 6 sin errores, todas las pruebas Pest aprobadas y cobertura `>= 80 %` en `Services` y `Policies`.
