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
