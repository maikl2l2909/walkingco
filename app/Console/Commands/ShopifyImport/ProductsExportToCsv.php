<?php

namespace App\Console\Commands\ShopifyImport;

use App\Models\Image;
use App\Models\Product;
use App\Models\ShopifyStore;
use App\Models\StoreProduct;
use App\Models\Variant;
use Illuminate\Console\Command;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use League\Csv\Writer;

class ProductsExportToCsv extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'products:export-to-csv {--shopifyDomain=} {--groupId=0} {--limit=5000}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Export product to the csv file. ';

    protected $writer;
    private $Product;
    private $Store;
    private $StoreProduct;
    private const SANDALS = 'Sandals',
        CASUAL_SHOES = 'Casual Shoes',
        DRESS_SHOES = 'Dress Shoes',
        BOOTS = 'Boots',
        SLIPPERS = 'Slippers',
        ATHLETIC = 'Athletic',
        CLOGS = 'Clogs',
        APPAREL = 'Apparel',
        ACCESSORIES = 'Accessories';

    private $categoryGroups = [
        0 => [],
        1 => [
            [self::SANDALS, self::CASUAL_SHOES, self::DRESS_SHOES],
            [self::BOOTS, self::SANDALS],
            [self::SLIPPERS, self::CASUAL_SHOES],
            [self::SLIPPERS, self::ACCESSORIES],
            [self::SANDALS, self::CASUAL_SHOES],
            [self::BOOTS, self::CASUAL_SHOES, self::DRESS_SHOES],
            [self::CASUAL_SHOES, self::CLOGS, self::DRESS_SHOES],
            [self::SANDALS, self::ATHLETIC],
            [self::BOOTS, self::DRESS_SHOES],
            [self::BOOTS, self::CASUAL_SHOES],
            [self::BOOTS, self::ATHLETIC],
            [self::ACCESSORIES, self::APPAREL],
            [self::APPAREL],
            [self::CASUAL_SHOES, self::ATHLETIC],
            [self::SANDALS, self::DRESS_SHOES],
            [self::CASUAL_SHOES, self::CLOGS],
            [self::SLIPPERS],
            [self::CASUAL_SHOES, self::DRESS_SHOES],
            [self::CLOGS],
            [self::ACCESSORIES],
            [self::ATHLETIC],
        ],
        2 => [
            [self::DRESS_SHOES],
        ],
        3 => [
            [self::BOOTS],
        ],
        4 => [
            [self::CASUAL_SHOES],
        ],
        5 => [
            [self::SANDALS],
        ],
        6 => [
            [self::SANDALS, self::CASUAL_SHOES, self::DRESS_SHOES],
            [self::BOOTS, self::SANDALS],
            [self::SLIPPERS, self::CASUAL_SHOES],
            [self::SLIPPERS, self::ACCESSORIES],
            [self::SANDALS, self::CASUAL_SHOES],
            [self::BOOTS, self::CASUAL_SHOES, self::DRESS_SHOES],
            [self::CASUAL_SHOES, self::CLOGS, self::DRESS_SHOES],
            [self::SANDALS, self::ATHLETIC],
            [self::BOOTS, self::DRESS_SHOES],
            [self::BOOTS, self::CASUAL_SHOES],
            [self::BOOTS, self::ATHLETIC],
            [self::ACCESSORIES, self::APPAREL],
            [self::APPAREL],
            [self::CASUAL_SHOES, self::ATHLETIC],
            [self::SANDALS, self::DRESS_SHOES],
            [self::CASUAL_SHOES, self::CLOGS],
            [self::SLIPPERS],
            [self::CASUAL_SHOES, self::DRESS_SHOES],
            [self::CLOGS],
            [self::ACCESSORIES],
            [self::ATHLETIC],
            [self::DRESS_SHOES],
            [self::BOOTS],
            [self::CASUAL_SHOES],
            [self::SANDALS],
        ]
    ];

    /**
     * Create a new command instance.
     *
     * @param Product      $Product
     * @param StoreProduct $StoreProduct
     * @param ShopifyStore $Store
     */
    public function __construct(Product $Product, StoreProduct $StoreProduct, ShopifyStore $Store)
    {
        parent::__construct();
        $this->Product = $Product;
        $this->StoreProduct = $StoreProduct;
        $this->Store = $Store;
    }

    public function handle()
    {
        $shopifyDomain = $this->option('shopifyDomain');
        /** @var ShopifyStore $shop */
        $shop = $this->Store->getShopByShopifyDomain($shopifyDomain);
        $limit = $this->option('limit');

        if($this->option('groupId')){
            $clsvenstyclr = $this->Product->getClsvenstyclrList(
                $shop->getCompanyId(),
                $shop->id,
                $this->categoryGroups[$this->option('groupId')]
            );
        }else{
            $clsvenstyclr = $this->Product->getClsvenstyclrListForStore(
                $shop->getCompanyId(),
                $shop->id,
                $limit
            );
        }

        if (empty($clsvenstyclr)) {
            Log::info('There are no products for export');
            return;
        }

        $products     = $this->Product->getProductsForUpload($clsvenstyclr, $shop->id);
        $dropshipSkus = Variant::getDropshipSkus($clsvenstyclr);

        if ( ! empty($products)) {
            try {
                $this->writer = Writer::createFromPath('storage/csv/products_export.csv', 'w+');
                $firstRow     = [
                    'Handle',
                    'Title',
                    'Body (HTML)',
                    'Vendor',
                    'Type',
                    'Tags',
                    'Template Suffix',
                    'Published Scope',
                    'Published',
                    'Published At',
                    'Option1 Name',
                    'Option1 Value',
                    'Option2 Name',
                    'Option2 Value',
                    'Option3 Name',
                    'Option3 Value',
                    'Variant SKU',
                    'Metafields Global Title Tag',
                    'Metafields Global Description Tag',
                    'Metafield Namespace',
                    'Metafield Key',
                    'Metafield Value',
                    'Metafield Value Type',
                    'Variant Grams',
                    'Variant Inventory Tracker',
                    'Variant Inventory Qty',
                    'Variant Inventory Policy',
                    'Variant Inventory Cost',
                    'Variant Fulfillment Service',
                    'Variant Price',
                    'Variant Compare At Price',
                    'Variant Requires Shipping',
                    'Variant Taxable',
                    'Variant Barcode',
                    'Image Attachment',
                    'Image Src',
                    'Image Position',
                    'Image Alt Text',
                    'Variant Image',
                    'Variant Weight',
                    'Variant Weight Unit',
                    'Variant Tax Code',
                ];
                $this->writer->insertOne($firstRow);

                $storeProductsHandles = $this->StoreProduct->getProductHandles($shop->id);

                foreach ($products as $index => $product) {
                    $product = Image::prepareImagesLink($product);
                    $product['url_key'] = Str::slugShopifyHandle($product['url_key']);
                    if ($index === 0) {
                        if (in_array($product['url_key'], $storeProductsHandles)) {
                            $handle = $product['url_key'] ."-{$product['clsvenstyclr']}";
                        } else {
                            $handle = $product['url_key'];
                            $storeProductsHandles[] = $handle;
                        }
                    } else {
                        if (in_array($product['url_key'], $storeProductsHandles)) {
                            if (in_array($product['url_key'] ."-{$product['clsvenstyclr']}", $storeProductsHandles)) {
                                $handle = $product['url_key'] ."-{$product['clsvenstyclr']}";
                            } else {
                                if ($this->isVariant($product, $products[$index - 1])) {
                                    $handle = $product['url_key'];
                                } else {
                                    $handle = $product['url_key'] ."-{$product['clsvenstyclr']}";
                                }
                            }
                        } else {
                            $handle = $product['url_key'];
                        }
                    }

                    if ( ! in_array($handle, $storeProductsHandles)) {
                        $storeProductsHandles[] = $handle;
                    }

                    if ($index === 0 || ! $this->isVariant($product, $products[$index - 1])) {
                        $this->StoreProduct->create([
                            'store_id'          => $shop->id,
                            'product_id'        => $product['id'],
                            'shopify_handle'    => $handle,
                            'published'         => true,
                            'deleted'           => false,
                            'last_pushed_at'    => (Carbon::now())->toDateTimeString(),
                        ]);
                        $i = 1; // images range is from 1 to 9
                        foreach ($product as $key => $item) {
                            if (strpos($key, 'image') !== false && $i === 1) {
                                $metafield = [
                                    'color'         => $product['color'],
                                    'class_id'      => $product['class_id'],
                                    'vendor_id'     => $product['vendor_id'],
                                    'style_id'      => $product['style_id'],
                                    'color_id'      => $product['color_id'],
                                    'footbed_id'    => $product['footbed_id'],
                                    'clsvensty'     => $product['clsvensty'],
                                    'clsvenstyclr'  => $product['clsvenstyclr'],
                                    'company_id'    => $product['company_id'],
                                    'dropship_skus' => count($dropshipSkus) > 0 && key_exists($product['clsvenstyclr'], $dropshipSkus) ? $dropshipSkus[$product['clsvenstyclr']] : '',
                                ];
                                if ( ! empty($item)) {
                                    $row       = [
                                        $handle, // Handle
                                        str_replace('', "'", $product['product_title']), // Title
                                        str_replace('', "'", $product['description']), //Body (HTML)
                                        $product['vendor'], // Vendor
                                        $product['product_type'], // Type
                                        $product['tags'], // Tags
                                        '', //template suffix
                                        '', // Published Scope
                                        '', // Published true / false
                                        '', // Published at
                                        'Size', // Option1 Name
                                        '', // Option1 value
                                        empty($product['width']) ? '' : 'Width', // Option2 Name
                                        '', // Option2 value
                                        '', // Option3 Name
                                        '', // Option3 Value
                                        '', // Variant sku
                                        '', // Metafields Global Title Tag
                                        '', // Metafields Global Description Tag
                                        'twc', // Metafield Namespace
                                        'ip_ids', // Metafield Key
                                        json_encode($metafield), // Metafield Value
                                        'json_string', // Metafield Value Type
                                        '', // Variant Grams
                                        '', // Variant Inventory Tracker
                                        '', // Variant Inventory Qty
                                        '', // Variant Inventory Policy
                                        '', // Variant Inventory Cost
                                        '', // Variant Fulfillment Service
                                        '', // Variant Price
                                        '', // Variant Compare At Price
                                        '', // Variant Requires Shipping
                                        '', // Variant Taxable
                                        '', // Variant Barcode
                                        '', // Image Attachment
                                        $product[$key], // Image Src
                                        1, // Image Position
                                        '', // Image Alt Text
                                        '', // Variant Image
                                        '', // Variant Weight
                                        '', // Variant Weight Unit
                                        '', // Variant Tax Code
                                    ];
                                } else {
                                    $row       = [
                                        $handle, // Handle
                                        str_replace('', "'", $product['product_title']), // Title
                                        str_replace('', "'", $product['description']), //Body (HTML)
                                        $product['vendor'], // Vendor
                                        $product['product_type'], // Type
                                        $product['tags'], // Tags
                                        '', //template suffix
                                        '', // Published Scope
                                        '', // Published true / false
                                        '', // Published at
                                        'Size', // Option1 Name
                                        '', // Option1 value
                                        empty($product['width']) ? '' : 'Width', // Option2 Name
                                        '', // Option2 value
                                        '', // Option3 Name
                                        '', // Option3 Value
                                        '', // Variant sku
                                        '', // Metafields Global Title Tag
                                        '', // Metafields Global Description Tag
                                        'twc', // Metafield Namespace
                                        'ip_ids', // Metafield Key
                                        json_encode($metafield), // Metafield Value
                                        'json_string', // Metafield Value Type
                                        '', // Variant Grams
                                        '', // Variant Inventory Tracker
                                        '', // Variant Inventory Qty
                                        '', // Variant Inventory Policy
                                        '', // Variant Inventory Cost
                                        '', // Variant Fulfillment Service
                                        '', // Variant Price
                                        '', // Variant Compare At Price
                                        '', // Variant Requires Shipping
                                        '', // Variant Taxable
                                        '', // Variant Barcode
                                        '', // Image Attachment
                                        '', // Image Src
                                        '', // Image Position
                                        '', // Image Alt Text
                                        '', // Variant Image
                                        '', // Variant Weight
                                        '', // Variant Weight Unit
                                        '', // Variant Tax Code
                                    ];
                                }
                                $i++;
                                $this->writer->insertOne($row);
                            } else {
                                if (strpos($key, 'image_') !== false && ! empty($item) && $i > 1) {
                                    if ($this->isDuplicateImg($product, $key)) {
                                        continue;
                                    }

                                    $row = [
                                        $handle, // Handle
                                        '', // Title
                                        '', //Body (HTML)
                                        '', // Vendor
                                        '', // Type
                                        '', // Tags
                                        '', //template suffix
                                        '', // Published Scope
                                        '', // Published true / false
                                        '', // Published at
                                        '', // Option1 Name
                                        '', // Option1 value
                                        '', // Option2 Name
                                        '', // Option2 value
                                        '', // Option3 Name
                                        '', // Option3 Value
                                        '', // Variant sku
                                        '', // Metafields Global Title Tag
                                        '', // Metafields Global Description Tag
                                        '', // Metafield Namespace
                                        '', // Metafield Key
                                        '', // Metafield Value
                                        '', // Metafield Value Type
                                        '', // Variant Grams
                                        '', // Variant Inventory Tracker
                                        '', // Variant Inventory Qty
                                        '', // Variant Inventory Policy
                                        '', // Variant Inventory Cost
                                        '', // Variant Fulfillment Service
                                        '', // Variant Price
                                        '', // Variant Compare At Price
                                        '', // Variant Requires Shipping
                                        '', // Variant Taxable
                                        '', // Variant Barcode
                                        '', // Image Attachment
                                        $product[$key], // Image Src
                                        $i, // Image Position
                                        '', // Image Alt Text
                                        '', // Variant Image
                                        '', // Variant Weight
                                        '', // Variant Weight Unit
                                        '', // Variant Tax Code
                                    ];
                                    $i++;
                                    $this->writer->insertOne($row);
                                }
                            }
                        }
                        $this->writeVariant($product, $handle);
                    } else {
                        $this->writeVariant($product, $handle);
                    }
                }
            } catch (\Exception $e) {
                Log::error('Write to file was failed. '.$e->getMessage());
            }
        }
    }

    protected function isDuplicateImg($product, $key) {
        for ($i = (int)substr($key, -1) - 1; $i > 0; $i--) {
            $prevImg = substr($key, 0, strlen($key) - 1) . $i;
            if ($product[$key] === $product[$prevImg]) {
                return true;
            }
        }

        return false;
    }

    protected function isVariant($current, $previous) {
        if ($current['class_id'] === $previous['class_id']
            && $current['vendor_id'] === $previous['vendor_id']
            && $current['style_id'] === $previous['style_id']
            && $current['color_id'] === $previous['color_id']
            && $current['company_id'] === $previous['company_id']
        ) {
            return true;
        }

        return false;
    }

    protected function writeVariant($product, $handle)
    {
        $row = [
            $handle, // Handle
            '', // Title
            '', //Body (HTML)
            '', // Vendor
            '', // Type
            '', // Tags
            '', //template suffix
            '', // Published Scope
            '', // Published true / false
            '', // Published at
            '', // Option1 Name
            $product['size'], // Option1 value
            '', // Option2 Name
            $product['width'], // Option2 value
            '', // Option3 Name
            '', // Option3 Value
            $product['sku'], // Variant sku
            '', // Metafields Global Title Tag
            '', // Metafields Global Description Tag
            '', // Metafield Namespace
            '', // Metafield Key
            '', // Metafield Value
            '', // Metafield Value Type
            '', // Variant Grams
            'shopify', // Variant Inventory Tracker
            0, // Variant Inventory Qty
            'deny', // Variant Inventory Policy
            $product['cost'], // Variant Inventory Cost
            '', // Variant Fulfillment Service
            $product['price'], // Variant Price
            $product['compare_at_price'], // Variant Compare At Price
            '', // Variant Requires Shipping
            '', // Variant Taxable
            Str::removeFirstSymbols($product['Barcode'], 0, 2), // Variant Barcode
            '', // Image Attachment
            '', // Image Src
            '', // Image Position
            '', // Image Alt Text
            $product['variant_image'], // Variant Image
            '', // Variant Weight
            '', // Variant Weight Unit
            $product['tax_code'], // Variant Tax Code
        ];

        $this->writer->insertOne($row);
    }
}
