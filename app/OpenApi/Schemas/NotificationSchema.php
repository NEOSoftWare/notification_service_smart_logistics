<?php

declare(strict_types=1);

namespace App\OpenApi\Schemas;

use Vyuldashev\LaravelOpenApi\Builders\Schema;
use Vyuldashev\LaravelOpenApi\Contracts\Reusable;
use Vyuldashev\LaravelOpenApi\Factories\SchemaFactory;

class NotificationSchema extends SchemaFactory implements Reusable
{
    public function build(): Schema
    {
        return Schema::object('Notification')->properties(
            Schema::integer('id')->example(1),
            Schema::string('channel')->enum('sms', 'email')->example('email'),
            Schema::string('recipient')->example('user1@example.com'),
            Schema::string('message')->example('Ваш код подтверждения: 4242'),
            Schema::string('priority')->enum('transactional', 'marketing')->example('transactional'),
            Schema::string('status')->enum('queued', 'sent', 'delivered', 'failed')->example('delivered'),
            Schema::integer('attempts')->example(1),
            Schema::object('provider_response')->nullable()->example(['provider' => 'email', 'code' => 'ok']),
            Schema::string('created_at')->format(Schema::FORMAT_DATE_TIME)->nullable(),
            Schema::string('sent_at')->format(Schema::FORMAT_DATE_TIME)->nullable(),
            Schema::string('delivered_at')->format(Schema::FORMAT_DATE_TIME)->nullable(),
            Schema::string('failed_at')->format(Schema::FORMAT_DATE_TIME)->nullable(),
        );
    }
}
