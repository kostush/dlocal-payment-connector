<?php

declare(strict_types=1);

namespace Common;

use Common\Infrastructure\DependencyInjection\CommonExtension;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\HttpKernel\Bundle\Bundle;

class CommonBundle extends Bundle
{
    public function getContainerExtension(): ?ExtensionInterface
    {
        return new CommonExtension();
    }
}
