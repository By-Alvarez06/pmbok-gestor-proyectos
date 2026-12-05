<?php

declare(strict_types=1);

use Database\Seeders\DemoPortfolioSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

const DOC_FILES = [
    'README.md',
    'docs/auditoria-ux.md',
    'docs/arquitectura.md',
    'docs/modelo-de-datos.md',
    'docs/guia-superadmin.md',
    'docs/guia-gerente.md',
    'docs/observabilidad.md',
];

function docPath(string $file): string
{
    return dirname(__DIR__, 2).'/'.$file;
}

function docText(string $file): string
{
    return (string) file_get_contents(docPath($file));
}

/**
 * @return list<string> URIs de las rutas registradas, con parámetros normalizados a {x}
 */
function registeredUris(): array
{
    return collect(Route::getRoutes()->getRoutes())
        ->map(fn ($route): string => '/'.ltrim((string) preg_replace('/\{[^}]+\}/', '{x}', $route->uri()), '/'))
        ->unique()->values()->all();
}

it('entrega todos los documentos previstos y no están vacíos', function (string $file): void {
    expect(file_exists(docPath($file)))->toBeTrue()
        ->and(strlen(docText($file)))->toBeGreaterThan(500);
})->with(DOC_FILES);

it('las rutas citadas en las guías existen en la aplicación', function (string $file): void {
    preg_match_all('/`(\/[a-z0-9\/{}\-_]*)`/i', docText($file), $matches);
    $uris = registeredUris();
    $unknown = [];

    foreach (array_unique($matches[1]) as $path) {
        $normalized = '/'.trim((string) preg_replace('/\{[^}]+\}/', '{x}', $path), '/');
        $found = false;
        foreach ($uris as $uri) {
            $pattern = '#^'.str_replace('\{x\}', '[^/]+', preg_quote($uri, '#')).'$#';
            if ($uri === $normalized || preg_match($pattern, $normalized) === 1 || str_starts_with($uri, $normalized.'/')) {
                $found = true;
                break;
            }
        }
        if (! $found) {
            $unknown[] = $path;
        }
    }

    expect($unknown)->toBe([]);
})->with(['docs/guia-superadmin.md', 'docs/guia-gerente.md']);

it('los comandos de artisan citados en la documentación existen', function (): void {
    $commands = array_keys(Artisan::all());
    $unknown = [];

    foreach (DOC_FILES as $file) {
        preg_match_all('/php artisan ([a-z:\-]+)/', docText($file), $matches);
        foreach (array_unique($matches[1]) as $name) {
            if (! in_array($name, $commands, true)) {
                $unknown[] = $file.': '.$name;
            }
        }
    }

    expect($unknown)->toBe([]);
});

it('el README documenta el comando de demostración y las credenciales de la demo', function (): void {
    $readme = docText('README.md');

    expect($readme)->toContain('php artisan demo:cargar')
        ->and($readme)->toContain('admin@pmbok.local')
        ->and($readme)->toContain('gerente.a@pmbok.local')
        ->and($readme)->toContain('DEMO-VERDE')
        ->and($readme)->toContain('docs/auditoria-ux.md');

    foreach (['DEMO-VERDE', 'DEMO-AMBAR', 'DEMO-ROJO', 'DEMO-INICIO', 'DEMO-ARCHIVO'] as $code) {
        expect(in_array($code, DemoPortfolioSeeder::PROJECTS, true))->toBeTrue();
    }
});

it('el README enlaza los documentos de la carpeta docs', function (): void {
    $readme = docText('README.md');

    foreach (['docs/arquitectura.md', 'docs/modelo-de-datos.md', 'docs/guia-superadmin.md', 'docs/guia-gerente.md', 'docs/observabilidad.md'] as $link) {
        expect($readme)->toContain($link);
    }
});

it('el modelo de datos describe todas las colecciones de los modelos', function (): void {
    $doc = docText('docs/modelo-de-datos.md');
    $missing = [];

    foreach (glob(dirname(__DIR__, 2).'/app/Models/*.php') ?: [] as $file) {
        if (preg_match("/protected \\\$table = '([a-z_]+)'/", (string) file_get_contents($file), $m) === 1 && ! str_contains($doc, '`'.$m[1].'`')) {
            $missing[] = $m[1];
        }
    }

    expect($missing)->toBe([]);
});
