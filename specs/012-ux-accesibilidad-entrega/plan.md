# Implementation Plan: Auditoría de UX y accesibilidad, demo y documentación

**Branch**: `012-ux-accesibilidad-entrega` | **Date**: 2026-12-04 | **Spec**: [spec.md](spec.md)

## Summary

`DemoPortfolioSeeder` (cinco proyectos y cuatro usuarios con datos coherentes creados con modelos y servicios del dominio) y el comando `demo:cargar`. Una auditoría de accesibilidad como prueba Pest (`AccessibilityAuditTest`) con un analizador de HTML reutilizable (`tests/Support/HtmlAudit.php`, `DOMDocument`) que recorre las rutas GET por rol y verifica la cobertura de rutas. `docs/auditoria-ux.md` con las diez heurísticas y la lista WCAG 2.2 AA manual. Correcciones derivadas. `docs/arquitectura.md`, `docs/modelo-de-datos.md`, `docs/guia-superadmin.md`, `docs/guia-gerente.md` y README final; una prueba verifica que lo documentado existe.

## Technical Context

PHP 8.4 / Laravel 13, Pest, `DOMDocument`/`DOMXPath` (extensión `dom` incluida). Sin dependencias nuevas.

## Constitution Check

| Principio | Evaluación | Estado |
|---|---|---|
| VI. Accesibilidad | La auditoría la verifica de forma continua | PASA |
| IV. Test-First | La auditoría y las pruebas de la demo se escriben antes de las correcciones | PASA |
| VII. MVC simple | Un seeder, un comando, un analizador solo de pruebas | PASA |
| Datos de demostración (constitución) | 1 Superadmin, 3 gerentes y 5 proyectos en distintas fases y salud | PASA |

## Decisiones de diseño

1. **Demo con servicios del dominio** (`PhaseEngineService`, `ProjectPlanService`, `TaskService`, etc.) cuando exista una operación pública; cuando no, creación directa de modelos dentro del seeder con los mismos campos que las fábricas. Idempotencia por `code` de proyecto y `email` de usuario.
2. **Salud de la demo** (umbrales de `config/cmi.php` y `config/scorecard.php`): `DEMO-VERDE` (Ejecución, al día, CPI ≥ 0,95), `DEMO-AMBAR` (Seguimiento y control, CPI entre 0,85 y 0,95), `DEMO-ROJO` (Planificación con más de 60 días en la fase y solicitud pendiente), `DEMO-INICIO` (Inicio con acta), `DEMO-ARCHIVO` (archivado tras el cierre). Fechas relativas a «hoy» para que el semáforo sea estable.
3. **Comando**: `php artisan demo:cargar {--fresh} {--force}`; `--fresh` ejecuta `migrate:fresh`; se niega en `production` sin `--force`; imprime una tabla con los usuarios y contraseñas (`SEED_DEMO_PASSWORD`).
4. **Auditoría**: `HtmlAudit::check(string $html): array` devuelve violaciones `[regla, detalle]`; reglas: `lang`, `title`, `h1-unico`, `salto`, `etiqueta-campo`, `tabla-caption`, `tabla-th-scope`, `nombre-accesible`, `img-alt`, `sin-handlers`, `id-duplicado`. El enlace de salto debe apuntar a `#contenido-principal`.
5. **Cobertura de rutas**: se listan las rutas GET con `Route::getRoutes()`; las que llevan parámetros se resuelven con datos de la demo; las no auditables (descargas PDF/Excel, `/metrics`, `/health`) se excluyen con motivo en una lista explícita.
6. **Evaluación**: `docs/auditoria-ux.md` con tabla (id, heurística o criterio, pantalla, gravedad, descripción, corrección, estado). Las correcciones se implementan en vistas y se protegen con la auditoría.
7. **Documentación verificada**: una prueba extrae de la documentación las rutas entre acentos graves que empiezan por `/` y comprueba que existen en el enrutador, y los comandos `artisan` citados.
8. **Fuera de alcance**: pruebas con lector de pantalla real, internacionalización, rediseño visual.
