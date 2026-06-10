<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Status;
use App\Jobs\SendNotificationJob;
use App\Models\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class BulkNotificationApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_bulk_creates_queued_notifications_and_dispatches_jobs(): void
    {
        $response = $this->postJson('/api/notifications/bulk', [
            'channel' => 'email',
            'message' => 'Hello',
            'priority' => 'transactional',
            'recipients' => ['a@example.com', 'b@example.com'],
        ]);

        $response->assertStatus(202)
            ->assertJson(['total' => 2, 'accepted' => 2, 'duplicates' => 0]);

        $this->assertDatabaseCount('notifications', 2);
        $this->assertDatabaseHas('notifications', [
            'recipient' => 'a@example.com',
            'status' => Status::Queued->value,
            'priority' => 'transactional',
        ]);

        Queue::assertPushedOn('notifications.high', SendNotificationJob::class);
        Queue::assertPushed(SendNotificationJob::class, 2);
    }

    public function test_marketing_jobs_go_to_low_queue(): void
    {
        $this->postJson('/api/notifications/bulk', [
            'channel' => 'sms',
            'message' => 'Sale',
            'priority' => 'marketing',
            'recipients' => ['+79102587898'],
        ])->assertStatus(202);

        Queue::assertPushedOn('notifications.low', SendNotificationJob::class);
    }

    public function test_in_request_duplicates_are_collapsed(): void
    {
        $this->postJson('/api/notifications/bulk', [
            'channel' => 'email',
            'message' => 'Hello',
            'recipients' => ['dup@example.com', 'dup@example.com', 'uniq@example.com'],
        ])->assertStatus(202)->assertJson(['total' => 2, 'accepted' => 2]);

        $this->assertDatabaseCount('notifications', 2);
        Queue::assertPushed(SendNotificationJob::class, 2);
    }

    public function test_idempotency_key_replay_returns_200_without_new_records(): void
    {
        $payload = [
            'channel' => 'sms',
            'message' => 'Code 1234',
            'recipients' => ['+79102587100', '+79102587101'],
        ];
        $headers = ['Idempotency-Key' => 'unit-key-1'];

        $this->withHeaders($headers)->postJson('/api/notifications/bulk', $payload)
            ->assertStatus(202)->assertJson(['accepted' => 2]);

        $this->withHeaders($headers)->postJson('/api/notifications/bulk', $payload)
            ->assertStatus(200)->assertJson(['idempotent_replay' => true, 'accepted' => 2]);

        $this->assertDatabaseCount('notifications', 2);
        Queue::assertPushed(SendNotificationJob::class, 2);
    }

    public function test_validation_rejects_recipient_not_matching_channel(): void
    {
        $this->postJson('/api/notifications/bulk', [
            'channel' => 'email',
            'message' => 'x',
            'recipients' => ['not-an-email'],
        ])->assertStatus(422)->assertJsonValidationErrors('recipients.0');
    }

    public function test_validation_rejects_unknown_channel(): void
    {
        $this->postJson('/api/notifications/bulk', [
            'channel' => 'pigeon',
            'message' => 'x',
            'recipients' => ['a@example.com'],
        ])->assertStatus(422)->assertJsonValidationErrors('channel');
    }
}
