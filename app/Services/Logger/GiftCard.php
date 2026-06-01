<?php

namespace App\Services\Logger;

use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Exception;

class GiftCard extends Base {

    protected $logger;

    /**
     * Collection constructor.
     * @throws Exception
     */
    public function __construct()
    {
        $this->logger = new Logger('gift-cards');
        $this->logger->pushHandler(new StreamHandler($this->getLogPath('gift-cards.log')));
    }
}