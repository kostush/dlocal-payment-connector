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
        empty($shopConfig['account'])
        || empty($shopConfig['API_PASSWORD'])
        || empty($shopConfig['API_USERNAME'])
        || empty($shopConfig['API_CLIENT_ID'])
        || empty($shopConfig['API_CLIENT_SECRET'])
    ) {
        return errorResponse('Passed invalid shop config', ErrorCodes::CONNECTOR_INVALID_REQUEST);
    }

    $responseDto = new TransactionStatusResponseDto($invoiceId, ConstantBag::STATUS_PENDING);
    try {
        $client = \dlocalClient($shopConfig);

        $invoice = $client->getInvoiceStatus($invoiceId);
        $status = $stateMap[$invoice['status']] ?? ConstantBag::STATUS_PENDING;

        $responseDto->setTransactionStatus($status);
        $responseDto->setTransactionData($invoice);
        $responseDto->setCurrency($invoice['currency']);
        $responseDto->setAmount($invoice['amount']);
    } catch (DlocalClientException $e) {
        logger()->error(formatLogMessage($e->getMessage()), ['trace' => $e->getTraceAsString()]);

        return errorResponse(
            $e->getMessage(),
            $e->getErrorCode(),
            ['transaction-status' => $e->getLogContext()],
            $e->getHttpCode()
        );
    }

    return bodyResponse($responseDto->toArray());
} catch (\Throwable $e) {
    logger()->error(formatLogMessage($e->getMessage()), ['trace' => $e->getTraceAsString()]);
    $extra = ['message' => $e->getMessage(), 'file' => $e->getFile(), 'line' => $e->getLine()];

    return errorResponse(
        'Internal error',
        ErrorCodes::CONNECTOR_INTERNAL_ERROR,
        $extra,
        Response::HTTP_INTERNAL_SERVER_ERROR
    );
}
