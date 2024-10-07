<?php

declare(strict_types=1);

namespace Checkout\Infrastructure\Repository\Refund;

use Checkout\Domain\Api\Refund\RefundTransactionInterface;
use Checkout\Domain\Api\Refund\RefundTransactionRepositoryInterface;
use Checkout\Domain\Model\Refund\RefundTransaction;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Id\AbstractIdGenerator;
use Doctrine\ORM\QueryBuilder;
use PaymentOp\Core\Application\Factory\Identifier\IdentifiersFactoryInterface;
use PaymentOp\Core\Domain\Api\Identifier\IdentifierInterface;
use PaymentOp\Core\Domain\Api\Identifier\IntIdentifierInterface;

class ORMRefundTransactionRepository implements RefundTransactionRepositoryInterface
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly AbstractIdGenerator $idGenerator,
        private readonly IdentifiersFactoryInterface $identifiersFactory,
    ) {}

    public function save(RefundTransactionInterface $refund): void
    {
        $this->entityManager->persist($refund);
        /** @psalm-suppress TooManyArguments */
        $this->entityManager->flush($refund);
    }

    public function getNextIdentifier(): IntIdentifierInterface
    {
        return $this->identifiersFactory->createInt(
            $this->idGenerator->generateId(
                $this->entityManager,
                $this->createQueryBuilder(),
            ),
        );
    }

    public function findByPid(IdentifierInterface $pid): ?RefundTransactionInterface
    {
        return $this
            ->createQueryBuilder()
            ->andWhere('r.pid = :pid')
            ->setParameter('pid', $pid->getValue())
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }

    public function findBySrcTxid(IdentifierInterface $srcTxid): ?RefundTransactionInterface
    {
        return $this
            ->createQueryBuilder()
            ->andWhere('r.srcTxid = :srcTxid')
            ->setParameter('srcTxid', $srcTxid->getValue())
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }

    public function findByRefundId(IdentifierInterface $refundId): ?RefundTransactionInterface
    {
        return $this
            ->createQueryBuilder()
            ->andWhere('r.refundId = :refundId')
            ->setParameter('refundId', $refundId->getValue())
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }

    public function findByPidsAndStatusAndPeriod(string $status, int $dateFrom, ?int $dateTo, array $pids): array
    {
        $queryBuilder = $this
            ->createQueryBuilder()
            ->andWhere('r.dateTime.createdAt > :dateFrom')
            ->setParameter('dateFrom', $dateFrom)
            ->andWhere('r.status.value = :status')
            ->setParameter('status', $status)
        ;

        /** @psalm-suppress RiskyTruthyFalsyComparison */
        if ($dateTo) {
            $queryBuilder
                ->andWhere('r.dateTime.createdAt < :dateTo')
                ->setParameter('dateTo', $dateTo)
            ;
        }

        /** @psalm-suppress RiskyTruthyFalsyComparison */
        if ($pids) {
            $queryBuilder
                ->andWhere($queryBuilder->expr()->in('r.pid', ' :pids'))
                ->setParameter('pids', $pids)
            ;
        }

        return $queryBuilder
            ->getQuery()
            ->getResult()
        ;
    }

    private function createQueryBuilder(): QueryBuilder
    {
        return $this
            ->entityManager
            ->createQueryBuilder()
            ->select('r')
            ->from(RefundTransaction::class, 'r')
        ;
    }
}
