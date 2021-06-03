<?php

use GuzzleHttp\Exception\RequestException;
use Lib\{ConstantBag, ErrorCodes, PollingResponseDto, Dlocal\DlocalClientException};
use Symfony\{Component\HttpFoundation\Request, Component\HttpFoundation\Response};

/**
 * @var Request $request
 * @var array $requestContext
 */

try {
    $responseDto = new PollingResponseDto(ConstantBag::STATUS_PENDING);

    if (!$request->isMethod(Request::METHOD_POST)) {
        $responseDto->setMessage('Invalid request method');

        return bodyResponse($responseDto->toArray());
    }

    $invoiceId = $request->request->get('pid');
    if (!$invoiceId) {
        $responseDto->setMessage('Parameter pid required');

        return bodyResponse($responseDto->toArray());
    }

    $txid = $request->request->get('txid');
    if (!$txid) {
        $responseDto->setMessage('Parameter txid required');

        return bodyResponse($responseDto->toArray());
    }

    $shopConfig = $request->request->get('shopConfig');
    if (
        empty($shopConfig['API_LOGIN'])
        || empty($shopConfig['API_TRANS_KEY'])
        || empty($shopConfig['API_SECRET_KEY'])
    ) {
        $msg = 'Passed invalid shopConfig';
        $responseDto->setMessage($msg);
        writeError($msg, $requestContext);

        return bodyResponse($responseDto->toArray());
    }

    $client = dlocalClient($shopConfig);

    try {
        $dlocalResponse = $client->getInvoiceStatus($invoiceId);
        $txid = $dlocalResponse['order_id'];
    } catch (DlocalClientException $e) {
        writeError(
            $e->getPrevious() ? $e->getPrevious()->getMessage() : $e->getMessage(),
            $e->getLogContext()
        );

        $responseDto->setMessage($e->getMessage());

        return bodyResponse($responseDto->toArray());
    }

    writeLog('polling_response', ['invoiceId' => $invoiceId, 'response' => $dlocalResponse]);

    $status = $dlocalResponse && !empty($dlocalResponse['status']) && isset($stateMap[$dlocalResponse['status']])
        ? $stateMap[$dlocalResponse['status']]
        : ConstantBag::STATUS_PENDING;


    $additionalData = $request->request->get('additionalAccessData');
    if ($status === ConstantBag::STATUS_PENDING && $additionalData && !empty($additionalData['redirect_url'])) {
        $responseDto->setFormMethod(Request::METHOD_GET);
        $responseDto->setFormUrl($additionalData['redirect_url']);
    } elseif (
        $status === ConstantBag::STATUS_FAIL
        || $status === ConstantBag::STATUS_SUCCESS
    ) {
        $engineRequest = [
            'transactionIdentifier' => $txid,
            'status' => $status,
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
        writeLog('polling_engine_response', $context);
    }
    $responseDto->setStatus($status);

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
