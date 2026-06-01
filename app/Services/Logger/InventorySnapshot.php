<?php
/**
 * Created by
 * User: user
 * Date: 3.5.21
 * Time: 16.15
 */

namespace App\Services\Logger;

use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Exception;

class InventorySnapshot extends Base
{
    protected $logger;

    /**
     * ImportUsers constructor.
     * @throws Exception
     */
    public function __construct()
    {
        $this->logger = new Logger('inventory-snapshot');
        $this->logger->pushHandler(new StreamHandler($this->getLogPath('inventory-snapshot.log')));
    }
}