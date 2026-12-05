<?php

declare(strict_types=1);

/*
| Catálogo de indicadores del CMI completo (spec 010). Meta y umbrales por defecto; el Superadmin puede
| sobrescribirlos (colección `cmi_indicator_settings`).
| direction `higher`: verde si valor >= warning, ámbar si >= critical, rojo por debajo (critical <= warning <= target).
| direction `lower`:  verde si valor <= warning, ámbar si <= critical, rojo por encima (target <= warning <= critical).
| needs_execution: sin datos mientras el proyecto no haya llegado a Ejecución.
*/
return [
    'indicators' => [
        'cpi' => ['perspective' => 'financiera', 'name' => 'Índice de desempeño de costo (CPI)', 'unit' => 'ratio', 'direction' => 'higher', 'target' => 1.0, 'warning' => 0.95, 'critical' => 0.85, 'needs_execution' => true],
        'budget_deviation' => ['perspective' => 'financiera', 'name' => 'Desviación del presupuesto', 'unit' => 'percent', 'direction' => 'lower', 'target' => 0.0, 'warning' => 5.0, 'critical' => 10.0, 'needs_execution' => true],
        'eac_vs_bac' => ['perspective' => 'financiera', 'name' => 'Estimación a la conclusión frente al presupuesto', 'unit' => 'percent', 'direction' => 'lower', 'target' => 100.0, 'warning' => 105.0, 'critical' => 115.0, 'needs_execution' => true],
        'deliverables_accepted' => ['perspective' => 'cliente', 'name' => 'Entregables aceptados', 'unit' => 'percent', 'direction' => 'higher', 'target' => 100.0, 'warning' => 70.0, 'critical' => 40.0, 'needs_execution' => true],
        'sponsor_satisfaction' => ['perspective' => 'cliente', 'name' => 'Satisfacción del sponsor', 'unit' => 'score', 'direction' => 'higher', 'target' => 5.0, 'warning' => 4.0, 'critical' => 3.0, 'needs_execution' => false],
        'client_incidents_open' => ['perspective' => 'cliente', 'name' => 'Incidentes del cliente abiertos', 'unit' => 'count', 'direction' => 'lower', 'target' => 0.0, 'warning' => 2.0, 'critical' => 5.0, 'needs_execution' => true],
        'spi' => ['perspective' => 'procesos', 'name' => 'Índice de desempeño del cronograma (SPI)', 'unit' => 'ratio', 'direction' => 'higher', 'target' => 1.0, 'warning' => 0.95, 'critical' => 0.85, 'needs_execution' => true],
        'milestones_met' => ['perspective' => 'procesos', 'name' => 'Hitos cumplidos', 'unit' => 'percent', 'direction' => 'higher', 'target' => 100.0, 'warning' => 80.0, 'critical' => 50.0, 'needs_execution' => true],
        'changes_rejected_rate' => ['perspective' => 'procesos', 'name' => 'Cambios rechazados', 'unit' => 'percent', 'direction' => 'lower', 'target' => 10.0, 'warning' => 30.0, 'critical' => 50.0, 'needs_execution' => true],
        'high_risks_open' => ['perspective' => 'procesos', 'name' => 'Riesgos altos abiertos', 'unit' => 'count', 'direction' => 'lower', 'target' => 0.0, 'warning' => 1.0, 'critical' => 3.0, 'needs_execution' => true],
        'lessons_count' => ['perspective' => 'aprendizaje', 'name' => 'Lecciones aprendidas', 'unit' => 'count', 'direction' => 'higher', 'target' => 5.0, 'warning' => 2.0, 'critical' => 1.0, 'needs_execution' => true],
        'training_hours' => ['perspective' => 'aprendizaje', 'name' => 'Horas de capacitación', 'unit' => 'hours', 'direction' => 'higher', 'target' => 16.0, 'warning' => 8.0, 'critical' => 2.0, 'needs_execution' => false],
        'team_turnover' => ['perspective' => 'aprendizaje', 'name' => 'Rotación del equipo', 'unit' => 'percent', 'direction' => 'lower', 'target' => 0.0, 'warning' => 10.0, 'critical' => 25.0, 'needs_execution' => false],
    ],
];
