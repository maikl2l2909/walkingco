<?php

namespace App\Console\Commands\ShopifyImport;

use App\Models\Product;
use App\Models\ShopifyStore;
use App\Models\StoreProduct;
use App\Models\StoreVariant;
use App\Models\Variant;
use App\Services\Logger\Walkingco;
use Carbon\Carbon;
use Els\Shopify\Api;
use function foo\func;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StoreProductsImport extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'products:import {shopifyDomain} {--from=2020-08-21} {--limit=250}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Map shopify products with store_products table';

    private $api;
    private $Shop;
    private $StoreProduct;
    private $StoreVariant;
    private $log;

    /**
     * Create a new command instance.
     *
     * @param Api          $api
     * @param ShopifyStore $Shop
     * @param StoreProduct $StoreProduct
     * @param StoreVariant $StoreVariant
     * @param Walkingco    $log
     */
    public function __construct(
        Api $api,
        ShopifyStore $Shop,
        StoreProduct $StoreProduct,
        StoreVariant $StoreVariant,
        Walkingco $log
    ) {
        parent::__construct();
        $this->api = $api;
        $this->Shop = $Shop;
        $this->StoreProduct = $StoreProduct;
        $this->StoreVariant = $StoreVariant;
        $this->log = $log;
    }

    /**
     * Execute the console command.
     *
     * @throws \Exception
     */
    public function handle()
    {
        $shopifyDomain = $this->argument('shopifyDomain');
        /** @var ShopifyStore $shop */
        $shop = $this->Shop->getShopByShopifyDomain($shopifyDomain);
        $this->api->setCredentials($shop->myshopify_domain, $shop->getToken());
        $requestParams = [
            'limit' => $this->option('limit'),
            'created_at_min' =>  $this->option('from'),
            'fields' => 'id,handle,quantity,variants,created_at',
            'since_id' => 0,
        ];

        $products = $this->api->get('products', $requestParams);
        foreach ($products as $product) {
            if ($product->created_at < $this->option('from')) {
                continue;
            }

            try {
                $storeProduct = $this->StoreProduct->query()
                    ->where('store_id', $shop->id)
                    ->where('shopify_product_id', $product->id)->first();
                if ( ! empty($storeProduct)) {
                    $this->log->info('Product exists', [
                        'shopify_product_id' => $product->id,
                        'handle' => $product->handle
                    ]);
                    continue;
                }

                $masterProduct = Product::searchProductBySku($product->variants[0]->sku);
                if (empty($masterProduct)) {
                    $this->log->info('Product not found', [
                        'shopify_id' => $product->id,
                        'handle' => $product->handle,
                    ]);
                    continue;
                }
                $storeProduct = $this->StoreProduct->create([
                    'store_id' => $shop->id,
                    'product_id' => $masterProduct->id,
                    'shopify_product_id' => $product->id,
                    'shopify_handle' => $product->handle,
                    'published' => true,
                    'deleted' => false,
                    'last_pushed_at' => Carbon::now()->toDateTimeString(),
                ]);
                $variants = Variant::getVariantsForStoreProduct($masterProduct);

                foreach ($variants as $variant) {
                    $shopifyVariant = array_filter($product->variants,
                        function ($item) use ($variant) {
                            return $item->sku === $variant->sku;
                        });
                    $shopifyVariant = array_pop($shopifyVariant);

                    $this->StoreVariant->query()->create([
                        'store_product_id'   => $storeProduct->id,
                        'shopify_variant_id' => $shopifyVariant->id,
                        'inventory_item_id'  => $shopifyVariant->inventory_item_id,
                        'variant_id'         => $variant->id,
                        'deleted'            => false,
                    ]);
                }
            } catch (\Exception $e) {
                $this->log->error($e->getMessage(), [
                    'line' => $e->getLine(),
                    'file' => $e->getFile(),
                ]);
            }
        }
    }
}
