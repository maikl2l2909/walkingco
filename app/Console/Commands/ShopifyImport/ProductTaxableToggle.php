<?php

namespace App\Console\Commands\ShopifyImport;

use App\Models\ShopifyStore;
use App\Services\Logger\Taxable;
use App\Services\Shopify;
use Els\Shopify\Api;
use Illuminate\Console\Command;

class ProductTaxableToggle extends Command {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'products:toggle-taxable {--threads-number=1} {--token-number=1} {--enable} {--domain=} {--all} {--exclude-tag=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Toggle taxable field for variants.';

    private $logger;
    private $api;

    /**
     * Create a new command instance.
     *
     * @param Api     $api
     * @param Taxable $logger
     */
    public function __construct(Api $api, Taxable $logger)
    {
        parent::__construct();
        $this->api    = $api;
        $this->logger = $logger;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Updating of taxable field is started');

        $state       = $this->option('enable');
        $tokenNumber = (int)$this->option('token-number');
        $threadsNumber = $this->option('threads-number');
        $all = $this->option('all');
        $excludeTag = $this->option('exclude-tag');
            /** @var ShopifyStore $store */
        $store = ShopifyStore::getByShopifyDomain($this->option('domain'));
        $this->api->setCredentials($this->option('domain'), $store->getToken($tokenNumber));

        $batch           = 0;
        $this->api->eachPage('products', function ($products) use ($state, $tokenNumber, $threadsNumber, &$batch, $all, $excludeTag) {
            $updatedVariants = 0;
            $batch++;
            foreach ($products as $product) {
                if(!empty($excludeTag) && !empty($product->tags) && strpos($product->tags, $excludeTag) !== false)
                    continue;

                $rest = ($product->id % $threadsNumber) + 1;
                if ($rest === $tokenNumber) {
                    foreach ($product->variants as $shopifyVariant) {
                        try {
                            if($shopifyVariant->sku === 'gift_card')
                                continue;

                            if(strpos($shopifyVariant->sku, 'ROUTEINS') === 0)
                                continue;

                            if ( ! $state && $shopifyVariant->taxable !== $state) {
                                if ( $all || empty($shopifyVariant->compare_at_price) ||
                                    $shopifyVariant->price >= $shopifyVariant->compare_at_price) {

                                    $variant = $this->api->put("variants/{$shopifyVariant->id}", [
                                        'variant' => [
                                            'id'      => $shopifyVariant->id,
                                            'taxable' => $state,
                                        ],
                                    ]);

                                    if ( ! empty($variant->id)) {
                                        $updatedVariants++;
                                    }
                                }
                            } else {
                                if ($shopifyVariant->taxable !== $state) {
                                    $variant = $this->api->put("variants/{$shopifyVariant->id}", [
                                        'variant' => [
                                            'id'      => $shopifyVariant->id,
                                            'taxable' => $state,
                                        ],
                                    ]);

                                    if ( ! empty($variant->id)) {
                                        $updatedVariants++;
                                    }
                                }
                            }
                        } catch (\Exception $exception) {
                            $this->logger->error('Updating of taxable field failed', [
                                'Product_id'    => $product->id,
                                'Variant_id'    => $shopifyVariant->id,
                                'Error message' => $exception->getMessage(),
                            ]);
                        }
                    }
                }
            }
            $this->logger->info('Variants tax updated.', [
                'Thread'                   => $tokenNumber,
                'Batch'                   => $batch,
                'Updated variants amount' => $updatedVariants,
            ]);
        }, ['fields' => 'id,variants,tags']);

        $this->info('Updating of taxable field is finished');
    }
}
