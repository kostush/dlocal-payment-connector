<?php

use GuzzleHttp\Exception\RequestException;
use Lib\ErrorCodes;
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

    $refundId = $request->request->get('id');
    if (!$refundId) {
        $msg = 'Missing id (refund id)';
        writeError($msg, ['request' => $requestContext]);

        return errorResponse($msg, ErrorCodes::NOTIFICATION_INVALID_REQUEST);
    }

    $paymentId = $request->request->get('payment_id');
    if (!$paymentId) {
        $msg = 'Missing payment_id';
        writeError($msg, ['request' => $requestContext]);

        return errorResponse($msg, ErrorCodes::NOTIFICATION_INVALID_REQUEST);
    }

    $srcTxId = $request->request->get('order_id');
    if (!$srcTxId) {
        $msg = 'Missing order_id';
        writeError($msg, ['request' => $requestContext]);

        return errorResponse($msg, ErrorCodes::NOTIFICATION_INVALID_REQUEST);
    }

    $status = $request->request->get('status');
    if (!$status) {
        $msg = 'Missing status';
        writeError($msg, ['request' => $requestContext]);

        return errorResponse($msg, ErrorCodes::NOTIFICATION_INVALID_REQUEST);
    }

    $context = [
        'requestContext' => $requestContext,
    ];

    // Accept refund
    if (strtoupper($status) === 'SUCCESS') {
        writeLog('Try to ACCEPT refund on Engine', $context);

        try {
            $response = engineClient()->acceptRefund($refundId, $srcTxId, $context);
        } catch (RequestException $e) {
            $response = [];
            $message = $e->getMessage();

            if ($e->hasResponse()) {
                $response = json_decode($e->getResponse()->getBody()->getContents(), true, 512, JSON_THROW_ON_ERROR);
                $message = $response['message'] ?? $e->getMessage();
            }

            $context['response'] = $response;
            writeError("Engine: acceptRefund ERROR: {$message}", $context);

            return errorResponse(
                $message,
                ErrorCodes::SERVER_ERROR,
                [],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        } catch (Throwable $e) {
            $context['error'] = $e->getMessage();
            writeError("Engine: acceptRefund ERROR: {$e->getMessage()}", $context);

            return errorResponse(
                $e->getMessage(),
                ErrorCodes::SERVER_ERROR,
                [],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }

        writeLog('Refund on Engine accepted', $context);
    }

    //Reject refund
    if (in_array(strtoupper($status), ['REJECTED', 'CANCELLED'], true)) {
        writeLog('Try to REJECT refund on Engine', $context);

        try {
            $response = engineClient()->rejectRefund(
                $refundId,
                $srcTxId,
                $request->request->get('status_detail', ''),
                $context,
            );
        } catch (RequestException $e) {
            $response = [];
            $message = $e->getMessage();

            if ($e->hasResponse()) {
                $response = json_decode($e->getResponse()->getBody()->getContents(), true, 512, JSON_THROW_ON_ERROR);
                $message = $response['message'] ?? $e->getMessage();
            }

            $context['response'] = $response;
            writeError("Engine: rejectRefund ERROR: {$message}", $context);

            return errorResponse(
                $message,
                ErrorCodes::SERVER_ERROR,
                [],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        } catch (Throwable $e) {
            $context['error'] = $e->getMessage();
            writeError("Engine: rejectRefund ERROR: {$e->getMessage()}", $context);

            return errorResponse(
                $e->getMessage(),
                ErrorCodes::SERVER_ERROR,
                [],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }

        writeLog('Refund on Engine rejected', $context);
    }

    $response = new Response('RECEIVED OK');

    return $response->send();
} catch (Exception $e) {
    writeError($e->getMessage(), $requestContext);

    return errorResponse($e->getMessage(), ErrorCodes::CONNECTOR_INTERNAL_ERROR);
}
