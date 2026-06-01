<?php

namespace App\Console\Commands\Seeds;

use App\Models\ShopifyStore;
use App\Services\Logger\Products as Logger;
use Els\Shopify\Api;
use Illuminate\Console\Command;

class ProductTagsFix extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'product-tags:fix {--domain=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fix wrong spelling tags (mens -> men\'s, womens -> women\'s';
    /** @var Api */
    private $api;
    /** @var Logger */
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
     * @param Api    $api
     * @param Logger $log
     *
     */
    public function handle(Api $api, Logger $log)
    {
        $this->info('Fixing of product tags is started');

        $this->api = $api;
        $this->log = $log;

        try {
            $this->initApi();
            $api->eachPage('products', $this->handleProducts(), ['fields' => 'id,title,tags']);
        } catch (\Exception $exception) {
            $this->log->error($exception->getMessage());
        }

        $this->info('Fixing of product tags is finished');
    }

    private function handleProducts()
    {
        return function($shopifyProducts) {
            foreach ($shopifyProducts as $shopifyProduct) {
                try {
                    $tags = $this->fixTags($shopifyProduct->tags);

                    if ($tags !== $shopifyProduct->tags) {
                        $this->updateProductTags($shopifyProduct->id, $tags);
                    }
                } catch (\Exception $exception) {
                	$this->log->error($exception->getMessage());
                }
            }
        };
    }

    private function fixTags($tags)
    {
        $tagsArr = explode(',', $tags);
        foreach ($tagsArr as &$tag) {
            if (trim(strtolower($tag)) === 'gender_mens') {
                $tag = "gender_men's";
                continue;
            }

            if (trim(strtolower($tag)) === 'gender_womens') {
                $tag = "gender_women's";
            }
        }

        return implode(',', $tagsArr);
    }

    /**
     * @throws \Exception
     */
    private function initApi() : void
    {
        /** @var ShopifyStore $store */
        $store = ShopifyStore::getByShopifyDomain($this->option('domain'));
        $this->api->setCredentials($store->getShopifyDomain(), $store->getToken());
    }

    private function updateProductTags($id, string $tags)
    {
        $this->api->put("products/{$id}", [
            'product' => [
                'id' => $id,
                'tags' => $tags,
            ],
        ]);
    }
}
