<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Временная недоступность шлюза.
 */
class TemporaryGatewayException extends RuntimeException
{
}
