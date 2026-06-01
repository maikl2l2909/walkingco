<?php

namespace App\Services\Logger;

use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Exception;
class MultiColorProduct extends Base
{
    protected $logger;

    /**
     * ImportUsers constructor.
     * @throws Exception
     */
    public function __construct()
    {
        $this->logger = new Logger('duplicates');
        $this->logger->pushHandler(new StreamHandler($this->getLogPath('duplicates.log')));
    }
}