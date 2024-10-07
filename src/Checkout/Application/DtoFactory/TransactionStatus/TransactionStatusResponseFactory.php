<?php

declare(strict_types=1);

namespace Checkout\Application\DtoFactory\TransactionStatus;

use Checkout\Application\Dto\TransactionStatus\{
    TransactionStatusResponseStructure,
    TransactionStatusResponseStructureInterface,};
use PaymentOp\Core\Application\DtoFactory\ExceptionTrait;

class TransactionStatusResponseFactory implements TransactionStatusResponseFactoryInterface
{
    use ExceptionTrait;

    public function create(array $arguments): TransactionStatusResponseStructureInterface
    {
        $pid = $arguments['pid'] ?? throw $this->getInvalidArgumentException($arguments, 'pid');
        $transactionStatus = $arguments['transactionStatus']
            ?? throw $this->getInvalidArgumentException($arguments, 'transactionStatus');
        $transactionData = $arguments['transactionData'] ?? [];
        $amount = $arguments['amount'] ?? null;
        $currency = $arguments['currency'] ?? null;

        return new TransactionStatusResponseStructure(
            $pid,
            $transactionStatus,
            $transactionData,
            $amount,
            $currency,
        );
    }
}
