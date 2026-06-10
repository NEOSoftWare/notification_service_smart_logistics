<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\BulkNotificationRequest;
use App\OpenApi\Parameters\BulkNotificationParameters;
use App\OpenApi\RequestBodies\BulkNotificationRequestBody;
use App\OpenApi\Responses\BulkAcceptedResponse;
use App\OpenApi\Responses\BulkIdempotentReplayResponse;
use App\OpenApi\Responses\ValidationErrorResponse;
use App\Services\BulkNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Vyuldashev\LaravelOpenApi\Attributes as OpenApi;

#[OpenApi\PathItem]
class NotificationController extends Controller
{
    public function __construct(private readonly BulkNotificationService $service)
    {
    }

    /**
     * Массовая рассылка уведомлений.
     *
     * Принимает канал, текст и список получателей, ставит отправку в очередь
     * по приоритету. Заголовок Idempotency-Key защищает от дублей при повторе.
     */
    #[OpenApi\Operation(tags: ['Notifications'])]
    #[OpenApi\Parameters(factory: BulkNotificationParameters::class)]
    #[OpenApi\RequestBody(factory: BulkNotificationRequestBody::class)]
    #[OpenApi\Response(factory: BulkAcceptedResponse::class, statusCode: 202)]
    #[OpenApi\Response(factory: BulkIdempotentReplayResponse::class, statusCode: 200)]
    #[OpenApi\Response(factory: ValidationErrorResponse::class, statusCode: 422)]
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
