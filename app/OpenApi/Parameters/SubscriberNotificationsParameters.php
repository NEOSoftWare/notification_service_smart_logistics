<?php

declare(strict_types=1);

namespace App\OpenApi\Parameters;

use Vyuldashev\LaravelOpenApi\Builders\Parameter;
use Vyuldashev\LaravelOpenApi\Builders\Schema;
use Vyuldashev\LaravelOpenApi\Factories\ParametersFactory;

class SubscriberNotificationsParameters extends ParametersFactory
{
    /**
     * @return Parameter[]
     */
    public function build(): array
    {
        return [
            Parameter::path()
                ->name('recipient')
                ->description('Получатель (телефон или email)')
                ->required(true)
                ->schema(Schema::string()),

            Parameter::query()
                ->name('status')
                ->description('Фильтр по статусу')
                ->required(false)
                ->schema(Schema::string()->enum('queued', 'sent', 'delivered', 'failed')),

            Parameter::query()
                ->name('channel')
                ->description('Фильтр по каналу')
                ->required(false)
                ->schema(Schema::string()->enum('sms', 'email')),

            Parameter::query()
                ->name('per_page')
                ->description('Размер страницы (1..100, по умолчанию 20)')
                ->required(false)
                ->schema(Schema::integer()->minimum(1)->maximum(100)->default(20)),
        ];
    }
}
