<?php

declare(strict_types=1);

namespace Checkout\Application\EventListener\Refund;

use Checkout\Application\{
    ConstantBag\CoreIpn,
    ConstantBag\RefundIpnEventsBag,
    ConstantBag\TransactionStatusBag,};
use Checkout\Domain\Api\{
    Refund\RefundTransactionRepositoryInterface,
    Refund\RefundTransactionSnapshotInterface,};
use Checkout\Domain\Event\Refund\RefundTransactionStatusChangedToFinishEvent;
use ConnectorCore\Application\DtoFactory\Ipn\CreateIpnCommandFactoryInterface;
use ConnectorCore\Application\Services\Ipn\IpnCommandServiceInterface;
use ConnectorCore\Domain\Api\Ipn\IpnRepositoryInterface;
use PaymentOp\Core\Application\Factory\Identifier\IdentifierFactoryInterface;
use Psr\Log\LoggerInterface;

class RefundTransactionStatusChangedToFinishEventListener
{
    public function __construct(
        private readonly RefundTransactionRepositoryInterface $refundTransactionRepository,
        private readonly CreateIpnCommandFactoryInterface $ipnCommandFactory,
        private readonly IpnCommandServiceInterface $ipnCommandService,
        private readonly IdentifierFactoryInterface $identifierFactory,
        private readonly IpnRepositoryInterface $ipnRepository,
        private readonly LoggerInterface $logger,
        private readonly string $engineBaseUri,
        private readonly string $productName,
    ) {}

    /**
     * @psalm-suppress PossiblyNullReference
     * @psalm-suppress PossiblyNullArgument
     */
    public function onRefundTransactionStatusChanged(RefundTransactionStatusChangedToFinishEvent $event): void
    {
        $identifier = $this->identifierFactory->create($event->getCheckoutTransactionPid());
        $refundTransaction = $this->refundTransactionRepository->findByPid($identifier);

        if (!$refundTransaction) {
            return;
        }

        $refundSnapshot = $refundTransaction->makeSnapshot();

        if (!$refundTransaction->isFinished()) {
            $this->logger->info(
                sprintf(
                    'RefundTransactionUpdateStatusToFinishEventListener: 
                    Transaction with srcTxid = "%s" and Refund Id = %s updated. Status = "%s"',
                    $refundSnapshot->getSrcTxid(),
                    $refundSnapshot->getRefundId(),
                    $refundSnapshot->getStatus()->getValue(),
                ),
            );

            return;
        }

        $ipn = $this->ipnRepository->findByEntityIdentifier($refundSnapshot->getIdentifier());

        if ($ipn && $ipn->getData()['status'] === $refundSnapshot->getStatus()->getValue()) {
            $this->logger->info(
                sprintf(
                    'REFUND IPN. UpdateRefundTransactionStatusEventListener: 
                    Ipn for refund transaction with Entity id = "%s" and status = "%s" exist in connector data base',
                    $identifier->getValue(),
                    $ipn->getData()['status'],
                ),
            );

            return;
        }

        $this->createIpn($refundSnapshot);
    }

    private function createIpn(RefundTransactionSnapshotInterface $refundSnapshot): void
    {
        $data = $refundSnapshot->getData();
        $status = $refundSnapshot->getStatus();

        if ($this->isV2RefundWebhookProduct()) {
            $event = $status->equals(TransactionStatusBag::ENGINE_STATUS_SUCCESS)
                ? RefundIpnEventsBag::REFUND_ACCEPTED
                : RefundIpnEventsBag::REFUND_REJECTED;
            $url = CoreIpn::ENGINE_V2_WEBHOOK_REFUND_URL;
        } else {
            $event = '';
            $url = $status->equals(TransactionStatusBag::ENGINE_STATUS_SUCCESS)
                ? CoreIpn::ENGINE_V1_WEBHOOK_REFUND_ACCEPTED_URL
                : CoreIpn::ENGINE_V1_WEBHOOK_REFUND_REJECTED_URL;
        }

        $command = $this->ipnCommandFactory->create(
            [
                'data' => [
                    'pid' => $refundSnapshot->getPid(),
                    'srcTxId' => $refundSnapshot->getSrcTxid(),
                    'extraData' => $data,
                    'event' => $event,

                ],
                'entityIdentifier' => $refundSnapshot->getIdentifier()->getValue(),
                'type' => CoreIpn::REFUND_TRANSACTION_TYPE,
                'ipnUrl' => $this->engineBaseUri . $url,
            ],
        );

        $this->logger->info(
            sprintf(
                'REFUND IPN. RefundTransactionUpdateStatusEventListener:
                 Try to create Ipn for refund transaction with srcTxid = "%s" and refundId = %s and status = "%s" 
                  in connector data base',
                $refundSnapshot->getSrcTxid(),
                $refundSnapshot->getPid(),
                $refundSnapshot->getStatus()->getValue(),
            ),
            [
                'data' => $command->getData(),
                'entityIdentifier' => $command->getEntityIdentifier(),
                'type' => $command->getType(),
                'ipnUrl' => $command->getIpnUrl(),
            ],
        );

        $this->ipnCommandService->create($command);
    }

    private function isV2RefundWebhookProduct(): bool
    {
        return $this->productName === CoreIpn::PRODUCT_NAME_EMI;
    }
}
