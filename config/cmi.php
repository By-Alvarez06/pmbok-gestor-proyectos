<?php

declare(strict_types=1);

/*
| Umbrales por defecto del semáforo de salud del CMI (spec 005, FR-003).
*/
return [
    'phase_days' => ['warning' => 30, 'critical' => 60],
    'deliverables' => ['warning' => 0.75, 'critical' => 0.40, 'grace_days' => 7],
    'pending_request_days' => ['warning' => 7, 'critical' => 14],
];
