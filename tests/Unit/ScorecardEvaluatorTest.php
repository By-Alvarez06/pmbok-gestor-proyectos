<?php

declare(strict_types=1);

use App\Enums\CmiPerspective;
use App\Enums\IndicatorStatus;
use App\Services\ScorecardEvaluator;
use App\Support\Scorecard\IndicatorDefinition;

function definitionOf(string $direction, float $target, float $warning, float $critical, string $unit = 'ratio'): IndicatorDefinition
{
    return new IndicatorDefinition('x', CmiPerspective::Financiera, 'Indicador', $unit, $direction, $target, $warning, $critical, false);
}

it('evalúa el semáforo cuando mayor es mejor', function (): void {
    $evaluator = new ScorecardEvaluator;
    $definition = definitionOf('higher', 1.0, 0.95, 0.85);

    expect($evaluator->status($definition, 0.95))->toBe(IndicatorStatus::Verde)
        ->and($evaluator->status($definition, 0.9))->toBe(IndicatorStatus::Ambar)
        ->and($evaluator->status($definition, 0.85))->toBe(IndicatorStatus::Ambar)
        ->and($evaluator->status($definition, 0.84))->toBe(IndicatorStatus::Rojo);
});

it('evalúa el semáforo cuando menor es mejor', function (): void {
    $evaluator = new ScorecardEvaluator;
    $definition = definitionOf('lower', 0.0, 5.0, 10.0, 'percent');

    expect($evaluator->status($definition, 5.0))->toBe(IndicatorStatus::Verde)
        ->and($evaluator->status($definition, 7.0))->toBe(IndicatorStatus::Ambar)
        ->and($evaluator->status($definition, 10.0))->toBe(IndicatorStatus::Ambar)
        ->and($evaluator->status($definition, 10.1))->toBe(IndicatorStatus::Rojo);
});

it('devuelve «Sin datos» cuando no hay valor', function (): void {
    expect((new ScorecardEvaluator)->status(definitionOf('higher', 1, 0.9, 0.8), null))->toBe(IndicatorStatus::SinDatos);
});

it('detecta umbrales incoherentes en ambos sentidos', function (): void {
    $evaluator = new ScorecardEvaluator;

    expect($evaluator->coherenceErrors('higher', 1.0, 0.9, 0.8))->toBe([])
        ->and($evaluator->coherenceErrors('higher', 1.0, 1.1, 0.8))->toHaveKey('warning')
        ->and($evaluator->coherenceErrors('higher', 1.0, 0.8, 0.9))->toHaveKey('critical')
        ->and($evaluator->coherenceErrors('lower', 0.0, 5.0, 10.0))->toBe([])
        ->and($evaluator->coherenceErrors('lower', 5.0, 1.0, 10.0))->toHaveKey('warning')
        ->and($evaluator->coherenceErrors('lower', 0.0, 10.0, 5.0))->toHaveKey('critical');
});

it('calcula la tendencia según el sentido del indicador', function (): void {
    $evaluator = new ScorecardEvaluator;
    $higher = definitionOf('higher', 1.0, 0.95, 0.85);
    $lower = definitionOf('lower', 0.0, 5.0, 10.0, 'percent');
    $up = [['date' => '2026-11-01', 'value' => 0.8], ['date' => '2026-11-10', 'value' => 0.9]];
    $flat = [['date' => '2026-11-01', 'value' => 0.9], ['date' => '2026-11-10', 'value' => 0.905]];

    expect($evaluator->trend($higher, $up)[0])->toBe('Mejora')
        ->and($evaluator->trend($lower, $up)[0])->toBe('Empeora')
        ->and($evaluator->trend($higher, array_reverse($up))[0])->toBe('Empeora')
        ->and($evaluator->trend($higher, $flat)[0])->toBe('Estable')
        ->and($evaluator->trend($higher, [$up[0]]))->toBe(['Sin historial suficiente', null])
        ->and($evaluator->trend($higher, [])[1])->toBeNull();
});

it('formatea los valores según su unidad', function (): void {
    expect(definitionOf('higher', 1, 1, 1, 'ratio')->format(0.8889))->toBe('0,89')
        ->and(definitionOf('higher', 1, 1, 1, 'percent')->format(12.34))->toBe('12,3 %')
        ->and(definitionOf('higher', 1, 1, 1, 'hours')->format(8.0))->toBe('8,0 h')
        ->and(definitionOf('higher', 1, 1, 1, 'score')->format(4.0))->toBe('4,0 / 5')
        ->and(definitionOf('higher', 1, 1, 1, 'count')->format(3.0))->toBe('3')
        ->and(definitionOf('higher', 1, 1, 1)->format(null))->toBe('Sin datos')
        ->and(definitionOf('higher', 1, 0.9, 0.8)->thresholdText())->toContain('Verde desde')
        ->and(definitionOf('lower', 0, 5, 10, 'percent')->thresholdText())->toContain('Verde hasta');
});
