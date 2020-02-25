<?php

use Lib\CheckoutResponseDto;
use Lib\ConstantBag;
use Lib\ErrorCodes;
use Lib\Dlocal\DlocalClientException;
use Symfony\Component\HttpFoundation\Response;

try {
    $request = request();
    $requestContext = [
        'headers' => $request->headers->all(),
        'request' => $request->request->all(),
        'query'   => $request->query->all(),
    ];
    writeLog($requestContext, 'checkout');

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
    if (empty($shopConfig['API_LOGIN'])) {
        $msg = 'Passed invalid shopConfig';
        logger()->error($msg, $requestContext);

        return errorResponse($msg, ErrorCodes::CONNECTOR_INVALID_REQUEST);
    }

    $client = \dlocalClient($shopConfig);

    try {
        $response = $client->createInvoice(
            $txid,
            $order,
            $customer,
            $card,
            $paymentMethod,
            $resultUrl
        );
        writeLog(['txid' => $txid, 'response' => $response], 'checkout_invoice');
    } catch (DlocalClientException $e) {
        // don't log several messages
        logger()->error(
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

    $status = $stateMap[\strtoupper($response['status'])] ?? ConstantBag::STATUS_PENDING;
    if ($status === ConstantBag::STATUS_FAIL || empty($response['id'])) {
        $code = $response['status_code'] ?? $response['status_code'] ?? ErrorCodes::SERVER_ERROR;
        $msg = ErrorCodes::postProcessErrorMessage($code, $response['status_detail'] ?? 'Invalid response');

        logger()->error($msg, ['response' => $response]);

        return errorResponse($msg, $code, [
            'txid'     => $txid,
            'response' => $response,
        ]);
    }

    $checkoutLogs = [
        'checkout_request'  => $client->getLastRequest(),
        'checkout_response' => $response,
    ];
    $nextPointDataset = [];
    if (isset($response['redirect_url'])) {
        $nextPointDataset = [
            'redirect_url' => $response['redirect_url']
        ];
    }

    $responseDto = new CheckoutResponseDto(
        $response['id'],
        $nextPointDataset,
        $checkoutLogs
    );

    writeLog($responseDto->toArray(), 'checkout_response');

    return bodyResponse($responseDto->toArray());
} catch (\Throwable $e) {
    logger()->error($e->getMessage(), ['trace' => $e->getTraceAsString()]);
    $extra = ['message' => $e->getMessage(), 'file' => $e->getFile(), 'line' => $e->getLine()];

    return errorResponse(
        'Internal error',
        ErrorCodes::CONNECTOR_INTERNAL_ERROR,
        $extra,
        Response::HTTP_INTERNAL_SERVER_ERROR
    );
}
