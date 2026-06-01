<?php

namespace App\Console\Commands;

use App\Models\ShopifyStore;
use App\Models\Size;
use App\Models\StoreProduct;
use App\Services\Logger\ProductFeed as Logger;
use Els\Shopify\Api;
use Illuminate\Config\Repository;
use Illuminate\Console\Command;
use Illuminate\Http\File;
use Illuminate\Support\Facades\Storage;
use League\Csv\Writer;
use Exception;

/**
 * Class ProductFeeds
 * @package App\Console\Commands
 */
class CJProductsFeed extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cj-products-feed:create {--domain=} {--upload}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command to generate a product feed for CJ service and upload it to SFTP';

    /**
     * @var Api
     */
    protected $api;

    /**
     * @var Logger
     */
    protected $logger;

    /**
     * @var string
     */
    protected const FILENAME = 'twc_products.csv';

    /**
     * @var integer
     */
    protected const GET_COUNT = 250;

    /**
     * @var string
     */
    protected const DISK = 'cj-sftp';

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
     * @param Api        $api
     * @param Repository $config
     * @param Logger     $logger
     *
     * @throws \League\Csv\CannotInsertRecord
     */
    public function handle(Api $api, Repository $config, Logger $logger)
    {
        $domain = $this->option('domain');
        if ($domain) {
            $store = ShopifyStore::getByShopifyDomain($domain);
            if ($store) {
                $this->api = $api;
                $this->api->setCredentials($store->myshopify_domain, $store->getToken());
                $this->logger = $logger;
                $storeProductIds = array_chunk(StoreProduct::select('id')->where('store_id', $store->id)->get()->pluck('id')->toArray(), self::GET_COUNT);
                $file = $config->get('app.cj_feed_upload_path').DIRECTORY_SEPARATOR.self::FILENAME;
                $writer = $this->createWhCsv($file);
                foreach ($storeProductIds as $key => $ids) {
                    $products = $this->getProductsByIds($ids);
                    $writer->insertAll($products);
                }
//                if ($this->option('upload')) {
//                    $this->uploadToSFTP();
//                }
            }
        }
    }

    /**
     * @param array $ids
     * @return array
     */
    private function getProductsByIds(array $ids): array
    {
        $data = [];
        $products = StoreProduct::getProductsFeedsByIds($ids);
        $shopifyProductIds = $products->pluck('shopify_product_id')->unique()->toArray();
        $shopifyProductImages = $this->getProductImagesByShopifyProductIds($shopifyProductIds);

        foreach ($products as $product) {
            $tags = explode(',', $product->tags);
            $gender = $this->getTagByPrefixFromTags('gender_', $tags);
            $data[] = [
                'id' => $product->variant_id . '',
                'title' => sprintf('%s %s', $product->brand_name, $product->product_name),
                'description' => $product->product_description,
                'link' => $this->getProductLink($product),
                'image_link' => $shopifyProductImages[$product->shopify_product_id][0]->src ?? '',
                'additional_image_link' => $shopifyProductImages[$product->shopify_product_id][1]->src ?? '',
                'availability' => $product->qty > 0 ? 'in stock' : 'out of stock',
                'price' => $product->original_price,
                'sale_price' => $product->original_price - $product->current_price > 0 ? $product->current_price : null,
                'google_product_category' => '',
                'product_type' => $this->getTagByPrefixFromTags('Category_', $tags),
                'brand' => $product->brand_name,
                'gtin' => $product->gtin,
                'mpn' => $product->sku,
                'condition' => 'new',
                'adult' => true,
                'age_group' => 'adult',
                'color' => $this->getTagByPrefixFromTags('color_', $tags),
                'gender' => $gender,
                'size' => $product->size_friendly_name,
                'size_type' => Size::getSizeTypeByGender($product->size_friendly_name, $gender),
                'item_group_id' => $product->clsvensty,
                'custom_label_0' => $product->clsvenstyclr
            ];
        }
        return $data;
    }

    /**
     * @param string $prefix
     * @param array $tags
     * @return string
     */
    private function getTagByPrefixFromTags(string $prefix, array $tags): string
    {
        foreach ($tags as $tag) {
            if (strpos($tag, $prefix) === 0) {
                return str_replace($prefix, '', $tag);
            }
        }
        return '';
    }

    /**
     * @param StoreProduct $product
     * @return string
     */
    private function getProductLink(StoreProduct $product): string
    {
        return sprintf('https://%s/products/%s?variant=%s', $product->domain, $product->shopify_handle, $product->shopify_variant_id);
    }

    /**
     * @param array $shopifyProductIds
     * @return array
     */
    private function getProductImagesByShopifyProductIds(array $shopifyProductIds): array
    {
        $shopifyProductIds = implode(',', $shopifyProductIds);
        $shopifyProducts = [];
        try {
            $shopifyProducts = $this->api->get('products', [
                'ids' => $shopifyProductIds,
                'fields' => 'id,images',
                'limit' => 250,
            ]);
        } catch (Exception $e) {
            $this->logger->error(sprintf("SHOPIFY ERROR API: FILE: %s, MESSAGE: %s, CODE: %s", __CLASS__, $e->getMessage(), $e->getCode()));
        }
        return $shopifyProducts ? array_column($shopifyProducts, 'images', 'id') : $shopifyProducts;
    }

    /**
     * @param string $fileName
     * @return Writer
     * @throws \League\Csv\CannotInsertRecord
     */
    private function createWhCsv(string $fileName): Writer
    {
        $writer = Writer::createFromPath($fileName, 'w+');
        $columns = [
            'id',
            'title',
            'description',
            'link',
            'image_link',
            'additional_image_link',
            'availability',
            'price',
            'sale_price',
            'google_product_category',
            'product_type',
            'brand',
            'gtin',
            'mpn',
            'condition',
            'adult',
            'age_group',
            'color',
            'gender',
            'size',
            'size_type',
            'item_group_id',
            'custom_label_0'
        ];
        $writer->insertOne($columns);
        return $writer;
    }

    /**
     * @param string $fileName
     * @return bool
     */
    private function uploadToSFTP(string $fileName = self::FILENAME): bool
    {
        // todo fix path when upload to sftp will be used
        return Storage::disk(self::DISK)->putFileAs('/', new File(storage_path('app/' . self::FILENAME)), $fileName);
    }

}
