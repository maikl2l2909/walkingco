<?php
/**
 * Created by
 * User: user
 * Date: 17.8.20
 * Time: 16.59
 */

namespace App\Services\Logger;

use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Exception;

class TwcTools extends Base
{
    protected $logger;

    /**
     * Shopify constructor.
     * @throws Exception
     */
    public function __construct()
    {
        $this->logger = new Logger('twctools');
        $this->logger->pushHandler(new StreamHandler($this->getLogPath('twctools.log')));
    }
}