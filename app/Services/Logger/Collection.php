<?php

namespace App\Services\Logger;

use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Exception;

class Collection extends Base {

    protected $logger;

    /**
     * Collection constructor.
     * @throws Exception
     */
    public function __construct()
    {
        $this->logger = new Logger('collections-sync');
        $this->logger->pushHandler(new StreamHandler($this->getLogPath('collections-sync.log')));
    }
}