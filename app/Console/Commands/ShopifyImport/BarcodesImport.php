<?php

namespace App\Console\Commands\ShopifyImport;

use App\Models\ShopifyStore;
use App\Models\Variant;
use Els\Shopify\Api;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class BarcodesImport extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'barcodes:import {domain}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import barcodes into Abeo and Footsmart';
    /** @var Api */
    private $api;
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
     * @param Api $api
     *
     * @return mixed
     */
    public function handle(Api $api)
    {
        $this->api = $api;
        $this->store = ShopifyStore::where('myshopify_domain', $this->argument('domain'))->first();
        $this->api->setCredentials($this->store->myshopify_domain, $this->store->getToken());
        $page = 1;
        $this->api->eachPage('products', function ($products) use (&$page) {
            $updated = 0;
            $page++;
            foreach ($products as $product) {
                foreach ($product->variants as $shopifyVariant) {
                    try {
                        if (strpos($shopifyVariant->barcode, '00') !== 0) {
                            $variant = Variant::select('id', 'gtin as barcode')
                                ->where('sku', $shopifyVariant->sku)
                                ->when($this->store->getCompanyId(), function($query) {
                                    $query->where('company_id', $this->store->getCompanyId());
                                })
                                ->first();

                            if ( ! empty($variant)) {
                                $barcode = Str::removeFirstSymbols($variant->barcode, 0, 2);
                                if ($barcode !== $shopifyVariant->barcode) {
                                    $api->put('variants/'.$shopifyVariant->id, [
                                        'variant' => [
                                            'id'      => $shopifyVariant->id,
                                            'barcode' => $barcode,
                                        ],
                                    ]);
                                    $updated++;
                                }
                            }
                        }
                    } catch (\Exception $exception) {
                        Log::error('Import barcodes. Shopify variant: '
                            . $shopifyVariant->id . '; ' .$exception->getMessage());
                    }
                }
            }
            Log::info('Import barcodes page: '.$page.', updated: '.$updated);
        }, ['fields' => 'id,variants']);
    }
}
