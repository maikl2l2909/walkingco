<?php

namespace App\Services\Logger;

use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Exception;

class Taxable extends Base{

    protected $logger;

    /**
     * Taxable constructor.
     *
     * @throws Exception
     */
    public function __construct()
    {
        $this->logger = new Logger('taxable');
        $this->logger->pushHandler(new StreamHandler($this->getLogPath('taxable.log')));
    }
}