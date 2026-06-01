<?php
namespace App\Services\Logger;

use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Exception;

class ReviewsSync extends Base
{
    protected $logger;

    /**
     * Shiphero constructor.
     * @throws Exception
     */
    public function __construct()
    {
        $this->logger = new Logger('reviews-sync');
        $this->logger->pushHandler(new StreamHandler($this->getLogPath('reviews-sync.log')));
    }
}
