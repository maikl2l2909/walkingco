<?php

namespace App\Console\Commands\ShopifyImport;

use App\Models\ShopifyStore;
use App\Models\Variant;
use App\Services\Logger\Shopify;
use Els\Shopify\Api;
use Illuminate\Console\Command;

class InventoryLevelsPushDisconnected extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'inventory-levels:push-disconnected {--domain=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Push not matching inventory levels to shopify store';
    /** @var Api */
    private $api;
    /** @var Shopify */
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
     * @param Api     $api
     * @param Shopify $log
     *
     * @throws \Exception
     */
    public function handle(Api $api, Shopify $log)
    {
        $this->api = $api;
        $this->log = $log;
        $this->store = ShopifyStore::where('myshopify_domain',$this->option('domain'))->first();

        if(!$this->store) {
            $this->error('Domain is mandatory');
            $this->log->error('Domain is mandatory');
            return;
        }

        $locationId = $this->store->getPrimaryLocationId();
        if (empty($locationId)) {
            $this->error('Location is mandatory');
            $log->error('Location is mandatory');
            return;
        }

        $this->api->setCredentials($this->store->getShopifyDomain(), $this->store->getToken());
        $this->api->eachPage('products',function ($products) use (&$chunkGroup, $locationId){
            $updated = 0;
            $chunkGroup++;
            try{
                $variantQuantities = [];
                foreach ($products as $product){
                    foreach ($product->variants as $variant){
                        $variantQuantities[$variant->sku] = [
                            'id' => $variant->id,
                            'sku' => $variant->sku,
                            'inventory_quantity' => $variant->inventory_quantity,
                            'inventory_item_id' => $variant->inventory_item_id
                        ];
                    }
                }
                $skus = array_map(function($i){
                    return $i['sku'];
                },$variantQuantities);
                $items = Variant::getWithQuantityBySkus($skus, $this->store->getCompanyId());

                foreach ($items as $item){
                    try{
                        if(empty($variantQuantities[$item->sku]))
                            throw new \Exception('Variant '.$item->sku.' not found on Shopify');
                        $shopifyVariant = $variantQuantities[$item->sku];
                        if($shopifyVariant['sku'] !== $item->sku)
                            throw new \Exception('Mapping mismatch (sku)');
                        if ($shopifyVariant['inventory_quantity'] !== $item->quantity && !($shopifyVariant['inventory_quantity'] === 0 && $item->quantity === 1)) {
                            $this->api->post('inventory_levels/set', [
                                'location_id'       => (int)$locationId,
                                'inventory_item_id' => (int)$shopifyVariant['inventory_item_id'],
                                'available'         => $item->quantity,
                            ]);
                            $updated++;
                        }
                    }catch (\Exception $e){
                        $this->log->error('Inventory level push failed chunked group: '.$chunkGroup.': '.$e->getMessage());
                    }
                }
            }catch (\Exception $e){
                $this->log->error('Import inventory_level chunked group: '.$chunkGroup.', error: '.$e->getMessage());
            }
            $this->log->info('Import inventory_level chunked group: '.$chunkGroup.', updated: '.$updated);
        },['fields'=>'id,variants']);
    }
}
