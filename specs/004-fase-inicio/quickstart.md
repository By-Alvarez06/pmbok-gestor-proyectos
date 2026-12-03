# Quickstart: validar la fase de Inicio

**Feature**: `004-fase-inicio` · Detalle de rutas en [contracts/http-initiation.md](contracts/http-initiation.md) y de datos en [data-model.md](data-model.md).

## 1. Preparación

```bash
git checkout 004-fase-inicio
docker compose up -d
npm install && npm run build
docker compose exec -T -u 1000:1000 -e HOME=/tmp app php artisan migrate:fresh --seed --force
```

En entorno local, `--seed` ejecuta además `InitiationDemoSeeder`: dos gerentes (A y B, credenciales en `.env.example`) y tres proyectos del gerente A en `Inicio` (sin acta, con acta lista para aprobación y con acta aprobada). Los escenarios usan el proyecto sin acta; los otros dos sirven para revisar el panel PMO y el paso de fase sin repetir pasos.

## 2. Escenarios

| # | Pasos | Resultado esperado |
|---|---|---|
| 1 | Gerente A abre `/proyectos/{id}/acta` | Formulario precargado con nombre, fecha de inicio y presupuesto del proyecto; indicador de fases visible |
| 2 | Guarda solo el objetivo | Acta `Borrador`; aviso con los campos obligatorios que faltan; entregable "Acta de constitución" pendiente |
| 3 | Completa todos los obligatorios y guarda | Acta "Lista para aprobación"; entregable "Acta de constitución" completado sin marcarlo a mano |
| 4 | En `/proyectos/{id}` intenta marcar a mano "Aprobación inicial del sponsor" | No hay formulario; aparece "Se actualiza automáticamente"; un `PATCH` directo responde con error en español |
| 5 | Registra en `/proyectos/{id}/interesados` tres interesados: alto/alto, alto/bajo y bajo/bajo, el tercero sin estrategia | Cada uno en su cuadrante; el tercero con la estrategia "Monitorear" sugerida; entregable de interesados completado |
| 6 | Superadmin abre `/panel` | Contador "1 acta lista para aprobación" con enlace al acta |
| 7 | Superadmin devuelve el acta con un motivo | Acta vuelve a `Borrador`; el gerente ve el motivo; historial con la devolución |
| 8 | Gerente la deja lista otra vez; Superadmin la aprueba con sponsor, fecha y comentario | Acta `Aprobada`; entregable del sponsor completado; datos preliminares del proyecto (presupuesto, inicio y fin) actualizados con los del acta |
| 9 | Gerente edita el acta aprobada | Diálogo de anulación; al confirmar: `Borrador`, entregable del sponsor pendiente, decisión `anulada` en el historial. Repetir 8 para dejarla aprobada |
| 10 | Gerente B abre `/proyectos/{id}/acta` e `/interesados` | `403`, evento `access.denied` en `/admin/auditoria` |
| 11 | Gerente A solicita el paso; intenta añadir un interesado | Bloqueado con mensaje mientras la solicitud está pendiente |
| 12 | Superadmin aprueba el paso | Proyecto en `Planificación`; acta en solo lectura; interesados siguen editables; la instantánea de Inicio muestra acta e interesados |
| 13 | Revisar `/admin/auditoria` | Eventos `project_charter.*`, `stakeholder.*`, `project.deliverable_synced` y `project.preliminary_data_synced` con valores anterior y nuevo |

## 3. Verificaciones automáticas

```bash
docker compose exec -T -u 1000:1000 -e HOME=/tmp app ./vendor/bin/pint --test
docker compose exec -T -u 1000:1000 -e HOME=/tmp app ./vendor/bin/phpstan analyse --memory-limit=512M
docker compose exec -T -u 1000:1000 -e HOME=/tmp app ./vendor/bin/pest --coverage --min=80
```

Esperado: todo en verde y cobertura ≥ 80 % en `ProjectCharterService`, `StakeholderService`, `InitiationDeliverableSync`, `PhaseEngineService` y `ProjectPolicy`.
