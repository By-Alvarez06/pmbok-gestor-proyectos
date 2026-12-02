# Contrato de CI/CD y Comentario Automático en Pull Requests

**Feature Branch**: `001-base-y-ci` | **Date**: 2026-12-02

## 1. Flujo y orden de ejecución (`.github/workflows/ci.yml`)

- **Disparadores**:
  - `pull_request` hacia `main` (`opened`, `synchronize`, `reopened`).
  - `push` sobre `main`.
- **Concurrencia**: agrupada por flujo y referencia (`cancel-in-progress: true` en PRs) para evitar ejecuciones obsoletas superpuestas.
- **Jobs y dependencias estrictas**:

| Orden | Job ID | `needs` | Condición de ejecución | Responsabilidad |
|---|---|---|---|---|
| 1 | `static-analysis` | `—` | Siempre | `composer install`, `npm ci && npm run build`, Laravel Pint (`./vendor/bin/pint --test`), Larastan (`./vendor/bin/phpstan analyse`). |
| 2 | `tests` | `static-analysis` | Éxito de etapa 1 | Servicio `mongo:8.0`, Pest con `pcov` generando `build/logs/clover.xml` y `build/logs/junit.xml`, `node --test .github/scripts/format-pr-comment.test.mjs`, extracción de métricas y publicación de artefactos. |
| 3 | `quality-gate` | `tests` | Éxito de etapa 2 | Descarga `clover.xml`, valida `SONAR_TOKEN` y `SONAR_HOST_URL` (*fail-closed*), ejecuta `SonarSource/sonarqube-scan-action@v5` y `sonarqube-quality-gate-action`. |
| 4 | `pr-comment` | `[static-analysis, tests, quality-gate]` | `if: always() && github.event_name == 'pull_request'` | Crea o actualiza en español el comentario único del PR usando el marcador `<!-- pmbok-quality-report -->`. |

## 2. Protección de rama en GitHub

Para hacer efectivo el bloqueo de fusión exigido por `FR-008`, la rama `main` DEBE configurar como comprobaciones requeridas (*Required status checks*):
1. `static-analysis`
2. `tests`
3. `quality-gate`

*(El job `pr-comment` no bloquea por sí mismo los *status checks* de código cuando ocurre un PR desde un *fork* con token de solo lectura, preservando así el comportamiento seguro descrito en los casos borde.)*

## 3. Secretos y configuración requerida

| Nombre | Tipo | Uso | Comportamiento si falta |
|---|---|---|---|
| `SONAR_TOKEN` | Secret | Autenticación contra SonarQube / SonarCloud | `quality-gate` falla en modo *fail-closed* bloqueando el merge. |
| `SONAR_HOST_URL` | Secret / Var | URL del servidor SonarQube (p. ej. instancia alojada o SonarCloud) | `quality-gate` falla en modo *fail-closed* bloqueando el merge. |
| `SONAR_PROJECT_KEY` | Var opcional | Sobrescribe `sonar.projectKey` de `sonar-project.properties` si se desea | Usa el valor por defecto en `sonar-project.properties`. |
| `GITHUB_TOKEN` | Automático | Publicación/actualización del comentario en el PR (`pull-requests: write`) | En PRs de *forks* con permiso restringido, registra aviso controlado sin exponer secretos. |

---

## 4. Formato del comentario automático en el PR

El job `pr-comment` identifica su comentario mediante el marcador invisible `<!-- pmbok-quality-report -->` al inicio del cuerpo. Si existe un comentario previo con ese marcador, lo actualiza (`updateComment`); de lo contrario crea uno nuevo (`createComment`).

### 4.1 Plantilla estándar (todas las etapas ejecutadas)

```markdown
<!-- pmbok-quality-report -->
## Reporte de Calidad del Pull Request

| Etapa | Resultado | Detalle |
|---|---|---|
| Análisis estático (Pint + Larastan) | ✅ Aprobado | Sin incidencias de estilo ni tipado |
| Suite de pruebas (Pest) | ✅ Aprobado | 12 totales · 12 aprobadas · 0 fallidas |
| Cobertura de código | ✅ 92.4 % | Umbral mínimo requerido: 80 % |
| Quality Gate (SonarQube) | ✅ Aprobado | [Ver informe detallado en SonarQube](https://sonar.ejemplo/dashboard?id=pmbok-gestor-proyectos&pullRequest=1) |

**Estado de integración:** Listo para revisión y fusión.
```

### 4.2 Plantilla ante fallo en etapa temprana (ejemplo: fallo en `static-analysis`)

```markdown
<!-- pmbok-quality-report -->
## Reporte de Calidad del Pull Request

| Etapa | Resultado | Detalle |
|---|---|---|
| Análisis estático (Pint + Larastan) | ❌ Fallido | Se detectaron errores de formato o análisis estático |
| Suite de pruebas (Pest) | ⏭️ Omitido | Bloqueado por fallo en análisis estático |
| Cobertura de código | ⏭️ Omitido | No generada |
| Quality Gate (SonarQube) | ⏭️ Omitido | Bloqueado por etapa previa fallida |

**Estado de integración:** Bloqueado — corrige el análisis estático y vuelve a enviar cambios.
```

### 4.3 Plantilla ante fallo de Quality Gate o indisponibilidad de SonarQube

```markdown
<!-- pmbok-quality-report -->
## Reporte de Calidad del Pull Request

| Etapa | Resultado | Detalle |
|---|---|---|
| Análisis estático (Pint + Larastan) | ✅ Aprobado | Sin incidencias |
| Suite de pruebas (Pest) | ✅ Aprobado | 12 totales · 12 aprobadas · 0 fallidas |
| Cobertura de código | ⚠️ 74.0 % | Umbral mínimo requerido: 80 % |
| Quality Gate (SonarQube) | ❌ Fallido | No superado o servicio no disponible ([Ver detalle](https://sonar.ejemplo/...)) |

**Estado de integración:** Bloqueado — el Quality Gate no fue aprobado.
```
