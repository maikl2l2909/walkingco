<?php

namespace App\Console\Commands;

use App\Models\ShopifyStore;
use App\Models\ShopifyStoreCollection;
use App\Models\StoreProduct;
use App\Models\StoreProductCollectionRevenue;
use App\Services\Logger\TwcTools as Logger;
use App\Services\Orders\OrdersInterface as Api;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Session\Store;

class ProductsMarginCalculate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'products-margin:calculate {--domain=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Calculate products margin';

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
     */
    public function handle(Api $api, Logger $log)
    {
        $this->info('Calculating of products margin is started');

        /** @var ShopifyStore $store */
        $store = ShopifyStore::getByShopifyDomain($this->option('domain'));
        $collectionsWithDownweightFactor = ShopifyStoreCollection::getCollectionsWithDownweightFactor();

        StoreProduct::getChunkedProducts($store->getId(), function($storeProducts) use ($api, $collectionsWithDownweightFactor, $log) {
            try {
                $variantsPrice = $api->getVariantsPrice([
                    'skus' => StoreProduct::getUniqueValuesBy($storeProducts,'skus'),
                    'gtins' => StoreProduct::getUniqueValuesBy($storeProducts, 'gtins'),
                ]);

                $revenueBySku = collect($variantsPrice->revenueBySku)
                    ->groupBy('sku')
                    ->toArray();
                $revenueByGtin = collect($variantsPrice->revenueByGtin)
                    ->groupBy('gtin')
                    ->toArray();

                /** @var StoreProduct $item */
                foreach ($storeProducts as $item) {
                    $data = $this->calculateMarginAndRevenue($item, $revenueBySku, $revenueByGtin);
                    $item->update($data);

                    foreach ($collectionsWithDownweightFactor as $collection) {
                        $data = $this->calculateMarginAndRevenue($item, $revenueBySku, $revenueByGtin, $collection->downweight_factor);
                        StoreProductCollectionRevenue::query()
                            ->updateOrCreate([
                                'store_collection_id' => $collection->id,
                                'store_product_id' => $item->id,
                            ], $data);
                    }
                }
            } catch (\Exception $exception) {
                $log->error($exception->getMessage());
            }
        });

        $this->info('Calculating of products margin is finished');
    }

    /**
     * @param       $field
     * @param       $item
     * @param array $revenues
     * @param null  $factor
     *
     * @return array
     */
    private function getMarginAndRevenueBy($field, $item, array $revenues, $factor = null) : array
    {
        $fields = explode(',', $item->{$field});
        $data = [
            'd3_margin' => 0,
            'd3_revenue' => 0,
            'd30_margin' => 0,
            'd30_revenue' => 0,
        ];

        foreach ($fields as $field) {
            if (!key_exists($field, $revenues)) {
               continue;
            }

            $revenueByThreeDays = $this->getRevenueAndMarginByPeriod($field, $revenues, $item, 3, $factor);
            $revenueByThirtyDays = $this->getRevenueAndMarginByPeriod($field, $revenues, $item, 30, $factor);

            $data['d3_margin'] += $revenueByThreeDays['d3_margin'];
            $data['d3_revenue'] += $revenueByThreeDays['d3_revenue'];
            $data['d30_margin'] += $revenueByThirtyDays['d30_margin'];
            $data['d30_revenue'] += $revenueByThirtyDays['d30_revenue'];
        }

        return $data;
    }

    /**
     * @param       $item
     * @param array $revenueBySku
     * @param array $revenueByGtin
     * @param null  $factor
     *
     * @return array
     */
    private function calculateMarginAndRevenue($item, array $revenueBySku, array $revenueByGtin, $factor = null) : array
    {
        $dataSku = $this->getMarginAndRevenueBy('skus', $item, $revenueBySku, $factor);
        $dataGtin = $this->getMarginAndRevenueBy('gtins', $item, $revenueByGtin, $factor);

        return [
            'd3_margin' => $dataSku['d3_margin'] + $dataGtin['d3_margin'],
            'd3_revenue' => $dataSku['d3_revenue'] + $dataGtin['d3_revenue'],
            'd30_margin' => $dataSku['d30_margin'] + $dataGtin['d30_margin'],
            'd30_revenue' => $dataSku['d30_revenue'] + $dataGtin['d30_revenue'],
        ];
    }

    private function getRevenueAndMarginByPeriod(string $field, array $revenues, $storeProduct, $period, $factor = null)
    {
        $result = [
            "d{$period}_margin" => 0,
            "d{$period}_revenue" => 0,
        ];

        if ((float)$revenues[$field][0]->{"r{$period}"} != 0) {
            $downweightFactor = $factor && ($revenues[$field][0]->discounted != 0 || $storeProduct->discounted != 0) ? $factor : 1;
            $result["d{$period}_margin"] = $downweightFactor * ((float)$revenues[$field][0]->{"r{$period}"} - $storeProduct->cost * (int)$revenues[$field][0]->{"quantity_d{$period}"});
            $result["d{$period}_revenue"] = $downweightFactor * (float)$revenues[$field][0]->{"r{$period}"};
        }

        return $result;
    }
}
