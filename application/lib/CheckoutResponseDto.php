<?php

namespace Lib;

/**
 * Class CheckoutResponseDto
 * @package Lib
 */
class CheckoutResponseDto implements Arrayable
{
    /**
     * @var string
     */
    private $type = 'REDIRECT_GET';

    /**
     * Payment system invoice id.
     *
     * @var string
     */
    private $pid;

    /**
     * Any data required to continue payment.
     *
     * @var array
     */
    private $nextPointDataset;

    /**
     * Any additional data.
     *
     * @var array
     */
    private $checkoutLogs;

    /**
     * @param string $pid
     * @param array $nextPointDataset
     * @param array $checkoutLogs
     */
    public function __construct(string $pid, array $nextPointDataset = [], array $checkoutLogs = [])
    {
        $this->pid = $pid;
        $this->nextPointDataset = $nextPointDataset;
        $this->checkoutLogs = $checkoutLogs;
    }

    /**
     * @return string
     */
    public function getPid() : string
    {
        return $this->pid;
    }

    /**
     * @return array
     */
    public function getNextPointDataset() : array
    {
        return $this->nextPointDataset;
    }

    /**
     * @return array
     */
    public function getCheckoutLogs() : array
    {
        return $this->checkoutLogs;
    }

    /**
     * @return array
     */
    public function toArray() : array
    {
        return [
            'type' => $this->type,
            'pid' => $this->pid,
            'additionalAccessData' => $this->nextPointDataset,
            'checkout' => $this->checkoutLogs,
        ];
    }
}
