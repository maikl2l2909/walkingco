<?php

namespace App\Console\Commands\ShopifyImport;

use App\Models\Product;
use App\Models\ShopifyStore;
use App\Models\StoreProduct;
use App\Models\StoreVariant;
use App\Models\Variant;
use Els\Shopify\Api;
use function foo\func;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MapStoreProducts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'products:map {shopifyDomain} {--from=} {--limit=}';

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

    /**
     * Create a new command instance.
     *
     * @param Api          $api
     * @param ShopifyStore $Shop
     * @param StoreProduct $StoreProduct
     * @param StoreVariant $StoreVariant
     */
    public function __construct(
        Api $api,
        ShopifyStore $Shop,
        StoreProduct $StoreProduct,
        StoreVariant $StoreVariant
    ) {
        parent::__construct();
        $this->api          = $api;
        $this->Shop         = $Shop;
        $this->StoreProduct = $StoreProduct;
        $this->StoreVariant = $StoreVariant;
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        $shopifyDomain = $this->argument('shopifyDomain');
        $shop = $this->Shop->getShopByShopifyDomain($shopifyDomain);
        $this->api->setCredentials($shop->myshopify_domain, $shop->getToken());
        $limit = $this->option('limit') ?? 250;
        $requestParams = ['limit' => $limit, 'fields' => 'id,handle,variants,created_at', 'since_id' => 0];

        if ($this->option('from')) {
            $requestParams['created_at_min'] = $this->option('from');
        }
        // todo refactor command to use eachPage method
        $products = $this->api->get('products', $requestParams);
        if ( ! empty($products)) {
            foreach ($products as $product) {
                if ($this->option('from') && $product->created_at < $this->option('from')) {
                    continue;
                }

                try {
                    $storeProduct = $this->StoreProduct->getProduct($shop->id, $product->handle);
                    if ( ! empty($storeProduct)) {
                        $storeProduct->shopify_product_id = $product->id;
                        $storeProduct->save();

                        $masterProduct = Product::getProductDataById($storeProduct->product_id);
                        $variants      = Variant::getVariantsForStoreProduct($masterProduct);

                        if ( ! empty($variants)) {
                            foreach ($variants as $variant) {
                                $shopifyVariant = array_filter($product->variants,
                                    function ($item) use ($variant) {
                                        return $item->sku === $variant->sku;
                                    });

                                if (empty($shopifyVariant)) {
                                    $duplicateVariants = array_filter($product->variants, function ($item) use ($variant) {
                                        return $item->option1 === $variant->option_1 && $item->option2 === $variant->option_2;
                                    });
                                    if (empty($duplicateVariants)) {
                                        Log::info('Variant is not exist in shopify store. Sku: '.$variant->sku);
                                    }
                                    continue;
                                }

                                $shopifyVariant = array_pop($shopifyVariant);
                                $this->StoreVariant->create([
                                    'store_product_id'   => $storeProduct->id,
                                    'shopify_variant_id' => $shopifyVariant->id,
                                    'inventory_item_id'  => $shopifyVariant->inventory_item_id,
                                    'variant_id'         => $variant->id,
                                    'deleted'            => false,
                                ]);
                            }
                        }
                    }
                } catch (\Exception $e) {
                    Log::error($e->getMessage());
                }
            }
        }
    }
}
