<?php

namespace App\Console\Commands;

use App\Models\ShopifyStore;
use App\Models\Variant;
use DateTime;
use Els\Shopify\Api;
use Illuminate\Console\Command;
use App\Services\Logger\Shopify as Logger;
use Illuminate\Support\Str;

class VariantPricesUpdate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'variants:update-prices {--period=24} {--domain=} {--costOnly} {--priceOnly}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update variant prices and inventory item cost.';

    private $api;
    private $log;

    /**
     * Create a new command instance.
     *
     * @param Api    $api
     * @param Logger $log
     */
    public function __construct(Api $api, Logger $log)
    {
        parent::__construct();
        $this->api = $api;
        $this->log = $log;
    }

    public function handle()
    {
        $limit = 250;
        $domain = $this->option('domain');
        if ($domain) {
            $shops = ShopifyStore::where('myshopify_domain', $domain)->get();
        } else {
            $shops = ShopifyStore::getAllEnabled();
        }

        if ($this->option('period') !== 'all') {
            $date = new DateTime();
            $changedAfter = $date->modify("-{$this->option('period')} hours")->format(('Y-m-d H:i:s'));
        } else {
            $changedAfter = null;
        }


        foreach ($shops as $shop) {
            $this->api->setCredentials($shop->myshopify_domain, $shop->getToken());

            if (empty($this->option('costOnly'))) {
                Variant::getChunkedShopifyVariantPrice($shop->id, $changedAfter, $limit, function ($variants) {
                    foreach ($variants as $variant) {
                        try {
                            $price = abs(floatval($variant->current_price) - floatval($variant->original_price)) < 0.0001
                                ? $variant->original_price
                                : $variant->current_price;
                            $compareAtPrice = floatval($variant->current_price) < floatval($variant->original_price)
                                ? $variant->original_price
                                : null;

                            $this->api->put('variants/'.$variant->shopify_variant_id, [
                                'variant' => [
                                    'id' => $variant->shopify_variant_id,
                                    'price' => $price,
                                    'compare_at_price' => $compareAtPrice,
                                    'barcode' => Str::removeFirstSymbols($variant->barcode, 0, 2),
                                    'tax_code' => $variant->tax_code,
                                ],
                            ]);
                        } catch (\Exception $e) {
                            $this->log->error('Variant price update failed.', [
                                'Shopify variant ID' => $variant->shopify_variant_id,
                                'Error message' => $e->getMessage(),
                            ]);
                        }
                    }
                });
            }

            if (empty($this->option('priceOnly'))) {
                Variant::getChunkedInventoryItemCost($shop->id, $changedAfter, $limit,
                    function ($items) {
                        foreach ($items as $inventory) {
                            try {
                                $this->api->put('inventory_items/'.$inventory->inventory_item_id, [
                                    'inventory_item' => [
                                        'id' => $inventory->inventory_item_id,
                                        'cost' => $inventory->last_valued_cost,
                                    ],
                                ]);
                            } catch (\Exception $exception) {
                                $this->log->error('Inventory item cost update failed.', [
                                    'Item ID' => $inventory->inventory_item_id,
                                    'Error message' => $exception->getMessage(),
                                ]);
                            }
                        }
                    });
            }

        }
    }
}
