<?php

namespace App\Console\Commands\Seeds;

use App\Models\ShopifyStore;
use Els\Shopify\Api;
use Illuminate\Console\Command;
use App\Services\Logger\GtinRemoveLeadingZeros as Logger;
use Illuminate\Support\Str;

class GtinRemoveLeadingZeros extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'variants:gtin-remove-leading-zeros {--domain=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Variants gtin remove leading zeros';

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
        $domain = $this->option('domain');
        if ($domain) {
            $shops = ShopifyStore::where('myshopify_domain', $domain)->get();
        } else {
            $shops = ShopifyStore::getAllEnabled();
        }
        foreach ($shops as $shop) {
            try {
                $this->api->setCredentials($shop->myshopify_domain, $shop->getToken());
                $this->api->eachPage('products', $this->handleProducts(), [
                    'fields' => 'id,variants',
                    'limit' => 250,
                ]);
            } catch (\Exception $e) {
                $this->log->error($e->getMessage());
            }

        }
    }

    private function handleProducts()
    {
        return function ($shopifyProducts) {
            foreach ($shopifyProducts as $shopifyProduct) {
                foreach ($shopifyProduct->variants as $variant) {
                    try {
                        if ($variant->barcode && strlen($variant->barcode) == 14 && strpos($variant->barcode, '00') === 0) {
                            $this->api->put('variants/' . $variant->id, [
                                'variant' => [
                                    'barcode' => Str::removeFirstSymbols($variant->barcode, 0, 2)
                                ]
                            ]);
                            //echo $variant->sku.' - '.Str::removeFirstSymbols($variant->barcode, 0, 2).PHP_EOL;
                            $this->log->info('Updated variant sku: ' . $variant->sku);
                        }
                    } catch (\Exception $e) {
                        $this->log->error("Product variant sku: $variant->sku. Error: " . $e->getMessage());
                    }
                }
            }
        };
    }
}
