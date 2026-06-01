<?php

namespace App\Console\Commands\InventoryLevels;

use App\Models\ShopifyStore;
use App\Models\Variant;
use App\Services\Logger\Logger;
use App\Services\Logger\Shopify as ShopifyAlias;
use Els\Shopify\Api;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;

class InventoryLevelsPushRetail extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'inventory-levels:push-retail {--domain=} {--api-number=} {--threads-number=} {--thread=}';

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
    private $thread;
    private $threadsNumber;
    /** @var ShopifyStore $store */
    private $store;
    private $chunkGroup;
    private $updated;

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
        $this->chunkGroup = 0;

        $this->store = ShopifyStore::getByShopifyDomain($this->option('domain'));

        $this->thread = is_numeric($this->option('thread')) ? $this->option('thread') - 1 : $this->option('thread');
        $this->threadsNumber = $this->option('threads-number');

        if (empty($this->threadsNumber) || $this->thread === null) {
            $this->showError('threads-number and thread options are required. Command aborted.');

            return;
        }

        if ($this->thread < 0 || $this->thread > $this->threadsNumber) {
            $this->showError('thread options should be in range from 1 to --threads-number. Command aborted.');

            return;
        }

        $this->api->setCredentials(
            $this->store->getShopifyDomain(),
            $this->store->getToken($this->option('api-number'))
        );
        $this->api->eachPage('products',
            $this->handleProducts(),
            ['fields' => 'id,variants']);
    }

    private function showError($message)
    {
        $this->error(str_repeat(' ', strlen($message)));
        $this->error($message);
        $this->error(str_repeat(' ', strlen($message)));
        $this->log->error($message);
    }

    private function handleProducts() : \Closure
    {
        return function ($products) {
            $this->updated = 0;
            $this->chunkGroup++;
            try {
                $variantQuantities = collect($this->getVariantQuantities($products));
                /** @var Collection $variants */
                $variants = Variant::getPosQtyByShopifyVariantIds(
                    $variantQuantities->pluck('id')->toArray(),
                    $this->store->getId(),
                    $this->store->getCompanyId()
                );

                $chunkedVariants = $variants->chunk(50);
                /** @var Collection $chunk */
                foreach ($chunkedVariants as $chunk) {
                    $inventoryItemIds = $chunk->pluck('inventory_item_id');
                    $inventoryLevels = collect($this->api->get('inventory_levels', [
                        'location_id' => $this->store->getPosLocation(),
                        'inventory_item_ids' => $inventoryItemIds->join(','),
                        'limit' => 250
                    ]))->reject(function($item) {
                        return $item->location_id !== $this->store->getPosLocation();
                    });

                    $this->log->info('Inv levels count: '. $inventoryLevels->count());

                    $inventoryItemIds = $inventoryLevels->pluck('inventory_item_id')->toArray();
                    /** @var \Illuminate\Support\Collection $shopifyVariants */
                    $shopifyVariants = $variantQuantities->reject(function($variant) use ($inventoryItemIds) {
                        return !in_array($variant['inventory_item_id'], $inventoryItemIds);
                    });

                    $variantsQty = $shopifyVariants->toArray();
                    foreach ($inventoryLevels as $inventoryLevel) {
                        $shopifyVariant = $shopifyVariants->firstWhere('inventory_item_id', $inventoryLevel->inventory_item_id);
                        if ($shopifyVariant) {
                            $variantsQty[$shopifyVariant['id']]['inventory_quantity'] = $inventoryLevel->available;
                        }
                    }

                    $variants = collect($chunk)->reject(function($item) use ($inventoryItemIds) {
                        return !in_array($item->inventory_item_id, $inventoryItemIds);
                    });

                    $this->updateInventoryLevels($variants, $variantsQty);
                }
                $this->log->info('Import inventory_level chunked group: '.$this->chunkGroup.', updated: '.$this->updated);
            } catch (\Exception $e) {
                $this->log->error('Inventory_level push failed', [
                    'error' => $e->getMessage()
                ]);
            }

        };
    }

    private function updateInventoryLevels($variants, $variantQuantities)
    {
        /** @var Variant $variant */
        foreach ($variants as $variant) {
            try {
                if (empty($variantQuantities[(string)$variant->shopify_variant_id])) {
                    throw new \Exception('Variant '.$variant->shopify_variant_id.' not found on Shopify');
                }
                $shopifyVariant = $variantQuantities[(string)$variant->shopify_variant_id];
                if ($shopifyVariant['sku'] !== $variant->sku || $shopifyVariant['inventory_item_id'] != $variant->inventory_item_id) {
                    throw new \Exception('Mapping mismatch (sku or inventory item ID)');
                }

                $availableQty = $variant->pos_qty;
                $virtualProductWacCode = 6;
                $virtualProductExportFlag = 20;
                if ($variant->getCompanyId() === '02' &&
                    $variant->getExportFlag() === $virtualProductExportFlag &&
                    $variant->getWacCode() === $virtualProductWacCode) {
                    $availableQty = 1000;
                    $variant->pos_qty = 1000;
                }

                if ($shopifyVariant['inventory_quantity'] !== $availableQty) {
                    $this->api->post('inventory_levels/set', [
                        'location_id' => $this->store->getPosLocation(),
                        'inventory_item_id' => (int)$variant->inventory_item_id,
                        'available' => $availableQty,
                    ]);
                    $this->updated++;
                }
            } catch (\Exception $e) {
                $this->log->error('Inventory level push failed', [
                    'shopify_variant_id' => $variant->shopify_variant_id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    private function getVariantQuantities($products)
    {
        $variantQuantities = [];
        foreach ($products as $product) {
            if ($product->id % $this->threadsNumber !== $this->thread) {
                continue;
            }
            foreach ($product->variants as $variant) {
                $variantQuantities[(string)$variant->id] = [
                    'id' => $variant->id,
                    'sku' => $variant->sku,
                    'inventory_item_id' => $variant->inventory_item_id,
                ];
            }
        }

        return $variantQuantities;
    }
}
