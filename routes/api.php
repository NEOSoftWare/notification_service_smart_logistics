<?php

declare(strict_types=1);

use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SubscriberNotificationController;
use Illuminate\Support\Facades\Route;

Route::post('/notifications/bulk', [NotificationController::class, 'bulk'])
    ->name('notifications.bulk');

Route::get('/subscribers/{recipient}/notifications', [SubscriberNotificationController::class, 'index'])
    ->where('recipient', '[^/]+')
    ->name('subscribers.notifications');
