<?php

declare(strict_types=1);

/*
| Umbrales del semáforo de valor ganado (spec 008, FR-003).
| Un índice (CPI o SPI) es verde si es >= warning, ámbar si es >= critical y rojo por debajo.
| La edición de estos umbrales por el Superadmin llega con la spec 010.
*/
return [
    'cpi' => ['warning' => 0.95, 'critical' => 0.85],
    'spi' => ['warning' => 0.95, 'critical' => 0.85],
];
