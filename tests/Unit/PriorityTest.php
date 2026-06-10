<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\Priority;
use App\Enums\Status;
use PHPUnit\Framework\TestCase;

class PriorityTest extends TestCase
{
    public function test_transactional_routes_to_high_queue(): void
    {
        $this->assertSame('high', Priority::Transactional->routingKey());
        $this->assertSame('notifications.high', Priority::Transactional->queue());
    }

    public function test_marketing_routes_to_low_queue(): void
    {
        $this->assertSame('low', Priority::Marketing->routingKey());
        $this->assertSame('notifications.low', Priority::Marketing->queue());
    }

    public function test_terminal_statuses_are_final(): void
    {
        $this->assertTrue(Status::Delivered->isFinal());
        $this->assertTrue(Status::Failed->isFinal());
        $this->assertFalse(Status::Queued->isFinal());
        $this->assertFalse(Status::Sent->isFinal());
    }
}
