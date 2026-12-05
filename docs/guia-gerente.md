# Guía del gerente de proyecto (rol Administrador)

El gerente trabaja **solo en sus proyectos asignados**. Puede consultarlos y editarlos según la fase en que estén. Las áreas de administración (`/admin/*`) no están disponibles para este rol y devuelven acceso denegado.

**Acceso de la demostración** (tras `php artisan demo:cargar`): `gerente.a@pmbok.local`, `gerente.b@pmbok.local` o `gerente.c@pmbok.local`, con la contraseña que imprime el comando.

## 1. Empezar

1. Entra en `/login`. Si olvidaste la contraseña, usa `/contrasena/olvide`.
2. En `/proyectos` ves tus proyectos. Abre uno para ver el indicador de las cinco fases, los entregables y el historial.

## 2. Fase de Inicio

1. En `/proyectos/{id}/acta` completa el acta de constitución: objetivo, criterios de éxito, caso de negocio, alcance, hitos, presupuesto y fechas preliminares, y datos del sponsor. Guárdala como borrador y, cuando esté completa, márcala **lista para aprobación**. Si alguien más la editó, el sistema te avisa para que no pises sus cambios.
2. En `/proyectos/{id}/interesados` registra a los interesados con su poder e interés; la matriz los ubica solos. Si el nombre parece repetido, el sistema te avisa y puedes confirmar.
3. Cuando el Superadmin apruebe el acta y estén los entregables, solicita el paso a Planificación desde `/proyectos/{id}`.

## 3. Fase de Planificación

Abre `/proyectos/{id}/planificacion` y completa las secciones: enfoque de desarrollo, alcance y EDT, cronograma (con diagrama de Gantt y tabla), presupuesto, equipo, matriz RACI, riesgos, comunicaciones y calidad. Al aprobarse el paso a Ejecución, el plan queda como **línea base** congelada.

## 4. Fase de Ejecución

1. **Tablero** (`/proyectos/{id}/ejecucion`): crea tareas, muévelas entre columnas con «Mover a…» y actualiza su avance.
2. **Horas y costos** (`/proyectos/{id}/ejecucion/horas`): registra horas y costo real por tarea.
3. **Incidentes** (`/proyectos/{id}/ejecucion/incidentes`): registra y resuelve incidentes.
4. **Entregables** (`/proyectos/{id}/ejecucion/entregables`): presenta cada entregable y registra la aceptación del cliente en su nombre.

## 5. Seguimiento y control

1. En `/proyectos/{id}/seguimiento` elige una fecha de corte y revisa PV, EV, AC, CPI, SPI, EAC y los semáforos. Guarda la medición si quieres conservarla.
2. Registra solicitudes de cambio en `/proyectos/{id}/seguimiento/cambios`: bórrador → enviar. La decisión es del Superadmin.
3. Vigila riesgos en `/proyectos/{id}/seguimiento/riesgos` y anota lecciones en `/proyectos/{id}/seguimiento/lecciones`.

## 6. Cuadro de mando del proyecto

En `/proyectos/{id}/cmi` ves los 13 indicadores en cuatro perspectivas, con semáforo y tendencia. Algunos dependen de lo que **tú captures**: satisfacción del sponsor, horas de capacitación y movimientos del equipo. Sin esos datos aparecen como «Sin datos». Puedes exportar el cuadro a PDF o Excel.

## 7. Cierre

1. En `/proyectos/{id}/cierre` revisa las condiciones: todos los elementos de alcance con su entregable aceptado, ninguna solicitud de cambio pendiente, informe final generado y lecciones consolidadas.
2. Genera el informe en `/proyectos/{id}/cierre/informe`; se puede regenerar hasta pedir el cierre.
3. Consolida las lecciones en `/proyectos/{id}/cierre/lecciones` y marca cuáles compartes. Si cambias una lección después, debes consolidar de nuevo.
4. Solicita el cierre. Al aprobarse, el proyecto se **archiva** y pasa a solo lectura.

## 8. Biblioteca de lecciones

En `/lecciones` consultas las lecciones **compartidas** de proyectos archivados para aprovecharlas en los tuyos.

## Cuándo no puedo editar

| Situación | Motivo |
|---|---|
| El plan está en solo lectura | Estás fuera de Planificación o tienes una solicitud de paso pendiente |
| No puedo cambiar tareas | Solo se edita en Ejecución y Seguimiento y control, sin solicitud pendiente |
| Todo está en solo lectura | El proyecto está archivado |
| Veo «Acceso denegado» | El proyecto no es tuyo o la pantalla es de administración |
