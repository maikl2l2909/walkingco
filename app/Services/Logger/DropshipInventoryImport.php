<?php

namespace App\Services\Logger;

use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Exception;

class DropshipInventoryImport extends Base
{
    protected $logger;

    /**
     * Shopify constructor.
     * @throws Exception
     */
    public function __construct()
    {
        $this->logger = new Logger('dropship-inventory-import');
        $this->logger->pushHandler(new StreamHandler($this->getLogPath('dropship-inventory-import.log')));
    }
}