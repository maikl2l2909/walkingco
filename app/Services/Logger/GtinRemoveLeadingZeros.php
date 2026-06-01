<?php

namespace App\Services\Logger;

use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Exception;

class GtinRemoveLeadingZeros extends Base
{
    protected $logger;

    /**
     * ShopifySync constructor.
     * @throws Exception
     */
    public function __construct()
    {
        $this->logger = new Logger('gtin-remove-leading-zeros');
        $this->logger->pushHandler(new StreamHandler($this->getLogPath('gtin-remove-leading-zeros.log')));
    }
}