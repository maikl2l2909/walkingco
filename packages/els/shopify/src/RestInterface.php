<?php
namespace Els\Shopify;

interface RestInterface
{
    public function get($resource, array $params = []);

    public function post($resource, array $params);

    public function put($resource, array $params);

    public function delete($resource, array $params = []);
}