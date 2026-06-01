<?php
namespace App\Services\Logger;

use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Exception;

class ProductsNotMatchingVariants extends Base
{
    protected $logger;

    /**
     * Shiphero constructor.
     * @throws Exception
     */
    public function __construct()
    {
        $this->logger = new Logger('products-not-matching-variants');
        $this->logger->pushHandler(new StreamHandler($this->getLogPath('products-not-matching-variants.log')));
    }
}
