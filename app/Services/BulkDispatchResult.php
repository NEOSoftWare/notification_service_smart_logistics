<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Результат массовой рассылки.
 */
final readonly class BulkDispatchResult
{
    /**
     * @param array<int, int> $notificationIds id созданных уведомлений
     */
    public function __construct(
        public int $total,       // уникальных получателей в запросе
        public int $accepted,    // создано новых уведомлений
        public int $duplicates,  // отброшено как дубли
        public array $notificationIds,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'total' => $this->total,
            'accepted' => $this->accepted,
            'duplicates' => $this->duplicates,
            'notification_ids' => $this->notificationIds,
        ];
    }
}
