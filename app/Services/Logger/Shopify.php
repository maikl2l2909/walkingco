<?php


namespace App\Services\Logger;


use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Exception;

class Shopify extends Base
{
    protected $logger;

    /**
     * Shopify constructor.
     * @throws Exception
     */
    public function __construct()
    {
        $this->logger = new Logger('shopify');
        $this->logger->pushHandler(new StreamHandler($this->getLogPath('shopify.log')));
    }
}