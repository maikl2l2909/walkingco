<?php

namespace App\Console\Commands\Seeds;

use App\Models\Image;
use App\Models\Product;
use App\Models\ShopifyStore;
use App\Models\Tag;
use App\Models\TagGroup;
use App\Models\Variant;
use App\Services\Logger\MultiColorProduct as Logger;
use Illuminate\Contracts\Filesystem\Factory;
use Carbon\Carbon;
use Els\Shopify\Api;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SearchDuplicates extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'duplicates:search {--domain=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Search master_products for multicolors products';
    /** @var ShopifyStore */
    private $shop;
    /** @var Api */
    private $api;
    /** @var Logger */
    private $log;
    /** @var Factory */
    private $storage;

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
     * @param Api     $api
     * @param Factory $storage
     * @param Logger  $log
     */
    public function handle(Api $api, Factory $storage, Logger $log)
    {
        $this->info('Search is started');

        try {
            $this->api = $api;
            $this->log = $log;
            $this->storage = $storage->disk('s3');
            $this->shop = ShopifyStore::getByShopifyDomain($this->option('domain'));
            $this->api->setCredentials($this->shop->getShopifyDomain(), $this->shop->getToken());

            $api->eachPage(
                'products',
                $this->handleProducts(),
                []
            );
        } catch (\Exception $exception) {
        	$this->log->error('Request failed', [
        	    'Error' => $exception->getMessage(),
                'Line' => $exception->getLine(),
                'File' => $exception->getFile(),
            ]);
        }

        $this->info('Search is finished');
    }

    private function handleProducts()
    {
        return function($shopifyProducts) {
            foreach ($shopifyProducts as $shopifyProduct) {
                try {
                    $skuLength = 20;
                    if (strlen($shopifyProduct->variants[0]->sku) < $skuLength) {
                        continue;
                    }

                    $clsvenstyclrs = $this->extractClsvenstyclrWithDifferentColors($shopifyProduct->variants);
                    if (count($clsvenstyclrs) < 2) {
                        continue;
                    }

                    foreach ($clsvenstyclrs as $clsvenstyclr) {
                        $notLegacyVariants = 0;
                        $sameColorVariants = 0;
                        foreach ($shopifyProduct->variants as $shopifyVariant) {
                            $clsvenstyclrVariant = $this->extractClsvenstyclrFromSku($shopifyVariant->sku);
                            if ($clsvenstyclr === $clsvenstyclrVariant) {
                                $sameColorVariants++;

                                if (strpos($shopifyVariant->sku, '-L') === false) {
                                    $notLegacyVariants++;
                                }
                            }

                        }

                        if ($notLegacyVariants !== $sameColorVariants) {
                            continue;
                        }

                        /** @var Product $product */
                        $product = Product::getByIpClsvenstyclr($clsvenstyclr);

                        if ( ! $product) {
                            $product = DB::table('master_products_20210119')
                                ->where('ip_clsvenstyclr', $clsvenstyclr)
                                ->first();

                            if (!$product) {
                                $this->createMissedProduct($shopifyProduct);
//                                $this->log->info('Product not found', [
//                                    'shopify id' => $shopifyProduct->id,
//                                    'ip_clsvenstyclr' => $clsvenstyclr,
//                                ]);
                            }
                            /*else {
                                $this->log->info('Duplicate product', [
                                    'master product id' => $product->id,
                                    'ip_clsvenstyclr' => $clsvenstyclr,
                                ]);
                            }*/
                        }
                    }
                } catch (\Exception $exception) {
                	$this->log->error('Search failed', [
                	    'Line' => $exception->getLine(),
                	    'Error' => $exception->getMessage(),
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

    private function handleManualTags($tags, $id)
    {
        /** @var TagGroup $bigDogManualGroup */
        $bigDogManualGroup = TagGroup::query()->where('name', 'BigDogs')
            ->where('company_id', $this->option('company_id'))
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

    private function clearTags($tags) : array
    {
        $skipped = ['gender_', 'size_', 'color_', 'category_', 'subcategory_'];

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
