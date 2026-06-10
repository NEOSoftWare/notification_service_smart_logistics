<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Канал доставки уведомления.
 */
enum Channel: string
{
    case Sms = 'sms';
    case Email = 'email';
}
