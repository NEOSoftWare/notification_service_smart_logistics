<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Статус доставки уведомления.
 */
enum Status: string
{
    case Queued = 'queued';
    case Sent = 'sent';
    case Delivered = 'delivered';
    case Failed = 'failed';

    /**
     * Является ли статус терминальным (дальнейшие переходы невозможны).
     */
    public function isFinal(): bool
    {
        return $this === self::Delivered || $this === self::Failed;
    }
}
