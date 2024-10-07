<?php

declare(strict_types=1);

namespace Checkout\Application\DtoFactory\Polling;

use Checkout\Application\Command\Polling\PollingCommandInterface;

interface PollingCommandFactoryInterface
{
    public function create(array $arguments): PollingCommandInterface;
}
