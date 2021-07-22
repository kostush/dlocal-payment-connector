<?php

use Lib\{ConstantBag, Dlocal\DlocalClientException, ErrorCodes, TransactionStatusResponseDto};
use Symfony\Component\HttpFoundation\{Request, Response};

/**
 * @var Request $request
 * @var array $requestContext
 */

try {
    if (!$request->isMethod(Request::METHOD_POST)) {
        return errorResponse('Invalid request method', ErrorCodes::CONNECTOR_INVALID_REQUEST);
    }

    $invoiceId = $request->request->get('pid');
    if (!$invoiceId) {
        return errorResponse('Parameter pid required', ErrorCodes::CONNECTOR_INVALID_REQUEST);
    }

    $shopConfig = $request->request->get('shopConfig');
    if (
        empty($shopConfig['API_LOGIN'])
        || empty($shopConfig['API_TRANS_KEY'])
        || empty($shopConfig['API_SECRET_KEY'])
    ) {
        return errorResponse('Passed invalid shop config', ErrorCodes::CONNECTOR_INVALID_REQUEST);
    }

    $responseDto = new TransactionStatusResponseDto($invoiceId, ConstantBag::STATUS_PENDING);
    try {
        $client = dlocalClient($shopConfig);

        $invoice = $client->getInvoiceStatus($invoiceId);
        $status = $stateMap[$invoice['status']] ?? ConstantBag::STATUS_PENDING;

        $responseDto->setTransactionStatus($status);
        $responseDto->setTransactionData($invoice);
        $responseDto->setCurrency($invoice['currency']);
        $responseDto->setAmount($invoice['amount']);
    } catch (DlocalClientException $e) {
        writeError($e->getMessage(), ['trace' => $e->getTraceAsString()]);

        return errorResponse(
            $e->getMessage(),
            $e->getErrorCode(),
            ['transaction-status' => $e->getLogContext()],
            $e->getHttpCode()
        );
    }

    writeLog('RESPONSE', $responseDto->toArray());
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
