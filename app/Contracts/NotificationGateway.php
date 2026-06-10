<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Messaging\Gateways\GatewayResult;
use App\Models\Notification;

interface NotificationGateway
{
    public function send(Notification $notification): GatewayResult;
}
