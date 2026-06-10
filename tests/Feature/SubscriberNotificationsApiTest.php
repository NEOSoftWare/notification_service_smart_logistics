<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Channel;
use App\Models\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriberNotificationsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_only_given_subscriber_history(): void
    {
        Notification::factory()->count(2)->delivered()->create(['recipient' => 'sub@example.com', 'channel' => Channel::Email]);
        Notification::factory()->failed()->create(['recipient' => 'sub@example.com', 'channel' => Channel::Email]);
        Notification::factory()->create(['recipient' => 'other@example.com', 'channel' => Channel::Email]);

        $this->getJson('/api/subscribers/sub@example.com/notifications')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('meta.total', 3);
    }

    public function test_filters_by_status(): void
    {
        Notification::factory()->count(2)->delivered()->create(['recipient' => 'sub@example.com']);
        Notification::factory()->failed()->create(['recipient' => 'sub@example.com']);

        $this->getJson('/api/subscribers/sub@example.com/notifications?status=failed')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', 'failed');
    }

    public function test_filters_by_channel(): void
    {
        Notification::factory()->create(['recipient' => 'sub@example.com', 'channel' => Channel::Email]);
        Notification::factory()->create(['recipient' => 'sub@example.com', 'channel' => Channel::Sms]);

        $this->getJson('/api/subscribers/sub@example.com/notifications?channel=sms')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.channel', 'sms');
    }

    public function test_paginates(): void
    {
        Notification::factory()->count(5)->create(['recipient' => 'sub@example.com']);

        $this->getJson('/api/subscribers/sub@example.com/notifications?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.last_page', 3);
    }

    public function test_invalid_status_filter_is_rejected(): void
    {
        $this->getJson('/api/subscribers/sub@example.com/notifications?status=nope')
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');
    }
}
