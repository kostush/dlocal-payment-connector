<?php

use Lib\{ConstantBag, ErrorCodes, Dlocal\DlocalClientException, RefundResponseDto};
use Symfony\{Component\HttpFoundation\Request, Component\HttpFoundation\Response};
use GuzzleHttp\Exception\RequestException;

/**
 * @var Request $request
 * @var array $requestContext
 */

try {
    $invoiceId = $request->request->get('invoiceId');
    if (!$invoiceId) {
        $msg = "Invoice ID doesn't exists";
        writeError($msg, ['requestContext' => $requestContext]);

        return errorResponse($msg, ErrorCodes::CONNECTOR_INVALID_REQUEST);
    }

    $refundId = $request->request->get('refundId');
    if (!$refundId) {
        $msg = "Refund ID doesn't exists";
        writeError($msg, ['requestContext' => $requestContext]);

        return errorResponse($msg, ErrorCodes::CONNECTOR_INVALID_REQUEST);
    }

    $srcTxid = $request->request->get('srcTxid');
    if (!$srcTxid) {
        $msg = "Source transaction ID doesn't exists";
        writeError($msg, ['requestContext' => $requestContext]);

        return errorResponse($msg, ErrorCodes::CONNECTOR_INVALID_REQUEST);
    }

    $amount = $request->request->get('amount');
    if (!$amount) {
        $msg = 'Invalid amount';
        writeError($msg, ['requestContext' => $requestContext]);

        return errorResponse($msg, ErrorCodes::CONNECTOR_INVALID_REQUEST);
    }

    $currency = $request->request->get('currency');
    if (!$currency) {
        $msg = "Currency ID doesn't exists";
        writeError($msg, ['requestContext' => $requestContext]);

        return errorResponse($msg, ErrorCodes::CONNECTOR_INVALID_REQUEST);
    }
    $type = $request->request->get('type');

    $shopConfig = $request->request->get('shopConfig');
    if (
        empty($shopConfig['API_LOGIN'])
        || empty($shopConfig['API_TRANS_KEY'])
        || empty($shopConfig['API_SECRET_KEY'])
    ) {
        $msg = 'Passed invalid shopConfig';
        writeError($msg, $requestContext);

        return errorResponse($msg, ErrorCodes::CONNECTOR_INVALID_REQUEST);
    }

    $client = dlocalClient($shopConfig);

    try {
        $refundData = $client->createRefund($invoiceId, (float) $amount, $currency, $refundId, $type);
        writeLog('create_refund', [
            'refundData' => $refundData,
            'requestContext' => $requestContext,
        ]);
    } catch (DlocalClientException $e) {
        writeError(
            $e->getPrevious() ? $e->getPrevious()->getMessage() : $e->getMessage(),
            $e->getLogContext()
        );

        return errorResponse(
            $e->getMessage(),
            $e->getErrorCode(),
            ['refund' => $e->getLogContext()],
            $e->getHttpCode()
        );
    }

    $responseDto = new RefundResponseDto(
        $refundData['id'],
        $refundData
    );

    writeLog('RESPONSE', [
        'response' => $responseDto->toArray(),
        'requestContext' => $requestContext,
    ]);

    bodyResponse($responseDto->toArray())->send();

    if (strtoupper($refundData['status']) !== 'PENDING') {
        sleep(5);

        $context = [
            'refundData' => $refundData,
            'requestContext' => $requestContext,
        ];

        // Accept refund
        if (strtoupper($refundData['status']) === 'SUCCESS') {
            writeLog('Try to ACCEPT refund on Engine', $context);

            try {
                $response = engineClient()->acceptRefund($refundData['id'], $srcTxid, ['refundData' => $refundData]);
            } catch (RequestException $e) {
                $response = [];
                $message = $e->getMessage();

                if ($e->hasResponse()) {
                    $response = json_decode($e->getResponse()->getBody()->getContents(), true, 512, JSON_THROW_ON_ERROR);
                    $message = $response['message'] ?? $e->getMessage();
                }

                $context['refundData'] = $refundData;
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

            return bodyResponse([]);
        }

        //Reject refund
        if (in_array(strtoupper($refundData['status']), ['REJECTED', 'CANCELLED'], true)) {
            writeLog('Try to REJECT refund on Engine', $context);

            try {
                $response = engineClient()->rejectRefund(
                    $refundData['id'],
                    $srcTxid,
                    $refundData['status_detail'],
                    ['refundData' => $refundData],
                );
            } catch (RequestException $e) {
                $response = [];
                $message = $e->getMessage();

                if ($e->hasResponse()) {
                    $response = json_decode($e->getResponse()->getBody()->getContents(), true, 512, JSON_THROW_ON_ERROR);
                    $message = $response['message'] ?? $e->getMessage();
                }

                $context['refundData'] = $refundData;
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

            return bodyResponse([]);
        }
    }

    return bodyResponse([]);
} catch (Throwable $e) {
    writeError($e->getMessage(), ['trace' => $e->getTraceAsString()]);
    $extra = ['message' => $e->getMessage(), 'file' => $e->getFile(), 'line' => $e->getLine()];

    return errorResponse(
        'Internal error',
        ErrorCodes::CONNECTOR_INTERNAL_ERROR,
        $extra,
        Response::HTTP_INTERNAL_SERVER_ERROR
    );
}
