<?php

use Lib\EngineClient;
use Lib\Dlocal\DlocalClient;
use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * @param string $message
 * @param string $code
 * @param array $extra
 * @param int $httpCode
 *
 * @return JsonResponse
 */
function errorResponse(
    $message,
    string $code,
    array $extra = [],
    int $httpCode = Response::HTTP_BAD_REQUEST
) : JsonResponse {
    return JsonResponse::create([
        'data' => [],
        'errors' => [
            [
                'message' => (string) $message,
                'code' => $code,
                'extra' => $extra,
            ],
        ],
    ], $httpCode);
}

/**
 * @param array $body
 * @param int $httpCode
 *
 * @return JsonResponse
 */
function bodyResponse(array $body, int $httpCode = Response::HTTP_OK) : JsonResponse
{
    return JsonResponse::create([
        'data' => $body,
        'errors' => [],
    ], $httpCode);
}


/**
 * @param      $url
 * @param bool $permanent
 */
function redirect($url, $permanent = false)
{
    \header('Location: '.$url, true, $permanent ? 301 : 302);
    exit();
}

/**
 * @param array $context
 * @param string|null $filename filename without extension
 */
function writeLog(array $context, string $filename = 'general') : void
{
    if (environment() === 'prod') {
        \logger()->info($filename, $context);

    } else {
        $path = LOG_DIR . '/' . $filename . '_' . date('Y-m-d') . '.log';
        $prefix = '[' . \date('Y-m-d H:i:s') . '] ';
        $message = \json_encode($context);
        $message = "
 -----------------------------------------------------------------
|
| $prefix: $message   
|
 -----------------------------------------------------------------
    ";
        @\file_put_contents($path, $message, FILE_APPEND);
    }
}

/**
 * @return Request
 */
function request() : Request
{
    $request = Request::createFromGlobals();
    if (0 === \strpos($request->headers->get('content-type'), 'application/json')) {
        $data = \json_decode($request->getContent(), true);
        $request->request->replace(\is_array($data) ? $data : []);
    }

    return $request;
}

/**
 * Get accounts
 *
 * @return array
 */
function getAccounts() : array
{
    return \json_decode(
        \file_get_contents(__DIR__ .'/../storage/accounts.' . environment() . '.json'),
        true,
        512,
        JSON_THROW_ON_ERROR
    );
}

/**
 * Get account config
 *
 * @param string $account
 *
 * @return array
 */
function getAccountConfig(string $account) : array
{
    $accounts = getAccounts();

    return $accounts[$account] ?? $accounts['default'];
}

/**
 * Get environment
 *
 * @return string
 */
function environment() : string
{
    $env = \getenv('APP_ENV');
    $envs = ['dev', 'prod', 'stage'];

    return !$env || !\in_array(\strtolower($env), $envs, true) ? 'dev' : $env;
}

/**
 * @return int
 */
function getLoggingLevel() : int
{
    return Logger::DEBUG;
}

/**
 * Get logger
 *
 * Example:
 * <pre>
 *         logger()->error($msg, [
 *              'request' => $requestContext,
 *              // Sentry tags. Allowed to search by them
 *              'tags' => [
 *                  'txid' => 'asdasdasda234342342',
 *                  'test' => 'test tag for user',
 *              ],
 *          ]);
 * @return \Psr\Log\LoggerInterface
 * @throws \Exception
 */
function logger() : LoggerInterface
{
    $handler = new StreamHandler('php://stdout', getLoggingLevel());
    $logger = new Logger('dlocal');
    $logger->pushHandler($handler);

    return $logger;
}

/**
 * @param string $account
 * @param $accountConfig
 *
 * @return \Lib\Dlocal\DlocalClient
 */
function dlocalClient(string $account = 'default', $accountConfig = null) : DlocalClient
{
    if (
        empty($accountConfig)
        || !is_array($accountConfig)
    ) {
        $accountConfig = getAccountConfig($account);
    }

    return new DlocalClient(
        \getenv('API_BASE_URI'),
        $accountConfig['API_LOGIN'],
        $accountConfig['API_TRANS_KEY'],
        $accountConfig['API_SECRET_KEY']
    );
}

/**
 * @return \Lib\EngineClient
 */
function engineClient() : EngineClient
{
    return EngineClient::create();
}


/**
 * Constants for Callback
 */
const SIGNATURE = 'authorization';
const SIGNATURE_ALG = 'alg';
const SIGNATURE_DIGEST = 'digest';
const SIGNATURE_PATTERN = '|(\S+), Signature: (.*)|i';

/**
 * Get parameters content signature
 *
 * @param string $contentSignature
 *
 * @return array
 */
function getParametersContentSignature(string $contentSignature) : array
{
    \preg_match_all(SIGNATURE_PATTERN, $contentSignature, $matches, PREG_PATTERN_ORDER);
    $params = [];
    $params[SIGNATURE_ALG] = !empty($matches[1][0]) ? $matches[1][0] : '';
    $params[SIGNATURE_DIGEST] = !empty($matches[2][0]) ? $matches[2][0] : '';

    return $params;
}
