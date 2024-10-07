<?php

declare(strict_types=1);

namespace Tests\Util;

use Doctrine\ORM\EntityManagerInterface;

trait DbHelper
{
    protected function prepareTables(EntityManagerInterface $entityManager): void
    {
        $conn = $entityManager->getConnection();
        $conn->executeStatement('
            TRUNCATE TABLE checkout_transaction RESTART IDENTITY;
            TRUNCATE TABLE idempotent_request RESTART IDENTITY;
            TRUNCATE TABLE ipn RESTART IDENTITY;
            TRUNCATE TABLE refund_transaction RESTART IDENTITY; 
        ');
    }
}
