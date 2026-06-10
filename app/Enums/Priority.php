<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Приоритет
 */
enum Priority: string
{
    case Transactional = 'transactional';
    case Marketing = 'marketing';

    /**
     * Routing key для direct-exchange RabbitMQ.
     */
    public function routingKey(): string
    {
        return match ($this) {
            self::Transactional => 'high',
            self::Marketing => 'low',
        };
    }

    /**
     * Логическое имя очереди RabbitMQ для данного приоритета.
     */
    public function queue(): string
    {
        return match ($this) {
            self::Transactional => 'notifications.high',
            self::Marketing => 'notifications.low',
        };
    }
}
