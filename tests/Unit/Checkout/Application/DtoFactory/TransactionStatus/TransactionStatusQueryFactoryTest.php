<?php

namespace Tests\Unit\Checkout\Application\DtoFactory\TransactionStatus;

use Checkout\Application\DtoFactory\TransactionStatus\TransactionStatusQueryFactory;
use Common\Application\DtoFactory\ApiClient\CredentialsFactory;
use PaymentOp\Core\Application\Exception\InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class TransactionStatusQueryFactoryTest extends TestCase
{
    private readonly TransactionStatusQueryFactory $target;

    protected function setUp(): void
    {
        parent::setUp();

        $this->target = new TransactionStatusQueryFactory(
            new CredentialsFactory(),
        );
    }

    public function testCreateTransactionStatusQuerySuccesfully(): void
    {
        $pid = 'pidNumber';
        $apiLogin = 'api_login';
        $apiSecretKey = 'api_secret_key';
        $apiTransKey = ' api_trans_key';
        $arguments =  [
            'pid' => $pid,
            'shopConfig' => [
                'API_LOGIN' => $apiLogin,
                'API_TRANS_KEY' => $apiTransKey,
                'API_SECRET_KEY' => $apiSecretKey,
            ],
        ];
        $query = $this->target->create($arguments);

        self::assertEquals($pid, $query->getPid());
        self::assertEquals($apiLogin, $query->getCredentials()->getApiLogin());
        self::assertEquals($apiTransKey, $query->getCredentials()->getApiTransKey());
        self::assertEquals($apiSecretKey, $query->getCredentials()->getApiSecretKey());
    }

    public function testCreateTransactionStatusQueryFailedDuoToEmptyPid(): void
    {
        $pid = null;
        $apiLogin = 'api_login';
        $apiSecretKey = 'api_secret_key';
        $apiTransKey = ' api_trans_key';
        $arguments =  [
            'pid' => $pid,
            'shopConfig' => [
                'API_LOGIN' => $apiLogin,
                'API_TRANS_KEY' => $apiTransKey,
                'API_SECRET_KEY' => $apiSecretKey,
            ],
        ];

        self::expectException(InvalidArgumentException::class);
        self::expectExceptionMessage('pid');
        $this->target->create($arguments);
    }

    public function testCreateTransactionStatusQueryFailedDuoToEmptyShopConfig(): void
    {
        $pid = 'pid';
        $arguments =  [
            'pid' => $pid,
            'shopConfig' => [],
        ];

        self::expectException(InvalidArgumentException::class);
        self::expectExceptionMessage('shopConfig');
        $this->target->create($arguments);
    }

    public function testCreateTransactionStatusQueryFailedDuoToEmptyApiLogin(): void
    {
        $pid = 'pid';
        $apiLogin = null;
        $apiSecretKey = 'api_secret_key';
        $apiTransKey = ' api_trans_key';
        $arguments =  [
            'pid' => $pid,
            'shopConfig' => [
                'API_LOGIN' => $apiLogin,
                'API_TRANS_KEY' => $apiTransKey,
                'API_SECRET_KEY' => $apiSecretKey,
            ],
        ];

        self::expectException(InvalidArgumentException::class);
        self::expectExceptionMessage('shopConfig.API_LOGIN');
        $this->target->create($arguments);
    }

    public function testCreateTransactionStatusQueryFailedDuoToEmptyApiSecretKey(): void
    {
        $pid = 'pid';
        $apiLogin = 'api_login';
        $apiSecretKey = null;
        $apiTransKey = ' api_trans_key';
        $arguments =  [
            'pid' => $pid,
            'shopConfig' => [
                'API_LOGIN' => $apiLogin,
                'API_TRANS_KEY' => $apiTransKey,
                'API_SECRET_KEY' => $apiSecretKey,
            ],
        ];

        self::expectException(InvalidArgumentException::class);
        self::expectExceptionMessage('shopConfig.API_SECRET_KEY');
        $this->target->create($arguments);
    }

    public function testCreateTransactionStatusQueryFailedDuoToEmptyApiTransKey(): void
    {
        $pid = 'pid';
        $apiLogin = 'api_login';
        $apiSecretKey = 'api_secret_key';
        $apiTransKey = null;
        $arguments =  [
            'pid' => $pid,
            'shopConfig' => [
                'API_LOGIN' => $apiLogin,
                'API_TRANS_KEY' => $apiTransKey,
                'API_SECRET_KEY' => $apiSecretKey,
            ],
        ];

        self::expectException(InvalidArgumentException::class);
        self::expectExceptionMessage('shopConfig.API_TRANS_KEY');
        $this->target->create($arguments);
    }
}
