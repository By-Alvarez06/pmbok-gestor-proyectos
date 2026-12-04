# Quickstart: Seguimiento, control y cambios

```bash
docker compose up -d
docker compose exec -T -u 1000:1000 -e HOME=/tmp app php artisan migrate:fresh --seed --force
```

## Recorrido manual

1. Como Superadmin crear un gerente y un proyecto; llevarlo hasta `Seguimiento y control` (Inicio, Planificación con plan mínimo y Ejecución con tareas, horas y un entregable aceptado), aprobando cada paso.
2. En `/proyectos/{id}/seguimiento`: ver PV, EV, AC, CV, SV, CPI, SPI, EAC, ETC y VAC con semáforos; cambiar la fecha de corte y guardar una medición.
3. En `Cambios`: crear una solicitud de costo (cambiar el monto de una partida), completar el impacto y enviarla.
4. Como Superadmin aprobarla; comprobar en `Líneas base` la versión 2 con el cambio y la versión 1 intacta, y que el BAC del seguimiento cambió.
5. En `Riesgos`: cambiar el estado de un riesgo del plan a «Materializado» y agregar uno nuevo.
6. En `Lecciones`: registrar una lección.
7. Comprobar que los dos entregables `seg-*` quedan completos, solicitar el paso a `Cierre` y que, al aprobarlo, `closed_phase_snapshots.seguimiento_control.artifacts` contiene el resumen.

## Verificaciones

```bash
npm run build
docker compose exec -T -u 1000:1000 -e HOME=/tmp app ./vendor/bin/pint --test
docker compose exec -T -u 1000:1000 -e HOME=/tmp app ./vendor/bin/phpstan analyse --memory-limit=512M
docker compose exec -T -u 1000:1000 -e HOME=/tmp app ./vendor/bin/pest --coverage --min=80
```

Nota: `pest` limpia las colecciones de la base local; sembrar datos de prueba manuales después de correr los tests.
