<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Enums\Channel;
use App\Enums\Status;
use App\Jobs\SendNotificationJob;
use App\Models\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class NotificationChainTest extends TestCase
{
    use RefreshDatabase;

    private const HIGH = 'notifications.high';

    private const LOW = 'notifications.low';

    protected function setUp(): void
    {
        parent::setUp();

        $connection = Queue::connection('rabbitmq');
        foreach ([self::HIGH, self::LOW] as $queue) {
            while ($job = $connection->pop($queue)) {
                $job->delete();
            }
        }
    }

    private function queueSize(string $queue): int
    {
        return Queue::connection('rabbitmq')->size($queue);
    }

    private function dispatchFor(Notification $n, string $queue): void
    {
        SendNotificationJob::dispatch($n->id)->onConnection('rabbitmq')->onQueue($queue);
    }

    private function work(array $options = []): void
    {
        $this->artisan('queue:work', array_merge([
            'connection' => 'rabbitmq',
            '--queue' => self::HIGH.','.self::LOW,
            '--stop-when-empty' => true,
        ], $options))->assertExitCode(0);
    }

    public function test_full_chain_dispatch_work_deliver(): void
    {
        $n = Notification::factory()->create([
            'recipient' => 'ok@example.com', 'channel' => Channel::Email, 'status' => Status::Queued,
        ]);

        $this->dispatchFor($n, self::HIGH);
        $this->assertSame(1, $this->queueSize(self::HIGH));

        $this->work();

        $this->assertSame(Status::Delivered, $n->refresh()->status);
        $this->assertSame(0, $this->queueSize(self::HIGH));
    }

    public function test_high_priority_is_processed_before_low(): void
    {
        $low = Notification::factory()->marketing()->create([
            'recipient' => 'low@example.com', 'channel' => Channel::Email, 'status' => Status::Queued,
        ]);
        $high = Notification::factory()->transactional()->create([
            'recipient' => 'high@example.com', 'channel' => Channel::Email, 'status' => Status::Queued,
        ]);

        // Публикуем low раньше high
        $this->dispatchFor($low, self::LOW);
        $this->dispatchFor($high, self::HIGH);

        // Обрабатываем ровно одну задачу.
        $this->work(['--max-jobs' => 1]);

        // Первым обработан high, low ещё в очереди
        $this->assertSame(Status::Delivered, $high->refresh()->status);
        $this->assertSame(Status::Queued, $low->refresh()->status);
        $this->assertSame(1, $this->queueSize(self::LOW));
    }

    public function test_redelivered_message_is_not_resent(): void
    {
        $n = Notification::factory()->delivered()->create([
            'recipient' => 'ok@example.com', 'channel' => Channel::Email, 'attempts' => 1,
        ]);

        $this->dispatchFor($n, self::HIGH);
        $this->work();

        $n->refresh();
        $this->assertSame(Status::Delivered, $n->status);
        // повторной отправки не было
        $this->assertSame(1, $n->attempts);
    }

    public function test_permanent_rejection_marks_failed(): void
    {
        $n = Notification::factory()->create([
            'recipient' => 'reject@example.com', 'channel' => Channel::Email, 'status' => Status::Queued,
        ]);

        $this->dispatchFor($n, self::HIGH);
        $this->work();

        $this->assertSame(Status::Failed, $n->refresh()->status);
    }
}
