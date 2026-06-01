<?php

namespace App\Console\Commands\Seeds;

use App\Models\ShopifyStore;
use App\Models\StoreProduct;
use App\Services\Logger\Products as Logger;
use Els\Shopify\Api;
use Illuminate\Console\Command;

class ProductsHandleDuplicate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'products:handle-duplicate {--domain=} {--ids=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Handle product duplicates.';

    /** @var ShopifyStore $store */
    private $store;

    private $variants;

    private $data = [];

    /** @var Api $shopify */
    private $shopify;

    /** @var Logger $log */
    private $log;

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
        $this->info('Handling of duplicates is started');

        try {
            $this->log = $log;
            $this->shopify = $shopify;

            $this->store = ShopifyStore::getByShopifyDomain($this->option('domain'));
            $this->shopify->setCredentials($this->store->getShopifyDomain(), $this->store->getToken());

            $this->shopify->eachPage('products', $this->fetchProducts(), ['fields' => 'id,title,variants']);
            $this->handleDuplicates();
        } catch (\Exception $exception) {
            $this->log->error($exception->getMessage());
        }

        $this->info('Handling of duplicates is finished');
    }

    private function fetchProducts()
    {
        return function ($products) {
            foreach ($products as $product) {
                if ($this->option('ids') && strpos($this->option('ids'), $product->id) === false) {
                    continue;
                }

                if ($this->isProductCopy($product)) {
                    continue;
                }

                foreach ($product->variants as $variant) {
                    if (!key_exists($variant->sku, $this->data)) {
                        $this->data[$variant->sku] = [];
                    }
                    $this->data[$variant->sku][] = [
                        'pid' => $product->id,
                        'vid' => $variant->id,
                        'sku' => $variant->sku,
                        'multiColor' => $this->productHasMultipleColor($product)
                    ];
                }
            }
        };
    }

    private function isProductCopy($product)
    {
        return stripos($product->title, 'copy') !== false;
    }

    private function productHasMultipleColor($product)
    {
        $colors = $this->getColorsForProduct($product);

        return count($colors) > 1;
    }

    private function getColorsForProduct($product) : array
    {
        $colors = [];
        foreach ($product->variants as $variant) {
            $color = substr($variant->sku, 13, 3);
            if (!in_array($color, $colors)) {
                $colors[] = $color;
            }
        }

        return $colors;
    }

    private function handleDuplicates()
    {
        $variants = [];
        foreach ($this->data as $skuGroup) {
            if (count($skuGroup) > 1) {
                foreach ($skuGroup as $item) {
                    if ($item['multiColor']) {
                        $variants[] = $item;
                    }
                }
            }
        }
        var_dump($variants);
        foreach ($variants as $variant) {
            try {
                $this->updateVariant($variant);
            } catch (\Exception $exception) {
                $this->log->error('Update variant sku failed', [
                    'sku' => $variant['sku'],
                    'error' => $exception->getMessage(),
                ]);
            }
        }
    }

    private function updateVariant($variant) {
        $this->shopify->put("/variants/{$variant['vid']}", [
            'variant' => [
                'id' => $variant['vid'],
                'sku' => $variant['sku'] . '-L',
            ],
        ]);
    }
}
