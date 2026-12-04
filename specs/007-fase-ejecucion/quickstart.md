# Quickstart: Fase de Ejecución

```bash
docker compose up -d
docker compose exec -T -u 1000:1000 -e HOME=/tmp app php artisan migrate:fresh --seed --force
```

## Recorrido manual

1. Entrar como Superadmin (`admin@pmbok.local`) y crear un gerente y un proyecto asignado a él.
2. Como gerente, completar Inicio y Planificación (acta, interesados, plan mínimo) y solicitar el paso; como Superadmin aprobar ambos pasos hasta `Ejecución`.
3. En `/proyectos/{id}/ejecucion`: crear una tarea vinculada a una actividad y moverla a "En curso" y "Hecha".
4. Registrar una entrada de trabajo (fecha de hoy, 4 h, 100,00) y comprobar los totales.
5. Crear un incidente crítico, ver que `eje-incidentes-aceptacion` queda pendiente y resolverlo.
6. En `Entregables`: presentar un elemento de alcance, rechazarlo con motivo, volver a presentarlo y aceptarlo.
7. Comprobar que los tres entregables `eje-*` quedan completos, solicitar el paso a `Seguimiento y control` y que, al aprobarlo, `closed_phase_snapshots.ejecucion.artifacts` contiene el resumen.

## Verificaciones

```bash
npm run build
docker compose exec -T -u 1000:1000 -e HOME=/tmp app ./vendor/bin/pint --test
docker compose exec -T -u 1000:1000 -e HOME=/tmp app ./vendor/bin/phpstan analyse --memory-limit=512M
docker compose exec -T -u 1000:1000 -e HOME=/tmp app ./vendor/bin/pest --coverage --min=80
```
