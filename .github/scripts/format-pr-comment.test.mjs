import test from 'node:test';
import assert from 'node:assert/strict';
import { COMMENT_MARKER, formatPrComment } from './format-pr-comment.mjs';

test('formatea el comentario aprobado con todas las métricas y enlace a SonarQube', () => {
  const body = formatPrComment({
    staticAnalysisResult: 'success',
    testsResult: 'success',
    qualityGateResult: 'success',
    testsTotal: '12',
    testsPassed: '12',
    testsFailed: '0',
    coveragePct: '89.1',
    sonarUrl: 'https://sonar.ejemplo/dashboard?id=pmbok-gestor-proyectos&pullRequest=1',
    workflowUrl: 'https://github.com/org/repo/actions/runs/123',
  });

  assert.ok(body.startsWith(COMMENT_MARKER));
  assert.match(body, /Análisis estático \(Pint \+ Larastan\) \| ✅ Aprobado/);
  assert.match(body, /Suite de pruebas \(Pest\) \| ✅ Aprobado \| 12 totales · 12 aprobadas · 0 fallidas/);
  assert.match(body, /Cobertura de código \| ✅ 89\.1 %/);
  assert.match(body, /Quality Gate \(SonarQube\) \| ✅ Aprobado \| \[Ver informe detallado en SonarQube\]\(https:\/\/sonar\.ejemplo\/dashboard\?id=pmbok-gestor-proyectos&pullRequest=1\)/);
  assert.match(body, /Listo para revisión y fusión\./);
});

test('informa el fallo temprano en análisis estático y marca etapas posteriores como omitidas', () => {
  const body = formatPrComment({
    staticAnalysisResult: 'failure',
    testsResult: 'skipped',
    qualityGateResult: 'skipped',
    workflowUrl: 'https://github.com/org/repo/actions/runs/124',
  });

  assert.ok(body.includes(COMMENT_MARKER));
  assert.match(body, /Análisis estático \(Pint \+ Larastan\) \| ❌ Fallido/);
  assert.match(body, /Suite de pruebas \(Pest\) \| ⏭️ Omitido/);
  assert.match(body, /Cobertura de código \| ⏭️ Omitido/);
  assert.match(body, /Quality Gate \(SonarQube\) \| ⏭️ Omitido/);
  assert.match(body, /Bloqueado/);
});

test('informa el fallo cuando fallan las pruebas antes del Quality Gate', () => {
  const body = formatPrComment({
    staticAnalysisResult: 'success',
    testsResult: 'failure',
    qualityGateResult: 'skipped',
    testsTotal: '12',
    testsPassed: '10',
    testsFailed: '2',
    coveragePct: '74.0',
    workflowUrl: 'https://github.com/org/repo/actions/runs/125',
  });

  assert.match(body, /Análisis estático \(Pint \+ Larastan\) \| ✅ Aprobado/);
  assert.match(body, /Suite de pruebas \(Pest\) \| ❌ Fallido \| 12 totales · 10 aprobadas · 2 fallidas/);
  assert.match(body, /Cobertura de código \| ⚠️ 74\.0 %/);
  assert.match(body, /Quality Gate \(SonarQube\) \| ⏭️ Omitido/);
  assert.match(body, /Bloqueado/);
});

test('informa el bloqueo cuando falla el Quality Gate o SonarQube no está disponible sin exponer credenciales', () => {
  const body = formatPrComment({
    staticAnalysisResult: 'success',
    testsResult: 'success',
    qualityGateResult: 'failure',
    testsTotal: '12',
    testsPassed: '12',
    testsFailed: '0',
    coveragePct: '76.5',
    sonarUrl: '',
    workflowUrl: 'https://github.com/org/repo/actions/runs/126',
  });

  assert.match(body, /Cobertura de código \| ⚠️ 76\.5 %/);
  assert.match(body, /Quality Gate \(SonarQube\) \| ❌ Fallido/);
  assert.match(body, /\[Ver detalle de ejecución\]\(https:\/\/github\.com\/org\/repo\/actions\/runs\/126\)/);
  assert.match(body, /Bloqueado/);
  assert.doesNotMatch(body, /SONAR_TOKEN|squ_/i);
});

const OBSERVABILITY_OK = {
  status: 'ok',
  p95Seconds: 0.2191,
  errorRatePercent: 0,
  requestsPerSecond: 29.4,
  memoryMb: 2,
  thresholds: { error_rate_percent: 5, p95_seconds: 1, memory_mb: null },
  failures: [],
};

const APPROVED = { staticAnalysisResult: 'success', testsResult: 'success', qualityGateResult: 'success', coveragePct: '90' };

test('no añade la sección de observabilidad si no hay medición configurada', () => {
  const body = formatPrComment(APPROVED);
  assert.doesNotMatch(body, /Observabilidad/);
});

test('muestra las cuatro métricas, los umbrales y el enlace al panel', () => {
  const body = formatPrComment({
    ...APPROVED,
    observabilityResult: 'success',
    observabilitySummary: JSON.stringify(OBSERVABILITY_OK),
    dashboardUrl: 'https://grafana.ejemplo/d/pmbok-app',
  });

  assert.match(body, /Observabilidad \(carga corta\) \| ✅ Aprobado \| p95 0\.219 s · errores 0\.00 % · 29\.4 req\/s · memoria 2\.0 MB/);
  assert.match(body, /\| Latencia p95 \| 0\.219 s \| ≤ 1 s \|/);
  assert.match(body, /\| Tasa de errores \| 0\.00 % \| ≤ 5 % \|/);
  assert.match(body, /\| Peticiones por segundo \| 29\.4 req\/s \| Informativo \|/);
  assert.match(body, /\| Memoria \(pico por petición\) \| 2\.0 MB \| Informativo \|/);
  assert.match(body, /\[Ver panel de monitoreo\]\(https:\/\/grafana\.ejemplo\/d\/pmbok-app\)/);
});

test('marca como fallida la medición que supera los umbrales y lista los motivos', () => {
  const body = formatPrComment({
    ...APPROVED,
    observabilityResult: 'success',
    observabilitySummary: { ...OBSERVABILITY_OK, status: 'fallido', errorRatePercent: 8, failures: ['Tasa de errores 8.00 % > 5 %'] },
    artifactUrl: 'https://github.com/org/repo/actions/runs/9',
  });

  assert.match(body, /Observabilidad \(carga corta\) \| ❌ Fallido/);
  assert.match(body, /- ❌ Tasa de errores 8\.00 % > 5 %/);
  assert.match(body, /\[Descargar resumen y panel \(artefacto observability-report\)\]\(https:\/\/github\.com\/org\/repo\/actions\/runs\/9\)/);
});

test('indica que la medición no está disponible sin ocultar las demás etapas', () => {
  const body = formatPrComment({ ...APPROVED, observabilityResult: 'failure', observabilityReason: 'Prometheus no arrancó | reintenta' });

  assert.match(body, /Observabilidad \(carga corta\) \| ⚠️ No disponible \| Prometheus no arrancó reintenta/);
  assert.match(body, /Análisis estático \(Pint \+ Larastan\) \| ✅ Aprobado/);
  assert.match(body, /Listo para revisión y fusión\./);
});

test('omite la medición cuando una etapa previa falló', () => {
  const body = formatPrComment({ staticAnalysisResult: 'failure', observabilityResult: 'skipped' });
  assert.match(body, /Observabilidad \(carga corta\) \| ⏭️ Omitido/);
});

test('sanea valores inesperados y descarta enlaces no http', () => {
  const body = formatPrComment({
    ...APPROVED,
    observabilityResult: 'success',
    observabilitySummary: { status: 'ok', p95Seconds: 'NaN', errorRatePercent: null, requestsPerSecond: 'x', memoryMb: undefined, thresholds: {}, failures: ['a|b\nc'] },
    dashboardUrl: 'javascript:alert(1)',
  });

  assert.match(body, /p95 Sin datos · errores Sin datos/);
  assert.doesNotMatch(body, /javascript:/);
  assert.match(body, /Sin enlace disponible/);
  assert.match(body, /- ❌ a b c/);
});

test('trata un resumen ilegible como medición no disponible', () => {
  const body = formatPrComment({ ...APPROVED, observabilityResult: 'success', observabilitySummary: '{roto' });
  assert.match(body, /Observabilidad \(carga corta\) \| ⚠️ No disponible/);
});
