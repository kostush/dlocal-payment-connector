<?php

namespace Lib;

/**
 * Class PollingResponseDto
 * @package Lib
 */
class PollingResponseDto implements Arrayable
{
    /**
     * @var string
     */
    private $status;

    /**
     * @var string
     */
    private $message;

    /**
     * @var array
     */
    private $form = [];

    /**
     * @param string $status
     * @param array $form
     * @param string $message
     */
    public function __construct(string $status, array $form = [], string $message = '')
    {
        $this->status = $status;
        $this->form = $form;
        $this->message = $message;
    }

    /**
     * @param string $status
     */
    public function setStatus(string $status) : void
    {
        $this->status = $status;
    }

    /**
     * @param string $message
     */
    public function setMessage(string $message) : void
    {
        $this->message = $message;
    }

    /**
     * @param array $form
     */
    public function setForm(array $form) : void
    {
        $this->form = $form;
    }

    /**
     * @param string $method GET|POST
     */
    public function setFormMethod(string $method) : void
    {
        $this->form['method'] = $method;
    }

    /**
     * @param string $url
     */
    public function setFormUrl(string $url) : void
    {
        $this->form['url'] = $url;
    }

    /**
     * @param string $name
     * @param mixed $value
     */
    public function addFormField(string $name, $value) : void
    {
        $this->form['fields'][$name] = $value;
    }

    /**
     * To array.
     *
     * @return array
     */
    public function toArray() : array
    {
        if (!empty($this->form['method']) && !isset($this->form['fields'])) {
            $this->form['fields'] = [];
        }

        return [
            'status' => $this->status,
            'message' => $this->message ?? '',
            'form' => $this->form,
        ];
    }
}
