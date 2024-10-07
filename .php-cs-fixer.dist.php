<?php

use PaymentOp\CodingStandard\PhpCsFixerCodingStandard;

$finder = (new PhpCsFixer\Finder())
    // Both exclude and notPath methods accept only relative paths to the ones defined with the in method.
    ->in([__DIR__ . '/src'])
//    ->exclude([])
    ->notPath([
        '#/*/Infrastructure/Persistence/Fixtures/*#',
        'Account/Infrastructure/Command/Account/CreateRealAccountCommand.php'
    ])
;

$config = (new PhpCsFixer\Config())
    ->setFinder($finder)
    ->setRiskyAllowed(true)
    ->setCacheFile('.php-cs-fixer.cache')
;

(new PhpCsFixerCodingStandard())->applyConfig($config);

return $config;
