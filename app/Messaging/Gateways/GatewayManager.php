<?php

declare(strict_types=1);

namespace App\Messaging\Gateways;

use App\Contracts\NotificationGateway;
use App\Enums\Channel;

/**
 * Выбор шлюза по каналу уведомления.
 */
final class GatewayManager
{
    public function __construct(
        private readonly SmsGateway $sms,
        private readonly EmailGateway $email,
    ) {
    }

    public function for(Channel $channel): NotificationGateway
    {
        return match ($channel) {
            Channel::Sms => $this->sms,
            Channel::Email => $this->email,
        };
    }
}
