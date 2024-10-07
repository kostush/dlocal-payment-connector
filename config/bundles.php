<?php

return [
    Symfony\Bundle\FrameworkBundle\FrameworkBundle::class => ['all' => true],
    Symfony\Bundle\MonologBundle\MonologBundle::class => ['all' => true],
    Doctrine\Bundle\DoctrineBundle\DoctrineBundle::class => ['all' => true],
    Doctrine\Bundle\MigrationsBundle\DoctrineMigrationsBundle::class => ['all' => true],
    //DAMA\DoctrineTestBundle\DAMADoctrineTestBundle::class => ['test' => true],
    PaymentOp\Core\CoreBundle::class => ['all' => true],
    ConnectorCore\ConnectorCoreBundle::class => ['all' => true],
    Checkout\CheckoutBundle::class => ['all' => true],
    Common\CommonBundle::class => ['all' => true],
];
