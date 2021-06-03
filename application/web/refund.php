<?php

use Lib\{ConstantBag, ErrorCodes, Dlocal\DlocalClientException, RefundResponseDto};
use Symfony\{Component\HttpFoundation\Request, Component\HttpFoundation\Response};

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
        $refundData = $client->createRefund($invoiceId, (float)$amount, $currency, $refundId);
        writeLog('create_refund', $refundData);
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

    if ($refundData['status_code'] !== 100) {
        $state = ConstantBag::STATUS_FAIL;
        // get errors
        $message = 'Refund failed.';
        $errorCode = ErrorCodes::CONNECTOR_INVALID_REQUEST;

        return errorResponse(
            $message,
            $errorCode,
            ['refund' => $refundData],
            Response::HTTP_UNPROCESSABLE_ENTITY
        );
    }

    $responseDto = new RefundResponseDto(
        $refundData['id'],
        $refundData
    );

    writeLog('Response', $responseDto->toArray());

    return bodyResponse($responseDto->toArray());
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
