<?php

declare(strict_types=1);

namespace Tipi\Api\Exception;

use RuntimeException;

final class ApiHttpResponseException extends RuntimeException
{
    /** @param array<string, mixed> $payload */
    public function __construct(
        private readonly int $statusCode,
        private readonly array $payload,
    ) {
        $message = (string) ($payload['error']['message'] ?? 'API response');
        parent::__construct($message, $statusCode);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /** @return array<string, mixed> */
    public function getPayload(): array
    {
        return $this->payload;
    }

    public function getErrorCode(): ?string
    {
        $code = $this->payload['error']['code'] ?? null;

        return is_string($code) ? $code : null;
    }
}
