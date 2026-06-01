<?php

namespace App\Console\Commands\ShopifyImport;

use App\Models\ShopifyStore;
use App\Models\Variant;
use Els\Shopify\Api;
use Illuminate\Console\Command;
use App\Services\Logger\Shopify as Logger;

class TaxCodeUpdate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tax-code:update {--domain=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update tax_code for variants';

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

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        $domain = $this->option('domain');
        if ($domain) {
            $shops = ShopifyStore::where('myshopify_domain', $domain)->get();
        } else {
            $shops = ShopifyStore::getAllEnabled();
        }

        foreach ($shops as $shop) {
            $this->api->setCredentials($shop->myshopify_domain, $shop->getToken());
            $this->api->eachPage('products', function ($products) {
                foreach ($products as $product) {
                    $skus     = array_map(function ($variant) {
                        return $variant->sku;
                    }, $product->variants);
                    $variants = Variant::from('products as p')
                        ->select('p.id', 'd.ava_tax_code as tax_code', 'sku')
                        ->join('departments as d', function ($join) {
                            $join->on('d.company_id', '=', 'p.company_id');
                            $join->on('d.division_id', '=', 'p.division_id');
                            $join->on('d.department_id', '=', 'p.department_id');
                        })
                        ->whereIn('sku', $skus)
                        ->get()
                        ->toArray();
                    foreach ($product->variants as $shopifyVariant) {
                        foreach ($variants as $variant) {
                            try {
                                if ($variant['sku'] === $shopifyVariant->sku
                                    && $variant['tax_code'] !== $shopifyVariant->tax_code) {
                                    $this->api->put('variants/'.$shopifyVariant->id, [
                                        'variant' => [
                                            'id'       => $shopifyVariant->id,
                                            'tax_code' => $variant['tax_code'],
                                        ],
                                    ]);
                                }
                            } catch (\Exception $exception) {
                                $this->log->error('Import barcode to store failed.', [
                                    'Shopify variant ID' => $shopifyVariant->id,
                                    'Error message'      => $exception->getMessage(),
                                ]);
                            }
                        }
                    }
                }
            }, ['fields' => 'id,variants']);
        }
    }
}
