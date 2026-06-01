<?php
namespace Els\Shopify;

interface ConfigInterface
{
    public function get($key);

    public function has($key);

    public function set($key, $val);
}