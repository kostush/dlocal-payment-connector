<?php

declare(strict_types=1);

namespace Unit\Checkout\Domain;

use Checkout\Domain\ConstantBag\Refund\RefundTransactionStatusBag;
use Checkout\Domain\Model\Refund\RefundTransaction;
use Checkout\Domain\Model\Refund\RefundTransactionStatus;
use PaymentOp\Core\Domain\Model\DateTime;
use PaymentOp\Core\Domain\Model\Identifier\IntIdentifier;
use PHPUnit\Framework\TestCase;
use Exception;
use ReflectionClass;

class RefundTransactionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
    }

    /**
     * @dataProvider provideCanTransitionFromOneStatusToAnotherCases
     */
    public function testCanTransitionFromOneStatusToAnother($previous, $next): void
    {
        $refundTransaction = new RefundTransaction(
            new IntIdentifier(1),
            'srcTxid',
            'refundId',
            'invoiceId',
            'pid',
            [],
            new RefundTransactionStatus($previous),
            new DateTime(time()),
        );

        $reflection = new ReflectionClass(RefundTransaction::class);
        $method = $reflection->getMethod('validateTransitionTo');
        $method->setAccessible(true);
        self::expectException(Exception::class);
        $method->invoke($refundTransaction, $next);
    }

    public static function provideCanTransitionFromOneStatusToAnotherCases(): iterable
    {
        return [
            [RefundTransactionStatusBag::PENDING, RefundTransactionStatusBag::NEW],
            [RefundTransactionStatusBag::SUCCESS, RefundTransactionStatusBag::NEW],
            [RefundTransactionStatusBag::SUCCESS, RefundTransactionStatusBag::PENDING],
            [RefundTransactionStatusBag::SUCCESS, RefundTransactionStatusBag::FAIL],
            [RefundTransactionStatusBag::FAIL, RefundTransactionStatusBag::NEW],
            [RefundTransactionStatusBag::FAIL, RefundTransactionStatusBag::PENDING],
            [RefundTransactionStatusBag::FAIL, RefundTransactionStatusBag::SUCCESS],

        ];
    }
}
