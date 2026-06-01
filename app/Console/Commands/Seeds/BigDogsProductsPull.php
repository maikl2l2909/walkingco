<?php

namespace App\Console\Commands\Seeds;

use App\Models\Image;
use App\Models\Product;
use App\Models\ShopifyStore;
use App\Models\StoreProduct;
use App\Models\StoreVariant;
use App\Models\Tag;
use App\Models\TagGroup;
use App\Models\Variant;
use Carbon\Carbon;
use Els\Shopify\Api;
use App\Services\Logger\BigDogsPull as Logger;
use Illuminate\Console\Command;
use Illuminate\Contracts\Filesystem\Factory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class BigDogsProductsPull extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'shopify:pull-products {--domain=} {--shopify_product_id=} {--limit=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Pull products from Big Dogs Store into store_products and store_variants.';

    /** @var ShopifyStore $shop */
    private $shop;
    /** @var Logger $log */
    private $log;

    private $skuLength = 20;
    /** @var Api $api */
    private $api;
    /** @var Factory $storage */
    private $storage;

    private $missedProducts = [
        1683678822455,
        1683678822455,
        4467775635511,
        4467773997111,
        1683687112759,
        1683693273143,
        1683820576823,
        1683692388407,
        1683691503671,
        1683662176311,
        1683738001463,
        1683674103863,
        4467774554167,
        1683663093815,
        1683681050679,
        1683671613495,
        1683668303927,
        1683682754615,
        1683680886839,
        1683777814583,
        1683727482935,
        4551664042039,
        4551667089463,
        1683682426935,
        1683776471095,
        1683704217655,
        1683818938423,
        1683799867447,
        1683799572535,
        1683799900215,
        1683795181623,
        4365265731639,
        1683807207479,
        1683669450807,
        1683807273015,
        1683789643831,
        1683789676599,
        1683799638071,
        1683762905143,
        1683799670839,
        1683795214391,
        1683763724343,
        1683776405559,
        1683682132023,
        1683769720887,
        1683776372791,
        1683784138807,
        1683784007735,
        1683784269879,
        1683783974967,
        1683784302647,
        1683698188343,
    ];
    private $missedClsvenstyclr = [
        1102999993928001,
        1102999993919245,
        1102999993919626,
        1101999993904100,
        1120999993935001,
        1102999991931418,
        1102999993928001,
        1102999993919245,
        1102999993919626,
        1101999993904100,
        1120999993935001,
        1102999991931418,
        1102999993903418,
        1706999992020700,
        1101999990931100,
        1701999999469541,
        1701999999470222,
        1706999992021001,
        1102999993925001,
        1120999993939245,
        1102999993934881,
        1401999994537001,
        1401999994537026,
        1401999994537418,
        1301999995749001,
        1301999995749201,
        4301999995749009,
        4301999995749625,
        1301999995749418,
        1301999995749315,
        1101999993905100,
        6110999997063100,
        1101999993906100,
        1120999993940610,
        1601999998975029,
        1601999998975526,
        1102999993898026,
        1102999993897026,
        6110999997043100,
        1101999993907100,
        6110999997050626,
        6110999997049001,
        6110999997040408,
        6110999997045026,
        1102999993924001,
        1303999994007308,
        6110999997054418,
        6110999997059408,
        1101999993908100,
        1303999993904308,
        1102999993899001,
        1401999994539465,
        1401999994539491,
        1401999994539508,
        1401999994539518,
        1102999993926001,
        6110999997064408,
        6110999997057100,
        1101999993909100,
        1120999993936001,
        1601999999055001,
        1601999999055309,
        1601999999055418,
        3309999999055001,
        3309999999055309,
        1101999993910100,
        1102999993910418,
        1102999993910023,
        1102999993910001,
        1102999993921245,
        1102999993921626,
        1120999993937100,
        1102999993916418,
        1102999993916023,
        1102999993916001,
        1102999993917418,
        1102999993917001,
        1102999993917023,
        3201999992483418,
        1102999993922245,
        1102999993922626,
        1120999993938100,
        1401999994540207,
        1401999994540098,
        1401999994540001,
        1401999994540446,
        6110999997044418,
        1102999993918418,
        1101999993911100,
        6110999997038100,
        6111999994478088,
        6111999994478431,
        6111999994466448,
        6111999994466377,
        6111999994235644,
        6111999994235087,
        6111999998459459,
        6111999998459939,
        6111999998459898,
        1101999993912100,
        1101999993913100,
        1102999993896418,
        1101999993914100,
        1102999993920245,
        1102999993920626,
        1102999993923001,
        1101999993923100,
        6110999997042001,
        2601999998707001,
        2601999998707402,
        6110999997039026,
        6110999997055026,
        1101999993915100,
    ];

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
     * @param Api     $api
     * @param Factory $storage
     * @param Logger  $log
     *
     * @return null |null
     */
    public function handle(Api $api, Factory $storage, Logger $log)
    {
        $this->info('Pulling products from store is started');

        $this->log = $log;
        $this->api = $api;
        $this->storage = $storage->disk('s3');
        $this->shop = ShopifyStore::getByShopifyDomain($this->option('domain'));
        if ( ! $this->shop) {
            $this->error('Shop was not found');

            return null;
        }

        try {
            $api->setCredentials($this->shop->myshopify_domain, $this->shop->getToken());

            $params = [];

            if ($this->option('limit')) {
                $params['limit'] = $this->option('limit');
                if ($this->option('shopify_product_id')) {
                    $params['ids'] = $this->option('shopify_product_id');
                }
                $shopifyProducts = $api->get('products', $params);
                $this->handleProducts()($shopifyProducts);
            } else {
                $api->eachPage(
                    'products',
                    $this->handleProducts(),
                    $params
                );
            }

        } catch (\Exception $exception) {
            $log->error($exception->getMessage());
        }

        $this->info('Pulling products from store is finished');
    }

    /**
     * @return \Closure
     */
    private function handleProducts()
    {
        return function ($shopifyProducts) {
            foreach ($shopifyProducts as $shopifyProduct) {
                try {
                    if (strlen($shopifyProduct->variants[0]->sku) !== $this->skuLength) {
                        continue;
                    }

                    $clsvenstyclrs = $this->extractClsvenstyclrWithDifferentColors($shopifyProduct->variants);

                    if (count($clsvenstyclrs) > 1) {
                        foreach ($clsvenstyclrs as $clsvenstyclr) {
                            /** @var Product $productWithVariants */
                            $productWithVariants = Product::getProductWithVariants(
                                $clsvenstyclr, $this->shop->getCompanyId()
                            );

                            if ( ! $productWithVariants->isEmpty()) {
                                /** @var Product $masterProduct */
                                $masterProduct = $productWithVariants->first();
                                $this->updateMasterProduct($masterProduct, $shopifyProduct);
                            }
                        }
                    } else {
                        /** @var Collection $productWithVariants */
                        $productWithVariants = Product::getProductWithVariants(
                            $this->getClsvenstyclrForProduct($shopifyProduct),
                            $this->shop->getCompanyId()
                        );

                        if ($productWithVariants->isEmpty()) {
                            $isCreated = $this->createMissedProduct($shopifyProduct);
                            if ($isCreated) {
                                /** @var Collection $productWithVariants */
                                $productWithVariants = Product::getProductWithVariants(
                                    $this->getClsvenstyclrForProduct($shopifyProduct),
                                    $this->shop->getCompanyId()
                                );
                            } else {
                                continue;
                            }
                        } else {
                            /** @var Product $masterProduct */
                            $masterProduct = $productWithVariants->first();
                            $this->updateMasterProduct($masterProduct, $shopifyProduct);
                        }

                        $this->mapStoreProducts($shopifyProduct, $productWithVariants);
                    }

                } catch (\Exception $exception) {
                    $this->log->error('Shopify products pull failed', [
                        'Error' => $exception->getMessage(),
                        'Line' => $exception->getLine(),
                        'File' => $exception->getFile(),
                    ]);
                }
            }
        };
    }

    private function extractClsvenstyclrWithDifferentColors($variants) : array
    {
        $clsvenstyclrs = [];
        $colors = [];
        foreach ($variants as $variant) {
            $clsvenstyclr = $this->extractClsvenstyclrFromSku($variant->sku);
            $color = substr($clsvenstyclr, 13);
            if ( ! in_array($color, $colors)) {
                $colors[] = $color;
                $clsvenstyclrs[] = $clsvenstyclr;
            }
        }

        return $clsvenstyclrs;
    }

    private function createMissedProduct($shopifyProduct) : bool
    {
        /** @var Variant $variant */
        $variant = Variant::getBySku($shopifyProduct->variants[0]->sku);

        if ( ! $variant) {
            $this->log->error('Product not found', [
                'sku' => $shopifyProduct->variants[0]->sku,
                'Shopify product id' => $shopifyProduct->id,
            ]);

            return false;
        }

        /** @var Product $product */
        $product = Product::query()
            ->create([
                'product_description' => $shopifyProduct->body_html,
                'product_name' => $shopifyProduct->title,
                'company_id' => $variant->getCompanyId(),
                'division_id' => $variant->getDivisionId(),
                'department_id' => $variant->getDepartmentId(),
                'class_id' => $variant->getClassId(),
                'vendor_id' => $variant->getVendorId(),
                'style_id' => $variant->getStyleId(),
                'color_id' => $variant->getColorId(),
                'clsvenstyclr' => $variant->getClsvenstyclr(),
                'clsvensty' => $variant->getClsvensty(),
                'ip_clsvenstyclr' => $this->getClsvenstyclrForProduct($shopifyProduct),
                'ip_clsvensty' => $this->getClsvenstyForProduct($shopifyProduct),
                'updated_at' => Carbon::now(),
                'ip_metafield' => $this->getMetafield($shopifyProduct->id),
                'images_updated_at' => Carbon::now()->subYear(),
                'publish_changes' => true,
                'active' => true,
                'availability' => $this->getAvailability($variant->getClsvenstyclr()),
                'gender' => $this->getGender($variant->getId()),
            ]);

        $tags = $this->clearTags($shopifyProduct->tags);
        $this->handleManualTags($tags, $product->getId());
        $this->handleProductImages($shopifyProduct, $variant->getIpClsvenstyclr());

        return true;
    }

    private function getGender($variantId) : string
    {
        $gender = Variant::query()
            ->selectRaw("if(d.division_id in (1,2,3),replace(trim(d.division_name),\"'\",''),'Unisex') as gender")
            ->from('products as p')
            ->join('divisions as d', function ($join) {
                $join->on('p.company_id', '=', 'd.company_id');
                $join->on('p.division_id', '=', 'd.division_id');
            })
            ->where('p.id', $variantId)
            ->first();

        return $gender ? $gender->gender : '';
    }

    private function handleProductImages($shopifyProduct, $clsvenstyclr)
    {
        if (empty($shopifyProduct->images)
            || ! in_array((int)$clsvenstyclr, $this->missedClsvenstyclr)
            || ! in_array((int)$shopifyProduct->id, $this->missedProducts)
        ) {
            return;
        }

        $driver = $this->storage->getDriver();

        /** @var Image $image */
        $image = Image::getImageByClsvenstyclr($clsvenstyclr) ?? new Image();
        $clsstyclr = substr($clsvenstyclr, 0, 4).substr($clsvenstyclr, 9);
        $key = 1; // images name in db start from 1
        foreach ($shopifyProduct->images as $shopifyImage) {
            $contents = file_get_contents($shopifyImage->src);
            $urlParts = explode('/', $shopifyImage->src);
            $imagePart = array_pop($urlParts);
            $parts = explode('?', $imagePart);
            $imageName = array_shift($parts);
            $cleanedImageName = str_replace('-', '', $imageName);

            if (strpos($cleanedImageName, $clsstyclr) === false) {
                continue;
            }

            $path = "images/{$clsvenstyclr}/{$imageName}";
            $image->setImage("image_{$key}", $path);
            $driver->put($path, $contents, [
                'visibility' => 'public',
            ]);

            $key++;
        }

        if (empty($image->getClsvenstyclr())) {
            $image->setClsvenstyclr($clsvenstyclr);
        }

        $image->save();
    }

    private function getAvailability($clsvenstyclr)
    {
        $variant = Variant::query()
            ->selectRaw("IF(p.company_id=\"02\" AND p.export_flag=20 AND p.wac_code=\"06\",
                              true,
                              IF(SUM( IF(iq.qty IS NULL, 0, iq.qty) + IF(di.qty IS NULL, 0, di.qty) ) = 0, FALSE, TRUE)
                          ) AS availability,
                        p.clsvenstyclr,
                        p.company_id")
            ->from('products as p')
            ->leftJoin('inventory_quantities as iq', function ($join) {
                $join->on('iq.company_id', '=', 'p.company_id');
                $join->on('iq.sku', '=', 'p.sku');
            })
            ->leftJoin('dropship_inventory as di', 'di.gtin', '=', 'p.gtin')
            ->groupBy(['clsvenstyclr', 'company_id', 'p.export_flag', 'p.wac_code'])
            ->where('p.clsvenstyclr', $clsvenstyclr)
            ->first();

        return $variant->availability ?? false;
    }

    private function getMetafield($id)
    {
        $metafields = $this->api->get("products/{$id}/metafields");

        $twcMetafield = array_filter($metafields, function ($metafield) {
            return $metafield->namespace === 'twc' && $metafield->key === 'ip_ids';
        });

        $result = array_shift($twcMetafield) ?? [];

        return json_encode($result);
    }

    private function mapStoreProducts($shopifyProduct, Collection $productWithVariants)
    {
        $storeProduct = null;
        $variants = $shopifyProduct->variants;
        $matchesAmount = 0;

        foreach ($variants as $shopifyVariant) {
            try {
                $item = $productWithVariants->first(function($variant) use ($shopifyVariant) {
                    return $shopifyVariant->sku === $variant->sku;
                });

                if (empty($item)) {
                    $this->log->info('Shopify variant was not found in Twctools.', [
                        'Shopify product id' => $shopifyProduct->id,
                        'SKU' => $shopifyVariant->sku,
                    ]);
                    continue;
                }

                if ( ! $storeProduct) {
                    $storeProduct = StoreProduct::firstOrCreate([
                        'store_id' => $this->shop->id,
                        'product_id' => $item->id,
                    ], [
                        'shopify_handle' => $shopifyProduct->handle,
                        'shopify_product_id' => $shopifyProduct->id,
                        'published' => true,
                        'deleted' => false,
                        'last_pushed_at' => '2021-01-01 00:00:00',
                    ]);
                }

                StoreVariant::firstOrCreate([
                    'store_product_id' => $storeProduct->id,
                    'variant_id' => $item->vid,
                ], [
                    'deleted' => false,
                    'shopify_variant_id' => $shopifyVariant->id,
                    'inventory_item_id' => $shopifyVariant->inventory_item_id,
                ]);

                $matchesAmount++;
            } catch (\Exception $exception) {
                $this->log->error('Create StoreVariant failed', [
                    'Shopify product id' => $shopifyVariant->product_id,
                    'Shopify variant id' => $shopifyVariant->id,
                    'Error' => $exception->getMessage(),
                ]);
            }
        }

        $masterProduct = $productWithVariants->first();
        if ($matchesAmount < count($shopifyProduct->variants)) {
            $masterProduct->setPublishChanges(false)->save();

            $this->log->info('Variants mismatch', [
                'Clsvenstyclr' => $this->getClsvenstyclrForProduct($shopifyProduct),
                'Shopify product id' => $shopifyProduct->id,
            ]);
        }
    }

    protected function updateMasterProduct(Product $masterProduct, $shopifyProduct)
    {
        $masterProduct->setProductName($shopifyProduct->title)
            ->setProductDescription($shopifyProduct->body_html)
            ->setGender($this->getGender($masterProduct->vid))
            ->setMetafield($this->getMetafield($shopifyProduct->id))
            ->setPublishChanges(true)
            ->setUpdatedAt(Carbon::now())
            ->save();

        $this->handleProductImages($shopifyProduct, $masterProduct->getIpClsvenstyclr());
        $tags = $this->clearTags($shopifyProduct->tags);
        $this->handleManualTags($tags, $masterProduct->getId());
    }

    private function handleManualTags($tags, $id)
    {
        /** @var TagGroup $bigDogManualGroup */
        $bigDogManualGroup = TagGroup::query()->where('name', 'BigDogs')
            ->where('company_id', $this->shop->getCompanyId())
            ->first();

        if ( ! $bigDogManualGroup) {
            return;
        }

        foreach ($tags as $tag) {
            if (empty($tag)) {
                continue;
            }

            /** @var Tag $tag */
            $tag = Tag::query()->updateOrCreate([
                'tag_group_id' => $bigDogManualGroup->getId(),
                'name' => $tag,
                'url' => '',
            ]);

            DB::table('product_tags')
                ->updateOrInsert([
                    'product_id' => $id,
                    'tag_id' => $tag->getId(),
                ]);
        }
    }

    private function extractClsvenstyclrFromSku($sku)
    {
        return substr($sku, 0, 16);
    }

    private function getClsvenstyclrForProduct($shopifyProduct)
    {
        return substr($shopifyProduct->variants[0]->sku, 0, 16);
    }

    private function getClsvenstyForProduct($shopifyProduct)
    {
        return substr($shopifyProduct->variants[0]->sku, 0, 13);
    }

    private function clearTags($tags) : array
    {
        $skipped = ['gender_', 'size_', 'color_'];

        $tagsArr = explode(',', $tags);
        $clearedTags = array_filter($tagsArr, function ($tag) use ($skipped) {
            $shouldPass = true;
            foreach ($skipped as $prefix) {
                if (stripos($tag, $prefix) !== false) {
                    $shouldPass = false;
                    break;
                }
            }

            return $shouldPass;
        });

        return $clearedTags;
    }
}
