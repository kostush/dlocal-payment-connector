<?php

declare(strict_types=1);

namespace Checkout\Infrastructure\Controller;

use Checkout\Application\DtoFactory\Refund\RefundIpnCommandFactory;
use Checkout\Application\Exception\NotFinalProviderStatusException;
use Checkout\Application\Services\Refund\UpdateRefundTransactionService;
use Checkout\Infrastructure\DtoFactory\Refund\RefundIpnRequestFactory;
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
class RefundIpnController extends AbstractController
{
    #[ProcessAwareLogger(identifierPath: 'payment_id', processDefinition: 'REFUND IPN')]
    #[Route('/refund-ipn', name: 'refund-ipn', methods: ['POST'])]
    public function createIpn(
        Request $request,
        RefundIpnRequestFactory $refundIpnRequestFactory,
        ValidatorService $validatorService,
        RefundIpnCommandFactory $refundIpnCommandFactory,
        UpdateRefundTransactionService $updateRefundTransactionService,
        HttpResponseFactory $httpResponseFactory,
        LoggerInterface $logger,
    ): Response {
        $requestContext = [
            'headers' => $request->headers->all(),
            'request' => $request->request->all(),
            'query' => $request->query->all(),
            'method' => $request->getMethod(),
        ];
        $logger->info('REFUND_IPN. GENERAL ', $requestContext);

        $requestDto = $refundIpnRequestFactory->create($request->request->all());
        $validatorService->validateWithThrowsException($requestDto);

        try {
            $updateRefundTransactionService->update(
                $refundIpnCommandFactory->create(
                    [
                        'srcTxid' => $requestDto->getSrcTxid(),
                        'pid' => $requestDto->getPid(),
                        'invoiceId' => $requestDto->getInvoiceId(),
                    ],
                ),
            );
        } catch (NotFinalProviderStatusException $e) {
            $logger->warning('REFUND_IPN. ' . $e->getMessage(), $requestContext);
        }

        return $httpResponseFactory->successfulResponse([]);
    }
}
