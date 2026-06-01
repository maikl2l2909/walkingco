<?php

namespace App\Console\Commands;

use App\Models\ShopifyStore;
use App\Models\ShopifyStoreCollection;
use App\Models\StoreProduct;
use App\Models\StoreProductCollectionRevenue;
use App\Models\StoreVariant;
use App\Models\Variant;
use App\Services\Logger\Shopify;
use Els\Shopify\Api;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class StoreProductsRevenueUpdate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'store-products:update-revenue {--domain=} {--days=3}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update store products revenue';

    /**
     * Execute the console command.
     *
     * @param Api     $api
     * @param Shopify $logger
     *
     * @throws \Exception
     */
    public function handle(Api $api, Shopify $logger)
    {
        $domain = $this->option('domain');
        if ($domain) {
            /** @var ShopifyStore $stores */
            $stores = ShopifyStore::where('myshopify_domain', $domain)->get();
        } else {
            /** @var ShopifyStore $stores */
            $stores = ShopifyStore::getAllEnabled();
        }
        $date = new \DateTime();
        $date->setTime(0,0);
        $date->modify('-'.$this->option('days').' days');

        foreach ($stores as $store) {
            try {
                $allItemsMap = [];
                $productRevenue = [];
                $productRevenueWithDownweightFactor = [];
                $collectionsWithDownweightFactor = ShopifyStoreCollection::getCollectionsWithDownweightFactor();
                foreach ($collectionsWithDownweightFactor as $collection) {
                    $productRevenueWithDownweightFactor[$collection->id] = [];
                }

                $items = StoreVariant::getAllInStockByStoreId($store->id)->toArray();
                foreach ($items as $item){
                    $allItemsMap[$item['sku']] = $item;
                }

                $api->setCredentials($store->myshopify_domain, $store->getToken());
                $queryParams = ['fields' => 'id,line_items', 'since_id' => 0, 'status' => 'any','created_at_min' => $date->format('Y-m-d')];
                $api->eachPage('orders', function ($orders) use (&$allItemsMap, $collectionsWithDownweightFactor, $logger, &$productRevenue, &$productRevenueWithDownweightFactor) {
                    foreach ($orders as $order) {
                        try {
                            foreach ($order->line_items as $lineItem) {
                                $localItem = $allItemsMap[$lineItem->sku] ?? null;
                                if ( ! $localItem) {
                                    continue;
                                }

                                $discount = $lineItem->total_discount ?? 0;
                                $revenue = $lineItem->price * $lineItem->quantity - $discount;

                                if (array_key_exists($localItem['store_product_id'], $productRevenue)) {
                                    $productRevenue[$localItem['store_product_id']] += $revenue;
                                } else {
                                    $productRevenue[$localItem['store_product_id']] = $revenue;
                                }

                                foreach ($collectionsWithDownweightFactor as $collection) {
                                    $isItemDiscounted = $discount != 0 || $localItem['discounted'] !== 0;
                                    $revenueWithFactor = $isItemDiscounted ? $revenue * $collection->downweight_factor : $revenue;

                                    if (array_key_exists($localItem['store_product_id'], $productRevenueWithDownweightFactor[$collection->id])) {
                                        $productRevenueWithDownweightFactor[$collection->id][$localItem['store_product_id']] += $revenueWithFactor;
                                        continue;
                                    }

                                    $productRevenueWithDownweightFactor[$collection->id][$localItem['store_product_id']] = $revenueWithFactor;
                                }
                            }

                        } catch (\Exception $exception) {
                            $logger->error('Getting product revenue for order '.$order->id.' failed: '.$exception->getMessage());
                        }
                    }
                }, $queryParams);

                if ($productRevenue) {
                    $allIds = StoreProduct::getAllIdsByStoreId($store->id);
                    $zeroIds = array_diff($allIds, array_keys($productRevenue));

                    StoreProductCollectionRevenue::resetByCollectionsIds(
                        $collectionsWithDownweightFactor->pluck('id')->toArray()
                    );
                    foreach ($collectionsWithDownweightFactor as $collection) {
                        foreach ($productRevenueWithDownweightFactor[$collection->id] as $pid => $revenue) {
                            StoreProductCollectionRevenue::query()
                                ->updateOrCreate([
                                    'store_collection_id' => $collection->id,
                                    'store_product_id' => $pid,
                                ], ['revenue' => $revenue,]);
                        }
                    }

                    StoreProduct::resetRevenue($zeroIds);
                    foreach ($productRevenue as $spid => $revenue) {
                        try {
                            StoreProduct::updateRevenue($spid, $revenue);
                        } catch (\Exception $exception) {
                            $logger->error('Updating product revenue for store product '.$spid.' failed: '.$exception->getMessage());
                        }
                    }
                }
            } catch (\Exception $exception) {
                $logger->error('Updating product revenue for store '.$store->myshopify_domain.' failed: '.$exception->getMessage());
            }
        }
    }
}
