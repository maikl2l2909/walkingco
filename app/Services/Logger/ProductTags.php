<?php

namespace App\Services\Logger;

use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Exception;

class ProductTags extends Base
{
    protected $logger;

    /**
     * ProductsPull constructor.
     * @throws Exception
     */
    public function __construct()
    {
        $this->logger = new Logger('product-tags');
        $this->logger->pushHandler(new StreamHandler($this->getLogPath('product-tags.log')));
    }
}