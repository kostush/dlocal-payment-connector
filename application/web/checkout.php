<?php

use Lib\{CheckoutResponseDto, ConstantBag, ErrorCodes, Dlocal\DlocalClientException};
use Symfony\Component\HttpFoundation\{Request, Response};

/**
 * @var Request $request
 * @var array $requestContext
 */

try {
    $txid = $request->request->get('txid');
    if (!$txid) {
        return errorResponse("Transaction ID doesn't exists", ErrorCodes::CONNECTOR_INVALID_REQUEST);
    }

    $order = $request->request->get('order');
    if (!isset($order['id'], $order['amount'], $order['currency'])) {
        return errorResponse('Passed invalid order data', ErrorCodes::CONNECTOR_INVALID_REQUEST);
    }

    $merchant = $request->request->get('merchant');
    if (empty($merchant['id'])) {
        return errorResponse('Passed invalid merchant data', ErrorCodes::CONNECTOR_INVALID_REQUEST);
    }

    $customer = $request->request->get('customer');
    if (empty($customer['email'])) {
        return errorResponse('Passed invalid customer data', ErrorCodes::CONNECTOR_INVALID_REQUEST);
    }

    $card = $request->request->get('card') ?? [];

    $paymentMethod = $request->request->get('payment_method');
    if (empty($paymentMethod['name']) || empty($paymentMethod['config']) || empty($paymentMethod['countries'])) {
        return errorResponse('Passed invalid payment method data', ErrorCodes::CONNECTOR_INVALID_REQUEST);
    }

    $resultUrl = $request->request->get('resultUrl');
    if (empty($resultUrl)) {
        return errorResponse('Passed invalid resultUrl', ErrorCodes::CONNECTOR_INVALID_REQUEST);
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
        $response = $client->createInvoice(
            $txid,
            $order,
            $customer,
            $card,
            $paymentMethod,
            $resultUrl
        );
        writeLog('checkout_invoice', ['txid' => $txid, 'response' => $response]);
    } catch (DlocalClientException $e) {
        // don't log several messages
        writeError(
            $e->getPrevious() ? $e->getPrevious()->getMessage() : $e->getMessage(),
            $e->getLogContext()
        );

        return errorResponse(
            $e->getMessage(),
            $e->getErrorCode(),
            ['checkout' => $e->getLogContext()],
            $e->getHttpCode()
        );
    }

    $status = $stateMap[strtoupper($response['status'])] ?? ConstantBag::STATUS_PENDING;
    if ($status === ConstantBag::STATUS_FAIL || empty($response['id'])) {
        $code = $response['status_code'] ?? $response['status_code'] ?? ErrorCodes::SERVER_ERROR;
        $msg = ErrorCodes::postProcessErrorMessage($code, $response['status_detail'] ?? 'Invalid response');

        writeError($msg, ['response' => $response]);

        return errorResponse($msg, $code, [
            'txid' => $txid,
            'response' => $response,
        ]);
    }

    $checkoutLogs = [
        'checkout_request' => $client->getLastRequest(),
        'checkout_response' => $response,
    ];
    $nextPointDataset = [];
    if (isset($response['redirect_url'])) {
        $nextPointDataset = [
            'redirect_url' => $response['redirect_url'],
        ];
    }

    $responseDto = new CheckoutResponseDto(
        $response['id'],
        $nextPointDataset,
        $checkoutLogs
    );

    writeLog('checkout_response', $responseDto->toArray());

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
