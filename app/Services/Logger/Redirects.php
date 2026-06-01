<?php


namespace App\Services\Logger;


use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Exception;

class Redirects extends Base
{
    protected $logger;

    /**
     * Shiphero constructor.
     * @throws Exception
     */
    public function __construct()
    {
        $this->logger = new Logger('redirects');
        $this->logger->pushHandler(new StreamHandler($this->getLogPath('redirects.log')));
    }
}