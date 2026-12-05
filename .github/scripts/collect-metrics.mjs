import { readFile, writeFile } from 'node:fs/promises';
import { pathToFileURL } from 'node:url';

export const DEFAULT_THRESHOLDS = { error_rate_percent: 5, p95_seconds: 1, memory_mb: null };

export function buildQueries(window) {
  return {
    p95Seconds: `histogram_quantile(0.95, sum by (le) (rate(app_http_request_duration_seconds_bucket[${window}])))`,
    errorRatePercent: `100 * (sum(rate(app_http_requests_total{status="5xx"}[${window}])) or vector(0)) / sum(rate(app_http_requests_total[${window}]))`,
    requestsPerSecond: `sum(rate(app_http_requests_total[${window}]))`,
    memoryMb: `max_over_time(app_memory_peak_bytes[${window}]) / 1048576`,
  };
}

export function parseScalar(payload) {
  const raw = payload?.data?.result?.[0]?.value?.[1];
  const value = Number.parseFloat(String(raw ?? ''));
  return Number.isFinite(value) ? value : null;
}

export async function queryScalar(baseUrl, query, fetchFn = fetch) {
  const url = `${baseUrl.replace(/\/$/, '')}/api/v1/query?query=${encodeURIComponent(query)}`;
  const response = await fetchFn(url);
  if (!response.ok) {
    throw new Error(`Prometheus respondió ${response.status}`);
  }
  return parseScalar(await response.json());
}

export function evaluateSummary(values, thresholds = DEFAULT_THRESHOLDS) {
  const failures = [];
  if (values.errorRatePercent !== null && values.errorRatePercent > thresholds.error_rate_percent) {
    failures.push(`Tasa de errores ${values.errorRatePercent.toFixed(2)} % > ${thresholds.error_rate_percent} %`);
  }
  if (values.p95Seconds !== null && values.p95Seconds > thresholds.p95_seconds) {
    failures.push(`Latencia p95 ${values.p95Seconds.toFixed(3)} s > ${thresholds.p95_seconds} s`);
  }
  if (thresholds.memory_mb !== null && values.memoryMb !== null && values.memoryMb > thresholds.memory_mb) {
    failures.push(`Memoria ${values.memoryMb.toFixed(1)} MB > ${thresholds.memory_mb} MB`);
  }

  const hasData = Object.values(values).some((value) => value !== null);
  return { status: !hasData ? 'sin_datos' : failures.length === 0 ? 'ok' : 'fallido', failures };
}

export async function collectSummary({ prometheusUrl, window = '1m', thresholds = DEFAULT_THRESHOLDS, fetchFn = fetch }) {
  const queries = buildQueries(window);
  const values = {};
  for (const [name, query] of Object.entries(queries)) {
    values[name] = await queryScalar(prometheusUrl, query, fetchFn);
  }
  return { ...values, thresholds, ...evaluateSummary(values, thresholds), collectedAt: new Date().toISOString() };
}

async function main() {
  const args = Object.fromEntries(process.argv.slice(2).reduce((pairs, arg, index, all) => (arg.startsWith('--') ? [...pairs, [arg.slice(2), all[index + 1]]] : pairs), []));
  const thresholds = JSON.parse(await readFile(args.thresholds ?? 'observability/thresholds.json', 'utf8'));
  const summary = await collectSummary({ prometheusUrl: args.url ?? 'http://localhost:9090', window: args.window ?? '1m', thresholds });
  await writeFile(args.out ?? 'metrics-summary.json', JSON.stringify(summary, null, 2));
  console.log(JSON.stringify(summary, null, 2));
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
  main().catch((error) => {
    console.error(`No se pudieron recoger las métricas: ${error.message}`);
    process.exit(1);
  });
}
