<?php

declare(strict_types=1);

return [
    'max_attempts' => (int) env('NOTIFICATIONS_MAX_ATTEMPTS', 3),

    'retry' => [
        'delays' => array_map(
            'intval',
            explode(',', (string) env('NOTIFICATIONS_RETRY_DELAYS', '5,15')),
        ),
    ],
];
