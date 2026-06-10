<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Channel;
use App\Enums\Priority;
use App\Enums\Status;
use App\Jobs\SendNotificationJob;
use App\Models\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Приём и постановка в очередь массовой рассылки.
 *
 */
final class BulkNotificationService
{
    public function dispatchBulk(
        Channel $channel,
        string $message,
        array $recipients,
        Priority $priority,
        ?string $requestKey,
    ): BulkDispatchResult {
        // База для идемпотентности: ключ запроса либо случайный (без ключа межзапросная дедубликация невозможна, но дубли внутри запроса убираем).
        $base = $requestKey ?? (string) Str::uuid();

        // Уникальные получатели + их idempotency_key.
        $keyByRecipient = [];
        foreach (array_unique($recipients) as $recipient) {
            $keyByRecipient[$recipient] = $this->idempotencyKey($base, $channel, $recipient, $message);
        }

        $allKeys = array_values($keyByRecipient);

        // Какие ключи уже есть в БД (дубли).
        $existing = Notification::query()
            ->whereIn('idempotency_key', $allKeys)
            ->pluck('idempotency_key')
            ->all();
        $existingSet = array_flip($existing);

        $now = now();
        $rows = [];
        $newKeys = [];
        foreach ($keyByRecipient as $recipient => $key) {
            if (isset($existingSet[$key])) {
                continue;
            }
            $newKeys[] = $key;
            $rows[] = [
                'channel' => $channel->value,
                'recipient' => $recipient,
                'message' => $message,
                'priority' => $priority->value,
                'status' => Status::Queued->value,
                'idempotency_key' => $key,
                'attempts' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows !== []) {
            //DB::transaction(fn () => Notification::insertOrIgnore($rows));
            Notification::insertOrIgnore($rows);
        }

        $created = $newKeys === []
            ? collect()
            : Notification::query()->whereIn('idempotency_key', $newKeys)->get();

        foreach ($created as $notification) {
            SendNotificationJob::dispatch($notification->id)->onQueue($notification->priority->queue());
        }

        return new BulkDispatchResult(
            total: count($allKeys),
            accepted: $created->count(),
            duplicates: count($allKeys) - $created->count(),
            notificationIds: $created->pluck('id')->all(),
        );
    }

    private function idempotencyKey(string $base, Channel $channel, string $recipient, string $message): string
    {
        return hash('sha256', implode('|', [$base, $channel->value, $recipient, $message]));
    }
}
