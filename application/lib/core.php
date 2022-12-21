<?php

use Lib\EngineClient;
use Lib\Dlocal\DlocalClient;
use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Payop\Logger\{SensitiveDataFormatter, SensitiveDataSanitizer};
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\{JsonResponse, Request, Response};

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
function redirect($url, bool $permanent = false)
{
    header('Location: '.$url, true, $permanent ? 301 : 302);
    exit();
}

/**
 * @param string $name
 * @param array $context
 * @param string|null $_txid
 */
function writeLog(string $name, array $context, string $_txid = null) : void
{
    global $currentRoute, $txid, $refundId;

    $_txid ??= $txid;
    if ($_txid) {
        $name = '[TXID:' . $_txid . '] ' . $name;
    }
    if (!empty($refundId)) {
        $name = '[REFUNDID:' . $refundId . '] ' . $name;
    }

    if (environment() !== 'dev') {
        $name = '[' . strtoupper($currentRoute) . '] ' . $name;

        try {
            \logger()->debug($name, $context);
        } catch (Exception $e) {}
    } elseif (getenv('DEBUG_MODE')) {
        var_dump($name, $context);
    }
}

/**
 * @param string $name
 * @param array $context
 * @param string|null $_txid
 */
function writeError(string $name, array $context, string $_txid = null) : void
{
    global $currentRoute, $txid, $refundId;

    $_txid ??= $txid;
    if ($_txid) {
        $name = '[TXID:' . $_txid . '] ' . $name;
    }
    if (!empty($refundId)) {
        $name = '[REFUNDID:' . $refundId . '] ' . $name;
    }
    $name = '[' . strtoupper($currentRoute) . '] ' . $name;
    try {
        \logger()->error($name, $context);
    } catch (Exception $w) {}
}

/**
 * @return Request
 */
function request() : Request
{
    $request = Request::createFromGlobals();
    if (0 === strpos($request->headers->get('content-type'), 'application/json')) {
        $data = json_decode($request->getContent(), true);
        $request->request->replace(is_array($data) ? $data : []);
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
    return json_decode(
        file_get_contents(__DIR__ .'/../storage/accounts.' . environment() . '.json'),
        true,
        512,
        JSON_THROW_ON_ERROR
    );
}

/**
 * Get environment
 *
 * @return string
 */
function environment() : string
{
    $env = getenv('APP_ENV');
    $envs = ['dev', 'prod', 'stage'];

    return !$env || !in_array(strtolower($env), $envs, true) ? 'dev' : $env;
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
 *         writeError($msg, [
 *              'request' => $requestContext,
 *              // Sentry tags. Allowed to search by them
 *              'tags' => [
 *                  'txid' => 'asdasdasda234342342',
 *                  'test' => 'test tag for user',
 *              ],
 *          ]);
 * @return LoggerInterface
 */
function logger() : LoggerInterface
{
    $handler = new StreamHandler('php://stdout', getLoggingLevel());
    $sanitizer = new SensitiveDataSanitizer([
        'pan',
        'PAN',
        'cvv',
        'cvv2',
        'CVV2',
        'cvc',
        'pin',
        'card_number',
        'csc',
        'API_SECRET_KEY',
    ]);
    $formatter = new SensitiveDataFormatter($sanitizer);
    $handler->setFormatter($formatter);
    $logger = new Logger('flocash');
    $logger->pushHandler($handler);

    return $logger;
}

/**
 * @param $accountConfig
 *
 * @return DlocalClient
 */
function dlocalClient($accountConfig) : DlocalClient
{
    return new DlocalClient(
        getenv('API_BASE_URI'),
        $accountConfig['API_LOGIN'],
        $accountConfig['API_TRANS_KEY'],
        $accountConfig['API_SECRET_KEY']
    );
}

/**
 * @return EngineClient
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
    preg_match_all(SIGNATURE_PATTERN, $contentSignature, $matches, PREG_PATTERN_ORDER);
    $params = [];
    $params[SIGNATURE_ALG] = !empty($matches[1][0]) ? $matches[1][0] : '';
    $params[SIGNATURE_DIGEST] = !empty($matches[2][0]) ? $matches[2][0] : '';

    return $params;
}
