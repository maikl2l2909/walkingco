<?php

namespace App\Console\Commands;

use App\Models\Image;
use App\Models\InventoryQuantity;
use App\Models\Product;
use App\Models\Variant;
use App\Services\Logger\ChannelAdvisor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use League\Csv\Writer;

class ChannelAdvisorFeedCreate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'channel-advisor-feed:create {--submit_to_ftp} {--inventory} {--product_feed_lines=50000}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create channel advisor feed';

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
     * @param ChannelAdvisor $log
     */
    public function handle(ChannelAdvisor $log)
    {
        $this->log = $log;
        try {
            $date = date('Ymd');
            $parentSkusFeed = "AddAndUpdate_{$date}.PARENTSKUS.txt";
            $productFeed = "AddAndUpdate_{$date}.INVENTORY.txt";
            $inventoryQuantityFeed = "UpdateOnly_{$date}.QUANTITY.txt";

            if ($this->option('inventory')){
                $productFeedFiles = $this->makeProductFeed($productFeed);
                if ($this->option('submit_to_ftp')) {
                    $disk = Storage::disk('caf-ftp');
                    foreach ($productFeedFiles as $productFeedFile) {
                        $disk->put($productFeedFile, $this->getFile($productFeedFile));
                    }
                }
            }else{
                $parentSkusFeedFile = $this->makeParentSkusFeed($parentSkusFeed);
                if ($this->option('submit_to_ftp')) {
                    $disk = Storage::disk('caf-ftp');
                    $disk->put($parentSkusFeed, $parentSkusFeedFile);
                }

                $inventoryQuantityFeedFile = $this->makeInventoryQuantityFeed($inventoryQuantityFeed);
                if ($this->option('submit_to_ftp')) {
                    $disk = Storage::disk('caf-ftp');
                    $disk->put($inventoryQuantityFeed, $inventoryQuantityFeedFile);
                }
            }
        } catch (\Exception $exception) {
            $this->log->error($exception->getTraceAsString());
            $this->log->error('Channel advisor feed failed: ' . $exception->getMessage());
        }
    }

    private function reconnect($disk)
    {
        /**
         * @var \Illuminate\Filesystem\FilesystemAdapter $disk
         */
        $adapter = $disk->getDriver()->getAdapter();
        $adapter->disconnect();
        $adapter->connect();
        return $disk;
    }

    private function makeParentSkusFeed($filename)
    {
        $parentSkusData = Product::getDataForParentSkusFile();
        $headingColumns = [
            'parent_sku',
            'style_number',
            'stylecolor_parent',
            'product_name',
            'image_1',
            'image_2',
            'image_3',
            'image_4',
            'image_5',
            'image_6',
            'image_7',
            'image_8',
            'image_9',
            'item_type_keyword',
            'Category',
            'description',
            'feature_bullet_1',
            'feature_bullet_2',
            'feature_bullet_3',
            'Manufacturer',
            'Category/Item type',
            'search_terms',
            'browse_tree',
            'color name',
            'color family name',
            'tax code'
        ];

        try {
            $writer = Writer::createFromPath(storage_path('app').DIRECTORY_SEPARATOR.$filename, 'w+');
            $writer->setDelimiter("\t");
            $writer->insertOne($headingColumns);

            foreach ($parentSkusData as $row) {
                try {
                    $descriptionAndFeatureBullets = $this->prepareParentSkusDescription($row['description']);
                    foreach ($row as $key => $value) {
                        switch ($key) {
                            case 'description':
                            case 'feature_bullet_1':
                            case 'feature_bullet_2':
                            case 'feature_bullet_3':
                                $row[$key] = $descriptionAndFeatureBullets[$key];
                                break;
                            case strpos($key, 'image') !== false:
                                $row[$key] = trim(Image::getImageLink($row, $key, true));
                                break;
                            case 'search_terms':
                                $row[$key] = $this->prepareSearchTerms($value);
                                break;
                            default:
                                $row[$key] = trim($value);
                        }
                    }

                    $writer->insertOne($row);
                } catch (\Exception $exception) {
                    $this->log->error('Parent skus feed failed', [
                        'error msg' => $exception->getMessage()
                    ]);
                }
            }
        } catch (\Exception $exception) {
            $this->log->error('Parent skus feed failed', [
                'error msg' => $exception->getMessage()
            ]);
        }

        return $this->getFile($filename);
    }

    /**
     * @param $value
     *
     * @return array
     */
    private function prepareParentSkusDescription($value) : array
    {
        $featureLimit = 3;
        $result = [
            'description'      => strip_tags($value),
            'feature_bullet_1' => '',
            'feature_bullet_2' => '',
            'feature_bullet_3' => '',
        ];
        if (strpos($value, '<li>') !== false) {
            $matches = [];
            preg_match_all("/<li>.*<\/li>/", $value, $matches);
            $matches      = explode('</li>', $matches[0][0]);
            $matchesLen   = count($matches);
            $patterns     = ['/<li>/', '/<strong>/', '/<\/strong>/'];
            $replacements = ['', '', ''];
            if ($matchesLen > 0) {
                for ($i = 0; $i < $featureLimit; $i++) {
                    if (key_exists($i, $matches)) {
                        $result["feature_bullet_".($i + 1)] = preg_replace($patterns, $replacements, $matches[$i]);
                    }
                }
            }
        }

        return $result;
    }

    private function getFile($filename)
    {
        if (Storage::disk('local')->exists($filename))  {
            return Storage::disk('local')->get($filename);
        } else {
            return null;
        }
    }

    private function makeProductFeed($filename)
    {
        $productFeedData = Variant::getDataForProductFeed();
        $dataGroups = array_chunk($productFeedData, $this->option('product_feed_lines'));
        $result = [];

        foreach ($dataGroups as $index => $group) {
            $headingColumns = [
                'Title',
                'SKU/Inventory Number',
                'gender',
                'Category/Item Type',
                'Condition',
                'quantity',
                'EAN/UPC/GTIN',
                'Original Price',
                'Current Price',
                'image_1',
                'image_2',
                'image_3',
                'image_4',
                'image_5',
                'image_6',
                'image_7',
                'image_8',
                'image_9',
                'Color',
                'Size',
                'Size Width',
                'fabric',
                'Manufacturer',
                'MPN',
                'description',
                'feature_bullet_1',
                'feature_bullet_2',
                'feature_bullet_3',
                'Parent SKU',
                'style_number',
                'stylecolor_parent',
                'height',
                'length',
                'weight',
                'Category',
                'department',
                'age_range',
                'numeric_range',
                'material',
                'color family name',
                'search_terms',
                'tax code'
            ];

            try {
                $replace     = $index > 0 ? 'INVENTORY_'.($index + 1) : 'INVENTORY';
                $filenameNew = str_replace('INVENTORY', $replace, $filename);
                $writer      = Writer::createFromPath(storage_path('app').DIRECTORY_SEPARATOR.$filenameNew, 'w+');
                $writer->setDelimiter("\t");
                $writer->insertOne($headingColumns);
                foreach ($group as $row) {
                    try {
                        foreach ($row as $key => $value) {
                            $descriptionAndFeatureBullets = $this->prepareParentSkusDescription($row['description']);
                            switch ($key) {
                                case strpos($key, 'image') !== false:
                                    $row[$key] = trim(Image::getImageLink($row, $key, true));
                                    break;
                                case 'EAN/UPC/GTIN':
                                    $row[$key] = Str::removeFirstSymbols($value, 0, 2);
                                    break;
                                case 'description':
                                    $row[$key] = trim(strip_tags($value, '<ul><li>'));
                                    break;
                                case 'feature_bullet_1':
                                case 'feature_bullet_2':
                                case 'feature_bullet_3':
                                    $row[$key] = $descriptionAndFeatureBullets[$key];
                                    break;
                                case 'search_terms':
                                    $row[$key] = $this->prepareSearchTerms($value);
                                    break;
                                default:
                                    $row[$key] = trim($value);
                            }
                        }

                        $writer->insertOne($row);
                    } catch (\Exception $exception) {
                        $this->log->error('Product feed failed', [
                            'error msg' => $exception->getMessage(),
                        ]);
                    }
                }

                $result[] = $filenameNew;
            } catch (\Exception $exception) {
                $this->log->error('Product feed failed', [
                    'error msg' => $exception->getMessage(),
                ]);
            }
        }

        return $result;
    }

    private function makeInventoryQuantityFeed($filename)
    {
        try {
            $headingRow = ['sku', 'qty'];
            $writer     = Writer::createFromPath(storage_path('app').DIRECTORY_SEPARATOR.$filename, 'w+');
            $writer->setDelimiter("\t");
            $writer->insertOne($headingRow);

            InventoryQuantity::getChunkedInventoryQuantitiesForChannelAdvisor(function($inventories) use ($writer) {
                foreach ($inventories as $inventory) {
                    try {
                        $writer->insertOne($inventory->toArray());
                    } catch (\Exception $exception) {
                        $this->log->error('Inventory qty feed failed.', [
                            'Error msg' => $exception->getMessage()
                        ]);
                    }
                }
            });
        } catch (\Exception $exception) {
            $this->log->error('Inventory qty feed failed.', [
                'Error msg' => $exception->getMessage()
            ]);
        }

        return $this->getFile($filename);
    }

    /**
     * @param string $terms
     *
     * @return string
     */
    private function prepareSearchTerms(string $terms) : string
    {
        $skippedTags = ['__onsale', 'zzz__', '__error_', '__colors number'];
        $tags = explode(',', $terms);

        $filteredTags = array_filter($tags, function($tag) use ($skippedTags) {
            foreach ($skippedTags as $search) {
                if (strpos($tag, $search) === 0) {
                    return false;
                }
            }

            return true;
        });

        $searchTerms = '';
        foreach ($filteredTags as $tag) {
            $tagsParts = explode('_', $tag);
            $searchTerms .= array_pop($tagsParts) . ',';
        }

        return trim($searchTerms, ',');
    }
}
