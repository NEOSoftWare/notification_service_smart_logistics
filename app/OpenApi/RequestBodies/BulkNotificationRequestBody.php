<?php

declare(strict_types=1);

namespace App\OpenApi\RequestBodies;

use Vyuldashev\LaravelOpenApi\Builders\MediaType;
use Vyuldashev\LaravelOpenApi\Builders\RequestBody;
use Vyuldashev\LaravelOpenApi\Builders\Schema;
use Vyuldashev\LaravelOpenApi\Factories\RequestBodyFactory;

class BulkNotificationRequestBody extends RequestBodyFactory
{
    public function build(): RequestBody
    {
        $schema = Schema::object()
            ->properties(
                Schema::string('channel')
                    ->enum('sms', 'email')
                    ->description('Канал доставки')
                    ->example('email'),
                Schema::string('message')
                    ->maxLength(2000)
                    ->description('Текст сообщения')
                    ->example('Ваш код подтверждения: 4242'),
                Schema::array('recipients')
                    ->items(Schema::string())
                    ->description('Список получателей (телефоны для sms, email для email)')
                    ->example(['user1@example.com', 'user2@example.com']),
                Schema::string('priority')
                    ->enum('transactional', 'marketing')
                    ->default('marketing')
                    ->description('Приоритет: transactional обгоняет marketing')
                    ->example('transactional'),
            )
            ->required('channel', 'message', 'recipients');

        return RequestBody::create('BulkNotification')
            ->description('Параметры массовой рассылки')
            ->content(MediaType::json()->schema($schema));
    }
}
