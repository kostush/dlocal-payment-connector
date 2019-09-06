<?php

namespace Lib\Dlocal;

use Lib\ErrorCodes;
use Throwable;

/**
 * Class DlocalClientException
 * @package Dlocal
 */
class DlocalClientException extends \RuntimeException
{
    /**
     * @param string $message
     * @param string $errorCode
     * @param int $httpCode
     * @param array $logContext
     * @param \Throwable|null $previous
     */
    public function __construct(
        string $message,
        string $errorCode,
        int $httpCode,
        array $logContext = [],
        Throwable $previous = null
    ) {
        $message = ErrorCodes::postProcessErrorMessage($errorCode, $message);
        parent::__construct($message, $previous ? $previous->getCode() : 0, $previous);
        $this->errorCode = $errorCode;
        $this->httpCode = $httpCode;
        $this->logContext = $logContext;
    }

    /**
     * @var string
     */
    private $errorCode;

    /**
     * @var string
     */
    private $httpCode;

    /**
     * @var array
     */
    private $logContext;

    /**
     * @return string
     */
    public function getErrorCode() : string
    {
        return $this->errorCode;
    }

    /**
     * @return string
     */
    public function getHttpCode() : string
    {
        return $this->httpCode;
    }

    /**
     * @return array
     */
    public function getLogContext() : array
    {
        return $this->logContext;
    }
}
