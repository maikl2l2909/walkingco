<?php

namespace App\Console\Commands;

use App\Models\ShopifyStore;
use App\Models\Variant;
use App\Services\Logger\Logger;
use App\Services\Logger\Shopify as ShopifyAlias;
use Els\Shopify\Api;
use Exception;
use Illuminate\Console\Command;

class InventoryLevelsPush extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'inventory-levels:push {--domain=} {--api-number=} {--threads-number=} {--thread=} {--reset}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Push not matching inventory levels to shopify store';
    /** @var Logger */
    private $log;
    /** @var Api */
    private $api;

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
     *
     * @return mixed
     * @throws Exception
     */
    public function handle(Api $api, Logger $log)
    {
        $this->api = $api;
        $this->log = $log;
        /** @var ShopifyStore $store */
        $store = ShopifyStore::getByShopifyDomain($this->option('domain'));

        if ( ! $store) {
            $this->showError('Store not found');

            return;
        }

        $thread = is_numeric($this->option('thread')) ? $this->option('thread') - 1 : $this->option('thread');
        $threadsNumber = $this->option('threads-number');

        if (empty($threadsNumber) || $thread === null) {
            $this->showError('threads-number and thread options are required. Command aborted.');

            return;
        }

        if ($thread < 0 || $thread > $threadsNumber) {
            $this->showError('thread options should be in range from 1 to --threads-number. Command aborted.');

            return;
        }

        $apiNumber = $this->option('api-number');
        $flag = $this->option('reset');
        $this->api->setCredentials($store->myshopify_domain, $store->getToken($apiNumber));
        $this->api->eachPage('products',function ($products)
        use ($store, &$chunkGroup, $thread, $threadsNumber, $flag) {
            $updated = 0;
            $chunkGroup++;
            try{
                $variantQuantities = [];
                foreach ($products as $product){
                    if ($product->id % $threadsNumber !== $thread) {
                        continue;
                    }
                    foreach ($product->variants as $variant){
                        $variantQuantities[(string)$variant->id] = [
                            'id'                 => $variant->id,
                            'sku'                => $variant->sku,
                            'inventory_quantity' => $variant->inventory_quantity,
                            'inventory_item_id'  => $variant->inventory_item_id,
                        ];
                    }
                }
                $vids = array_map(function($i){
                    return $i['id'];
                },$variantQuantities);
                $items = Variant::getWithQuantityByShopifyVariantIds($vids, $store->id, $store->getCompanyId());
                $idsForUpdate = [];
                /** @var Variant $item */
                foreach ($items as $item){
                    try{
                        if (empty($variantQuantities[(string)$item->shopify_variant_id])) {
                            throw new \Exception('Variant '.$item->sku.' not found on Shopify');
                        }
                        $shopifyVariant = $variantQuantities[(string)$item->shopify_variant_id];
                        if ($shopifyVariant['sku'] !== $item->sku || $shopifyVariant['inventory_item_id'] != $item->inventory_item_id) {
                            throw new \Exception('Mapping mismatch (sku or inventory item ID)');
                        }

                        if ($item->isVirtual()) {
                            $item->qty = 1000 * $store->warehouses()->count();
                        }
                        if (($shopifyVariant['inventory_quantity'] !== $item->qty
                                || $flag)
                            /* && !($shopifyVariant['inventory_quantity'] === 0 && $availableQty === 1) */ ) {
                            $idsForUpdate[] = $item->shopify_variant_id;
                            $updated++;
                        }
                    }catch (\Exception $e){
                        $this->log->error('Inventory level push failed chunked group: '.$chunkGroup.', id: '.$item->shopify_variant_id.', error:'.$e->getMessage());
                    }
                }
                if(!empty($idsForUpdate)){
                    $qtuByWarehouses = Variant::getWarehouseQuatityByShopifyVariantIds($idsForUpdate, $store->id, $store->getCompanyId());
                    if(!empty($qtuByWarehouses))
                        $this->updateInventoryLevels($qtuByWarehouses);
                }

                $this->log->info('Import inventory_level chunked group: '.$chunkGroup.', updated: '.$updated);
            }catch (\Exception $e){
                $this->log->error('Import inventory_level chunked group: '.$chunkGroup.', error: '.$e->getMessage());
            }
        },['fields'=>'id,variants']);
    }

    private function showError($message)
    {
        $this->error(str_repeat(' ', strlen($message)));
        $this->error($message);
        $this->error(str_repeat(' ', strlen($message)));
        $this->log->error($message);
    }

    private function updateInventoryLevels($items)
    {
        foreach ($items as $item){
            try {
                if ($item->isVirtual()) $item->warehouse_qty = 1000;

                echo json_encode([
                    'location_id'       => $item->shopify_location_id,
                    'inventory_item_id' => (int)$item->inventory_item_id,
                    'available'         => $item->warehouse_qty,
                ]).PHP_EOL;

//                $this->api->post('inventory_levels/set', [
//                    'location_id'       => $item->shopify_location_id,
//                    'inventory_item_id' => (int)$item->inventory_item_id,
//                    'available'         => $item->warehouse_qty,
//                ]);
            } catch (\Exception $e){
                $this->log->error('Inventory level push failed item: '.json_encode($item));
            }
        }
    }
}
