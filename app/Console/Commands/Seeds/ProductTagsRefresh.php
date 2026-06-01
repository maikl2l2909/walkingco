<?php

namespace App\Console\Commands\Seeds;

use App\Models\Product;
use App\Models\ShopifyStore;
use App\Services\Logger\ProductTags as Logger;
use Els\Shopify\Api;
use Illuminate\Console\Command;

class ProductTagsRefresh extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'product-tags:refresh {--domain=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Refresh broken tags';
    /** @var Api */
    private $api;
    /** @var Logger */
    private $log;
    private $counter;
    private $notFoundProducts;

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
     * @param Api    $api
     * @param Logger $log
     *
     */
    public function handle(Api $api, Logger $log)
    {
        $this->info('Refreshing of product tags is started');

        $this->api = $api;
        $this->log = $log;
        $this->counter = 0;
        $this->notFoundProducts = 0;

        try {
            $this->initApi();
            $api->eachPage('products', $this->handleProducts(), ['fields' => 'id,title,tags']);

            $this->log->info('Result', [
                'products updated' => $this->counter,
                'products not found' => $this->notFoundProducts,
                'domain' => $this->option('domain'),
            ]);
        } catch (\Exception $exception) {
            $this->log->error($exception->getMessage());
        }

        $this->info('Refreshing of product tags is finished');
    }

    private function handleProducts()
    {
        return function($shopifyProducts) {
            foreach ($shopifyProducts as $shopifyProduct) {
                try {
                    $tags = explode(',', $shopifyProduct->tags);

                    if (count($tags) > 1 || strlen($tags[0]) < 80) {
                        continue;
                    }

                    /** @var Product $productTags */
                    $productTags = Product::from('master_products as mp')
                        ->select('mp.id', 'mp.tags')
                        ->join('store_products as sp', 'sp.product_id', '=', 'mp.id')
                        ->where('sp.shopify_product_id', $shopifyProduct->id)
                        ->first();

                    if (!$productTags) {
                        $this->log->info('Master product not found', [
                            'shopify product id' => $shopifyProduct->id,
                            'tags' => $shopifyProduct->tags
                        ]);
                        $this->notFoundProducts++;
                        continue;
                    }

                    if ($productTags->getProductTags() !== $shopifyProduct->tags) {
                        $tagsBefore = $shopifyProduct->tags;
                        $this->updateProductTags($shopifyProduct->id, $productTags->getProductTags());
                        $this->counter++;
                        $this->log->info('Tags updated', [
                            'shopify product id' => $shopifyProduct->id,
                            'domain' => $this->option('domain'),
                            'old tags' => $tagsBefore,
                            'new tags' => $productTags->getProductTags(),
                        ]);
                    }
                } catch (\Exception $exception) {
                    $this->log->error($exception->getMessage());
                }
            }
        };
    }

    /**
     * @throws \Exception
     */
    private function initApi() : void
    {
        /** @var ShopifyStore $store */
        $store = ShopifyStore::getByShopifyDomain($this->option('domain'));
        $this->api->setCredentials($store->getShopifyDomain(), $store->getToken());
    }

    private function updateProductTags($id, string $tags)
    {
        $this->api->put("products/{$id}", [
            'product' => [
                'id' => $id,
                'tags' => $tags,
            ],
        ]);
    }
}
