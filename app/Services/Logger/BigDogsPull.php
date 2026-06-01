<?php
/**
 * Created by
 * User: user
 * Date: 24.12.20
 * Time: 15.03
 */

namespace App\Services\Logger;

use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Exception;

class BigDogsPull extends Base
{
    protected $logger;

    /**
     * Collection constructor.
     * @throws Exception
     */
    public function __construct()
    {
        $this->logger = new Logger('bd-pull');
        $this->logger->pushHandler(new StreamHandler($this->getLogPath('bd-pull.log')));
    }
}