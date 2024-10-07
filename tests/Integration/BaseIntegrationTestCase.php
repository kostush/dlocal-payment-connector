<?php

declare(strict_types=1);

namespace Tests\Integration;

use PaymentOp\Core\Tests\Ecosystem\BaseIntegrationTestSuite;
use Tests\Util\DbHelper;

abstract class BaseIntegrationTestCase extends BaseIntegrationTestSuite
{
    use DbHelper;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prepareTables($this->entityManager);
    }
}
