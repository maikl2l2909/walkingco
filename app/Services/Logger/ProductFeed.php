<?php

namespace App\Services\Logger;

use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Exception;

/**
 * Class ProductFeedCJ
 * @package App\Services\Logger
 */
class ProductFeed extends Base {

    protected $logger;

    /**
     * ShopifySync constructor.
     * @throws Exception
     */
    public function __construct()
    {
        $this->logger = new Logger('product-feed');
        $this->logger->pushHandler(new StreamHandler($this->getLogPath('product-feed.log')));
    }
}
