<?php

namespace App\Services\Logger;

use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Exception;

/**
 * Class ImportUsers
 * @package App\Services\Logger
 */
class ImportUsers extends Base{

    protected $logger;

    /**
     * ImportUsers constructor.
     * @throws Exception
     */
    public function __construct()
    {
        $this->logger = new Logger('import-users');
        $this->logger->pushHandler(new StreamHandler($this->getLogPath('import-users.log')));
    }
}