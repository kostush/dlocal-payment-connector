<?php

use GuzzleHttp\Exception\RequestException;
use Lib\ConstantBag;
use Lib\ErrorCodes;
use Lib\PollingResponseDto;
use Lib\Dlocal\DlocalClientException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

try {
    $request = request();
    $requestContext = [
        'headers' => $request->headers->all(),
        'request' => $request->request->all(),
        'query'   => $request->query->all(),
        'method'  => $request->getMethod(),
    ];

    writeLog($requestContext, 'polling');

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
    if (empty($shopConfig['API_LOGIN'])) {
        $msg = 'Passed invalid shopConfig';
        $responseDto->setMessage($msg);
        logger()->error($msg, $requestContext);

        return bodyResponse($responseDto->toArray());
    }

    $client = \dlocalClient($shopConfig);

    try {
        $dlocalResponse = $client->getInvoiceStatus($invoiceId);
        $txid = $dlocalResponse['order_id'];
    } catch (DlocalClientException $e) {
        logger()->error(
            $e->getPrevious() ? $e->getPrevious()->getMessage() : $e->getMessage(),
            $e->getLogContext()
        );

        $responseDto->setMessage($e->getMessage());

        return bodyResponse($responseDto->toArray());
    }

    writeLog(['invoiceId' => $invoiceId, 'response' => $dlocalResponse], 'polling_response');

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
            'status'                => $status,
        ];
        try {
            $response = \engineClient()->updateStatus($engineRequest, true);
        } catch (RequestException $e) {
            $response = [];
            $message = $e->getMessage();
            if ($e->hasResponse()) {
                $response = \json_decode($e->getResponse()->getBody()->getContents(), true);
                $message = $response['message'] ?? $e->getMessage();
            }
            $context = [
                'request' => $engineRequest,
                'response' => $response,
                'error' => $e->getMessage(),
            ];

            logger()->error($message, $context);
            writeLog($context, 'polling_engine_response_error');

            $response = new Response($message, Response::HTTP_UNPROCESSABLE_ENTITY);

            return $response->send();
        } catch (\Throwable $e) {
            $context = ['request' => $engineRequest, 'error' => $e->getMessage()];
            logger()->error($e->getMessage(), $context);
            writeLog($context, 'polling_engine_response_error');

            $response = new Response($e->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR);

            return $response->send();
        }
        $context = ['request' => $engineRequest, 'response' => $response];
        writeLog($context, 'polling_engine_response');
    }
    $responseDto->setStatus($status);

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
