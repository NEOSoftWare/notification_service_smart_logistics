<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Channel;
use App\Enums\Priority;
use App\Enums\Status;
use App\Models\Notification;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Notification>
 */
class NotificationFactory extends Factory
{
    protected $model = Notification::class;

    public function definition(): array
    {
        $channel = fake()->randomElement(Channel::cases());

        return [
            'channel' => $channel,
            'recipient' => $channel === Channel::Sms
                ? fake()->e164PhoneNumber()
                : fake()->safeEmail(),
            'message' => fake()->sentence(),
            'priority' => fake()->randomElement(Priority::cases()),
            'status' => Status::Queued,
            'idempotency_key' => fake()->unique()->uuid(),
            'attempts' => 0,
            'provider_response' => null,
        ];
    }

    public function transactional(): static
    {
        return $this->state(fn () => ['priority' => Priority::Transactional]);
    }

    public function marketing(): static
    {
        return $this->state(fn () => ['priority' => Priority::Marketing]);
    }

    public function sent(): static
    {
        return $this->state(fn () => [
            'status' => Status::Sent,
            'attempts' => 1,
            'sent_at' => now(),
        ]);
    }

    public function delivered(): static
    {
        return $this->state(fn () => [
            'status' => Status::Delivered,
            'attempts' => 1,
            'sent_at' => now()->subSecond(),
            'delivered_at' => now(),
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn () => [
            'status' => Status::Failed,
            'attempts' => 3,
            'failed_at' => now(),
            'provider_response' => ['error' => 'invalid_recipient'],
        ]);
    }
}
