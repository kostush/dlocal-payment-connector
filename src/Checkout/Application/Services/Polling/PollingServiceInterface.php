<?php

declare(strict_types=1);

namespace Checkout\Application\Services\Polling;

use Checkout\Application\Command\Polling\PollingCommandInterface;
use ConnectorCore\Application\Dto\Checkout\PollingResponseStructureInterface;

interface PollingServiceInterface
{
    public function poll(PollingCommandInterface $pollingCommand): PollingResponseStructureInterface;
}
