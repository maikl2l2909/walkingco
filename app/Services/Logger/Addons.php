<?php

namespace App\Services\Logger;

use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Exception;

class Addons extends Base
{
    protected $logger;

    /**
     * Collection constructor.
     * @throws Exception
     */
    public function __construct()
    {
        $this->logger = new Logger('addons');
        $this->logger->pushHandler(new StreamHandler($this->getLogPath('addons.log')));
    }
}