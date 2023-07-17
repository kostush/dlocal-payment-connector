<?php

use GuzzleHttp\Exception\RequestException;
use Lib\{ConstantBag, ErrorCodes};
use Symfony\Component\HttpFoundation\{Request, Response};

/**
 * @var Request $request
 * @var array $requestContext
 */

try {
    $signature = $request->headers->get(SIGNATURE);
    if (empty($signature)) {
        $msg = 'Notification signature missing';
        writeError($msg, ['request' => $requestContext]);

        return errorResponse($msg, ErrorCodes::NOTIFICATION_INVALID_REQUEST);
    }

    $paramsSignature = getParametersContentSignature($signature);
    if (empty($paramsSignature[SIGNATURE_ALG])) {
        $msg = 'Missing required parameter ' . SIGNATURE_ALG;
        writeError($msg, ['request' => $requestContext]);

        return errorResponse($msg, ErrorCodes::NOTIFICATION_INVALID_REQUEST);
    }

    if (empty($paramsSignature[SIGNATURE_DIGEST])) {
        $msg = 'Missing required parameter ' . SIGNATURE_DIGEST;
        writeError($msg, ['request' => $requestContext]);

        return errorResponse($msg, ErrorCodes::NOTIFICATION_INVALID_REQUEST);
    }

    $txid = $request->request->get('order_id');
    if (!$txid) {
        $msg = 'Missing txid';
        writeError($msg, ['request' => $requestContext]);

        return errorResponse($msg, ErrorCodes::NOTIFICATION_INVALID_REQUEST);
    }

    $invoiceId = $request->request->get('id');
    if (!$invoiceId) {
        $msg = 'Missing invoiceId';
        writeError($msg, ['request' => $requestContext]);

        return errorResponse($msg, ErrorCodes::NOTIFICATION_INVALID_REQUEST);
    }

    $status = $stateMap[$request->request->get('status')] ?? null;
    if (!$status) {
        $msg = 'Invalid payment status';
        writeError($msg, ['request' => $requestContext]);

        return errorResponse($msg, ErrorCodes::NOTIFICATION_INVALID_REQUEST);
    }

    $parseResponseFn = static function (
        RequestException $e,
        string $invoiceId,
        string $txid,
        array $requestContext,
        string $msgTpl
    ): string {
        $response = [];
        $message = $e->getMessage();
        if ($e->hasResponse()) {
            $response = json_decode($e->getResponse()->getBody()->getContents(), true, 512, JSON_THROW_ON_ERROR);
            $message = $response['message'] ?? $e->getMessage();
        }
        $context = [
            'pid' => $invoiceId,
            'response' => $response,
            'error' => $e->getMessage(),
            'requestContext' => $requestContext,
        ];
        writeError("$msgTpl $message", $context);

        return $message;
    };

    try {
        try {
            $response = engineClient()->getTransactionInfo($txid);
        } catch (RequestException $e) {
            $message = $parseResponseFn(
                $e,
                $invoiceId,
                $txid,
                $requestContext,
                'Engine: getTransactionInfoByTxId ERROR:'
            );
            $response = engineClient()->getTransactionInfoByPid($invoiceId);
        }

        $payInfoData = $response['data'];

        writeLog('Engine: getTransactionInfoByPid', [
            'pid' => $invoiceId,
            'txid' => $payInfoData['identifier'],
            'response' => $response,
            'requestContext' => $requestContext,
        ]);
    } catch (RequestException $e) {
        $message = $parseResponseFn(
            $e,
            $invoiceId,
            $txid,
            $requestContext,
            'Engine: getTransactionInfoByPid ERROR:'
        );
        $response = new Response($message, Response::HTTP_UNPROCESSABLE_ENTITY);

        return $response->send();
    } catch (Throwable $e) {
        $context = [
            'pid' => $invoiceId,
            'error' => $e->getMessage(),
            'requestContext' => $requestContext,
        ];
        writeError("Engine: getTransactionInfoByPid ERROR: {$e->getMessage()}", $context);

        $response = new Response($e->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR);

        return $response->send();
    }

    if (empty($payInfoData['shopConfig'])) {
        $msg = 'Unable find shop config for transaction';
        writeError($msg, $requestContext);
        $response = new Response($msg, Response::HTTP_SERVICE_UNAVAILABLE);

        return $response->send();
    }

    $signature2 = dlocalClient($payInfoData['shopConfig'])
        ->getSignature($request->headers->get('x-date'), $request->getContent())
    ;
    $signatureChecked = $paramsSignature[SIGNATURE_DIGEST] === $signature2;

    if (!$signatureChecked) {
        $msg = 'Invalid signature';
        writeError(
            $msg,
            [
                'request' => $requestContext,
                'signature' => $paramsSignature[SIGNATURE_DIGEST],
                'signature2' => $signature2,
            ]
        );

        return errorResponse($msg, ErrorCodes::NOTIFICATION_INVALID_REQUEST);
    }

    if (
        $status === ConstantBag::STATUS_FAIL
        || $status === ConstantBag::STATUS_SUCCESS
    ) {
        $message = $request->request->get('status_detail');

        // build request to engine
        $engineRequest = [
            'transactionIdentifier' => $txid,
            'status' => $status,
            'message' => $message,
            'amount' => $request->request->get('amount'),
            'currency' => $request->request->get('currency'),
        ];

        try {
            $response = engineClient()->updateStatus($engineRequest, true);
        } catch (RequestException $e) {
            $response = [];
            $message = $e->getMessage();
            if ($e->hasResponse()) {
                $response = json_decode($e->getResponse()->getBody()->getContents(), true);
                $message = $response['message'] ?? $e->getMessage();
            }
            $context = [
                'request' => $engineRequest,
                'response' => $response,
                'error' => $e->getMessage(),
            ];

            writeError($message, $context);

            $response = new Response($message, Response::HTTP_UNPROCESSABLE_ENTITY);

            return $response->send();
        } catch (Throwable $e) {
            $context = ['request' => $engineRequest, 'error' => $e->getMessage()];
            writeError($e->getMessage(), $context);

            $response = new Response($e->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR);

            return $response->send();
        }

        $context = ['request' => $engineRequest, 'response' => $response];
        writeLog('engine_response', $context);
    }
    $response = new Response('RECEIVED OK');

    return $response->send();
} catch (Exception $e) {
    writeError($e->getMessage(), $requestContext);

    return errorResponse($e->getMessage(), ErrorCodes::CONNECTOR_INTERNAL_ERROR);
}
