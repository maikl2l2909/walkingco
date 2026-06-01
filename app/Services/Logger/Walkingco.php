<?php
/**
 * Created by
 * User: user
 * Date: 1.9.20
 * Time: 16.39
 */

namespace App\Services\Logger;


use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Exception;

/**
 * Class ImportUsers
 * @package App\Services\Logger
 */
class Walkingco extends Base {

    protected $logger;

    /**
     * ImportUsers constructor.
     * @throws Exception
     */
    public function __construct()
    {
        $this->logger = new Logger('walkingco');
        $this->logger->pushHandler(new StreamHandler($this->getLogPath('walkingco.log')));
    }
}