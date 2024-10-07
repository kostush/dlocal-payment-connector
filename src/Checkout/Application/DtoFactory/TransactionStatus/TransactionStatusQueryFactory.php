<?php

declare(strict_types=1);

namespace Checkout\Application\DtoFactory\TransactionStatus;

use Checkout\Application\Query\TransactionStatus\{
    TransactionStatusQuery,
    TransactionStatusQueryInterface,};
use Common\Application\DtoFactory\ApiClient\CredentialsFactoryInterface;
use PaymentOp\Core\Application\DtoFactory\ExceptionTrait;

class TransactionStatusQueryFactory implements TransactionStatusQueryFactoryInterface
{
    use ExceptionTrait;

    public function __construct(
        private readonly CredentialsFactoryInterface $credentialsFactory,
    ) {}

    public function create(array $arguments): TransactionStatusQueryInterface
    {
        $pid = $arguments['pid'] ?? throw $this->getInvalidArgumentException('pid');
        $shopConfig = $arguments['shopConfig']
            ?? throw $this->getInvalidArgumentException('shopConfig');
        $apiLogin = $shopConfig['API_LOGIN']
            ?? throw $this->getInvalidArgumentException('shopConfig.API_LOGIN');
        $apiTransKey = $shopConfig['API_TRANS_KEY']
            ?? throw $this->getInvalidArgumentException('shopConfig.API_TRANS_KEY');
        $apiSecretKey = $shopConfig['API_SECRET_KEY']
            ?? throw $this->getInvalidArgumentException('shopConfig.API_SECRET_KEY');

        return new TransactionStatusQuery(
            $pid,
            $this->credentialsFactory->create(
                $apiLogin,
                $apiTransKey,
                $apiSecretKey,
            ),
        );
    }
}
