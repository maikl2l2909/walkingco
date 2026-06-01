<?php

namespace App\Console\Commands\Seeds;

use App\Models\ShopifyStore;
use App\Services\Logger\Products as Logger;
use Els\Shopify\Api;
use Illuminate\Console\Command;

class LegacyProductsUnpublish extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'legacy-products:unpublish {--domain=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Unpublish legacy products';
    /** @var Api */
    private $shopify;
    /** @var Logger */
    private $log;

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @param Api    $shopify
     * @param Logger $log
     *
     */
    public function handle(Api $shopify, Logger $log)
    {
        $this->info('Unpublishing legacy products is started');

        try {
            $this->shopify = $shopify;
            $this->log = $log;
            /** @var ShopifyStore $store */
            $store = ShopifyStore::getByShopifyDomain($this->option('domain'));
            $shopify->setCredentials($store->getShopifyDomain(), $store->getToken());
            $shopify->eachPage(
                'products',
                $this->handleProducts(),
                []
            );
        } catch (\Exception $e) {

        }

        $this->info('Unpublishing legacy products is finished');
    }

    private function handleProducts()
    {
        return function($shopifyProducts) {
            $legacySkuLength = 22;

            foreach ($shopifyProducts as $shopifyProduct) {
                $legacyVariants = 0;
                foreach ($shopifyProduct->variants as $variant) {
                    if (strlen($variant->sku) == $legacySkuLength && substr($variant->sku, -2) === '-L') {
                        $legacyVariants++;
                    }
                }

                try {
                    if ($legacyVariants == count($shopifyProduct->variants)) {
                        $this->shopify->put("/products/{$shopifyProduct->id}", [
                            'product' => [
                                'id' => $shopifyProduct->id,
                                'status' => 'draft',
                                'published' => false,
                            ]
                        ]);
                    }
                } catch (\Exception $exception) {
                    $this->log->error('Product unpublishing failed', [
                        'shopify id' => $shopifyProduct->id,
                        'error' => $exception->getMessage(),
                    ]);
                }
            }
        };
    }
}
