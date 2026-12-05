<?php

declare(strict_types=1);

it('mantiene configuradas las reglas de Pint y Larastan nivel 6', function (): void {
    $pintPath = base_path('pint.json');
    $phpstanPath = base_path('phpstan.neon');

    expect(file_exists($pintPath))->toBeTrue()
        ->and(file_exists($phpstanPath))->toBeTrue();

    $pintConfig = json_decode((string) file_get_contents($pintPath), true);
    $phpstanConfig = (string) file_get_contents($phpstanPath);

    expect($pintConfig)->toBe(['preset' => 'laravel'])
        ->and($phpstanConfig)->toContain('vendor/larastan/larastan/extension.neon')
        ->and($phpstanConfig)->toContain('level: 6')
        ->and($phpstanConfig)->toContain('- app');
});

it('configura SonarQube con las rutas de código, pruebas e informes Clover y JUnit', function (): void {
    $sonarPath = base_path('sonar-project.properties');

    expect(file_exists($sonarPath))->toBeTrue();

    $content = (string) file_get_contents($sonarPath);

    expect($content)->toContain('sonar.projectKey=By-Alvarez06_pmbok-gestor-proyectos')
        ->and($content)->toContain('sonar.organization=by-alvarez06')
        ->and($content)->toContain('sonar.sources=app')
        ->and($content)->toContain('sonar.tests=tests')
        ->and($content)->toContain('sonar.php.coverage.reportPaths=build/logs/clover.xml')
        ->and($content)->toContain('sonar.php.tests.reportPath=build/logs/junit.xml');
});

it('define el flujo de CI en GitHub Actions con etapas ordenadas y Quality Gate fail-closed', function (): void {
    $workflowPath = base_path('.github/workflows/ci.yml');

    expect(file_exists($workflowPath))->toBeTrue();

    $workflow = (string) file_get_contents($workflowPath);

    expect($workflow)->toContain('pull_request:')
        ->and($workflow)->toContain('push:')
        ->and($workflow)->toContain('concurrency:')
        ->and($workflow)->toContain('static-analysis:')
        ->and($workflow)->toContain('npm ci && npm run build')
        ->and($workflow)->toContain('./vendor/bin/pint --test')
        ->and($workflow)->toContain('./vendor/bin/phpstan analyse')
        ->and($workflow)->toContain('tests:')
        ->and($workflow)->toContain('needs: static-analysis')
        ->and($workflow)->toContain('mongo:8.0')
        ->and($workflow)->toContain('--coverage --min=80 --coverage-clover=build/logs/clover.xml --log-junit=build/logs/junit.xml')
        ->and($workflow)->toContain('quality-gate:')
        ->and($workflow)->toContain('needs: tests')
        ->and($workflow)->toContain('SONAR_TOKEN')
        ->and($workflow)->toContain('SONAR_HOST_URL')
        ->and($workflow)->toContain('SonarSource/sonarqube-scan-action@v5')
        ->and($workflow)->toContain('SonarSource/sonarqube-quality-gate-action')
        ->and($workflow)->toContain('node --test .github/scripts/format-pr-comment.test.mjs')
        ->and($workflow)->toContain('pr-comment:')
        ->and($workflow)->toContain('needs: [static-analysis, tests, quality-gate, observability]')
        ->and($workflow)->toContain("if: always() && github.event_name == 'pull_request'")
        ->and($workflow)->toContain('format-pr-comment.mjs');

    $formatterPath = base_path('.github/scripts/format-pr-comment.mjs');
    expect(file_exists($formatterPath))->toBeTrue()
        ->and((string) file_get_contents($formatterPath))->toContain('<!-- pmbok-quality-report -->');
});
