export const COMMENT_MARKER = '<!-- pmbok-quality-report -->';

function sanitizeUrl(candidate) {
  if (typeof candidate !== 'string') {
    return '';
  }

  const trimmed = candidate.trim();
  if (!/^https?:\/\//i.test(trimmed)) {
    return '';
  }

  try {
    const parsed = new URL(trimmed);
    parsed.username = '';
    parsed.password = '';
    return parsed.toString();
  } catch {
    return '';
  }
}

function formatStaticAnalysisRow(result) {
  if (result === 'success') {
    return '| Análisis estático (Pint + Larastan) | ✅ Aprobado | Sin incidencias de estilo ni tipado |';
  }

  return '| Análisis estático (Pint + Larastan) | ❌ Fallido | Se detectaron errores de compilación, estilo o análisis estático |';
}

function formatTestsRow(result, { testsTotal, testsPassed, testsFailed }) {
  if (result === 'skipped') {
    return '| Suite de pruebas (Pest) | ⏭️ Omitido | Bloqueado por fallo en análisis estático |';
  }

  const total = testsTotal ?? '0';
  const passed = testsPassed ?? '0';
  const failed = testsFailed ?? '0';
  const summary = `${total} totales · ${passed} aprobadas · ${failed} fallidas`;

  if (result === 'success') {
    return `| Suite de pruebas (Pest) | ✅ Aprobado | ${summary} |`;
  }

  return `| Suite de pruebas (Pest) | ❌ Fallido | ${summary} |`;
}

function formatCoverageRow(testsResult, coveragePct) {
  if (testsResult === 'skipped') {
    return '| Cobertura de código | ⏭️ Omitido | No generada |';
  }

  const parsed = Number.parseFloat(String(coveragePct ?? ''));
  if (!Number.isFinite(parsed)) {
    return '| Cobertura de código | ⚠️ N/D | No se pudo calcular el porcentaje de cobertura (umbral mínimo: 80 %) |';
  }

  const icon = parsed >= 80 ? '✅' : '⚠️';
  return `| Cobertura de código | ${icon} ${parsed.toFixed(1)} % | Umbral mínimo requerido: 80 % |`;
}

function formatQualityGateRow(result, sonarUrl, workflowUrl) {
  if (result === 'skipped') {
    return '| Quality Gate (SonarQube) | ⏭️ Omitido | Bloqueado por etapa previa fallida |';
  }

  const safeSonarUrl = sanitizeUrl(sonarUrl);
  const safeWorkflowUrl = sanitizeUrl(workflowUrl);
  const link = safeSonarUrl
    ? `[Ver informe detallado en SonarQube](${safeSonarUrl})`
    : (safeWorkflowUrl ? `[Ver detalle de ejecución](${safeWorkflowUrl})` : 'Sin enlace disponible');

  if (result === 'success') {
    return `| Quality Gate (SonarQube) | ✅ Aprobado | ${link} |`;
  }

  return `| Quality Gate (SonarQube) | ❌ Fallido | No superado o servicio no disponible (${link}) |`;
}

function toNumber(value) {
  const parsed = Number.parseFloat(String(value ?? ''));
  return Number.isFinite(parsed) ? parsed : null;
}

function parseSummary(summary) {
  if (typeof summary === 'string') {
    try {
      return JSON.parse(summary);
    } catch {
      return null;
    }
  }
  return summary && typeof summary === 'object' ? summary : null;
}

function plain(text) {
  return String(text ?? '').replace(/[|\r\n`]/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 200);
}

function metricText(value, digits, unit) {
  const number = toNumber(value);
  return number === null ? 'Sin datos' : `${number.toFixed(digits)} ${unit}`;
}

function observabilityLink({ dashboardUrl, artifactUrl, workflowUrl }) {
  const dashboard = sanitizeUrl(dashboardUrl);
  if (dashboard) {
    return `[Ver panel de monitoreo](${dashboard})`;
  }
  const artifact = sanitizeUrl(artifactUrl) || sanitizeUrl(workflowUrl);
  return artifact ? `[Descargar resumen y panel (artefacto observability-report)](${artifact})` : 'Sin enlace disponible';
}

export function formatObservability(input = {}) {
  if (input.observabilityResult === undefined && input.observabilitySummary === undefined) {
    return { row: null, section: [] };
  }

  const summary = parseSummary(input.observabilitySummary);
  if (input.observabilityResult === 'skipped' || input.observabilityResult === undefined && !summary) {
    return { row: '| Observabilidad (carga corta) | ⏭️ Omitido | Bloqueado por etapa previa fallida |', section: [] };
  }
  if (!summary || input.observabilityResult === 'failure') {
    const reason = plain(input.observabilityReason) || 'La medición no pudo ejecutarse; revisa el detalle de ejecución.';
    return { row: `| Observabilidad (carga corta) | ⚠️ No disponible | ${reason} |`, section: [] };
  }

  const thresholds = summary.thresholds ?? {};
  const p95 = metricText(summary.p95Seconds, 3, 's');
  const errors = metricText(summary.errorRatePercent, 2, '%');
  const rps = metricText(summary.requestsPerSecond, 1, 'req/s');
  const memory = metricText(summary.memoryMb, 1, 'MB');
  const failed = summary.status === 'fallido';
  const icon = summary.status === 'ok' ? '✅ Aprobado' : failed ? '❌ Fallido' : '⚠️ Sin datos';
  const link = observabilityLink(input);
  const failures = Array.isArray(summary.failures) ? summary.failures.map(plain) : [];

  const section = [
    '',
    '### Observabilidad (prueba de carga corta en entorno temporal)',
    '',
    '| Métrica | Valor | Umbral |',
    '|---|---|---|',
    `| Latencia p95 | ${p95} | ≤ ${toNumber(thresholds.p95_seconds) ?? 1} s |`,
    `| Tasa de errores | ${errors} | ≤ ${toNumber(thresholds.error_rate_percent) ?? 5} % |`,
    `| Peticiones por segundo | ${rps} | Informativo |`,
    `| Memoria (pico por petición) | ${memory} | ${toNumber(thresholds.memory_mb) === null ? 'Informativo' : `≤ ${toNumber(thresholds.memory_mb)} MB`} |`,
    '',
    ...(failures.length > 0 ? failures.map((failure) => `- ❌ ${failure}`) : []),
    link,
  ];

  return {
    row: `| Observabilidad (carga corta) | ${icon} | p95 ${p95} · errores ${errors} · ${rps} · memoria ${memory} |`,
    section,
  };
}

function resolveIntegrationBanner({ staticAnalysisResult, testsResult, qualityGateResult }) {
  if (staticAnalysisResult === 'success' && testsResult === 'success' && qualityGateResult === 'success') {
    return '**Estado de integración:** Listo para revisión y fusión.';
  }

  if (staticAnalysisResult !== 'success') {
    return '**Estado de integración:** Bloqueado — corrige el build o análisis estático y vuelve a enviar cambios.';
  }

  if (testsResult !== 'success') {
    return '**Estado de integración:** Bloqueado — corrige las pruebas o cobertura mínima (80 %) y vuelve a enviar cambios.';
  }

  return '**Estado de integración:** Bloqueado — el Quality Gate no fue aprobado.';
}

export function formatPrComment(input = {}) {
  const staticAnalysisResult = input.staticAnalysisResult ?? 'failure';
  const testsResult = input.testsResult ?? 'skipped';
  const qualityGateResult = input.qualityGateResult ?? 'skipped';

  const rows = [
    formatStaticAnalysisRow(staticAnalysisResult),
    formatTestsRow(testsResult, input),
    formatCoverageRow(testsResult, input.coveragePct),
    formatQualityGateRow(qualityGateResult, input.sonarUrl, input.workflowUrl),
  ];

  const observability = formatObservability(input);
  if (observability.row) {
    rows.push(observability.row);
  }

  const banner = resolveIntegrationBanner({
    staticAnalysisResult,
    testsResult,
    qualityGateResult,
  });

  return [
    COMMENT_MARKER,
    '## Reporte de Calidad del Pull Request',
    '',
    '| Etapa | Resultado | Detalle |',
    '|---|---|---|',
    ...rows,
    '',
    banner,
    ...observability.section,
  ].join('\n');
}
