# Tasks: CMI básico

- [x] T001 [P] Tests unitarios `tests/Unit/CmiServiceTest.php`: bordes de los tres umbrales, salud general = peor, días en fase desde transición aprobada o `created_at`, sin obligatorios, archivado
- [x] T002 [P] Tests de integración `tests/Feature/CmiTest.php`: CMI de proyecto (gerente, Superadmin, ajeno `403` auditado), portafolio (conteos por fase y gerente, alertas ordenadas, vacío, Administrador `403`), enlaces
- [x] T003 `config/cmi.php`, enum `HealthStatus`, objetos de valor `HealthIndicator`, `ProjectCmi`, `PortfolioCmi`
- [x] T004 `app/Services/CmiService.php` (`forProject`, `forPortfolio`) — hace pasar T001
- [x] T005 `ProjectPolicy::viewPortfolioCmi`, `CmiController`, rutas y `entity_type = cmi` en `bootstrap/app.php`
- [x] T006 Vistas `cmi/project`, `cmi/portfolio` y componente `health-badge`
- [x] T007 Enlaces en panel, ficha del proyecto y navegación principal — hace pasar T002
- [x] T008 Documentación (`CLAUDE.md`, `README.md`), Pint, Larastan, Pest `--min=80`

Commits: `feat(005): servicio de indicadores de salud del CMI`, `feat(005): pantallas del CMI de proyecto y de portafolio`, `docs(005): ...`.
