<?php

namespace App\Services\Logger;

use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Exception;

class ChannelAdvisor extends Base{

    protected $logger;

    /**
     * Taxable constructor.
     *
     * @throws Exception
     */
    public function __construct()
    {
        $this->logger = new Logger('channel_advisor');
        $this->logger->pushHandler(new StreamHandler($this->getLogPath('channel_advisor.log')));
    }
}