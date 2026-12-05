# Quickstart: Fase de Cierre

```bash
docker compose up -d
docker compose exec -T -u 1000:1000 -e HOME=/tmp app php artisan migrate:fresh --seed --force
```

## Recorrido manual

1. Como Superadmin crear un gerente y un proyecto; llevarlo hasta `Cierre` (con línea base, tareas, horas, entregables, una solicitud de cambio aprobada y una lección), aprobando cada paso.
2. En `/proyectos/{id}/cierre`: ver las condiciones. Dejar un entregable sin aceptar y comprobar que aparece como pendiente; aceptarlo desde la pantalla de entregables (permitido en `Cierre`).
3. Generar el informe en `/cierre/informe`: revisar alcance, cronograma, costo, calidad y versiones; regenerarlo y ver el número de generación.
4. En `/cierre/lecciones`: marcar una lección como compartida, confirmar la consolidación con un resumen; editar una lección y comprobar que la consolidación queda invalidada.
5. Con las condiciones cumplidas, solicitar el cierre desde la ficha; como Superadmin aprobarlo y comprobar que el proyecto queda archivado, en solo lectura, con `closed_phase_snapshots.cierre.artifacts`.
6. Como gerente de otro proyecto abrir `/lecciones`: solo se ven las lecciones compartidas del proyecto archivado.

## Verificaciones

```bash
npm run build
docker compose exec -T -u 1000:1000 -e HOME=/tmp app ./vendor/bin/pint --test
docker compose exec -T -u 1000:1000 -e HOME=/tmp app ./vendor/bin/phpstan analyse --memory-limit=512M
docker compose exec -T -u 1000:1000 -e HOME=/tmp app ./vendor/bin/pest --coverage --min=80
```

Nota: `pest` limpia las colecciones de la base local; sembrar datos de prueba manuales después de correr los tests.
