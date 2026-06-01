<?php
/**
 * Created by
 * User: user
 * Date: 13.11.20
 * Time: 15.37
 */

namespace App\Services\Logger;

use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Exception;

class Vendors extends Base
{
    protected $logger;

    /**
     * Shopify constructor.
     * @throws Exception
     */
    public function __construct()
    {
        $this->logger = new Logger('vendors');
        $this->logger->pushHandler(new StreamHandler($this->getLogPath('vendors.log')));
    }
}