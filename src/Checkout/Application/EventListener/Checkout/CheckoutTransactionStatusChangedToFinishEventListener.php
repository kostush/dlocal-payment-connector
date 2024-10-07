<?php

declare(strict_types=1);

namespace Checkout\Application\EventListener\Checkout;

use Checkout\Application\ConstantBag\CoreIpn;
use Checkout\Domain\{
    Api\Checkout\CheckoutTransactionInterface,
    Api\Checkout\CheckoutTransactionRepositoryInterface,
    Event\Checkout\CheckoutTransactionStatusChangedToFinishEvent,};
use ConnectorCore\Application\{
    DtoFactory\Ipn\CreateIpnCommandFactoryInterface,
    Services\Ipn\IpnCommandServiceInterface,};
use ConnectorCore\Domain\Api\Ipn\IpnRepositoryInterface;
use PaymentOp\Core\Application\Factory\Identifier\IdentifierFactoryInterface;
use Psr\Log\LoggerInterface;

class CheckoutTransactionStatusChangedToFinishEventListener
{
    public function __construct(
        private readonly CheckoutTransactionRepositoryInterface $checkoutTransactionRepository,
        private readonly CreateIpnCommandFactoryInterface $ipnCommandFactory,
        private readonly IpnCommandServiceInterface $ipnCommandService,
        private readonly IdentifierFactoryInterface $identifierFactory,
        private readonly IpnRepositoryInterface $ipnRepository,
        private readonly LoggerInterface $logger,
        private readonly string $engineBaseUri,
    ) {}

    /**
     * @psalm-suppress PossiblyNullReference
     * @psalm-suppress PossiblyNullArgument
     */
    public function onCheckoutTransactionStatusChanged(CheckoutTransactionStatusChangedToFinishEvent $event): void
    {
        $identifier = $this->identifierFactory->create($event->getCheckoutTransactionPid());
        $checkoutTransaction = $this->checkoutTransactionRepository->findByPid($identifier);

        if (!$checkoutTransaction) {
            return;
        }

        if (!$checkoutTransaction->isFinished()) {
            $this->logger->info(
                sprintf(
                    ' ChekoutTransactionUpdateStatusToFinishEventListener:
                     Transaction with txid = "%s" updated. Status = "%s"',
                    $checkoutTransaction->makeSnapshot()->getTxid(),
                    $checkoutTransaction->makeSnapshot()->getStatus()->getValue(),
                ),
            );

            return;
        }

        $ipn = $this->ipnRepository->findByEntityIdentifier(
            $checkoutTransaction
                ->makeSnapshot()
                ->getIdentifier(),
        );

        if ($ipn && $ipn->getData()['status'] === $checkoutTransaction->makeSnapshot()->getStatus()->getValue()) {
            $this->logger->info(
                sprintf(
                    'IPN. UpdateChekoutTransactionStatusEventListener: 
                    Ipn for transaction with pid = "%s" and status = "%s" exist in connector data base',
                    $identifier->getValue(),
                    $ipn->getData()['status'],
                ),
            );

            return;
        }

        $this->createIpn($checkoutTransaction);
    }

    private function createIpn(CheckoutTransactionInterface $checkoutTransaction): void
    {
        $snapshot = $checkoutTransaction->makeSnapshot();
        $data = $snapshot->getData();

        $command = $this->ipnCommandFactory->create(
            [
                'data' => [
                    'transactionIdentifier' => $snapshot->getTxid(),
                    'status' => $snapshot->getStatus()->getValue(),
                    'currency' => strtoupper($data['currency']),
                    'amount' => $data['amount'],
                ],
                'entityIdentifier' => $snapshot->getIdentifier()->getValue(),
                'type' => CoreIpn::CHECKOUT_TRANSACTION_TYPE,
                'ipnUrl' => $this->engineBaseUri . CoreIpn::ENGINE_IPN_URL,
            ],
        );

        $this->logger->info(
            sprintf(
                'IPN. ChekoutTransactionUpdateEventListener: 
                Try to create Ipn for transaction with txid = "%s" and status = "%s" in connector data base',
                $snapshot->getTxid(),
                $snapshot->getStatus()->getValue(),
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
}
