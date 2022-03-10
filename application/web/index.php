<?php

use Symfony\Component\HttpFoundation\Response;

require_once '../bootstrap.php';

$routes = [
    'polling' => ['script' => 'polling.php', 'type' => 'application/json'],
    'checkout' => ['script' => 'checkout.php', 'type' => 'application/json'],
    'ipn' => ['script' => 'ipn.php', 'type' => 'application/json'],
    'refund' => ['script' => 'refund.php', 'type' => 'application/json'],
    'transaction-status' => ['script' => 'transaction-status.php', 'type' => 'application/json'],
    'refund-ipn' => ['script' => 'refund-ipn.php', 'type' => 'application/json'],
];

$requestUrl = trim($_REQUEST['_url'], '/');
$_SERVER['REQUEST_URI'] = '/'.$requestUrl;
$path = explode('/', $requestUrl);
$url = array_pop($path);

// Health Check
if ($url === '' || $url === 'health') {
    $response = new Response('OK');
    return $response->send();
}

$request = request();
$requestContext = [
    'headers' => $request->headers->all(),
    'request' => $request->request->all(),
    'query' => $request->query->all(),
];

if (isset($routes[$url])) {
    $currentRoute = $routes[$url]['script'];
    writeLog('GENERAL', $requestContext);

    $response = include_once $currentRoute;

    if ($response instanceof Response) {
        writeLog('FINISH', [$response->getContent()]);
        $response->send();
        exit;
    }

    return;
}

$message = "Page {$url} not found";
writeError($message, $requestContext);
$response = errorResponse($message, 404, [], Response::HTTP_NOT_FOUND);
$response->send();
exit;
