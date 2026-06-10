<?php

declare(strict_types=1);

namespace App\Messaging\Gateways;

use App\Contracts\NotificationGateway;
use App\Models\Notification;

/**
 * Базовый мок-шлюз провайдера.
 */
abstract class MockGateway implements NotificationGateway
{
    abstract protected function provider(): string;

    public function send(Notification $notification): GatewayResult
    {
        $recipient = mb_strtolower($notification->recipient);
        $base = ['provider' => $this->provider(), 'recipient' => $notification->recipient];

        if (str_contains($recipient, 'reject') || str_contains($recipient, 'invalid')) {
            return GatewayResult::rejected($base + [
                'code' => 'invalid_recipient',
                'message' => 'Получатель не существует или отклонён провайдером.',
            ]);
        }

        if (str_contains($recipient, 'temp') || str_contains($recipient, 'retry')) {
            return GatewayResult::temporaryError($base + [
                'code' => 'gateway_unavailable',
                'message' => 'Шлюз временно недоступен.',
            ]);
        }

        return GatewayResult::delivered($base + [
            'code' => 'ok',
            'message_id' => $this->provider().'_'.bin2hex(random_bytes(6)),
        ]);
    }
}
