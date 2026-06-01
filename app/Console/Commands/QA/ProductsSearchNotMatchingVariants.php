<?php

namespace App\Console\Commands\QA;

use App\Models\ShopifyStore;
use App\Models\StoreProduct;
use Els\Shopify\Api;
use Illuminate\Console\Command;
use App\Services\Logger\ProductsNotMatchingVariants;

class ProductsSearchNotMatchingVariants extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'products:search-not-matching';

    /**
     * The console command description.
     *
     * @var string
     */

    /**
     * @var Api
     */
    private $api;

    /**
     * @var ProductsNotMatchingVariants
     */
    private $log;
    private $shopifyProductIdsNotMatching = [];

    protected $description = 'Find products with not matching variants';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct(Api $api, ProductsNotMatchingVariants $log)
    {
        parent::__construct();
        $this->api = $api;
        $this->log = $log;
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        /** @var ShopifyStore $shop */
        $shops = ShopifyStore::getAllEnabled();
        foreach ($shops as $shop) {
            $this->shopifyProductIdsNotMatching = [];
            try {
                $this->api->setCredentials($shop->myshopify_domain, $shop->getToken());
                $storeProducts = StoreProduct::select('*')
                    ->with([
                        'storeVariants' => function ($query) {
                            $query->with('variant');
                        }
                    ])
                    ->where('store_products.store_id', $shop->id)
                    ->chunk(250, function ($storeProducts) use ($shop) {
                        $shopifyProductIds = implode(',', $storeProducts->pluck('shopify_product_id')->toArray());
                        $this->api->eachPage('products', function ($products) use ($storeProducts, $shop) {
                            $productsApiData = [];
                            $storeProductsData = [];
                            foreach ($products as $product) {
                                $productsApiData[$product->id] = array_column($product->variants, 'sku');
                            }
                            foreach ($storeProducts as $storeProduct) {
                                $storeProductsData[$storeProduct->shopify_product_id] = $storeProduct->storeVariants->pluck('variant')->pluck('sku')->toArray();
                            }
                            foreach ($storeProductsData as $key => $value) {
                                $skuDiff = array_diff($productsApiData[$key], $value);
                                if (!empty($skuDiff)) {
                                    $this->shopifyProductIdsNotMatching[] = $key;
                                }
                            }
                        }, [
                            'ids' => $shopifyProductIds,
                            'fields' => 'id,variants'
                        ]);
                    });
            $this->log->info('Domain: ' . $shop->myshopify_domain . ' not matching shopify product ids :'. implode(',', $this->shopifyProductIdsNotMatching));
            } catch (\Exception $exception) {
                $this->log->error($exception->getMessage());
            }
        }
    }
}
