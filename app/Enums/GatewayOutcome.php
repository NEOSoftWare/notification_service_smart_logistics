<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Результат попытки отправки через шлюз провайдера.
 */
enum GatewayOutcome
{
    /* провайдер принял и подтвердил доставку */
    case Delivered;

    /* постоянная ошибка (несуществующий номер/email) — повтор бессмыслен */
    case Rejected;

    /* временная недоступность шлюза — имеет смысл повторить */
    case TemporaryError;
}
