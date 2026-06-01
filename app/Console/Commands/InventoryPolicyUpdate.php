<?php

namespace App\Console\Commands;

use App\Models\ShopifyStore;
use App\Models\Variant;
use Els\Shopify\Api;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class InventoryPolicyUpdate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'variants:policy-update {--domain=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'If the wac code = 6, set the variant to continue selling when out of stock = yes, otherwise = no.';

    private const IP_DENY = 'deny';
    private const IP_CONTINUE = 'continue';
    /** @var Api */
    private $api;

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
     * @throws \Exception
     */
    public function handle(Api $api)
    {
        $this->info('Updating inventory policy is started');

        if (empty($this->option('domain'))) {
            $this->info('Domain are mandatory options');

            return;
        }

        $this->api = $api;
        /** @var ShopifyStore $shop */
        $shop = ShopifyStore::getByShopifyDomain($this->option('domain'));
        $this->api->setCredentials($shop->getShopifyDomain(), $shop->getToken());

        $this->api->eachPage('products', function ($products) use ($shop) {
            $skus = $this->getSkus($products);
            $localVariants = $this->getVariantsBySkus($skus, $shop->getCompanyId());

            foreach ($products as $shopifyProduct) {
                try {
                    $productDifference['id'] = $shopifyProduct->id;
                    $variants = $this->getUpdatedVariants($shopifyProduct->variants, $localVariants);
                    if (!empty($variants)) {
                        $productDifference['variants'] = $variants;
                        $this->api->put('products/'.$shopifyProduct->id, [
                            'product' => $productDifference,
                        ]);
                    }
                } catch (\Exception $exception) {
                    Log::error($exception->getMessage());
                }
            }
        }, ['fields'=>'id,variants','since_id'=>0]);

        $this->info('Updating inventory policy is finished');
    }

    /**
     * @param $skus
     * @param $companyId
     *
     * @return array
     */
    private function getVariantsBySkus($skus, $companyId)
    {
        $variants = Variant::query()
            ->where('company_id', $companyId)
            ->whereIn('sku', $skus)
            ->get();

        $localVariants = [];
        foreach ($variants as $variant) {
            $localVariants[$variant->sku] = $variant;
        }

        return $localVariants;
    }

    /**
     * @param $products
     *
     * @return array
     */
    private function getSkus($products)
    {
        $skus = [];
        foreach ($products as $product) {
            foreach ($product->variants as $shopifyVariant) {
                $skus[] = $shopifyVariant->sku;
            }
        }

        return $skus;
    }

    /**
     * @param $shopifyVariants
     * @param $localVariants
     *
     * @return array
     */
    private function getUpdatedVariants($shopifyVariants, $localVariants)
    {
        $wacCodeForContinueSelling = 6;
        $variants = [];
        foreach ($shopifyVariants as $shopifyVariant) {
            $variant = ['id' => $shopifyVariant->id];
            $localVariant = $localVariants[$shopifyVariant->sku] ?? null;
            if ($localVariant) {
                if ($shopifyVariant->inventory_policy !== self::IP_CONTINUE
                    && $localVariant->wac_code === $wacCodeForContinueSelling) {
                    $variant['inventory_policy'] = self::IP_CONTINUE;
                } else {
                    if ($shopifyVariant->inventory_policy !== self::IP_DENY
                        && $localVariant->wac_code !== $wacCodeForContinueSelling) {
                        $variant['inventory_policy'] = self::IP_DENY;
                    }
                }
            }

            $variants[] = $variant;
        }

        $isPolicyUpdated = false;
        foreach ($variants as $variant) {
            if (key_exists('inventory_policy', $variant)) {
                $isPolicyUpdated = true;
                break;
            }
        }

        if ( ! $isPolicyUpdated) {
            $variants = [];
        }

        return $variants;
    }
}
