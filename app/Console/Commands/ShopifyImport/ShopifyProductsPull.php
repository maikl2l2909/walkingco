<?php

namespace App\Console\Commands\ShopifyImport;

use App\Models\Product;
use App\Models\ShopifyStore;
use App\Models\StoreProduct;
use App\Models\StoreVariant;
use App\Services\Logger\ProductsPull as Logger;
use Els\Shopify\Api;
use Illuminate\Console\Command;

class ShopifyProductsPull extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'shopify-products:pull {--domain=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Pull products from Shopify into store_products and store_variants.';

    private $api;

    /**
     * Create a new command instance.
     *
     * @param Api $api
     */
    public function __construct(Api $api)
    {
        parent::__construct();
        $this->api = $api;
    }

    /**
     * Execute the console command.
     *
     * @param Logger $logger
     *
     * @return null
     */
    public function handle(Logger $logger)
    {
        $this->info('Pulling products from store is started');

        /** @var ShopifyStore $shop */
        $shop = ShopifyStore::getByShopifyDomain($this->option('domain'));
        if(!$shop){
            $this->error('Shop was not found');
            return null;
        }

        $this->api->setCredentials($shop->myshopify_domain, $shop->getToken());
        $this->api->eachPage('products', function ($products) use ($shop, $logger) {
            foreach ($products as $product) {
                try {
                    $storeProduct = null;
                    $variants = $product->variants;
                    $clsvenstyclr = substr($variants[0]->sku, 0, 16);
                    $shopifyVariantsAmount = count($product->variants);
                    $matchesAmount = 0;
                    /** @var Product $productWithVariants */
                    $productWithVariants = Product::getProductWithVariants($clsvenstyclr, $shop->getCompanyId());
                    if ($productWithVariants->isEmpty()) {
                        $logger->error('Product not found', [
                            'clsvenstyclr'       => $clsvenstyclr,
                            'Shopify product id' => $product->id,
                        ]);
                    }
                    foreach ($variants as $shopifyVariant) {
                        $found = false;
                        foreach ($productWithVariants as $item) {
                            try {
                                if ($item->sku === $shopifyVariant->sku) {
                                    if(!$storeProduct){
                                        $storeProduct = StoreProduct::firstOrCreate([
                                            'store_id'       => $shop->id,
                                            'product_id'     => $item->id,
                                        ], [
                                            'shopify_handle' => $product->handle,
                                            'shopify_product_id' => $product->id,
                                            'published'          => true,
                                            'deleted'            => false,
                                            'last_pushed_at'     => '2018-01-01 00:00:00',
                                        ]);
                                    }

                                    StoreVariant::firstOrCreate([
                                        'store_product_id'   => $storeProduct->id,
                                        'variant_id'         => $item->vid,
                                    ],[
                                        'deleted'            => false,
                                        'shopify_variant_id' => $shopifyVariant->id,
                                        'inventory_item_id'  => $shopifyVariant->inventory_item_id,
                                    ]);
                                    $found = true;
                                    $matchesAmount++;
                                    break;
                                }
                            } catch (\Exception $exception) {
                                $logger->error('Create StoreVariant failed', [
                                    'Shopify variant id' => $shopifyVariant->id,
                                    'Error' => $exception->getMessage(),
                                ]);
                            }
                        }
                        if(!$found){
                            $logger->info('Shopify variant was not found in Twctools.', [
                                'Shopify product id' => $product->id,
                                'SKU'                => $shopifyVariant->sku,
                            ]);
                        }
                    }

                    if ($matchesAmount !== $shopifyVariantsAmount) {
                        $logger->info('Variants mismatch', [
                            'Clsvenstyclr' => $clsvenstyclr,
                            'Shopify product id' => $product->id
                        ]);
                    }
                } catch (\Exception $exception) {
                    $logger->error('Shopify products pull failed', [
                        'Error' => $exception->getMessage()
                    ]);
                }
            }
        }, ['fields'=>'id,handle,variants','ids'=>'3768755552316,3768755617852,3768760270908,3768760401980,3768760303676']);

        $this->info('Pulling products from store is finished');
    }
}
