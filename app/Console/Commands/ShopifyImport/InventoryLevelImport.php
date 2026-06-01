<?php

namespace App\Console\Commands\ShopifyImport;

use App\Models\ShopifyStore;
use App\Models\Variant;
use App\Services\Logger\Shopify;
use Els\Shopify\Api;
use Illuminate\Console\Command;

class InventoryLevelImport extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'inventory-level:import {domain} {companyId} {locationId}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import inventory level to shopify store';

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
     * @return mixed
     */
    public function handle(Api $api, Shopify $log)
    {
        return $this->error('Outdated');
        $companyId  = $this->argument('companyId');
        $locationId = $this->argument('locationId');
        $store = ShopifyStore::where('myshopify_domain',$this->argument('domain'))->first();

        if ($store) {
            $api->setCredentials($store->myshopify_domain, $store->getToken());

            $chunkGroup = 1;
            Variant::getChunkedInventoryItemIds($store->id, $companyId,
                function ($data) use ($api, &$chunkGroup, $locationId, $log) {
                    $updated = 0;
                    $chunkGroup++;
                    foreach ($data as $item) {
                        try {
                            if ($item->quantity > 0) {
                                $api->post('inventory_levels/set', [
                                    'location_id'       => (int)$locationId,
                                    'inventory_item_id' => (int)$item->inventory_item_id,
                                    'available'         => $item->quantity,
                                ]);

                                $updated++;
                            }
                        } catch (\Exception $exception) {
                            $log->error('Import inventory_level failed.', [
                                'Error Message' => $exception->getMessage()
                            ]);
                        }
                    }
                    $log->info('Import inventory_level chunked group: '.$chunkGroup.', updated: '.$updated);
                });
        }
    }
}
