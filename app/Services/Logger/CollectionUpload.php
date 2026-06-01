<?php
/**
 * Created by
 * User: user
 * Date: 5.2.21
 * Time: 12.33
 */

namespace App\Services\Logger;

use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Exception;

class CollectionUpload extends Base
{
    protected $logger;

    /**
     * Shopify constructor.
     * @throws Exception
     */
    public function __construct()
    {
        $this->logger = new Logger('collection-upload');
        $this->logger->pushHandler(new StreamHandler($this->getLogPath('collection-upload.log')));
    }
}