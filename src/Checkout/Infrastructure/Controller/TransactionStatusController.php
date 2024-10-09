<?php

declare(strict_types=1);

namespace Checkout\Infrastructure\Controller;

use Checkout\Application\DtoFactory\TransactionStatus\TransactionStatusQueryFactory;
use Checkout\Application\Normalizer\TransactionStatusResponseStructureNormalizer;
use Checkout\Application\Services\TransactionStatus\TransactionStatusService;
use Checkout\Infrastructure\DtoFactory\TransactionStatus\TransactionStatusRequestFactory;
use ConnectorCore\Infrastructure\Services\Attributes\Logger\ProcessAwareLogger;
use PaymentOp\Core\Infrastructure\Factory\Http\HttpResponseFactory;
use PaymentOp\Core\Infrastructure\Services\Validator\ValidatorService;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{
    Request,
    Response,};
use Symfony\Component\Routing\Annotation\Route;

class TransactionStatusController extends AbstractController
{
    #[ProcessAwareLogger(identifierPath: 'pid', processDefinition: 'TRANSACTION_STATUS')]
    #[Route('/transaction-status', name: 'transaction-status', methods: ['POST'])]
    public function getStatus(
        Request $request,
        TransactionStatusRequestFactory $transactionStatusRequestFactory,
        ValidatorService $validatorService,
        TransactionStatusQueryFactory $transactionStatusQueryFactory,
        TransactionStatusService $transactionStatusService,
        HttpResponseFactory $httpResponseFactory,
        TransactionStatusResponseStructureNormalizer $normalizer,
        LoggerInterface $logger,
    ): Response {
        $requestContext = [
            'headers' => $request->headers->all(),
            'request' => $request->request->all(),
            'query' => $request->query->all(),
            'method' => $request->getMethod(),
        ];
        $logger->info('TRANSACTION_STATUS. GENERAL', $requestContext);

        $requestDto = $transactionStatusRequestFactory->create($request->request->all());
        $validatorService->validateWithThrowsException($requestDto);

        $response = $transactionStatusService->getStatus(
            $transactionStatusQueryFactory->create(
                [
                    'pid' => $requestDto->getPid(),
                    'shopConfig' => $requestDto->getShopConfig(),
                ],
            ),
        );
        $normalizedResponse = $normalizer->normalize($response);
        $logger->info('TRANSACTION_STATUS. RESPONSE. ', $normalizedResponse);

        return $httpResponseFactory->successfulResponse($normalizedResponse);
    }
}
