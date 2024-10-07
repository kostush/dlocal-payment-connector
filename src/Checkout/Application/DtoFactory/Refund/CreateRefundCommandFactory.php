<?php

declare(strict_types=1);

namespace Checkout\Application\DtoFactory\Refund;

use Checkout\Application\Command\Refund\{
    CreateRefundCommand,
    CreateRefundCommandInterface,};
use Common\Application\DtoFactory\ApiClient\CredentialsFactoryInterface;
use PaymentOp\Core\Application\DtoFactory\ExceptionTrait;
use PaymentOp\Core\Application\Factory\Money\MoneyFactoryInterface;

class CreateRefundCommandFactory implements CreateRefundCommandFactoryInterface
{
    use ExceptionTrait;

    public function __construct(
        private readonly MoneyFactoryInterface $moneyFactory,
        private readonly CredentialsFactoryInterface $credentialsFactory,
    ) {}

    public function create(array $arguments): CreateRefundCommandInterface
    {
        $shopConfig = $arguments['shopConfig']
            ?? throw $this->getInvalidArgumentException('shopConfig');
        $apiLogin = $shopConfig['API_LOGIN']
            ?? throw $this->getInvalidArgumentException('shopConfig.API_LOGIN');
        $apiTransKey = $shopConfig['API_TRANS_KEY']
            ?? throw $this->getInvalidArgumentException('shopConfig.API_TRANS_KEY');
        $apiSecretKey = $shopConfig['API_SECRET_KEY']
            ?? throw $this->getInvalidArgumentException('shopConfig.API_SECRET_KEY');
        $amount = $arguments['amount'] ?? throw $this->getInvalidArgumentException('amount');
        $currency = $arguments['currency'] ?? throw $this->getInvalidArgumentException('currency');
        $srcTxid = $arguments['srcTxid'] ?? throw $this->getInvalidArgumentException('srcTxid');
        $invoiceId = $arguments['invoiceId'] ?? throw $this->getInvalidArgumentException('invoiceId');
        $refundId = $arguments['refundId'] ?? throw $this->getInvalidArgumentException('refundId');
        $type = $arguments['type'] ?? '';

        return new CreateRefundCommand(
            $srcTxid,
            $invoiceId,
            $refundId,
            $this->moneyFactory->create(
                (float) $amount,
                $currency,
            ),
            $this->credentialsFactory->create(
                $apiLogin,
                $apiTransKey,
                $apiSecretKey,
            ),
            $type,
        );
    }
}
