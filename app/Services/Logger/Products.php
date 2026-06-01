<?php

namespace App\Services\Logger;

use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Exception;

class Products extends Base
{
    protected $logger;

    /**
     * ShopifySync constructor.
     * @throws Exception
     */
    public function __construct()
    {
        $this->logger = new Logger('products');
        $this->logger->pushHandler(new StreamHandler($this->getLogPath('products.log')));
    }
}