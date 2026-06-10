<?php

declare(strict_types=1);

namespace App\OpenApi\Responses;

use Vyuldashev\LaravelOpenApi\Builders\MediaType;
use Vyuldashev\LaravelOpenApi\Builders\Response;
use Vyuldashev\LaravelOpenApi\Builders\Schema;
use Vyuldashev\LaravelOpenApi\Contracts\Reusable;
use Vyuldashev\LaravelOpenApi\Factories\ResponseFactory;

class ValidationErrorResponse extends ResponseFactory implements Reusable
{
    public function build(): Response
    {
        $schema = Schema::object()->properties(
            Schema::string('message')->example('The given data was invalid.'),
            Schema::object('errors')
                ->additionalProperties(
                    Schema::array()->items(Schema::string())
                )
                ->example(['recipients.0' => ['Получатель не соответствует каналу email.']]),
        );

        return Response::create('ValidationError')
            ->description('Ошибка валидации')
            ->content(MediaType::json()->schema($schema));
    }
}
