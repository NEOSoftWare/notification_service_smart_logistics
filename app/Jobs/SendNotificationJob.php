<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\GatewayOutcome;
use App\Enums\Status;
use App\Exceptions\TemporaryGatewayException;
use App\Messaging\Gateways\GatewayManager;
use App\Models\Notification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Отправка одного уведомления через шлюз провайдера.
 */
class SendNotificationJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(public readonly int $notificationId)
    {
    }

    public function tries(): int
    {
        return (int) config('notifications.max_attempts', 3);
    }

    public function backoff(): array
    {
        return (array) config('notifications.retry.delays', [5, 15]);
    }

    public function handle(GatewayManager $gateways): void
    {
        // Атомарно: пропустить терминальные/несуществующие, иначе пометить "sent".
        $notification = DB::transaction(function (): ?Notification {
            $notification = Notification::query()
                ->whereKey($this->notificationId)
                ->lockForUpdate()
                ->first();

            if ($notification === null || $notification->status->isFinal()) {
                return null;
            }

            $notification->attempts++;
            $notification->status = Status::Sent;
            $notification->sent_at = now();
            $notification->save();

            return $notification;
        });

        if ($notification === null) {
            return; // идемпотентный пропуск
        }

        $result = $gateways->for($notification->channel)->send($notification);

        switch ($result->outcome) {
            case GatewayOutcome::Delivered:
                $notification->status = Status::Delivered;
                $notification->delivered_at = now();
                $notification->provider_response = $result->response;
                $notification->save();

                return;

            case GatewayOutcome::Rejected:
                // Постоянная ошибка — повтор бессмыслен, помечаем failed без retry
                $this->markFailed($notification, $result->response);

                return;

            case GatewayOutcome::TemporaryError:
                // Сохраняем диагностику и бросаем исключение (Laravel выполнит повтор)
                $notification->provider_response = $result->response;
                $notification->save();

                throw new TemporaryGatewayException($result->response['message'] ?? 'Gateway temporarily unavailable');
        }
    }

    /**
     * Вызывается после исчерпания попыток (или необрабатываемого исключения).
     */
    public function failed(?Throwable $e): void
    {
        $notification = Notification::find($this->notificationId);

        if ($notification === null || $notification->status->isFinal()) {
            return;
        }

        $this->markFailed($notification, [
            'reason' => 'max_attempts_exceeded',
            'message' => $e?->getMessage(),
        ]);
    }

    private function markFailed(Notification $notification, array $response): void
    {
        $notification->status = Status::Failed;
        $notification->failed_at = now();
        $notification->provider_response = $response;
        $notification->save();
    }
}
