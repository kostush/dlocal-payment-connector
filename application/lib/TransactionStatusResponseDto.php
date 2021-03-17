<?php

namespace Lib;

/**
 * Class TransactionStatusResponseDto
 * @package Lib
 */
class TransactionStatusResponseDto implements Arrayable
{
    /**
     * Payment system id.
     *
     * @var string
     */
    private string $pid;

    /**
     * Payment system id.
     *
     * @var string
     */
    private string $transactionStatus;

    /**
     * Any additional data.
     *
     * @var array
     */
    private array $transactionData;

    /**
     * Message.
     *
     * @var string
     */
    private string $message;

    /**
     * Amount.
     *
     * @var float|null
     */
    private ?float $amount;

    /**
     * Currency.
     *
     * @var string|null
     */
    private ?string $currency;

    /**
     * Message code.
     *
     * @var string|null
     */
    private ?string $messageCode;

    /**
     * @param string $pid
     * @param string $transactionStatus
     * @param array $transactionData
     * @param string $message
     * @param float|null $amount
     * @param string|null $currency
     * @param string|null $messageCode
     */
    public function __construct(
        string $pid,
        string $transactionStatus,
        array $transactionData = [],
        string $message = '',
        ?float $amount = null,
        ?string $currency = null,
        ?string $messageCode = null
    ) {
        $this->pid = $pid;
        $this->transactionStatus = $transactionStatus;
        $this->transactionData = $transactionData;
        $this->message = $message;
        $this->amount = $amount;
        $this->currency = $currency;
        $this->messageCode = $messageCode;
    }

    /**
     * @param string $pid
     *
     * @return void
     */
    public function setPid(string $pid) : void
    {
        $this->pid = $pid;
    }

    /**
     * @param string $transactionStatus
     *
     * @return void
     */
    public function setTransactionStatus(string $transactionStatus) : void
    {
        $this->transactionStatus = $transactionStatus;
    }

    /**
     * @param array $transactionData
     *
     * @return void
     */
    public function setTransactionData(array $transactionData) : void
    {
        $this->transactionData = $transactionData;
    }

    /**
     * @param string $message
     *
     * @return void
     */
    public function setMessage(string $message) : void
    {
        $this->message = $message;
    }

    /**
     * @param float $amount
     *
     * @return void
     */
    public function setAmount(float $amount) : void
    {
        $this->amount = $amount;
    }

    /**
     * @param string $currency
     *
     * @return void
     */
    public function setCurrency(string $currency) : void
    {
        $this->currency = $currency;
    }

    /**
     * @param string $messageCode
     *
     * @return void
     */
    public function setMessageCode(string $messageCode) : void
    {
        $this->messageCode = $messageCode;
    }

    /**
     * @return array
     */
    public function toArray() : array
    {
        return [
            'pid' => $this->pid,
            'transactionStatus' => $this->transactionStatus,
            'transactionData' => $this->transactionData,
            'message' => $this->message,
            'amount' => $this->amount ?? '',
            'currency' => $this->currency ?? '',
            'messageCode' => $this->messageCode ?? '',
        ];
    }
}
