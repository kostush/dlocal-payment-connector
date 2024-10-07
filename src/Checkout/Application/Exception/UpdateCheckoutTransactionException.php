<?php

declare(strict_types=1);

namespace Checkout\Application\Exception;

use RuntimeException;
use Throwable;

/**
 * Class HttpClientException.
 */
class UpdateCheckoutTransactionException extends RuntimeException
{
    public function __construct(
        string $message,
        private readonly string $errorCode,
        private readonly array $logContext = [],
        ?Throwable $previous = null,
        private readonly int $httpCode = 500,
    ) {
        $code = $previous ? $previous->getCode() : 0;
        parent::__construct($message, (int) $code, $previous);
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    public function getLogContext(): array
    {
        return $this->logContext;
    }

    public function getHttpCode(): int
    {
        return $this->httpCode;
    }
}
