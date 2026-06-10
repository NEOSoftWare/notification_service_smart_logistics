<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\BulkNotificationRequest;
use App\Services\BulkNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class NotificationController extends Controller
{
    public function __construct(private readonly BulkNotificationService $service)
    {
    }

    /**
     * Запуск массовой рассылки SMS/Email.
     */
    public function bulk(BulkNotificationRequest $request): JsonResponse
    {
        $requestKey = $request->header('Idempotency-Key');

        // идемпотентность: повтор того же ключа возвращает сохранённый ответ (200) и не создаёт новых уведомлений.
        $cacheKey = $requestKey ? 'idempotency:request:'.hash('sha256', $requestKey) : null;
        if ($cacheKey !== null && ($cached = Cache::get($cacheKey)) !== null) {
            return response()->json(['idempotent_replay' => true] + $cached, JsonResponse::HTTP_OK);
        }

        $result = $this->service->dispatchBulk(
            $request->channelEnum(),
            $request->string('message')->value(),
            $request->array('recipients'),
            $request->priorityEnum(),
            $requestKey,
        );

        $payload = $result->toArray();

        if ($cacheKey !== null) {
            Cache::put($cacheKey, $payload, now()->addHours(24));
        }

        return response()->json($payload, JsonResponse::HTTP_ACCEPTED);
    }
}
