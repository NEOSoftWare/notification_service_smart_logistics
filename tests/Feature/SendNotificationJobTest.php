<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Status;
use App\Exceptions\TemporaryGatewayException;
use App\Jobs\SendNotificationJob;
use App\Messaging\Gateways\GatewayManager;
use App\Models\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SendNotificationJobTest extends TestCase
{
    use RefreshDatabase;

    private function handle(Notification $n): void
    {
        (new SendNotificationJob($n->id))->handle($this->app->make(GatewayManager::class));
    }

    public function test_successful_send_marks_delivered(): void
    {
        $n = Notification::factory()->create(['recipient' => 'ok@example.com', 'status' => Status::Queued]);

        $this->handle($n);

        $n->refresh();
        $this->assertSame(Status::Delivered, $n->status);
        $this->assertSame(1, $n->attempts);
        $this->assertNotNull($n->delivered_at);
    }

    public function test_invalid_recipient_marks_failed_without_retry(): void
    {
        $n = Notification::factory()->create(['recipient' => 'reject@example.com', 'status' => Status::Queued]);

        $this->handle($n);

        $n->refresh();
        $this->assertSame(Status::Failed, $n->status);
        $this->assertNotNull($n->failed_at);
    }

    public function test_temporary_error_throws_to_trigger_retry(): void
    {
        $n = Notification::factory()->create(['recipient' => 'temp@example.com', 'status' => Status::Queued]);

        $this->expectException(TemporaryGatewayException::class);

        try {
            $this->handle($n);
        } finally {
            $n->refresh();
            $this->assertSame(1, $n->attempts);
            $this->assertSame(Status::Sent, $n->status);
        }
    }

    public function test_failed_callback_marks_failed(): void
    {
        $n = Notification::factory()->create(['recipient' => 'temp@example.com', 'status' => Status::Sent, 'attempts' => 3]);

        (new SendNotificationJob($n->id))->failed(new TemporaryGatewayException('bad gateway'));

        $n->refresh();
        $this->assertSame(Status::Failed, $n->status);
        $this->assertSame('max_attempts_exceeded', $n->provider_response['reason'] ?? null);
    }

    public function test_already_final_notification_is_skipped(): void
    {
        $n = Notification::factory()->delivered()->create(['recipient' => 'ok@example.com', 'attempts' => 1]);

        $this->handle($n);

        $n->refresh();
        $this->assertSame(Status::Delivered, $n->status);
        $this->assertSame(1, $n->attempts); // повторной отправки не было
    }

    public function test_tries_and_backoff_come_from_config(): void
    {
        config(['notifications.max_attempts' => 3, 'notifications.retry.delays' => [5, 15]]);
        $job = new SendNotificationJob(1);

        $this->assertSame(3, $job->tries());
        $this->assertSame([5, 15], $job->backoff());
    }
}
