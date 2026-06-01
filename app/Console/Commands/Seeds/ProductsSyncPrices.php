<?php

namespace App\Console\Commands\Seeds;

use App\Models\ShopifyStore;
use App\Models\Variant;
use App\Services\Logger\ProductsPrices as Logger;
use Els\Shopify\Api;
use Illuminate\Console\Command;

class ProductsSyncPrices extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'products:sync-prices {--domain=} {--limit=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync prices for selected shopify store. (Get from store ans save to db)';
    /**
     * @var Logger
     */
    private $log;
    /** @var ShopifyStore */
    private $store;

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
     */
    public function handle(Api $shopify, Logger $log)
    {
        $this->info('Sync prices is started');

        try {
            $this->log = $log;
            $this->store = ShopifyStore::getByShopifyDomain($this->option('domain'));
            $shopify->setCredentials($this->store->getShopifyDomain(), $this->store->getToken());
            $params = ['fields' => 'id,variants'];
            if ($this->option('limit')) {
                $params['limit'] = $this->option('limit');
            }
            $shopify->eachPage('products', $this->handlePrices(), $params);
        } catch (\Exception $exception) {
        	$log->error($exception->getMessage());
        }

        $this->info('Sync prices is finished');
    }

    private function handlePrices()
    {
        return function($shopifyProducts) {
            foreach($shopifyProducts as $shopifyProduct) {
                foreach ($shopifyProduct->variants as $shopifyVariant) {
                    /** @var Variant $variant */
                    $variant = Variant::query()
                        ->where('sku', $shopifyVariant->sku)
                        ->where('company_id', $this->store->getCompanyId())
                        ->first();

                    if (!$variant) {
                        continue;
                    }

                    $variant->setCurrentPrice($shopifyVariant->price)
                        ->setOriginalPrice($shopifyVariant->compare_at_price)
                        ->save();
                }
            }
        };
    }
}
