<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\SubscriberNotificationsRequest;
use App\Http\Resources\NotificationResource;
use App\Models\Notification;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SubscriberNotificationController extends Controller
{
    /**
     * История и текущие статусы уведомлений конкретного подписчика.
     */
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
