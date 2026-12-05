<?php

declare(strict_types=1);

use Tests\Support\Contrast;

/** Paleta Tailwind usada por la interfaz (docs/auditoria-ux.md, WCAG 1.4.3 y 1.4.11). */
dataset('texto', [
    'texto principal slate-900 sobre blanco' => ['#0f172a', '#ffffff'],
    'texto secundario slate-700 sobre blanco' => ['#334155', '#ffffff'],
    'texto secundario slate-700 sobre fondo slate-50' => ['#334155', '#f8fafc'],
    'texto auxiliar slate-600 sobre blanco' => ['#475569', '#ffffff'],
    'enlace blue-900 sobre blanco' => ['#1e3a8a', '#ffffff'],
    'botón blanco sobre slate-900' => ['#ffffff', '#0f172a'],
    'error rose-700 sobre blanco' => ['#be123c', '#ffffff'],
    'aviso de error rose-900 sobre rose-50' => ['#881337', '#fff1f2'],
    'verde emerald-950 sobre emerald-50' => ['#022c22', '#ecfdf5'],
    'ámbar amber-950 sobre amber-50' => ['#451a03', '#fffbeb'],
    'rojo rose-950 sobre rose-50' => ['#4c0519', '#fff1f2'],
]);

dataset('componentes', [
    'borde de campo slate-500 sobre blanco' => ['#64748b', '#ffffff'],
    'indicador de foco blue-700 sobre blanco' => ['#1d4ed8', '#ffffff'],
    'indicador de foco blue-700 sobre slate-50' => ['#1d4ed8', '#f8fafc'],
]);

it('cumple 4.5:1 en el texto', function (string $foreground, string $background): void {
    expect(Contrast::ratio($foreground, $background))->toBeGreaterThanOrEqual(4.5);
})->with('texto');

it('cumple 3:1 en componentes de interfaz y foco', function (string $foreground, string $background): void {
    expect(Contrast::ratio($foreground, $background))->toBeGreaterThanOrEqual(3.0);
})->with('componentes');

it('detecta el borde slate-400 que no cumple 3:1', function (): void {
    expect(Contrast::ratio('#94a3b8', '#ffffff'))->toBeLessThan(3.0);
});

it('no deja bordes de campo con contraste insuficiente en las vistas', function (): void {
    $offenders = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 2).'/resources/views')) as $file) {
        if ($file->isFile() && str_ends_with($file->getFilename(), '.blade.php') && $file->getFilename() !== 'welcome.blade.php'
            && str_contains((string) file_get_contents($file->getPathname()), 'border-slate-400')) {
            $offenders[] = $file->getFilename();
        }
    }

    expect($offenders)->toBe([]);
});
