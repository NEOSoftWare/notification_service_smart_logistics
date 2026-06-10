<?php

declare(strict_types=1);

namespace App\OpenApi\Parameters;

use Vyuldashev\LaravelOpenApi\Builders\Parameter;
use Vyuldashev\LaravelOpenApi\Builders\Schema;
use Vyuldashev\LaravelOpenApi\Factories\ParametersFactory;

class BulkNotificationParameters extends ParametersFactory
{
    /**
     * @return Parameter[]
     */
    public function build(): array
    {
        return [
            Parameter::header()
                ->name('Idempotency-Key')
                ->description('Ключ идемпотентности: повтор с тем же значением не создаёт дублей')
                ->required(false)
                ->schema(Schema::string()),
        ];
    }
}
