<?php

declare(strict_types=1);

namespace Checkout\Application\Services\Refund;

use Checkout\Application\{
    Command\Refund\CreateRefundCommandInterface,
    ConstantBag\ErrorCodes,
    ConstantBag\TransactionStatusBag,
    Exception\RefundTransactionAlreadyExistException,
    Factory\Refund\RefundTransactionFactoryInterface,
    Services\ApiClient\StatusConverterInterface,};
use Checkout\Domain\Api\Refund\RefundTransactionRepositoryInterface;
use Common\Infrastructure\{
    Exception\ProviderClientException,
    Factory\ProviderClientFactoryInterface,};
use ConnectorCore\Application\{
    Dto\Checkout\RefundResponseStructureInterface,
    DtoFactory\Checkout\RefundResponseStructureFactoryInterface,};
use PaymentOp\Core\{
    Application\Factory\Identifier\IdentifierFactoryInterface,
    Infrastructure\Repository\Instrument\TransactionOperationInterface,};
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Response;

class RefundService implements RefundServiceInterface
{
    public function __construct(
        private readonly RefundResponseStructureFactoryInterface $responseStructureFactory,
        private readonly ProviderClientFactoryInterface $providerClientFactory,
        private readonly IdentifierFactoryInterface $identifierFactory,
        private readonly RefundTransactionRepositoryInterface $refundTransactionRepository,
        private readonly RefundTransactionFactoryInterface $refundTransactionFactory,
        private readonly TransactionOperationInterface $transactionOperation,
        private readonly LoggerInterface $logger,
        private readonly StatusConverterInterface $statusConverter,
    ) {}

    public function create(CreateRefundCommandInterface $command): RefundResponseStructureInterface
    {
        $refundTransaction = $this->refundTransactionRepository->findByRefundId(
            $this->identifierFactory->create($command->getRefundId()),
        );

        if ($refundTransaction) {
            throw new RefundTransactionAlreadyExistException(sprintf(
                'Refund transaction with Refund Id = "%s" already exist',
                $command->getRefundId(),
            ));
        }
        /** @phpstan-ignore-next-line */
        $type = $command->getType();
        $providerClient = $this->providerClientFactory->createClient($command->getCredentials());
        $providerResponse = $providerClient->createRefund(
            $command->getSrcTxid(),
            $command->getInvoiceId(),
            $command->getRefundId(),
            $command->getMoney()->getRealAmount(),
            $command->getMoney()->getCurrency()->getCurrencyCode(),
            $type,
        );

        $engineStatus = !empty($providerResponse['status'])
            ? $this->statusConverter->convertFromOrigin($providerResponse['status'])
            : TransactionStatusBag::ENGINE_STATUS_PENDING;

        if ($engineStatus === TransactionStatusBag::ENGINE_STATUS_FAIL || empty($providerResponse['id'])) {
            $code = $providerResponse['status_code'] ?? ErrorCodes::SERVER_ERROR;
            $msg = ErrorCodes::postProcessErrorMessage($code, $providerResponse['status_detail'] ?? 'Invalid response');

            $this->logger->error($msg, ['response' => $providerResponse]);

            throw new ProviderClientException(
                $msg,
                $code,
                Response::HTTP_BAD_REQUEST,
                [
                    'srcTxid' => $command->getSrcTxid(),
                    'response' => $providerResponse,
                ],
            );
        }

        $data = [
            'srcTxid' => $command->getSrcTxid(),
            'invoiceId' => $command->getInvoiceId(),
            'refundId' => $command->getRefundId(),
            'amount' => $command->getMoney()->getRealAmount(),
            'currency' => $command->getMoney()->getCurrency()->getCurrencyCode(),
            'type' => $type,
        ];

        $refundTransaction = $this->refundTransactionFactory->create(
            $this->refundTransactionRepository->getNextIdentifier(),
            $command->getSrcTxid(),
            $command->getRefundId(),
            $command->getInvoiceId(),
            $providerResponse['id'],
            $data,
            $engineStatus,
        );

        $this->transactionOperation->executeFunctionAsTransaction(function () use ($refundTransaction): void {
            $this->refundTransactionRepository->save($refundTransaction);
        });

        return $this->responseStructureFactory->create($providerResponse['id']);
    }
}
