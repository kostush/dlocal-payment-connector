<?php

namespace Lib;

/**
 * Class RefundResponseDto
 * @package Lib
 */
class RefundResponseDto implements Arrayable
{
    /**
     * Payment system refund id.
     *
     * @var string
     */
    private $pid;

    /**
     * Any additional data.
     *
     * @var array
     */
    private $refundLogs;

    /**
     * @param string $pid
     * @param array $refundLogs
     */
    public function __construct(string $pid, array $refundLogs = [])
    {
        $this->pid = $pid;
        $this->refundLogs = $refundLogs;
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
    public function getRefundLogs() : array
    {
        return $this->refundLogs;
    }

    /**
     * @return array
     */
    public function toArray() : array
    {
        return [
            'pid' => $this->pid,
            'refund' => $this->refundLogs,
        ];
    }
}
