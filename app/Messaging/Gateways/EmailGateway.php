<?php

declare(strict_types=1);

namespace App\Messaging\Gateways;

/**
 * Мок Email-шлюза.
 */
final class EmailGateway extends MockGateway
{
    protected function provider(): string
    {
        return 'email';
    }
}
