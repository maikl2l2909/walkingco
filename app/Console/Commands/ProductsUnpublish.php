<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\ShopifyStore;
use App\Models\StoreProduct;
use App\Models\Vendor;
use App\Services\Logger\Logger;
use App\Services\Shopify;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ProductsUnpublish extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'products:unpublish {vendorId} {unpublishedStoreIds*}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Unpublish products related to current vendor on shopify stores.';

    private $shopify;

    /**
     * Create a new command instance.
     *
     * @param Shopify $shopify
     */
    public function __construct(Shopify $shopify)
    {
        parent::__construct();
        $this->shopify = $shopify;
    }

    /**
     * Execute the console command.
     *
     * @param Logger $logger
     *
     * @return mixed
     */
    public function handle(Logger $logger)
    {
        try {
            $vendor            = Vendor::findOrFail($this->argument('vendorId'));
            $unpublishedStores = ShopifyStore::whereIn('id', $this->argument('unpublishedStoreIds'))->get();
            $vendorProductsIds = Product::productsIdsByVendor($vendor);

            foreach ($unpublishedStores as $store) {
                $storeProducts = StoreProduct::where('store_id', $store->id)->whereIn('product_id',
                    $vendorProductsIds)->get();
                $this->shopify->setStore($store);
                if ( ! empty($storeProducts)) {
                    foreach ($storeProducts as $storeProduct) {
                        try{
                            $this->shopify->unpublish($storeProduct->shopify_product_id);
                            $storeProduct->setUnpublished();
                        }catch (\Exception $e){
                            $logger->error('Product was not unpublished', [
                                'Store ID' => $store->id,
                                'Product ID' => $storeProduct->product_id
                            ]);
                        }
                    }
                }
            }

        } catch (\Exception $exception) {
            Log::error('Unpublish products for vendor_id '
                .$this->argument('vendorId')
                .' failed: '.$exception->getMessage()
            );
        }
    }
}
