<?php
/**
 * Created by
 * User: user
 * Date: 29.12.20
 * Time: 17.09
 */

namespace App\Services\Logger;

use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Exception;

class ProductsPrices extends Base
{
    protected $logger;

    /**
     * ProductsPull constructor.
     * @throws Exception
     */
    public function __construct()
    {
        $this->logger = new Logger('products-prices');
        $this->logger->pushHandler(new StreamHandler($this->getLogPath('products-prices.log')));
    }
}