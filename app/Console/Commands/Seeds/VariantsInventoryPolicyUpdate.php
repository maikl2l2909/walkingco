<?php

namespace App\Console\Commands\Seeds;

use App\Models\ShopifyStore;
use App\Models\StoreVariant;
use Els\Shopify\Api;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class VariantsInventoryPolicyUpdate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'variants:ip-update {--domain=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'If the wac code = 6, set the variant to continue selling when out of stock = yes.';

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
     * @param Api $api
     *
     * @return mixed
     * @throws \Exception
     */
    public function handle(Api $api)
    {
        $this->info('Inventory policy update is started');
        /** @var ShopifyStore $shop */
        $shop = ShopifyStore::getByShopifyDomain($this->option('domain'));

        if (!$shop) {
            $this->error('Shop not found. Command aborted.');
            return;
        }

        $api->setCredentials($shop->getShopifyDomain(), $shop->getToken());

        $storeVariants = StoreVariant::query()
            ->select('sv.shopify_variant_id')
            ->from('store_variants as sv')
            ->join('products as p', 'p.id', '=', 'sv.variant_id')
            ->join('store_products as sp', 'sp.id', '=', 'sv.store_product_id')
            ->join('shopify_stores as ss', 'ss.id', '=', 'sp.store_id')
            ->where('ss.myshopify_domain', $shop->getShopifyDomain())
            ->where('p.wac_code', '6')
            ->where('sv.deleted', false)
            ->get();

        foreach ($storeVariants as $variant) {
            try {
                $api->put("variants/{$variant->shopify_variant_id}", [
                    'variant' => [
                        'id' => $variant->shopify_variant_id,
                        'inventory_policy' => 'deny',
                    ],
                ]);
            } catch (\Exception $exception) {
                Log::error($exception->getMessage());
            }
        }

        $this->info('Inventory policy update is finished');
    }
}
