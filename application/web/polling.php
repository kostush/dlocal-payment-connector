<?php

use GuzzleHttp\Psr7\Uri;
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

    $client = \dlocalClient();
    try {
        $dlocalResponse = $client->getInvoiceStatus($invoiceId);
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
