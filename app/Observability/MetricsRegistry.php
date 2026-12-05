<?php

declare(strict_types=1);

namespace App\Observability;

use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Registro de métricas compartido entre procesos PHP-FPM: un archivo JSON con bloqueo exclusivo (spec 011, FR-003).
 * Un fallo de E/S nunca interrumpe la petición.
 *
 * @phpstan-type Snapshot array{counters: array<string, array<string, array{labels: array<string, string>, value: float}>>, gauges: array<string, array<string, array{labels: array<string, string>, value: float}>>, histograms: array<string, array<string, array{labels: array<string, string>, buckets: array<string, int>, sum: float, count: int}>>}
 */
final class MetricsRegistry
{
    public function __construct(private readonly string $path) {}

    /**
     * @param  array<string, string>  $labels
     */
    public function increment(string $name, array $labels = [], float $by = 1.0): void
    {
        $this->mutate(static function (array &$data) use ($name, $labels, $by): void {
            $key = self::key($labels);
            $data['counters'][$name][$key] ??= ['labels' => $labels, 'value' => 0.0];
            $data['counters'][$name][$key]['value'] += $by;
        });
    }

    /**
     * @param  array<string, string>  $labels
     */
    public function set(string $name, array $labels, float $value): void
    {
        $this->mutate(static function (array &$data) use ($name, $labels, $value): void {
            $data['gauges'][$name][self::key($labels)] = ['labels' => $labels, 'value' => $value];
        });
    }

    /**
     * @param  array<string, string>  $labels
     * @param  list<float>  $buckets
     */
    public function observe(string $name, array $labels, float $value, array $buckets): void
    {
        $this->mutate(static function (array &$data) use ($name, $labels, $value, $buckets): void {
            $key = self::key($labels);
            $histogram = $data['histograms'][$name][$key] ?? ['labels' => $labels, 'buckets' => [], 'sum' => 0.0, 'count' => 0];
            foreach ($buckets as $bucket) {
                $le = (string) $bucket;
                $histogram['buckets'][$le] = ($histogram['buckets'][$le] ?? 0) + ($value <= $bucket ? 1 : 0);
            }
            $histogram['sum'] += $value;
            $histogram['count']++;
            $data['histograms'][$name][$key] = $histogram;
        });
    }

    /**
     * @return Snapshot
     */
    public function snapshot(): array
    {
        $handle = @fopen($this->path, 'c+');
        if ($handle === false) {
            return self::empty();
        }

        try {
            flock($handle, LOCK_SH);

            return $this->read($handle);
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    /**
     * @param  callable(Snapshot): void  $change
     */
    private function mutate(callable $change): void
    {
        try {
            $handle = @fopen($this->path, 'c+');
            if ($handle === false) {
                return;
            }

            try {
                flock($handle, LOCK_EX);
                $data = $this->read($handle);
                $change($data);
                ftruncate($handle, 0);
                rewind($handle);
                fwrite($handle, (string) json_encode($data));
                fflush($handle);
            } finally {
                flock($handle, LOCK_UN);
                fclose($handle);
            }
        } catch (Throwable $exception) {
            Log::debug('No se pudo registrar la métrica.', ['message' => $exception->getMessage()]);
        }
    }

    /**
     * @param  resource  $handle
     * @return Snapshot
     */
    private function read($handle): array
    {
        rewind($handle);
        $raw = stream_get_contents($handle);
        $decoded = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;

        if (! is_array($decoded)) {
            return self::empty();
        }

        $data = $decoded + self::empty();
        foreach (['counters', 'gauges'] as $type) {
            foreach ($data[$type] as $name => $series) {
                foreach ($series as $key => $entry) {
                    $data[$type][$name][$key]['value'] = (float) $entry['value'];
                }
            }
        }
        foreach ($data['histograms'] as $name => $series) {
            foreach ($series as $key => $entry) {
                $data['histograms'][$name][$key]['sum'] = (float) $entry['sum'];
            }
        }

        return $data;
    }

    /**
     * @return Snapshot
     */
    private static function empty(): array
    {
        return ['counters' => [], 'gauges' => [], 'histograms' => []];
    }

    /**
     * @param  array<string, string>  $labels
     */
    private static function key(array $labels): string
    {
        ksort($labels);

        return hash('sha256', (string) json_encode($labels));
    }
}
