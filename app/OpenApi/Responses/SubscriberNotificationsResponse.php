<?php

declare(strict_types=1);

namespace App\OpenApi\Responses;

use App\OpenApi\Schemas\NotificationSchema;
use Vyuldashev\LaravelOpenApi\Builders\MediaType;
use Vyuldashev\LaravelOpenApi\Builders\Response;
use Vyuldashev\LaravelOpenApi\Builders\Schema;
use Vyuldashev\LaravelOpenApi\Factories\ResponseFactory;

class SubscriberNotificationsResponse extends ResponseFactory
{
    public function build(): Response
    {
        $schema = Schema::object()->properties(
            Schema::array('data')->items(NotificationSchema::ref()),
            Schema::object('links')->properties(
                Schema::string('first')->nullable(),
                Schema::string('last')->nullable(),
                Schema::string('prev')->nullable(),
                Schema::string('next')->nullable(),
            ),
            Schema::object('meta')->properties(
                Schema::integer('current_page')->example(1),
                Schema::integer('last_page')->example(1),
                Schema::integer('per_page')->example(20),
                Schema::integer('total')->example(1),
            ),
        );

        return Response::create()
            ->description('История и текущие статусы уведомлений подписчика (пагинация)')
            ->content(MediaType::json()->schema($schema));
    }
}
