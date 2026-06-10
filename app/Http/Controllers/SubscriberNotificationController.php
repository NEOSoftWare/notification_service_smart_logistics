<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\SubscriberNotificationsRequest;
use App\Http\Resources\NotificationResource;
use App\Models\Notification;
use App\OpenApi\Parameters\SubscriberNotificationsParameters;
use App\OpenApi\Responses\SubscriberNotificationsResponse;
use App\OpenApi\Responses\ValidationErrorResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Vyuldashev\LaravelOpenApi\Attributes as OpenApi;

#[OpenApi\PathItem]
class SubscriberNotificationController extends Controller
{
    /**
     * Статусы уведомлений подписчика.
     *
     * Возвращает историю и текущие статусы уведомлений по получателю
     * с фильтрами по статусу/каналу и пагинацией.
     *
     * @param string $recipient Получатель (телефон или email)
     */
    #[OpenApi\Operation(tags: ['Notifications'])]
    #[OpenApi\Parameters(factory: SubscriberNotificationsParameters::class)]
    #[OpenApi\Response(factory: SubscriberNotificationsResponse::class, statusCode: 200)]
    #[OpenApi\Response(factory: ValidationErrorResponse::class, statusCode: 422)]
    public function index(SubscriberNotificationsRequest $request, string $recipient): AnonymousResourceCollection
    {
        $notifications = Notification::query()
            ->where('recipient', $recipient)
            ->when($request->input('status'), fn ($q, $status) => $q->where('status', $status))
            ->when($request->input('channel'), fn ($q, $channel) => $q->where('channel', $channel))
            ->latest('id')
            ->paginate($request->perPage())
            ->withQueryString();

        return NotificationResource::collection($notifications);
    }
}
