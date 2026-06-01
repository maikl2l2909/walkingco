<?php

namespace App\Console\Commands\Addons;

use App\Models\ShopifyStore;
use App\Models\StoreProduct;
use App\Services\StoreCollections\ShopifyCollection;
use Illuminate\Console\Command;
use App\Services\Logger\Addons as Logger;


class AddonsProductAddToCollection extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'addons:update-collection {--domain=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'update products in store addons collection';

    /**
     * @var Logger
     */
    private $logger;

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct(Logger $logger)
    {
        $this->logger = $logger;
        parent::__construct();
    }

    /**
     * @return void
     * @throws \Exception
     */
    public function handle(ShopifyCollection $shopifyCollectionService)
    {
        $stores = $this->option('domain')
            ? ShopifyStore::where('myshopify_domain', $this->option('domain'))->get()
            : ShopifyStore::whereNotNull('addon_collection_id')->get();
        foreach ($stores as $store) {
            try{
                $shopifyCollectionService->setApiCredentials($store->myshopify_domain, $store->getToken());
                $addonsProductIds = StoreProduct::getAddonsProductsIdsByShop($store->id);
                $shopifyCollectionService->update($store->addon_collection_id, $addonsProductIds);
            } catch (\Exception $e){
                $this->logger->error('Error! ' . $e->getMessage());
            }
        }
    }
}
