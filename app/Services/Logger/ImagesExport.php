<?php
namespace App\Services\Logger;

use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Exception;

class ImagesExport extends Base
{
    protected $logger;

    /**
     * Shiphero constructor.
     * @throws Exception
     */
    public function __construct()
    {
        $this->logger = new Logger('images-export');
        $this->logger->pushHandler(new StreamHandler($this->getLogPath('images-export.log')));
    }
}
