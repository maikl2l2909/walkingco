<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\ShopifyMasterProduct;
use App\Models\ShopifyStore;
use App\Services\Logger\ShopifySync as Logger;
use App\Services\Shopify;
use Els\Shopify\Api;
use Illuminate\Console\Command;

class ShopifyStoresSync extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'products:sync {--domain=} {--ids=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync selected products with shopify stores';

    /**
     * @var Shopify
     */
    private $shopify;

    /**
     * @var ShopifyMasterProduct
     */
    private $shopifyMasterProduct;

    /**
     * Create a new command instance.
     *
     * @param Shopify              $shopify
     * @param ShopifyMasterProduct $shopifyMasterProduct
     */
    public function __construct(Shopify $shopify, ShopifyMasterProduct $shopifyMasterProduct)
    {
        parent::__construct();
        $this->shopify = $shopify;
        $this->shopifyMasterProduct = $shopifyMasterProduct;
    }

    /**
     * Execute the console command.
     *
     * @param Api    $api
     * @param Logger $logger
     */
    public function handle(Api $api, Logger $logger)
    {
        $this->info('Shopify products sync is started');
        $domain = $this->option('domain');
        if ($domain) {
            /** @var ShopifyStore $stores */
            $stores = ShopifyStore::where('myshopify_domain', $domain)->get();
        } else {
            /** @var ShopifyStore $stores */
            $stores = ShopifyStore::getAllEnabled();
        }

        /** @var ShopifyStore $store */
        foreach ($stores as $store) {
            try {
                $this->shopify->setStore($store);

                if (strpos($store->getShopifyDomain(), 'bigdog') !== false) {
                    $salesChannelsIds = [];
                } else {
                    $salesChannelsIds = $this->shopify->getSalesChannelsIds();
                }


                if ($this->option('ids')) {
                    $ids = explode(',', $this->option('ids'));
                } else {
                    $ids = Product::getChangedPids($store->id);
                }
                $pidsGroups = array_chunk($ids, 250);

                foreach ($pidsGroups as $pids) {
                    $shopifyMasterProducts = $store->getShopifyMasterProducts($pids);
                    $shopifyIds = array_filter(
                        array_map(function (ShopifyMasterProduct $shopifyMasterProduct) {
                            return $shopifyMasterProduct->getShopifyProductId();
                        }, $shopifyMasterProducts),
                        function ($item) {
                            return ! empty($item);
                        });

                    $shopifyProducts = [];
                    if ( ! empty($shopifyIds)) {
                        $shopifyProducts = $api->get('products', [
                            'limit' => 250,
                            'ids' => implode(',', $shopifyIds),
                        ]);
                    }

                    /** @var ShopifyMasterProduct $shopifyMasterProduct */
                    foreach ($shopifyMasterProducts as $shopifyMasterProduct) {
                        $shopifyProduct = null;
                        foreach ($shopifyProducts as $sProduct) {
                            if ($sProduct->id === $shopifyMasterProduct->getShopifyProductId()) {
                                $shopifyProduct = $sProduct;
                                break;
                            }
                        }

                        if (empty($shopifyProduct)) {
                            $this->shopify->create($shopifyMasterProduct, $salesChannelsIds);
                        } else {
                            $this->shopify->update($shopifyMasterProduct, $shopifyProduct, $salesChannelsIds);
                        }
                    }
                }
            } catch (\Exception $exception) {
                $logger->error('Sync products store failed', [
                    'Store id' => $store->id,
                    'Error' => $exception->getMessage(),
                ]);
            }
        }
        $this->info('Shopify products sync is finished');
    }
}