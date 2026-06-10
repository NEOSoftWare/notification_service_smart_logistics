<?php

declare(strict_types=1);

namespace App\OpenApi\Responses;

use Vyuldashev\LaravelOpenApi\Builders\MediaType;
use Vyuldashev\LaravelOpenApi\Builders\Response;
use Vyuldashev\LaravelOpenApi\Builders\Schema;
use Vyuldashev\LaravelOpenApi\Factories\ResponseFactory;

class BulkAcceptedResponse extends ResponseFactory
{
    public function build(): Response
    {
        $schema = Schema::object()->properties(
            Schema::integer('total')->description('Уникальных получателей в запросе')->example(2),
            Schema::integer('accepted')->description('Создано новых уведомлений')->example(2),
            Schema::integer('duplicates')->description('Отброшено как дубли')->example(0),
            Schema::array('notification_ids')->items(Schema::integer())->example([1, 2]),
        );

        return Response::create()
            ->description('Рассылка принята в обработку')
            ->content(MediaType::json()->schema($schema));
    }
}
