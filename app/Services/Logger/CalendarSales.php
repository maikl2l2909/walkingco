<?php

namespace App\Services\Logger;

use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Exception;

class CalendarSales extends Base{

    protected $logger;

    /**
     * Taxable constructor.
     *
     * @throws Exception
     */
    public function __construct()
    {
        $this->logger = new Logger('calendar_sales');
        $this->logger->pushHandler(new StreamHandler($this->getLogPath('calendar_sales.log')));
    }
}