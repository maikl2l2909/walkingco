<?php

namespace App\Console\Commands\Seeds;

use App\Models\ShopifyStore;
use App\Models\StoreVariant;
use App\Models\Variant;
use App\Services\Logger\CostComparison as Logger;
use App\Services\Shopify\Api;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class CostCompare extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'variants:compare-cost {--domain=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Set cost_updated_at = NOW() in case of difference between costs in DB and Shopify';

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
     * @param Api    $shopify
     * @param Logger $log
     *
     * @throws \Exception
     */
    public function handle(Api $shopify, Logger $log)
    {
        $this->info('Cost comparison is started');

        /** @var ShopifyStore $store */
        $store = ShopifyStore::getByShopifyDomain($this->option('domain'));
        $shopify->setCredentials($store->getShopifyDomain(), $store->getToken());

        StoreVariant::query()
            ->select('store_variants.*')
            ->join('store_products as sp', function ($join) use ($store) {
                $join->on('sp.id', '=', 'store_variants.store_product_id')
                    ->on('sp.store_id', '=', DB::raw($store->getId()));
            })
            ->whereNotNull('store_variants.inventory_item_id')
            ->chunk(100, function(Collection $variants) use ($shopify, $log) {
                $ids = $variants->pluck('inventory_item_id')->toArray();
                $this->compareCosts($shopify, $ids, $log);
            });

        $this->info('Cost comparison is finished');
    }

    /**
     * @param Api $shopify
     * @param     $ids
     * @param     $log
     *
     * @throws \Exception
     */
    private function compareCosts(Api $shopify, array $ids, Logger $log)
    {
        $shopify->getClient()->eachPage('inventory_items', function($inventoryItems) use ($log)  {
            try {
                $inventoryCollection = collect($inventoryItems);
                $skus = $inventoryCollection->pluck('sku')->toArray();
                $variantBySku = Variant::getBySkus($skus)->groupBy('sku');

                foreach($inventoryCollection as $item) {
                    try {
                        if (empty($item->cost)) {
                            $variantBySku[$item->sku]->first()
                                ->setCostUpdatedAt(Carbon::now()->toDateTimeString())
                                ->save();
                        }
                    } catch (\Exception $exception) {
                        $log->error($exception->getMessage());
                    }
                }
            } catch (\Exception $exception) {
                $log->error($exception->getMessage());
            }
        }, ['ids' => implode(',', $ids)]);
    }
}
