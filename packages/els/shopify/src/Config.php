<?php
namespace Els\Shopify;

class Config implements ConfigInterface
{
    private $data = [];

    public function __construct(array $data = [])
    {
        $this->data = $data;
    }

    public function has($key)
    {
        return isset($this->data[$key]);
    }

    public function get($key)
    {
        if(!isset($this->data[$key]))
            throw new \RuntimeException($key.' was not defined');
        return $this->data[$key];
    }

    public function set($key, $val)
    {
        $this->data[$key] = $val;
    }
}