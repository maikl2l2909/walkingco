<?php

namespace App\Services\Logger;

use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Exception;

class Gglobal extends Base {

    protected $logger;

    /**
     * Collection constructor.
     * @throws Exception
     */
    public function __construct()
    {
        $this->logger = new Logger('gglobal');
        $this->logger->pushHandler(new StreamHandler($this->getLogPath('gglobal.log')));
    }
}