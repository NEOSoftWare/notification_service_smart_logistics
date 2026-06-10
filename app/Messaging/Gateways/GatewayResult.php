<?php

declare(strict_types=1);

namespace App\Messaging\Gateways;

use App\Enums\GatewayOutcome;

/**
 * Ответ шлюза провайдера.
 */
final readonly class GatewayResult
{
    /**
     * @param array<string, mixed> $response сырой ответ провайдера (для аудита)
     */
    public function __construct(
        public GatewayOutcome $outcome,
        public array $response = [],
    ) {
    }

    public static function delivered(array $response = []): self
    {
        return new self(GatewayOutcome::Delivered, $response);
    }

    public static function rejected(array $response = []): self
    {
        return new self(GatewayOutcome::Rejected, $response);
    }

    public static function temporaryError(array $response = []): self
    {
        return new self(GatewayOutcome::TemporaryError, $response);
    }
}
