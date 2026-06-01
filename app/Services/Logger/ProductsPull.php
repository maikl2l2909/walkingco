<?php

namespace App\Services\Logger;

use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Exception;

class ProductsPull extends Base {

    protected $logger;

    /**
     * ProductsPull constructor.
     * @throws Exception
     */
    public function __construct()
    {
        $this->logger = new Logger('products-pull');
        $this->logger->pushHandler(new StreamHandler($this->getLogPath('products-pull.log')));
    }
}