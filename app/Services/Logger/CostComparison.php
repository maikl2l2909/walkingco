<?php


namespace App\Services\Logger;

use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Exception;

class CostComparison extends Base
{
    protected $logger;

    /**
     * Shopify constructor.
     * @throws Exception
     */
    public function __construct()
    {
        $this->logger = new Logger('cost-comparison');
        $this->logger->pushHandler(new StreamHandler($this->getLogPath('cost-comparison.log')));
    }
}