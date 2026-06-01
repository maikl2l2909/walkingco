<?php

namespace App\Console\Commands\Shiphero;

use App\Models\Variant;
use App\Services\Logger\Shiphero as Logger;
use App\Services\Shiphero;
use Illuminate\Console\Command;
use Illuminate\Config\Repository;

class MapProducts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'shiphero:map-products {--limit=100}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Checking the availability of products in the Shiphero. Updating the Shiphero data for the product.';

    private $shiphero;
    private $config;
    private $log;

    /**
     * Create a new command instance.
     *
     * @param Shiphero $shiphero
     * @param Repository $config
     * @param Logger $log
     *
     * @return void
     */
    public function __construct(Shiphero $shiphero, Repository $config, Logger $log)
    {
        parent::__construct();
        $this->config   = $config;
        $this->shiphero = $shiphero;
        $this->log = $log;
    }

    /**
     * Execute the console command.
     *
     */
    public function handle()
    {
        $limit = $this->option('limit');
        $this->shiphero->getProductsChunked(function ($shipheroProducts){
            foreach ($shipheroProducts as $shipheroProduct) {
                try {
                    if (empty($shipheroProduct['sku'])) {
                        $this->log->info('Shiphero product with empty sku. Id: ' . $shipheroProduct['id']);
                        continue;
                    }

                    $product = Variant::getBySkuWithoutShipheroId($shipheroProduct['sku']);
                    if (! empty($product)) {
                        Variant::updateVariantFromShiphero($product->id, $shipheroProduct['id']);
                    }
                } catch (\Exception $e) {
                    $this->log->error($e->getMessage());
                }
            }
        }, $limit);
    }
}
