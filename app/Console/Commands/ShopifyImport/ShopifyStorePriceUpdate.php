<?php

namespace App\Console\Commands\ShopifyImport;

use App\Services\Logger\Shopify;
use Illuminate\Config\Repository;
use Illuminate\Console\Command;
use Els\Shopify\Api;
use App\Services\Csv;
use App\Models\ShopifyStore;

class ShopifyStorePriceUpdate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'shopify-store-price:update {--domain=} {--file=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Shopify products price update  according to the data in the .scv file';

    private $api;
    private $log;

    /**
     * Create a new command instance.
     *
     * @param Api     $api
     * @param Shopify $log
     *
     * @return void
     */
    public function __construct(Api $api, Shopify $log)
    {
        parent::__construct();
        $this->api = $api;
        $this->log = $log;
    }

    /**
     * Execute the console command.
     *
     * @param Csv        $csv
     * @param Repository $config
     *
     * @return mixed
     */
    public function handle(Csv $csv, Repository $config)
    {
        $this->log->info('Shopify products price update has started');
        $shop = ShopifyStore::getByShopifyDomain($this->option('domain'));

        $this->api->setCredentials($shop->myshopify_domain, $shop->getToken());
        $variants = [];
        $this->api->eachPage('products',
            function ($products) use ($shop, &$variants) {
                foreach ($products as $product) {
                    try {
                        foreach ($product->variants as $variant) {
                            $variants[$variant->sku] = [
                                'id'               => $variant->id,
                                'price'            => $variant->price,
                                'compare_at_price' => $variant->compare_at_price,
                            ];
                        }
                    } catch (\Exception $exception) {
                        $this->log->error('Shopify products price update failed. '
                            .$exception->getMessage());
                    }
                }
            }, ['id', 'variants']);


        $uploadPath = $config->get('app.inventory_upload_path');
        $fileName = $this->option('file');
        $path = $uploadPath.DIRECTORY_SEPARATOR.$fileName;
        $csv->initReader($path);
        $numberOfUpdated = 0;
        $csv->read(function ($rows) use (&$numberOfUpdated, $variants) {
            foreach ($rows->getRecords() as $item) {
                if(isset($variants[$item['sku']])
                    && ($variants[$item['sku']]['price'] !== $item['current_price']
                    || $variants[$item['sku']]['compare_at_price'] !== $item['original_price'])
                ) {
                    try {
                        $this->api->put(
                            'variants/'.$variants[$item['sku']]['id'],
                            ['variant' => ['price' => $item['current_price'], 'compare_at_price' => $item['original_price']]]
                        );
                        $numberOfUpdated++;
                    } catch (\Exception $exception) {
                        $this->log->error('Shopify product price update failed. Variant_id: '.$variants[$item['sku']]['id'].', error message: '
                            .$exception->getMessage());
                    }

                }
            }
        });

        $this->log->info('Shopify products price update has finished. Updated '.$numberOfUpdated.' product(s).');
    }
}
