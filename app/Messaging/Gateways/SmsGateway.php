<?php

declare(strict_types=1);

namespace App\Messaging\Gateways;

/**
 * Мок SMS-шлюза.
 */
final class SmsGateway extends MockGateway
{
    protected function provider(): string
    {
        return 'sms';
    }
}
