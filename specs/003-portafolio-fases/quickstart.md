# Quickstart Validation: Portafolio de proyectos y motor de fases

**Feature**: `003-portafolio-fases`

## Prerrequisitos

- Rama `003-portafolio-fases` y servicios activos (`docker compose up -d`).
- Índices MongoDB y catálogo semilla PMBOK 7 inicializados:
  ```bash
  docker compose exec -T -u 1000:1000 -e HOME=/tmp app php artisan migrate --seed
  docker compose exec -T -u 1000:1000 -e HOME=/tmp app php artisan db:seed --force
  ```
- La segunda ejecución de `db:seed` no debe duplicar ni el Superadmin inicial (`admin@pmbok.local`) ni las 15 plantillas base de entregables (`phase_deliverable_templates`).

---

## Escenarios de validación punta a punta

### Escenario 1 — Alta, edición, reasignación y filtros del portafolio (Superadmin)
1. Iniciar sesión en `/login` con el Superadmin sembrado.
2. Verificar al menos dos cuentas con rol **Administrador** creadas desde `/admin/usuarios`.
3. Ir a `/proyectos` → `/admin/proyectos/crear`, registrar un proyecto (p. ej. `PMBOK-301`) asignado al Administrador A y confirmar que inicia en fase `Inicio` y estado `Activo`.
4. Verificar rechazo por código duplicado insensible a mayúsculas (`pmbok-301`) y rechazo si se intenta asignar a un Superadmin o usuario inactivo.
5. Editar en `/admin/proyectos/{id}/editar`, reasignar al Administrador B y comprobar en `/proyectos` los filtros combinados por `search`, `phase`, `manager_id` y `status`.

### Escenario 2 — Catálogo configurable de entregables PMBOK 7 (Superadmin)
1. Abrir `/admin/entregables` y verificar las 5 fases y sus entregables semilla con dominios PMBOK 7.
2. Crear un nuevo entregable obligatorio para `Inicio` asociado a al menos un dominio PMBOK 7 y verificar que aparece como pendiente en los proyectos cuya fase `Inicio` sigue abierta.
3. Desactivar dicho entregable usando el `<dialog>` de confirmación y confirmar que deja de bloquear el avance.

### Escenario 3 — Motor secuencial de fases, rechazo, aprobación y cierre en solo lectura
1. Iniciar sesión como el **Administrador** asignado al proyecto `PMBOK-301` y abrir `/proyectos/{id}`.
2. Confirmar que el stepper de las 5 fases indica `Inicio` como paso actual (`aria-current="step"`) y que el botón de solicitud de paso está bloqueado mientras falte algún entregable obligatorio.
3. Marcar todos los entregables obligatorios de `Inicio` con nota de evidencia y enviar la solicitud de paso a `Planificación`. Confirmar bloqueo de solicitudes duplicadas y de edición de entregables mientras está pendiente.
4. Como **Superadmin**, rechazar primero la solicitud con motivo obligatorio y comprobar que el proyecto sigue en `Inicio` mostrando el motivo al gerente.
5. Como **Administrador**, reenviar la solicitud y, como **Superadmin**, aprobarla con comentario: verificar avance automático a `Planificación`, snapshot congelado de `Inicio` e historial cronológico visible.
6. Probar un retroceso excepcional desde `Planificación` hacia `Inicio` con motivo obligatorio como Superadmin y luego recorrer secuencialmente hasta aprobar `Cierre`, comprobando que el proyecto pasa a `Archivado` (solo lectura).

### Escenario 4 — Aislamiento y auditoría transversal
1. Como **Administrador**, intentar acceder a `/admin/proyectos/crear`, `/admin/entregables` o aprobar/rechazar transiciones: debe devolver `403` y registrar `access.denied`.
2. Como **Superadmin**, abrir `/admin/auditoria` y verificar trazabilidad completa de `project.*`, `deliverable_template.*`, `project.deliverable_updated` y `phase_transition.*`.

---

## Verificación automatizada de calidad y accesibilidad

```bash
npm run build
docker compose exec -T -u 1000:1000 -e HOME=/tmp app ./vendor/bin/pint --test
docker compose exec -T -u 1000:1000 -e HOME=/tmp app ./vendor/bin/phpstan analyse --memory-limit=512M
docker compose exec -T -u 1000:1000 -e HOME=/tmp app ./vendor/bin/pest --coverage --min=80 --coverage-clover=build/logs/clover.xml --log-junit=build/logs/junit.xml
node --test .github/scripts/format-pr-comment.test.mjs
```
