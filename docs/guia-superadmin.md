# Guía del Superadmin (PMO)

El Superadmin administra usuarios, proyectos y catálogos, **decide** los pasos de fase, las actas y los cambios, y consulta el portafolio completo. No ejecuta el trabajo operativo de un proyecto: eso es del gerente asignado.

**Acceso de la demostración** (tras `php artisan demo:cargar`): `admin@pmbok.local` con la contraseña que imprime el comando. Cámbiala en cualquier entorno real.

## 1. Ver el portafolio

1. Entra en `/login`. Llegas al panel (`/panel`), que muestra los pasos de fase y las actas esperando tu decisión.
2. Abre `/proyectos`. Filtra por fase, estado o gerente. Ves todos los proyectos en lectura.
3. Abre el cuadro de mando del portafolio en `/cmi`: ranking de salud de peor a mejor y presupuesto total (BAC) frente al ejecutado (AC).
4. Descarga el portafolio con **Exportar a PDF** o **Exportar a Excel** (`/cmi/exportar/pdf`, `/cmi/exportar/excel`).

## 2. Crear usuarios y proyectos

1. En `/admin/usuarios/crear`, registra al gerente con el rol **Administrador**. Puedes desactivar una cuenta; el sistema no deja desactivar al último Superadmin activo.
2. En `/admin/proyectos/crear`, crea el proyecto y asígnale un gerente activo. Nace en **Inicio** y en estado **Activo**.
3. Para cambiar de gerente, usa **Editar** en `/proyectos`.

## 3. Decidir un paso de fase

1. El gerente completa los entregables obligatorios y solicita el paso. Verás la solicitud en el panel y en `/proyectos/{id}`.
2. Revisa los entregables y las condiciones de la fase.
3. **Aprueba** o **rechaza**. El rechazo exige un motivo. Al aprobar, la fase se congela en una instantánea.
4. Al aprobar `Cierre`, el proyecto pasa a **archivado** y queda en solo lectura. Solo se aprueba si se cumplen las condiciones de cierre (`/proyectos/{id}/cierre`).

## 4. Decidir el acta y los cambios

- **Acta de constitución** (`/proyectos/{id}/acta`): cuando está *lista para aprobación*, registra la decisión del sponsor. Al aprobarla, el presupuesto y las fechas preliminares pasan al proyecto.
- **Solicitudes de cambio** (`/proyectos/{id}/seguimiento/cambios`): aprueba o rechaza las pendientes. Al aprobar se crea una versión nueva e inmutable de la línea base (`/proyectos/{id}/seguimiento/lineas-base`).

## 5. Configurar el cuadro de mando

1. Abre `/admin/cmi/indicadores`.
2. Para cada uno de los 13 indicadores, ajusta la **meta** y los umbrales de **advertencia** y **crítico**. Los cambios quedan auditados.
3. Los semáforos del CMI usan estos valores de inmediato.

## 6. Catálogo de entregables

En `/admin/entregables` puedes crear, editar y desactivar los entregables por fase y vincularlos a los 8 dominios de desempeño del PMBOK 7. Los entregables que gestiona el sistema (acta, plan, tareas, etc.) no se marcan a mano.

## 7. Auditoría

`/admin/auditoria` lista la bitácora inmutable: quién hizo qué, cuándo y desde qué IP. Filtra por actor, acción o fecha. Los intentos de acceso denegado (403) también quedan registrados.

## 8. Biblioteca de lecciones

En `/lecciones` consultas las lecciones de **todos** los proyectos archivados, no solo las compartidas.

## Problemas frecuentes

| Síntoma | Qué hacer |
|---|---|
| No puedo aprobar el cierre | Revisa `/proyectos/{id}/cierre`: faltan entregables aceptados, hay cambios pendientes o falta el informe final |
| Un indicador dice «Sin datos» | El gerente aún no ha capturado esa información; no afecta la salud |
| El CMI exportado no coincide con la pantalla | Exporta de nuevo: ambos usan los mismos datos en el momento de la descarga |
