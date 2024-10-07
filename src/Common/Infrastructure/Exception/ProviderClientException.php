<?php

declare(strict_types=1);

namespace Common\Infrastructure\Exception;

use Checkout\Application\ConstantBag\ErrorCodes;
use ConnectorCore\Infrastructure\Exception\HttpClientExceptionInterface;
use RuntimeException;
use Throwable;

class ProviderClientException extends RuntimeException implements HttpClientExceptionInterface
{
    private string $errorCode;
    private int $httpCode;
    private array $logContext;

    public function __construct(
        string $message,
        string $errorCode,
        int $httpCode,
        array $logContext = [],
        ?Throwable $previous = null,
    ) {
        $message = ErrorCodes::postProcessErrorMessage($errorCode, $message);
        /**
         * @psalm-suppress PossiblyInvalidArgument
         */
        parent::__construct($message, $previous ? $previous->getCode() : 0, $previous);
        $this->errorCode = $errorCode;
        $this->httpCode = $httpCode;
        $this->logContext = $logContext;
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    public function getHttpCode(): int
    {
        return $this->httpCode;
    }

    public function getLogContext(): array
    {
        return $this->logContext;
    }
}
