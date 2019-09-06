<?php

namespace Lib;

/**
 * Class ErrorCodes
 * @package Connector
 */
final class ErrorCodes
{
    public const CONNECTOR_INVALID_REQUEST = 'CONNECTOR_INVALID_REQUEST';
    public const CONNECTOR_UNPROCESSABLE_REQUEST = 'CONNECTOR_UNPROCESSABLE_REQUEST';
    public const CONNECTOR_INTERNAL_ERROR = 'CONNECTOR_INTERNAL_ERROR';
    public const NOTIFICATION_INVALID_REQUEST = 'NOTIFICATION_INVALID_REQUEST';

    public const SERVER_ERROR = 'SERVER_ERROR';

    /**
     * @param string $code
     * @param string $message
     *
     * @return string
     */
    public static function postProcessErrorMessage(string $code, string $message): string
    {
        if (
            $code === '5001'
            && preg_match('/(\w+\.(\w+))$/', $message, $m)
        ) {
            $message = str_replace($m[1], ucwords($m[2]), $message);
        }

        return $message;
    }
}
