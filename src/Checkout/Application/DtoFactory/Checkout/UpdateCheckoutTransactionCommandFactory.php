<?php

declare(strict_types=1);

namespace Checkout\Application\DtoFactory\Checkout;

use Checkout\Application\Command\Checkout\{
    UpdateCheckoutTransactionCommand,
    UpdateCheckoutTransactionCommandInterface,};
use PaymentOp\Core\Application\DtoFactory\ExceptionTrait;

class UpdateCheckoutTransactionCommandFactory implements UpdateCheckoutTransactionCommandFactoryInterface
{
    use ExceptionTrait;

    public function create(array $arguments): UpdateCheckoutTransactionCommandInterface
    {
        $orderId = $arguments['orderId'] ?? throw $this->getInvalidArgumentException([], 'orderId');
        $id = $arguments['id'] ?? throw $this->getInvalidArgumentException([], 'id');

        return new UpdateCheckoutTransactionCommand(
            $orderId,
            $id,
        );
    }
}
