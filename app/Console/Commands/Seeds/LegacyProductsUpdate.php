<?php

namespace App\Console\Commands\Seeds;

use App\Models\ShopifyStore;
use Illuminate\Console\Command;
use App\Services\Logger\Products as Logger;
use Els\Shopify\Api;

class LegacyProductsUpdate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'legacy-products:update {--domain=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update quantity, tags and policy for legacy products.';
    /** @var Logger */
    private $log;
    /** @var Api */
    private $shopify;
    /** @var ShopifyStore */
    private $store;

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
     * @return mixed
     */
    public function handle(Api $shopify, Logger $log)
    {
        $this->info('Update legacy products is started');

        try {
            $this->log = $log;
            $this->shopify = $shopify;

            $this->store = ShopifyStore::getByShopifyDomain($this->option('domain'));
            $this->shopify->setCredentials($this->store->getShopifyDomain(), $this->store->getToken());
            $this->shopify->eachPage('products', $this->fetchProducts(), ['fields' => 'id,tags,title,variants']);

        } catch (\Exception $exception) {
            $this->log->error($exception->getMessage());
        }

        $this->info('Update legacy products is started');
    }

    private function fetchProducts()
    {
        return function ($products) {
            foreach ($products as $product) {
                try {
                    $addLegacyTag = false;
                    foreach ($product->variants as $variant) {
                        try {
                            if (strpos($variant->sku, '-L') === false) {
                                continue;
                            }

                            $addLegacyTag = true;
                            if ($variant->inventory_policy !== 'deny') {
                                $this->updateVariant($variant);
                            }
                            if ($variant->inventory_quantity > 0) {
                                $this->updateInventoryLevel($variant);
                            }
                        } catch (\Exception $exception) {
                            $this->log->error($exception->getMessage(), [
                                'shopify id' => $product->id
                            ]);
                        }
                    }

                    if ($addLegacyTag && strpos($product->tags, '__legacy_sku yes') === false) {
                        $this->updateProduct($product);
                    }

                } catch (\Exception $exception) {
                	$this->log->error('Failed update tags', [
                	    'error' => $exception->getMessage()
                    ]);
                }
            }
        };
    }

    private function updateInventoryLevel($variant) {
        $this->shopify->post('/inventory_levels/set', [
            'location_id' => $this->store->getPrimaryLocationId(),
            'inventory_item_id' => $variant->inventory_item_id,
            'available' => 0,
        ]);
    }

    private function updateVariant($variant) {
        $this->shopify->put("/variants/{$variant->id}", [
            'variant' => [
                'id' => $variant->id,
                'inventory_policy' => 'deny'
            ],
        ]);
    }

    private function updateProduct($product) {
        $this->shopify->put("/products/{$product->id}", [
            'product' => [
                'id' => $product->id,
                'tags' => $product->tags . ', __legacy_sku yes'
            ],
        ]);
    }
}
