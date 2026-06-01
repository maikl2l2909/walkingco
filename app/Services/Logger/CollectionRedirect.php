<?php

namespace App\Services\Logger;

use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Exception;

class CollectionRedirect extends Base
{
    protected $logger;

    /**
     * Shiphero constructor.
     * @throws Exception
     */
    public function __construct()
    {
        $this->logger = new Logger('collection-redirect-fixes');
        $this->logger->pushHandler(new StreamHandler($this->getLogPath('collection-redirect-fixes.log')));
    }
}