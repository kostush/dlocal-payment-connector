<?php

declare(strict_types=1);

namespace Checkout\Infrastructure\Repository\Checkout;

use Checkout\Domain\Api\Checkout\CheckoutTransactionInterface;
use Checkout\Domain\Api\Checkout\CheckoutTransactionRepositoryInterface;
use Checkout\Domain\Model\Checkout\CheckoutTransaction;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Id\AbstractIdGenerator;
use Doctrine\ORM\QueryBuilder;
use PaymentOp\Core\Application\Factory\Identifier\IdentifiersFactoryInterface;
use PaymentOp\Core\Domain\Api\Identifier\IdentifierInterface;
use PaymentOp\Core\Domain\Api\Identifier\IntIdentifierInterface;

class ORMCheckoutTransactionRepository implements CheckoutTransactionRepositoryInterface
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly AbstractIdGenerator $idGenerator,
        private readonly IdentifiersFactoryInterface $identifiersFactory,
    ) {}

    public function save(CheckoutTransactionInterface $checkout): void
    {
        $this->entityManager->persist($checkout);
        /** @psalm-suppress TooManyArguments */
        $this->entityManager->flush($checkout);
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

    public function findByTxid(IdentifierInterface $txid): ?CheckoutTransactionInterface
    {
        return $this
            ->createQueryBuilder()
            ->andWhere('c.txid = :txid')
            ->setParameter('txid', $txid->getValue())
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }

    public function findByPid(IdentifierInterface $pid): ?CheckoutTransactionInterface
    {
        return $this
            ->createQueryBuilder()
            ->andWhere('c.pid = :pid')
            ->setParameter('pid', $pid->getValue())
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }

    public function findByPidsAndStatusAndPeriod(string $status, int $dateFrom, ?int $dateTo, array $pids): array
    {
        $queryBuilder = $this
            ->createQueryBuilder()
            ->andWhere('c.dateTime.createdAt > :dateFrom')
            ->setParameter('dateFrom', $dateFrom)
            ->andWhere('c.status.value = :status')
            ->setParameter('status', $status)
        ;

        /** @psalm-suppress RiskyTruthyFalsyComparison */
        if ($dateTo) {
            $queryBuilder
                ->andWhere('c.dateTime.createdAt < :dateTo')
                ->setParameter('dateTo', $dateTo)
            ;
        }

        /** @psalm-suppress RiskyTruthyFalsyComparison */
        if ($pids) {
            $queryBuilder
                ->andWhere($queryBuilder->expr()->in('c.pid', ' :pids'))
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
            ->select('c')
            ->from(CheckoutTransaction::class, 'c')
        ;
    }
}
