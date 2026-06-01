<?php


namespace App\Services\Logger;


use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Exception;

class Shiphero extends Base
{
    protected $logger;

    /**
     * Shiphero constructor.
     * @throws Exception
     */
    public function __construct()
    {
        $this->logger = new Logger('shiphero');
        $this->logger->pushHandler(new StreamHandler($this->getLogPath('shiphero.log')));
    }
}