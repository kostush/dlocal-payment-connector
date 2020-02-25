<?php

use Lib\ConstantBag;
use Lib\ErrorCodes;
use Lib\Dlocal\DlocalClientException;
use Lib\RefundResponseDto;
use Symfony\Component\HttpFoundation\Response;

try {
    $request = request();
    $requestContext = [
        'headers' => $request->headers->all(),
        'request' => $request->request->all(),
        'query' => $request->query->all(),
    ];
    writeLog($requestContext, 'refund');

    $invoiceId = $request->request->get('invoiceId');
    if (!$invoiceId) {
        $msg = "Invoice ID doesn't exists";
        logger()->error(formatLogMessage($msg), ['requestContext' => $requestContext]);

        return errorResponse($msg, ErrorCodes::CONNECTOR_INVALID_REQUEST);
    }

    $refundId = $request->request->get('refundId');
    if (!$refundId) {
        $msg = "Refund ID doesn't exists";
        logger()->error(formatLogMessage($msg), ['requestContext' => $requestContext]);

        return errorResponse($msg, ErrorCodes::CONNECTOR_INVALID_REQUEST);
    }

    $amount = $request->request->get('amount');
    if (!$amount) {
        $msg = 'Invalid amount';
        logger()->error(formatLogMessage($msg), ['requestContext' => $requestContext]);

        return errorResponse($msg, ErrorCodes::CONNECTOR_INVALID_REQUEST);
    }

    $currency = $request->request->get('currency');
    if (!$currency) {
        $msg = "Currency ID doesn't exists";
        logger()->error(formatLogMessage($msg), ['requestContext' => $requestContext]);

        return errorResponse($msg, ErrorCodes::CONNECTOR_INVALID_REQUEST);
    }

    $shopConfig = $request->request->get('shopConfig');
    if (empty($shopConfig['API_LOGIN'])) {
        $msg = 'Passed invalid shopConfig';
        logger()->error(formatLogMessage($msg), $requestContext);

        return errorResponse($msg, ErrorCodes::CONNECTOR_INVALID_REQUEST);
    }

    $client = \dlocalClient($shopConfig);

    try {
        $refundData = $client->createRefund($invoiceId, (float) $amount, $currency, $refundId);
        writeLog($refundData, 'create_refund');
    } catch (DlocalClientException $e) {
        logger()->error(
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

    logger()->info(formatLogMessage('Response'), $responseDto->toArray());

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


/**
 * @param string $msg
 *
 * @return string
 */
function formatLogMessage(string $msg) : string
{
    return "[REFUND] {$msg}";
}
