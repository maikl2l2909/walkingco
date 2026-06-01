<?php
/**
 * Created by PhpStorm.
 * User: user
 * Date: 11.11.19
 * Time: 16.31
 */

namespace App\Services\Logger;

use Monolog\Handler\StreamHandler;
use Monolog\Logger as MonoLogger;
use Exception;

class Logger extends Base
{
    protected $logger;

    /**
     * Shiphero constructor.
     * @throws Exception
     */
    public function __construct()
    {
        $this->logger = new MonoLogger('general');
        $this->logger->pushHandler(new StreamHandler($this->getLogPath('general.log')));
    }
}