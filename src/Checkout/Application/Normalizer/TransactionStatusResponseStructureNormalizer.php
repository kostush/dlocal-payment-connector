<?php

declare(strict_types=1);

namespace Checkout\Application\Normalizer;

use Checkout\Application\Dto\TransactionStatus\TransactionStatusResponseStructureInterface;
use ConnectorCore\Application\ConstantBag\ExceptionMessage;
use PaymentOp\Core\Application\Exception\InvalidArgumentException;
use PaymentOp\Core\Application\Normalizer\NormalizerInterface;

class TransactionStatusResponseStructureNormalizer implements NormalizerInterface
{
    public function normalize($object, array $context = []): array
    {
        if (!$object instanceof TransactionStatusResponseStructureInterface) {
            throw new InvalidArgumentException(sprintf(
                ExceptionMessage::UNABLE_USE_NORMALIZER,
                __CLASS__,
                is_object($object) ? $object::class : gettype($object),
            ));
        }

        return [
            'pid' => $object->getPid(),
            'transactionStatus' => $object->getTransactionStatus(),
            'transactionData' => $object->getTransactionData(),
            'amount' => $object->getAmount() ?? '',
            'currency' => $object->getCurrency() ?? '',
        ];
    }
}
