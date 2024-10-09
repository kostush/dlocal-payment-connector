<?php

declare(strict_types=1);

namespace Checkout\Infrastructure\Controller;

use Checkout\Application\DtoFactory\Checkout\UpdateCheckoutTransactionCommandFactory;
use Checkout\Application\Exception\NotFinalProviderStatusException;
use Checkout\Application\Services\Checkout\UpdateCheckoutTransactionService;
use Checkout\Infrastructure\DtoFactory\Ipn\IpnRequestFactory;
use ConnectorCore\Infrastructure\Services\Attributes\{
    Logger\ProcessAwareLogger,
    RequestLog
};
use PaymentOp\Core\Infrastructure\Factory\Http\HttpResponseFactory;
use PaymentOp\Core\Infrastructure\Services\Validator\ValidatorService;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{
    Request,
    Response,
};
use Symfony\Component\Routing\Annotation\Route;

#[RequestLog]
class IpnController extends AbstractController
{
    #[ProcessAwareLogger(identifierPath: 'merchantTransactionId', processDefinition: 'IPN')]
    #[Route('/ipn', name: 'ipn', methods: ['POST'])]
    public function createIpn(
        Request $request,
        IpnRequestFactory $ipnRequestFactory,
        ValidatorService $validatorService,
        UpdateCheckoutTransactionCommandFactory $updateTransactionCommandFactory,
        UpdateCheckoutTransactionService $updateCheckoutTransactionService,
        HttpResponseFactory $httpResponseFactory,
        LoggerInterface $logger,
    ): Response {
        $requestContext = [
            'headers' => $request->headers->all(),
            'request' => $request->request->all(),
            'query' => $request->query->all(),
            'method' => $request->getMethod(),
        ];
        $logger->info('IPN. GENERAL ', $requestContext);

        $requestDto = $ipnRequestFactory->create($request->request->all());
        $validatorService->validateWithThrowsException($requestDto);

        try {
            $updateCheckoutTransactionService->update(
                $updateTransactionCommandFactory->create(
                    [
                        'orderId' => $requestDto->getOrderId(),
                        'id' => $requestDto->getId(),
                    ],
                ),
            );
        } catch (NotFinalProviderStatusException $e) {
            $logger->warning('IPN. ' . $e->getMessage());
        }

        return $httpResponseFactory->successfulResponse([]);
    }
}
