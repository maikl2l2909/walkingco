<?php


namespace App\Services\Logger;


use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Exception;

class ImageLogger extends Base
{
    protected $logger;

    /**
     * ImageLogger constructor.
     * @throws Exception
     */
    public function __construct()
    {
        $this->logger = new Logger('imageLogger');
        $this->logger->pushHandler(new StreamHandler($this->getLogPath('image-logger.log')));
    }
}