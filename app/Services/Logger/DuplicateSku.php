<?php

namespace App\Services\Logger;

use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Exception;

class DuplicateSku extends Base
{
    protected $logger;

    /**
     * Shopify constructor.
     * @throws Exception
     */
    public function __construct()
    {
        $this->logger = new Logger('duplicate-sku');
        $this->logger->pushHandler(new StreamHandler($this->getLogPath('duplicate-sku.log')));
    }
}