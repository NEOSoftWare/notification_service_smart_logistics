<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Channel;
use App\Enums\Priority;
use App\Enums\Status;
use Database\Factories\NotificationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    /** @use HasFactory<NotificationFactory> */
    use HasFactory;

    protected $fillable = [
        'channel',
        'recipient',
        'message',
        'priority',
        'status',
        'idempotency_key',
        'attempts',
        'provider_response',
        'sent_at',
        'delivered_at',
        'failed_at',
    ];

    protected function casts(): array
    {
        return [
            'channel' => Channel::class,
            'priority' => Priority::class,
            'status' => Status::class,
            'attempts' => 'integer',
            'provider_response' => 'array',
            'sent_at' => 'datetime',
            'delivered_at' => 'datetime',
            'failed_at' => 'datetime',
        ];
    }

    protected $attributes = [
        'status' => Status::Queued->value,
        'priority' => Priority::Marketing->value,
        'attempts' => 0,
    ];
}
