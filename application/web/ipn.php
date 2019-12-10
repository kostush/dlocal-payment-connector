<?php

use GuzzleHttp\Exception\RequestException;
use Lib\ErrorCodes;
use Symfony\Component\HttpFoundation\Response;

try {
    $request = request();
    $requestContext = [
        'headers' => $request->headers->all(),
        'request' => $request->request->all(),
        'query'   => $request->query->all(),
    ];

    writeLog($requestContext, 'notification');

    $signature = $request->headers->get(SIGNATURE);
    if (empty($signature)) {
        $msg = 'Notification signature missing';
        logger()->error($msg, ['request' => $requestContext]);

        return errorResponse($msg, ErrorCodes::NOTIFICATION_INVALID_REQUEST);
    }

    $paramsSignature = getParametersContentSignature($signature);
    if (empty($paramsSignature[SIGNATURE_ALG])) {
        $msg = 'Missing required parameter ' . SIGNATURE_ALG;
        logger()->error($msg, ['request' => $requestContext]);

        return errorResponse($msg, ErrorCodes::NOTIFICATION_INVALID_REQUEST);
    }

    if (empty($paramsSignature[SIGNATURE_DIGEST])) {
        $msg = 'Missing required parameter ' . SIGNATURE_DIGEST;
        logger()->error($msg, ['request' => $requestContext]);

        return errorResponse($msg, ErrorCodes::NOTIFICATION_INVALID_REQUEST);
    }

    $txid = $request->request->get('order_id');
    if (!$txid) {
        $msg = 'Missing txid';
        logger()->error($msg, ['request' => $requestContext]);

        return errorResponse($msg, ErrorCodes::NOTIFICATION_INVALID_REQUEST);
    }

    $invoiceId = $request->request->get('id');
    if (!$txid) {
        $msg = 'Missing invoiceid';
        logger()->error($msg, ['request' => $requestContext]);

        return errorResponse($msg, ErrorCodes::NOTIFICATION_INVALID_REQUEST);
    }

    $status = $stateMap[$request->request->get('status')] ?? null;
    if (!$status) {
        $msg = 'Invalid payment status';
        logger()->error($msg, ['request' => $requestContext]);

        return errorResponse($msg, ErrorCodes::NOTIFICATION_INVALID_REQUEST);
    }

    try {
        $response = \engineClient()->getTransactionInfoByPid($invoiceId);
        $payInfoData = $response['data'];

        logger()->debug(formatLogMessage('Engine: getTransactionInfoByPid'), [
            'pid'            => $invoiceId,
            'txid'           => $payInfoData['identifier'],
            'response'       => $response,
            'requestContext' => $requestContext,
        ]);
    } catch (RequestException $e) {
        $response = [];
        $message = $e->getMessage();
        if ($e->hasResponse()) {
            $response = \json_decode($e->getResponse()->getBody()->getContents(), true, 512, JSON_THROW_ON_ERROR);
            $message = $response['message'] ?? $e->getMessage();
        }
        $context = [
            'pid'            => $invoiceId,
            'response'       => $response,
            'error'          => $e->getMessage(),
            'requestContext' => $requestContext,
        ];
        logger()->error(formatLogMessage("Engine: getTransactionInfoByPid ERROR: {$message}"), $context);

        $response = new Response($message, Response::HTTP_UNPROCESSABLE_ENTITY);

        return $response->send();
    } catch (\Throwable $e) {
        $context = [
            'pid'            => $invoiceId,
            'error'          => $e->getMessage(),
            'requestContext' => $requestContext,
        ];
        logger()->error(formatLogMessage("Engine: getTransactionInfoByPid ERROR: {$e->getMessage()}"), $context);

        $response = new Response($e->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR);

        return $response->send();
    }

    $signatureChecked = false;
    if (!empty($payInfoData['shopConfig'])) {
        $signature2 = \dlocalClient($payInfoData['cashRegisterType'], $payInfoData['shopConfig'])
            ->getSignature($request->headers->get('x-date'), $request->getContent());
        $signatureChecked = $paramsSignature[SIGNATURE_DIGEST] === $signature2;

    } else {
        $accounts = getAccounts();
        foreach ($accounts as $account => $accountConfig) {
            $signature2 = \dlocalClient($account)->getSignature($request->headers->get('x-date'), $request->getContent());
            if ($paramsSignature[SIGNATURE_DIGEST] === $signature2) {
                $signatureChecked = true;
                break;
            }
        }
    }

    if (!$signatureChecked) {
        $msg = 'Invalid signature';
        logger()->error(
            $msg,
            [
                'request'    => $requestContext,
                'signature'  => $paramsSignature[SIGNATURE_DIGEST],
                'signature2' => $signature2
            ]
        );

        return errorResponse($msg, ErrorCodes::NOTIFICATION_INVALID_REQUEST);
    }

    $message = $request->request->get('status_detail');

    // build request to engine
    $engineRequest = [
        'transactionIdentifier' => $txid,
        'status'                => $status,
        'message'               => $message,
    ];

    try {
        $response = \engineClient()->updateStatus($engineRequest);
    } catch (RequestException $e) {
        $response = [];
        $message = $e->getMessage();
        if ($e->hasResponse()) {
            $response = \json_decode($e->getResponse()->getBody()->getContents(), true);
            $message = $response['message'] ?? $e->getMessage();
        }
        $context = [
            'request'  => $engineRequest,
            'response' => $response,
            'error'    => $e->getMessage(),
        ];

        logger()->error($message, $context);
        writeLog($context, 'ipn_engine_response_error');

        $response = new Response($message, Response::HTTP_UNPROCESSABLE_ENTITY);

        return $response->send();
    } catch (\Throwable $e) {
        $context = ['request' => $engineRequest, 'error' => $e->getMessage()];
        logger()->error($e->getMessage(), $context);
        writeLog($context, 'ipn_engine_response_error');

        $response = new Response($e->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR);

        return $response->send();
    }

    $context = ['request' => $engineRequest, 'response' => $response];
    writeLog($context, 'ipn_engine_response');

    $response = new Response('RECEIVED OK');

    return $response->send();
} catch (Exception $e) {
    logger()->error($e->getMessage(), $requestContext);

    return errorResponse($e->getMessage(), ErrorCodes::CONNECTOR_INTERNAL_ERROR);
}

/**
 * @param string $msg
 *
 * @return string
 */
function formatLogMessage(string $msg) : string
{
    return "[IPN] {$msg}";
}
