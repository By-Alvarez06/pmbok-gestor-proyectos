import test from 'node:test';
import assert from 'node:assert/strict';
import { buildQueries, collectSummary, evaluateSummary, parseScalar, queryScalar } from './collect-metrics.mjs';

const THRESHOLDS = { error_rate_percent: 5, p95_seconds: 1, memory_mb: null };
const vector = (value) => ({ data: { result: [{ value: [0, value] }] } });

test('interpreta el valor escalar de una respuesta de Prometheus', () => {
  assert.equal(parseScalar(vector('0.25')), 0.25);
  assert.equal(parseScalar(vector('NaN')), null);
  assert.equal(parseScalar({ data: { result: [] } }), null);
  assert.equal(parseScalar(undefined), null);
});

test('construye las consultas con la ventana indicada', () => {
  const queries = buildQueries('30s');
  assert.match(queries.p95Seconds, /histogram_quantile\(0\.95.*\[30s\]/);
  assert.match(queries.errorRatePercent, /status="5xx"/);
  assert.match(queries.memoryMb, /app_memory_peak_bytes\[30s\]/);
});

test('aprueba cuando las métricas están dentro de los umbrales', () => {
  const result = evaluateSummary({ p95Seconds: 0.2, errorRatePercent: 0, requestsPerSecond: 30, memoryMb: 20 }, THRESHOLDS);
  assert.deepEqual(result, { status: 'ok', failures: [] });
});

test('falla con tasa de errores o latencia sobre el umbral y explica por qué', () => {
  const result = evaluateSummary({ p95Seconds: 1.5, errorRatePercent: 7.5, requestsPerSecond: 10, memoryMb: 20 }, THRESHOLDS);
  assert.equal(result.status, 'fallido');
  assert.equal(result.failures.length, 2);
  assert.match(result.failures[0], /Tasa de errores 7\.50 % > 5 %/);
  assert.match(result.failures[1], /Latencia p95 1\.500 s > 1 s/);
});

test('aplica el umbral de memoria solo si está definido', () => {
  const values = { p95Seconds: 0.1, errorRatePercent: 0, requestsPerSecond: 1, memoryMb: 300 };
  assert.equal(evaluateSummary(values, THRESHOLDS).status, 'ok');
  assert.equal(evaluateSummary(values, { ...THRESHOLDS, memory_mb: 256 }).status, 'fallido');
});

test('devuelve sin datos cuando Prometheus no tiene series', () => {
  const result = evaluateSummary({ p95Seconds: null, errorRatePercent: null, requestsPerSecond: null, memoryMb: null }, THRESHOLDS);
  assert.equal(result.status, 'sin_datos');
});

test('consulta Prometheus y falla con un error legible si responde mal', async () => {
  const ok = async (url) => {
    assert.match(url, /\/api\/v1\/query\?query=/);
    return { ok: true, json: async () => vector('3') };
  };
  assert.equal(await queryScalar('http://prom:9090/', 'up', ok), 3);
  await assert.rejects(queryScalar('http://prom:9090', 'up', async () => ({ ok: false, status: 503 })), /503/);
});

test('recoge el resumen completo con las cuatro métricas', async () => {
  const answers = ['0.3', '0', '12.5', '48'];
  let call = 0;
  const summary = await collectSummary({
    prometheusUrl: 'http://prom:9090',
    window: '1m',
    thresholds: THRESHOLDS,
    fetchFn: async () => ({ ok: true, json: async () => vector(answers[call++]) }),
  });
  assert.equal(summary.p95Seconds, 0.3);
  assert.equal(summary.requestsPerSecond, 12.5);
  assert.equal(summary.memoryMb, 48);
  assert.equal(summary.status, 'ok');
  assert.ok(summary.collectedAt);
});
