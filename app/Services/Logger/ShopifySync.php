<?php

namespace App\Services\Logger;

use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Exception;

class ShopifySync extends Base {

    protected $logger;

    /**
     * ShopifySync constructor.
     * @throws Exception
     */
    public function __construct()
    {
        $this->logger = new Logger('shopify-sync');
        $this->logger->pushHandler(new StreamHandler($this->getLogPath('shopify-sync.log')));
    }
}