<?php

namespace App\Console\Commands;

use App\Models\ChangesLog;
use App\Models\Color;
use App\Models\ColorFamily;
use App\Models\Department;
use App\Models\Division;
use App\Models\DropshipInventory;
use App\Models\Image;
use App\Models\InventoryLocation;
use App\Models\InventoryLocationAction;
use App\Models\InventoryQuantity;
use App\Models\InventoryQuantityRetail;
use App\Models\Product;
use App\Models\ProductClass;
use App\Models\Shipheroitem;
use App\Models\ShipheroQuantity;
use App\Models\SizeFamily;
use App\Models\TwcInventory;
use App\Models\Variant;
use App\Models\ProductDescription;
use App\Models\ProductName;
use App\Models\Size;
use App\Models\Store;
use App\Models\VariantUpsells;
use App\Models\Vendor;
use App\Services\Csv;
use Illuminate\Config\Repository;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Filesystem\Filesystem;

class ImportInventory extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'inventory:import {--file=} {--update=0}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    private const STORES = 'store_list.csv',
        CLASSES = 'twc_classes.txt',
        DIVISIONS = 'twc_divisions.txt',
//        DROPSHIP_INVENTORY = 'dropshipinv.txt',
        SIZES = 'twc_sizes.txt',
        COLORS = 'twc_colors.txt',
        DEPARTMENTS = 'twc_departments.txt',
        VENDORS = 'twc_vendors.txt',
        INVENTORY_QUANTITY = 'inventory.txt',
        INVENTORY_QUANTITY_RETAIL = 'INVBDTN.txt',
        INVENTORY_LOCATION_ACTIONS = 'inventory_locations.txt',
        PRODUCTS = 'twc_products_deltas.txt',  //todo change to VARIANT
        IMAGES = 'cimages2.txt',
        FIRST_IMAGES = 'AddImages.csv',
        COLOR_FAMILY = 'twc_colorfamily.txt',
        INVENTORY_LOCATIONS = 'shiphero_inventory_locations.csv',
        SHIPHERO_ITEMS = 'Current_ShipHero_Inventory.csv',
        SIZE_FAMILIES = 'size_families.csv',
        SHIPHERO_QUANTITIES = 'product_table.csv',
        TWC_INVENTORY = 'avail.csv';
//        VARIANT_UPSELLS = 'addonsdeltas.csv';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    public function handle(Csv $csv, Repository $config, Filesystem $filesystem)
    {
        $this->info('FTP inventory sync is started');
        if ( ! ini_get("auto_detect_line_endings")) {
            ini_set("auto_detect_line_endings", '1');
        }
        $uploadPath = $config->get('app.inventory_upload_path');
        $fileName   = $this->option('file');
        $update     = (int)$this->option('update');
        $files      = [
            self::PRODUCTS,
            //self::DROPSHIP_INVENTORY,
//            self::VARIANT_UPSELLS,
//            self::SHIPHERO_QUANTITIES
        ];
        if (!$update) {
            $files = array_diff($files, [self::PRODUCTS,self::INVENTORY_QUANTITY,/*self::DROPSHIP_INVENTORY*/]);
        }
        if ($fileName) {
            $files = [$fileName];
        }

        foreach ($files as $fileName) {
            try {
                $path = $uploadPath.DIRECTORY_SEPARATOR.$fileName;
                $this->saveFile($fileName, $uploadPath, $filesystem);

                if ( ! file_exists($path)) {
                    continue;
//                }
//                if ($fileName === self::DROPSHIP_INVENTORY) {
//                    DropshipInventory::refreshData($path);
//                    continue;
                } else if ($fileName === self::INVENTORY_QUANTITY) {
                    //InventoryQuantity::refreshData($path);
                    continue;
                } else if ($fileName === self::SHIPHERO_ITEMS) {
                    Shipheroitem::refreshData($path);
                    continue;
                } else if ($fileName === self::SHIPHERO_QUANTITIES) {
                    ShipheroQuantity::refreshData($path);
                    continue;
                } else if ($fileName === self::INVENTORY_LOCATIONS) {
                    InventoryLocation::refreshData($path);
                    continue;
                } else if ($fileName === self::INVENTORY_QUANTITY_RETAIL) {
                    InventoryQuantityRetail::refreshData($path);
                    continue;
                } else if ($fileName === self::INVENTORY_LOCATION_ACTIONS) {
                    InventoryLocationAction::refreshData($path);
                    continue;
                } else if ($fileName === self::TWC_INVENTORY) {
                    TwcInventory::addData($path);
                    continue;
                }

                $csv->initReader($path);
                $batch = 0;
                $csv->read(function ($rows) use ($batch, $fileName, $path, $update) {
                    $batch++;
                    try {
                        switch ($fileName) {
                            case self::STORES:
                                Store::import($rows, $update);
                                break;
                            case self::CLASSES:
                                ProductClass::import($rows, $update);
                                break;
//                            case self::DROPSHIP_INVENTORY:
//                                DropshipInventory::import($rows, $update);
//                                break;
                            case self::DIVISIONS:
                                Division::import($rows, $update);
                                break;
                            case self::SIZES:
                                Size::import($rows, $update);
                                break;
//                            case self::COLORS:
//                                Color::import($rows, $update);
//                                break;
                            case self::DEPARTMENTS:
                                Department::import($rows, $update);
                                break;
                            case self::VENDORS:
                                Vendor::import($rows, $update);
                                break;
                            case self::INVENTORY_QUANTITY:
                                //InventoryQuantity::import($rows, $update);
                                break;
                            case self::PRODUCTS:
                                list($ids, $clsvenstyclrList) = Variant::import($rows, $update);
                                if (!empty($ids)) {
                                    ChangesLog::insert([
                                        'ids' => implode(', ', $ids),
                                        'user_id' => null,
                                        'table_name' => 'products'
                                    ]);
                                }
                                if (! empty($clsvenstyclrList)) {
                                    Product::updateTagsByClsvenstyclr($clsvenstyclrList);
                                }
                                break;
                            case self::IMAGES:
                                Image::import($rows, $update);
                                break;
                            case self::COLOR_FAMILY:
                                ColorFamily::import($rows, $update);
                                break;
                            case self::SIZE_FAMILIES:
                                SizeFamily::import($rows, $update);
                                break;
                            case self::VARIANT_UPSELLS:
//                                VariantUpsells::import($rows);  // todo remove deprecated
                                break;
                            case self::FIRST_IMAGES:
                                Image::importFirstImages($rows);
                                break;
                        }
                    } catch (\Exception $e) {
                        Log::error('File import '.$fileName.' batch '.$batch.' failed: '.$e->getMessage());
                    }
                }, 1000);
                Log::info('File import '.$fileName.' finished');
            } catch (\Exception $e) {
                Log::error('File import '.$fileName.' was failed: '.$e->getMessage());
            }
        }
        $this->info('FTP inventory sync is finished');
    }

    private function saveFile($filename, $uploadPath, Filesystem $filesystem)
    {
        $files = [/*self::DROPSHIP_INVENTORY, self::VARIANT_UPSELLS,*/ self::INVENTORY_QUANTITY, self::PRODUCTS];
        if (in_array($filename, $files)) {
            $fileParts = explode('.', $filename);
            $path = $uploadPath.DIRECTORY_SEPARATOR.$filename;
            $newPath = $uploadPath.DIRECTORY_SEPARATOR.$fileParts[0].'_'.time().'.'.$fileParts[1];
            if ($filesystem->exists($path)) {
                $filesystem->copy($path, $newPath);
            }
        }
    }
}
