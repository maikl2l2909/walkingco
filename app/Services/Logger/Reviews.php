<?php

namespace App\Services\Logger;

use Exception;
use Monolog\Handler\StreamHandler;
use Monolog\Logger;

class Reviews extends Base
{
    protected $logger;

    /**
     * Shiphero constructor.
     * @throws Exception
     */
    public function __construct()
    {
        $this->logger = new Logger('reviews');
        $this->logger->pushHandler(new StreamHandler($this->getLogPath('reviews.log')));
    }
}