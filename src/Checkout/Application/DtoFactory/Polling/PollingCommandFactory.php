<?php

declare(strict_types=1);

namespace Checkout\Application\DtoFactory\Polling;

use Checkout\Application\Command\Polling\{
    PollingCommand,
    PollingCommandInterface,};
use Common\Application\DtoFactory\ApiClient\CredentialsFactoryInterface;
use PaymentOp\Core\Application\DtoFactory\ExceptionTrait;

class PollingCommandFactory implements PollingCommandFactoryInterface
{
    use ExceptionTrait;

    public function __construct(
        private readonly CredentialsFactoryInterface $credentialsFactory,
    ) {}

    public function create(array $arguments): PollingCommandInterface
    {
        $txid = $arguments['txid']
            ?? throw $this->getInvalidArgumentException([], 'txid');
        $pid = $arguments['pid']
            ?? throw $this->getInvalidArgumentException([], 'pid');
        $resultUrl = $arguments['resultUrl']
            ?? throw $this->getInvalidArgumentException([], 'resultUrl');
        $failUrl = $arguments['failUrl']
            ?? throw $this->getInvalidArgumentException([], 'failUrl');
        $additionalAccessData = $arguments['additionalAccessData']
            ?? throw $this->getInvalidArgumentException([], 'additionalAccessData');
        $shopConfig = $arguments['shopConfig']
            ?? throw $this->getInvalidArgumentException([], 'shopConfig');
        $apiLogin = $shopConfig['API_LOGIN']
            ?? throw $this->getInvalidArgumentException([], 'API_LOGIN');
        $apiTransKey = $shopConfig['API_TRANS_KEY']
            ?? throw $this->getInvalidArgumentException([], 'API_TRANS_KEY');
        $apiSecretKey = $shopConfig['API_SECRET_KEY']
            ?? throw $this->getInvalidArgumentException([], 'API_SECRET_KEY');

        return new PollingCommand(
            $txid,
            $pid,
            $additionalAccessData,
            $resultUrl,
            $failUrl,
            $this->credentialsFactory->create(
                $apiLogin,
                $apiTransKey,
                $apiSecretKey,
            ),
        );
    }
}
