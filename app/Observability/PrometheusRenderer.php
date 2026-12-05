<?php

declare(strict_types=1);

namespace App\Observability;

/**
 * Convierte el registro al formato de texto de Prometheus (spec 011, FR-001).
 */
final class PrometheusRenderer
{
    /** @var array<string, string> */
    private const array HELP = [
        'app_http_requests_total' => 'Peticiones HTTP atendidas por método y clase de estado.',
        'app_http_request_duration_seconds' => 'Duración de las peticiones HTTP en segundos por plantilla de ruta.',
        'app_memory_peak_bytes' => 'Pico de memoria de la última petición atendida.',
        'app_up' => 'La aplicación responde (1).',
        'app_mongodb_up' => 'La base de datos MongoDB responde (1) o no (0).',
    ];

    /**
     * @param  array<string, mixed>  $snapshot
     */
    public function render(array $snapshot): string
    {
        $lines = [];

        foreach ((array) ($snapshot['counters'] ?? []) as $name => $series) {
            $lines = [...$lines, ...$this->header((string) $name, 'counter')];
            foreach ((array) $series as $entry) {
                $lines[] = $this->line((string) $name, (array) $entry['labels'], (float) $entry['value']);
            }
        }

        foreach ((array) ($snapshot['gauges'] ?? []) as $name => $series) {
            $lines = [...$lines, ...$this->header((string) $name, 'gauge')];
            foreach ((array) $series as $entry) {
                $lines[] = $this->line((string) $name, (array) $entry['labels'], (float) $entry['value']);
            }
        }

        foreach ((array) ($snapshot['histograms'] ?? []) as $name => $series) {
            $lines = [...$lines, ...$this->header((string) $name, 'histogram')];
            foreach ((array) $series as $entry) {
                $labels = (array) $entry['labels'];
                foreach ((array) $entry['buckets'] as $le => $count) {
                    $lines[] = $this->line($name.'_bucket', $labels + ['le' => (string) $le], (float) $count);
                }
                $lines[] = $this->line($name.'_bucket', $labels + ['le' => '+Inf'], (float) $entry['count']);
                $lines[] = $this->line($name.'_sum', $labels, (float) $entry['sum']);
                $lines[] = $this->line($name.'_count', $labels, (float) $entry['count']);
            }
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * @return list<string>
     */
    private function header(string $name, string $type): array
    {
        return ['# HELP '.$name.' '.(self::HELP[$name] ?? $name), '# TYPE '.$name.' '.$type];
    }

    /**
     * @param  array<string, string>  $labels
     */
    private function line(string $name, array $labels, float $value): string
    {
        $pairs = [];
        foreach ($labels as $label => $content) {
            $pairs[] = $label.'="'.str_replace(['\\', '"', "\n"], ['\\\\', '\\"', '\\n'], (string) $content).'"';
        }

        $formatted = floor($value) === $value && abs($value) < 1e15 ? (string) (int) $value : rtrim(rtrim(number_format($value, 6, '.', ''), '0'), '.');

        return $name.($pairs === [] ? '' : '{'.implode(',', $pairs).'}').' '.$formatted;
    }
}
