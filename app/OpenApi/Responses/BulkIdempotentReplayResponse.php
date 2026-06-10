<?php

declare(strict_types=1);

namespace App\OpenApi\Responses;

use Vyuldashev\LaravelOpenApi\Builders\MediaType;
use Vyuldashev\LaravelOpenApi\Builders\Response;
use Vyuldashev\LaravelOpenApi\Builders\Schema;
use Vyuldashev\LaravelOpenApi\Factories\ResponseFactory;

class BulkIdempotentReplayResponse extends ResponseFactory
{
    public function build(): Response
    {
        $schema = Schema::object()->properties(
            Schema::boolean('idempotent_replay')->example(true),
            Schema::integer('total')->example(2),
            Schema::integer('accepted')->example(2),
            Schema::integer('duplicates')->example(0),
            Schema::array('notification_ids')->items(Schema::integer())->example([1, 2]),
        );

        return Response::create()
            ->description('Идемпотентный повтор: тот же Idempotency-Key, без создания дублей')
            ->content(MediaType::json()->schema($schema));
    }
}
