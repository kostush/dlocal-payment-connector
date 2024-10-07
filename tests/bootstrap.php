<?php

/** @noinspection PhpIncludeInspection */
/** @noinspection SpellCheckingInspection */

/** @noinspection PhpUnhandledExceptionInspection */


use App\Kernel;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__) . '/vendor/autoload.php';

if (file_exists(dirname(__DIR__) . '/config/bootstrap.php')) {
    require dirname(__DIR__) . '/config/bootstrap.php';
} elseif (method_exists(Dotenv::class, 'bootEnv')) {
    (new Dotenv())->bootEnv(dirname(__DIR__) . '/.env');
}

function runEngineMigrations(bool $debug): void
{
    $kernel = new Kernel('test', true);
    $kernel->boot();
    $application = new Application($kernel);
    $application->setAutoExit(false);

    $commandArgs = [
        'command' => 'doctrine:m:m',
        '--no-interaction' => true,
        '--env' => 'test',
    ];

    if (!$debug) {
        $commandArgs['--quiet'] = true;
    }

    $application->run(new ArrayInput($commandArgs));
    $kernel->shutdown();
}

function bootstrap(): void
{
    $debug = in_array('--debug', $_SERVER['argv'], true);

    runEngineMigrations($debug);
}

bootstrap();
