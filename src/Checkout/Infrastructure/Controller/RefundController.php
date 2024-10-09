<?php

declare(strict_types=1);

namespace Checkout\Infrastructure\Controller;

use Checkout\Application\DtoFactory\Refund\CreateRefundCommandFactory;
use Checkout\Application\Exception\RefundTransactionAlreadyExistException;
use Checkout\Application\Services\Refund\RefundService;
use Checkout\Infrastructure\DtoFactory\Refund\CreateRefundRequestFactory;
use ConnectorCore\Application\Normalizer\Checkout\RefundResponseStructureNormalizer;
use ConnectorCore\Infrastructure\Services\Attributes\Logger\ProcessAwareLogger;
use PaymentOp\Core\Infrastructure\Factory\Http\HttpResponseFactory;
use PaymentOp\Core\Infrastructure\Services\Validator\ValidatorService;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{
    Request,
    Response,};
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\Routing\Annotation\Route;

class RefundController extends AbstractController
{
    #[ProcessAwareLogger(identifierPath: 'srcTxid', processDefinition: 'REFUND')]
    #[Route('/refund', name: 'refund_create', methods: ['POST'])]
    public function createRefund(
        Request $request,
        CreateRefundRequestFactory $requestDtoFactory,
        CreateRefundCommandFactory $createRefundCommandFactory,
        RefundService $refundService,
        ValidatorService $validatorService,
        RefundResponseStructureNormalizer $refundNormalizer,
        HttpResponseFactory $responseFactory,
        LoggerInterface $logger,
    ): Response {
        $requestContext = [
            'headers' => $request->headers->all(),
            'request' => $request->request->all(),
            'query' => $request->query->all(),
            'method' => $request->getMethod(),
        ];
        $logger->info('REFUND. GENERAL', $requestContext);

        $requestDto = $requestDtoFactory->create($request->request->all());
        $validatorService->validateWithThrowsException($requestDto);

        try {
            $response = $refundService->create(
                $createRefundCommandFactory->create(
                    [
                        'srcTxid' => $requestDto->getSrcTxid(),
                        'invoiceId' => $requestDto->getInvoiceId(),
                        'refundId' => $requestDto->getRefundId(),
                        'amount' => $requestDto->getAmount(),
                        'currency' => $requestDto->getCurrency(),
                        'shopConfig' => $requestDto->getShopConfig(),
                        'type' => $requestDto->getType(),
                    ],
                ),
            );

            $normalizedResponse =  $refundNormalizer->normalize($response);
            $logger->info('REFUND. RESPONSE. ', $normalizedResponse);

            return $responseFactory->successfulResponse($normalizedResponse);
        } catch (RefundTransactionAlreadyExistException $e) {
            $logger->error($e->getMessage(), $requestContext);

            throw new HttpException(Response::HTTP_UNPROCESSABLE_ENTITY, $e->getMessage());
        }
    }
}
