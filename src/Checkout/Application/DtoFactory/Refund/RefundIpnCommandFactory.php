<?php

declare(strict_types=1);

namespace Checkout\Application\DtoFactory\Refund;

use Checkout\Application\Command\Refund\{
    RefundIpnCommand,
    RefundIpnCommandInterface,};
use PaymentOp\Core\Application\DtoFactory\ExceptionTrait;

class RefundIpnCommandFactory implements RefundIpnCommandFactoryInterface
{
    use ExceptionTrait;

    public function create(array $arguments): RefundIpnCommandInterface
    {
        $srcTxid = $arguments['srcTxid'] ?? $this->getInvalidArgumentException($arguments, 'srcTxid');
        $pid = $arguments['pid'] ?? $this->getInvalidArgumentException($arguments, 'pid');
        $invoiceId = $arguments['invoiceId'] ?? $this->getInvalidArgumentException($arguments, 'invoiceId');

        return new RefundIpnCommand(
            $srcTxid,
            $pid,
            $invoiceId,
        );
    }
}
