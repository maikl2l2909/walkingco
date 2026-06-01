<?php /** @noinspection ALL */

namespace App\Models;

use App\Services\Logger\DuplicateSku;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PDO;
use Backpack\CRUD\CrudTrait;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class Variant extends Model
{
    use CrudTrait, Importable;

    /*
    |--------------------------------------------------------------------------
    | GLOBAL VARIABLES
    |--------------------------------------------------------------------------
    */

    protected $table = 'products';
    // protected $primaryKey = 'id';
    //public $timestamps = false;
    // protected $guarded = ['id'];
    // protected $fillable = [];
    // protected $hidden = [];
    // protected $dates = [];
    protected static $unguarded = true;
    const CREATED_AT = null;
    /*
    |--------------------------------------------------------------------------
    | FUNCTIONS
    |--------------------------------------------------------------------------
    */

    public function getId()
    {
        return $this->id;
    }

    public function getCompanyId()
    {
        return $this->company_id;
    }

    public function getExportFlag()
    {
        return $this->export_flag;
    }

    public function getWacCode()
    {
        return $this->wac_code;
    }

    public function getSku()
    {
        return $this->sku;
    }

    public function getDivisionId()
    {
        return $this->division_id;
    }

    public function getDepartmentId()
    {
        return $this->department_id;
    }

    public function getClassId()
    {
        return $this->class_id;
    }

    public function getVendorId()
    {
        return $this->vendor_id;
    }

    public function getStyleId()
    {
        return $this->style_id;
    }

    public function getColorId()
    {
        return $this->color_id;
    }

    public function getClsvenstyclr()
    {
        return $this->clsvenstyclr;
    }

    public function getClsvensty()
    {
        return $this->clsvensty;
    }

    public function getIpClsvenstyclr()
    {
        return $this->ip_clsvenstyclr;
    }

    public function getIpClsvensty()
    {
        return $this->ip_clsvensty;
    }

    public function setClsvenstyclr($clsvenstyclr)
    {
        $this->clsvenstyclr = $clsvenstyclr;

        return $this;
    }

    public function setClsvensty($clsvensty)
    {
        $this->clsvensty = $clsvensty;

        return $this;
    }

    public function setCurrentPrice($price)
    {
        $this->current_price = $price;

        return $this;
    }

    public function setOriginalPrice($price)
    {
        $this->original_price = $price;

        return $this;
    }

    private static function getRowData($item)
    {
        $originalPrice = $item['orignal_price'] ?? $item['original_price'];

        return [
            'company_id'         => $item['company_id'],
            'ip_sku'             => $item['ip_sku'],
            'ip_description'     => utf8_encode($item['ip_description']),
            'product_short_name' => $item['product_short_name'],
            'division_id'        => $item['division_id'],
            'department_id'      => $item['department_id'],
            'class_id'           => $item['class_id'],
            'vendor_id'          => $item['vendor_id'],
            'style_id'           => $item['style_id'],
            'color_id'           => $item['color_id'],
            'clsvenstyclr'       => str_pad($item['class_id'], 4, 0, STR_PAD_LEFT)
                                  . str_pad($item['vendor_id'], 5, 0, STR_PAD_LEFT)
                                  . str_pad($item['style_id'], 4, 0, STR_PAD_LEFT)
                                  . str_pad($item['color_id'], 3, 0, STR_PAD_LEFT),
            'clsvensty'          => str_pad($item['class_id'], 4, 0, STR_PAD_LEFT)
                                  . str_pad($item['vendor_id'], 5, 0, STR_PAD_LEFT)
                                  . str_pad($item['style_id'], 4, 0, STR_PAD_LEFT),
            'size_id'            => $item['size_id'],
            'sku'                => $item['sku'],
            'gtin'               => $item['gtin'],
            'created_at'         => $item['created_at'],
            'last_modified_date' => $item['last_modified_date'],
            'wac_code'           => $item['wac_code'],
            'export_flag'        => $item['export_flag'],
            'footbed_id'         => $item['footbed_id'],
            'actual_costs'       => number_format(floatval($item['actual_costs']),2),
            'last_valued_cost'   => number_format(floatval($item['last_valued_cost']),2),
            'original_price'     => number_format(floatval($originalPrice),2),
            'current_price'      => number_format(floatval($item['current_price']),2),
        ];
    }

    private static function getUniqueRowData($item)
    {
        return [
            'company_id' => $item['company_id'],
            'sku'        => $item['sku'],
        ];
    }

    public static function updateVariant($data)
    {
        $variant                 = self::where('id', $data['variantId'])->first();
        $variant->current_price  = $data['current_price'];
        $variant->original_price = $data['original_price'];
        $variant->sku            = $data['sku'];
        $variant->save();
    }

    public static function import($rows, $update = false)
    {
        $variantData   = [];
        $productData   = [];
        $ids           = [];
        $clsvenstyclr  = [];
        $productFields = [
            'company_id',
            'division_id',
            'department_id',
            'class_id',
            'vendor_id',
            'style_id',
            'color_id',
            'clsvenstyclr',
            'clsvensty',
            'ip_clsvenstyclr',
            'ip_clsvensty',
        ];

        $log = new DuplicateSku();

        foreach ($rows->getRecords() as $item) {
            try{
                $row = self::getRowData($item);
                if ( ! $update) {
                    continue;
                }

                if (self::isDuplicateSku(self::getUniqueRowData($item))) {
                    $log->error('Duplicate sku. Variant not imported.', [
                        'sku' => $row['sku'],
                    ]);

                    continue;
                }

                $row = self::normalizeClsvenstyclr($row);
                $dbItem = self::firstOrNew(self::getUniqueRowData($item));
                $productItem = Product::firstOrNew([
                    'ip_clsvenstyclr' => $row['ip_clsvenstyclr'],
                    'company_id' => $row['company_id'],
                ]);

                if (empty($productItem->id)) {
                    $productDescription = Product::getDescription($row['ip_clsvenstyclr'], $row['company_id']);  // todo should replace with clsvensty??
                    $productName = Product::getProductName($row['ip_clsvensty'], $row['company_id']);
                    if (empty($productName)) {
                        $productName = self::getIpDescription($row['ip_clsvenstyclr'], $row['company_id'], $row['sku']);
                        $productItem->publish_changes = false;
                    }
                    $productItem->product_name = ! empty($productName) ? $productName->product_name : '';
                    $productItem->product_description = ! empty($productDescription) ? $productDescription->product_description : null;
                }

                $productItem->fill(self::prepareDataFromRow($row, $productFields));
                $productItem->save();
                $dbItem->fill($row);
                $dirtyFields = $dbItem->getDirty(); // todo getting dirty fields for product when remove duplicate fields from variants table
                if (key_exists('actual_costs', $dirtyFields)) {
                    $dbItem->cost_updated_at = (Carbon::now())->toDateTimeString();
                }
                $dbItem->save();

                if ( ! empty($dirtyFields) && ! empty($row['sku'])) {
                    $ids[] = $row['sku'];
                    $clsvenstyclr[] = $row['ip_clsvenstyclr'];
                }
            }catch (\Exception $e){
                Log::error('Row import '.$item['sku'].' failed: '. $e->getMessage());
            }
        }

        return [$ids, $clsvenstyclr];
    }

    private static function isDuplicateSku($data) : bool
    {
        $data['company_id'] = $data['company_id'] == '02' ? '01' : '02';
        $variant = self::query()
            ->where('sku', $data['sku'])
            ->where('company_id', $data['company_id'])
            ->first();

        return !empty($variant);
    }

    private static function normalizeClsvenstyclr(array $data) : array
    {
        $row = $data;
        $normalizedClass = DB::table('normalized_classes')
            ->where('ip_class_id', $row['class_id'])->first();

        if ($data['company_id'] == '02' && $normalizedClass && $normalizedClass->ip_class_id !== $normalizedClass->norm_class_id) {
            $row['ip_clsvenstyclr'] = $row['clsvenstyclr'];
            $row['ip_clsvensty'] = $row['clsvensty'];
            $row['clsvenstyclr'] = $normalizedClass->norm_class_id . substr($row['clsvenstyclr'], 4);
            $row['clsvensty'] = $normalizedClass->norm_class_id . substr($row['clsvensty'], 4);
        } else {
            $row['ip_clsvenstyclr'] = $row['clsvenstyclr'];
            $row['ip_clsvensty'] = $row['clsvensty'];
        }

        return $row;
    }

    private static function prepareDataFromRow($row, $fields)
    {
        $data = [];
        foreach ($row as $key => $value) {
            if (in_array($key, $fields)) {
                $data[$key] = $value;
            }
        }

        return $data;
    }

    public static function getChunkedShopifyVariantPrice($shopId, $changedAfter, $limit, Callable $callback)
    {
        $query = self::from('products')
            ->select(
                'sv.shopify_variant_id',
                'products.current_price',
                'products.original_price',
                'products.gtin as barcode',
                'd.ava_tax_code as tax_code'
            )->join('departments as d', function ($join) {
                $join->on('d.company_id', '=', 'products.company_id');
                $join->on('d.division_id', '=', 'products.division_id');
                $join->on('d.department_id', '=', 'products.department_id');
            })
            ->join('store_variants as sv', 'sv.variant_id', '=', 'products.id')
            ->join('store_products as sp', 'sp.id', '=', 'sv.store_product_id')
            ->where('sp.store_id', $shopId)
            ->whereNotNull('sp.shopify_product_id');

        if($changedAfter){
            $query->where('products.updated_at', '>', $changedAfter);
        }
        return $query->chunk($limit, $callback);
    }

    public static function getChunkedInventoryItemCost($shopId, $changedAfter, $limit, Callable $callback)
    {
        $query = self::from('products')
            ->select('sv.inventory_item_id', 'products.last_valued_cost')
            ->join('store_variants as sv', 'sv.variant_id', '=', 'products.id')
            ->join('store_products as sp', 'sp.id', '=', 'sv.store_product_id')
            ->where('sp.store_id', $shopId)
            ->whereNotNull('sp.shopify_product_id');

        if($changedAfter){
            $query->where('products.cost_updated_at', '>', $changedAfter);
        }
        return $query->chunk($limit, function ($items) use ($callback) {
            $callback($items);
        });
    }

    public static function getDropshipSkus($clsvenstyclr)
    {
        $skus = self::from('products as p')
            ->selectRaw("group_concat(p.sku) as skus, p.clsvenstyclr")
            ->leftJoin('inventory_quantities as iq', function ($join) {
                $join->on('iq.sku', '=', 'p.sku');
                $join->on('iq.company_id', '=', 'p.company_id');
            })
            ->join('dropship_inventory as di', 'di.gtin', '=', 'p.gtin')
            ->where(function ($query) {
                $query->where('iq.qty', 0);
                $query->orWhereNull('iq.id');
            })
            ->where('di.qty', '>', 0)
            ->whereIn('p.clsvenstyclr', $clsvenstyclr)
            ->groupBy('p.clsvenstyclr')
            ->get();

        $result = [];
        $skus->map(function ($item) use (&$result) {
            $skus = explode(',', $item->skus);
            sort($skus);
            $result[$item->clsvenstyclr] = implode(',', $skus);
        });

        return $result;
    }

    public static function getSkuList($clsvenstyclr, $companyId)
    {
        return self::select('sku')
            ->where('clsvenstyclr', $clsvenstyclr)
            ->where('company_id', $companyId)
            ->get()
            ->map(function($item) {
                return $item->sku;
            })
            ->toArray();
    }

    /**
     * @param $ids
     *
     * @return mixed
     */
    public static function prepareVariantsForMasterProduct($ids)
    {
        return self::from('products as p')
            ->selectRaw("
                mp.id as pid,
                p.id as vid,
                p.footbed_id,
                p.clsvenstyclr,
                p.company_id,
                p.sku,
                p.id vid,
                if(iq.qty>0,'WMS',if(ds.qty>0,'Fulfilled By',0)) 'Fulfillment Type',
                if(p.current_price = p.original_price,p.original_price,p.current_price) price,
                if(p.current_price < p.original_price,p.original_price,null) compare_at_price,
                p.last_valued_cost cost,
                if(iq.qty>0,iq.qty,if(ds.qty>0,ds.qty,0)) quantity,
                p.sku sku,
                p.gtin Barcode,
                p.wac_code,
                p.export_flag,
                s.size_friendly_name size,
                s.size_width width,
                d.ava_tax_code tax_code
            ")
            ->leftJoin('inventory_quantities as iq', function ($join) {
                $join->on('iq.sku', '=', 'p.sku');
                $join->on('iq.company_id', '=', 'p.company_id');
            })
            ->leftJoin('dropship_inventory as ds', 'ds.gtin', '=', 'p.gtin')
            ->join('master_products as mp', function ($join) {
                $join->on('mp.clsvenstyclr', '=', 'p.clsvenstyclr');
                $join->on('mp.company_id', '=', 'p.company_id');
            })
            ->join('sizes as s', function ($join) {
                $join->on('s.size_id', '=', 'p.size_id');
                $join->on('s.vendor_id', '=', 'p.vendor_id');
                $join->on('s.div_id', '=', 'p.division_id');
                $join->on('s.company_id', '=', 'p.company_id');
            })
            ->join('departments as d', function ($join) {
                $join->on('d.department_id', '=', 'mp.department_id');
                $join->on('d.company_id', '=', 'mp.company_id');
                $join->on('d.division_id', '=', 'mp.division_id');
            })
            ->where('p.wac_code', '<', 9)
            ->where('p.export_flag', '!=', 9)
            ->whereIn('mp.id', $ids)
            ->get();
    }

    public static function  getDataForProductFeed()
    {
        $query = <<< EOT
        select
	mp.product_name "Title"
	, p.sku "SKU/Inventory Number"
	, if(dd.division_name like '%%Women%%', 'Womens',if(dd.division_name like '%%men%%','Mens','unisex')) "gender" -- rule
	, trim(dd.division_name) "Category/Item Type"
	, "New" as "Condition"
	, iq.qty as "quantity"
	, p.gtin "EAN/UPC/GTIN"
	, p.original_price "Original Price"
	, p.current_price "Current Price"
	, if(image_1 = '',null,i.image_1) image_1
	, if(image_2 = '',null,i.image_2) image_2
	, if(image_3 = '',null,i.image_3) image_3
	, if(image_4 = '',null,i.image_4) image_4
	, if(image_5 = '',null,i.image_5) image_5
	, if(image_6 = '',null,i.image_6) image_6
	, if(image_7 = '',null,i.image_7) image_7
	, if(image_8 = '',null,i.image_8) image_8
	, if(image_9 = '',null,i.image_9) image_9
    , c.color_name "Color"
    , s.size_friendly_name Size
    , s.size_width "Size Width"
    , null as 'fabric'
    , if(v.brand_name like '%%ABEO %%','ABEO',v.brand_name) Manufacturer
    , p.sku "MPN"
    , mp.product_description as "description"
    , '' as feature_bullet_1
    , '' as feature_bullet_2
    , '' as feature_bullet_3
    -- , null as "seller cost"
    , p.clsvensty "Parent SKU"
    , p.style_id as "style_number"
	, p.clsvenstyclr as "stylecolor_parent"
    , null as "height"
    , null as "length"
    , null as "weight"
    , 'Shoes, Handbags, and Eyewear (New)' Category
    , if(dd.division_name like '%%Women%%', 'Womens',if(dd.division_name like '%%men%%','Mens','unisex-adult')) "department"
   	, 'adult' age_range
   	, 'numeric_range' "shoe_size_class"
   	, 'fabric-and-leather' material
   	, cf.color_family_name
   	, mp.tags search_terms
   	, d.ava_tax_code as tax_code


from products p
	STRAIGHT_JOIN divisions di on di.division_id = p.division_id and di.division_id in (2, 3, 4) and di.company_id in ('01')
	STRAIGHT_JOIN vendors v on v.vendor_id = p.vendor_id and (v.brand_name like '%%abeo%%' or v.feed_channel_advisor=1)
    STRAIGHT_JOIN inventory_quantities iq on iq.sku = p.sku and iq.company_id = p.company_id and iq.qty > 4 and iq.qty is not null
    STRAIGHT_JOIN master_products mp on mp.clsvenstyclr = p.clsvenstyclr and mp.company_id = p.company_id
    STRAIGHT_JOIN sizes s on s.size_id = p.size_id and s.vendor_id = p.vendor_id and s.div_id = p.division_id and s.company_id = p.company_id
    STRAIGHT_JOIN images i on i.clsvenstyclr = p.ip_clsvenstyclr
    STRAIGHT_JOIN departments d on d.department_id = p.department_id and d.company_id = p.company_id and d.division_id = p.division_id
    STRAIGHT_JOIN classes cl on cl.class_id = p.class_id and cl.company_id = p.company_id and cl.division_id = p.division_id and cl.department_id = p.department_id
    STRAIGHT_JOIN colors c on c.clsvenstyclr = p.ip_clsvenstyclr and c.company_id = p.company_id
    STRAIGHT_JOIN color_families cf on c.color_name = cf.color_name and c.company_id = cf.company_id
    STRAIGHT_JOIN divisions dd on dd.division_id = p.division_id and dd.company_id = p.company_id
where p.wac_code < 9 and p.export_flag != 9 and mp.product_name != '' and mp.product_description is not null
EOT;

        $pdo = DB::connection()->getPdo();
        $sth = $pdo->prepare($query);
        $sth->execute();
        $result = $sth->fetchAll(PDO::FETCH_ASSOC);

        return $result;
    }

    public static function refreshUpdatedAt($id)
    {
        self::from('products as p')
            ->join('departments as d', function ($join) {
                $join->on('d.company_id', '=', 'p.company_id');
                $join->on('d.division_id', '=', 'p.division_id');
                $join->on('d.department_id', '=', 'p.department_id');
            })
            ->where('d.id', $id)
            ->update([
                'p.updated_at' => Carbon::now()->toDateTimeString(),
            ]);
    }

    public static function getIpDescription($clsvenstyclr, $companyId, $sku)
    {
        return self::from('products as p')
            ->select('p.ip_description as product_name')
            ->where('p.ip_clsvenstyclr', $clsvenstyclr)
            ->where('p.company_id', $companyId)
            ->where('p.sku', $sku)
            ->first();
    }

    public static function getChunkedInventoryItemIds($storeId, $companyId, Callable $callback)
    {
        return self::select('sv.inventory_item_id', 'ti.quantity')
            ->join('twc_inventory as ti', 'ti.sku', '=', 'products.sku')
            ->join('store_variants as sv', 'sv.variant_id', '=', 'products.id')
            ->join('store_products as sp', 'sp.id', '=', 'sv.store_product_id')
            ->where('products.company_id', $companyId)
            ->where('sp.store_id', $storeId)
            ->chunk(500, $callback);
    }

    public static function getUpsellsVariants(array $clsvenstyclrList)
    {
        $upsellsVariant = self::query()
            ->from('products as p')
            ->select(
                'vu.addon_sku',
                'vu.product_sku',
                'vu.price',
                'pr.current_price as addon_price',
                'p.current_price',
                'p.clsvenstyclr',
                'pr.ip_description',
                'mp.addon_required',
                'mp.addon_discount',
                DB::raw("if(pr.ip_description like '%neut%',1,if(pr.ip_description like '%met%',2,3)) priority_order")
            )->join('variant_upsells as vu', 'vu.product_sku', '=', 'p.sku')
            ->join('products as pr', 'pr.sku', '=', 'vu.addon_sku')
            ->join('master_products as mp', function($join) {
                $join->on('mp.clsvenstyclr', '=', 'p.clsvenstyclr')
                    ->on('mp.company_id', '=', 'p.company_id');
            })
            ->whereIn('p.clsvenstyclr', $clsvenstyclrList)
            ->orderBy('price', 'ASC')
            ->orderBy('priority_order', 'ASC')
            ->get();

        // prepare upsells structure for metafield
        $metafield = [];
        foreach ($upsellsVariant as $item) {
            if (!$item->addon_required && !empty($item->addon_discount) && abs($item->addon_discount - 1) > 0.00001) {
                $addon = [
                    'up'   => floor($item->addon_price * (float)$item->addon_discount),
                    'usku' => $item->addon_sku,
                ];
            } else {
                $addon = [
                    'up'   => $item->price,
                    'usku' => $item->addon_sku,
                ];
            }

            if (empty($metafield)) {
                $metafield[$item->clsvenstyclr] = [
                    $item->product_sku => [$addon],
                ];
            } else {
                if (key_exists($item->clsvenstyclr, $metafield)) {
                    if (key_exists($item->product_sku, $metafield[$item->clsvenstyclr])) {
                        $metafield[$item->clsvenstyclr][$item->product_sku][] = $addon;
                    } else {
                        $metafield[$item->clsvenstyclr][$item->product_sku][] = $addon;
                    }
                } else {
                    $metafield[$item->clsvenstyclr] = [
                        $item->product_sku => [$addon],
                    ];
                }
            }
        }

        return $metafield;
    }

    public static function getWithQuantityByShopifyVariantIds($vids, $storeId, $companyId)
    {
        return self::select(
            'products.id',
            'products.sku',
            'products.company_id',
            'products.export_flag',
            'products.wac_code',
            'sv.inventory_item_id',
            'sv.shopify_variant_id',
            DB::raw('(if(di.qty is not null, di.qty, 0) + if(iq.qty is not null, iq.qty, 0)) as qty'),
            DB::raw('if(di.qty is not null, di.qty, 0) as dropship_qty')
        )->join('store_variants as sv', function ($join) {
                $join->on('sv.variant_id', '=', 'products.id');
            })
            ->join('store_products as sp', function ($join) use ($storeId){
                $join->on('sp.id', '=', 'sv.store_product_id');
                $join->on('sp.store_id', '=', DB::raw($storeId));
            })
            ->leftJoin('inventory_quantities as iq', function ($join) {
                $join->on('iq.sku', '=', 'products.sku');
                $join->on('iq.company_id', '=', 'products.company_id');
            })
            ->leftJoin('dropship_inventory as di', 'di.gtin', '=', 'products.gtin')
            ->where('products.company_id', $companyId)
            ->whereIn('sv.shopify_variant_id',$vids)
            ->where('sp.store_id', $storeId)
            ->get();
    }

    public static function getWarehouseQuatityByShopifyVariantIds($vids, $storeId, $companyId){
        return self::select(
            'products.id',
            'products.sku',
            'products.company_id',
            'products.export_flag',
            'products.wac_code',
            'sv.inventory_item_id',
            'ssw.shopify_location_id',
            'ssw.warehouse_id as warehouse_id',
            DB::raw('if(w.platform = "dropship", if(di.qty is not null, di.qty, 0), if(wi.available_qty is not null, wi.available_qty, 0)) as warehouse_qty')
        )->join('store_variants as sv', function ($join) {
            $join->on('sv.variant_id', '=', 'products.id');
        })
            ->join('store_products as sp', function ($join) use ($storeId){
                $join->on('sp.id', '=', 'sv.store_product_id');
                $join->on('sp.store_id', '=', DB::raw($storeId));
            })
            ->join('shopify_store_warehouses as ssw', function ($join) use ($storeId){
                $join->on('ssw.shopify_store_id', '=', DB::raw($storeId));
            })
            ->join('warehouses as w', 'w.id', 'ssw.warehouse_id')
            ->leftJoin('warehouse_inventory as wi', function ($join) {
                $join->on('wi.sku', '=', 'products.sku');
                $join->on('wi.warehouse_id', '=', 'w.id');
            })
            ->leftJoin('dropship_inventory as di', 'di.gtin', '=', 'products.gtin')
            ->where('products.company_id', $companyId)
            ->whereIn('sv.shopify_variant_id',$vids)
            ->where('sp.store_id', $storeId)
            ->orderBy('sv.inventory_item_id')
            ->get();
    }

    public static function getPosQtyByShopifyVariantIds($vids, $storeId, $companyId)
    {
        return self::select(
            'products.id',
            'products.sku',
            'products.company_id',
            'products.export_flag',
            'products.wac_code',
            'sv.inventory_item_id',
            'sv.shopify_variant_id',
            DB::raw('if(iqr.qty is not null, iqr.qty, 0) as pos_qty')
        )->join('store_variants as sv', function ($join) {
            $join->on('sv.variant_id', '=', 'products.id');
        })
            ->join('store_products as sp', function ($join) use ($storeId){
                $join->on('sp.id', '=', 'sv.store_product_id')
                    ->on('sp.store_id', '=', DB::raw($storeId));
            })
            ->join('inventory_quantities_retail as iqr', 'iqr.sku', '=', 'products.sku')
            ->where('products.company_id', $companyId)
            ->whereIn('sv.shopify_variant_id', $vids)
            ->get();
    }

    public static function getWithQuantityBySkus($skus, $companyId)
    {
        return self::select(
            'p.id',
            'p.sku',
            DB::raw('if(p.company_id="02" and p.export_flag=20 and p.wac_code="06", 1000, (if(iq.qty is not null, iq.qty, 0) + if(di.qty is not null, di.qty, 0))) as quantity'))
            ->from('products as p')
            ->leftJoin('inventory_quantities as iq', function ($join) {
                $join->on('iq.sku', '=', 'p.sku');
                $join->on('iq.company_id', '=', 'p.company_id');
            })
            ->leftJoin('dropship_inventory as di', 'di.gtin', '=', 'p.gtin')
            ->where('p.company_id', $companyId)
            ->whereIn('p.sku',$skus)
            ->get();
    }

    /**
     * @param $sku
     *
     * @return mixed
     */
    public static function getFirstVariantBySku($sku)
    {
        return self::select('id', 'clsvenstyclr', 'company_id')
            ->where('sku', $sku)->first();
    }

    /**
     * @param string $createdAfter
     * @param int $limit
     *
     * @return mixed
     */
    public static function getDataForShiphero($createdAfter ,$limit)
    {
        return self::select(
                'p.id',
                'p.ip_description',
                'p.sku',
                'p.gtin',
                'p.current_price',
                DB::raw('if(iq.qty IS NOT NULL, iq.qty, 0) AS primary_qty'),
                DB::raw('if(di.qty IS NOT NULL, di.qty, 0) AS dropship_qty'),
                'v.brand_name'
            )
            ->from('products as p')
            ->leftJoin('inventory_quantities AS iq', function ($join) {
                $join->on('iq.sku', '=', 'p.sku');
                $join->on('iq.company_id', '=', 'p.company_id');
            })
            ->leftJoin('dropship_inventory AS di', 'di.gtin', '=', 'p.gtin')
            ->join('vendors AS v', function($join) {
                $join->on('v.company_id', '=', 'p.company_id');
                $join->on('v.vendor_id', '=', 'p.vendor_id');
            })
            ->leftJoin('store_variants as sv', 'sv.variant_id', '=', 'p.id')
            ->whereNull('sv.id')
            ->whereNotNull('p.current_price')
            ->where('p.created_at', '>', $createdAfter)
            ->whereNull('p.shiphero_id')
            ->take($limit)
            ->get();
    }

    /**
     * @param string $sku
     * @param string $createdAfter
     *
     * @return mixed
     */
    public static function getBySkuWithoutShipheroId(string $sku)
    {
        return self::where('sku',$sku)
            ->whereNull('products.shiphero_id')
            ->first();
    }

    /**
     * @param string $sku
     * @param string $createdAfter
     *
     * @return mixed
     */
    public static function getBySku(string $sku)
    {
        return self::where('sku',$sku)
            ->first();
    }

    /**
     * @param string $sku
     *
     * @return mixed
     */
    public static function getBillingItemBySku(string $sku)
    {
        return self::select(
                'mp.product_name as name',
                'products.sku',
                's.size_friendly_name as size',
                'c.color_name as color'
            )
            ->where('products.sku', $sku)
            ->join('master_products as mp', function($join) {
                $join->on('mp.company_id', 'products.company_id');
                $join->on('mp.clsvenstyclr', 'products.clsvenstyclr');
            })
            ->join('colors as c', function ($join) {
                $join->on('c.clsvenstyclr', 'products.ip_clsvenstyclr');
                $join->on('c.company_id', 'products.company_id');
            })
            ->join('sizes as s', function($join) {
                $join->on('s.vendor_id', '=', 'products.vendor_id');
                $join->on('s.size_id', '=', 'products.size_id');
                $join->on('s.div_id', '=', 'products.division_id');
                $join->on('s.company_id', '=', 'products.company_id');
            })
            ->orderBy('products.id')
            ->first();
    }

    /**
     * @param array $skus
     *
     * @return mixed
     */
    public static function getBySkus(array $skus)
    {
        return self::whereIn('sku', $skus)
            ->get(['actual_costs', 'cost_updated_at', 'sku', 'id']);
    }

    /**
     * @param string $sku
     *
     * @return mixed
     */
    public static function getVendorNameByProductSku(string $sku)
    {
        return self::select(
                'v.brand_name'
            )
            ->from('products as p')
            ->join('vendors AS v', function($join) {
                $join->on('v.company_id', '=', 'p.company_id');
                $join->on('v.vendor_id', '=', 'p.vendor_id');
            })
            ->where('p.sku', $sku)
            ->first();
    }

    /**
     * @param int $id
     * @param string $shipheroId
     */
    public static function updateVariantFromShiphero($id, $shipheroId)
    {
        self::where('id', $id)
            ->update([
                'shiphero_id'         => $shipheroId,
                'shiphero_created_at' => Carbon::now()->toDateTimeString()
            ]);
    }

    public static function getLineItemInfoBySkus($skus)
    {
        return self::select('p.sku', 'p.gtin', 'i.image_1', 'v.brand_name')->from('products as p')
            ->join('images as i', 'i.clsvenstyclr', '=', 'p.ip_clsvenstyclr')
            ->join('vendors as v', function($join) {
                $join->on('v.company_id', '=', 'p.company_id');
                $join->on('v.vendor_id', '=', 'p.vendor_id');
            })
            ->whereIn('p.sku', $skus)
            ->get();
    }

    /**
     * @param $gtin
     *
     * @return \Illuminate\Database\Eloquent\Builder|Model|object|null
     */
    public static function getSkuAndProductName($gtins)
    {
        $preparedGtins = [];
        foreach ($gtins as $gtin) {
            if (! Str::startsWith($gtin, '00')) {
                $gtin = '00'.$gtin;
            }
            $preparedGtins[] = $gtin;
        }

        $result = [];
        self::query()
            ->select('p.gtin', 'p.sku', 'mp.product_name')
            ->from('products as p')
            ->join('master_products as mp', function($join) {
                $join->on('mp.company_id', 'p.company_id');
                $join->on('mp.clsvenstyclr', 'p.clsvenstyclr');
            })
            ->whereIn('p.gtin', $preparedGtins)
            ->get()
            ->map(function($item) use (&$result) {
                $result[$item->gtin] = [
                        'sku' => $item->sku,
                        'product_name' => $item->product_name
                    ];

                return $item;
            });

        return $result;
    }

    public static function getSizesBy($field, $data)
    {
        $result = [];

        self::query()
            ->selectRaw("
                concat(concat(trim(dd.division_name),' > '),d.department_name) product_type,
                sf.name size,
                p.$field,
                mp.tags
            ")
            ->from('products as p')
            ->join('master_products as mp', function($join) {
                $join->on('p.company_id', '=', 'mp.company_id')
                    ->on('p.clsvenstyclr', '=', 'mp.clsvenstyclr');
            })
            ->join('sizes as s', function($join) {
                $join->on('p.company_id', '=', 's.company_id')
                    ->on('p.division_id', '=', 's.div_id')
                    ->on('p.vendor_id', '=', 's.vendor_id')
                    ->on('p.size_id', '=', 's.size_id');
            })
            ->join('size_families as sf', 'sf.id', '=', 's.size_family_id')
            ->join('departments as d', function ($join) {
                $join->on('d.department_id', '=', 'mp.department_id')
                    ->on('d.company_id', '=', 'mp.company_id')
                    ->on('d.division_id', '=', 'mp.division_id');
            })
            ->join('divisions as dd', function ($join) {
                $join->on('dd.company_id', '=', 'mp.company_id')
                    ->on('dd.division_id', '=', 'mp.division_id');
            })
            ->whereIn('p.'.$field, $data)
            ->where('mp.product_name', 'not like', '%gift%')
            ->where('mp.product_name', 'not like', '%$%')
            ->get()
            ->reject(function($item) {
                return stripos($item->product_type, 'accessories') !== false ||
                    stripos($item->product_type, 'promotion') !== false;
            })
            ->map(function ($item) use ($field, &$result) {
                $tags = explode(',', $item->tags);
                $genderTag = array_filter($tags, function ($tag) {
                    return strpos($tag, 'gender_') !== false;
                });

                if (!empty($genderTag)) {
                    $result[$item->{$field}] = [
                        'size' => $item->size,
                        'gender' => str_replace('gender_', '', array_pop($genderTag))
                    ];
                }
            });

        return $result;
    }

    public static function getNames($data)
    {
        $query = self::query()
            ->from('products as p')
            ->select(['mp.product_name', 'p.sku', 'p.gtin'])
            ->distinct()
            ->join('master_products as mp', function($join) {
                $join->on('mp.clsvenstyclr', '=', 'p.clsvenstyclr');
                $join->on('mp.company_id', '=', 'p.company_id');
            });

        if (!empty($data['skus'])) {
            $query->whereIn('sku', $data['skus']);
        }

        if (!empty($data['gtins'])) {
            $query->orWhereIn('gtin', $data['gtins']);
        }

        return $query->get();
    }

    /**
     * @param string $upc
     * @return Variant|null
     */
    public static function getProductByUPC(string $upc): ?Variant
    {
        return self::where('gtin', $upc)->first();
    }

    /**
     * @param Product $masterProduct
     *
     * @return \Illuminate\Database\Eloquent\Builder[]|\Illuminate\Database\Eloquent\Collection
     */
    public static function getVariantsForStoreProduct(Product $masterProduct)
    {
        return self::query()
            ->select(
                'p.id',
                'p.sku',
                's.size_friendly_name as option_1',
                's.size_width as option_2')
            ->from('products as p')
            ->join('sizes as s', function ($join) use ($masterProduct) {
                $join->on('s.size_id', '=', 'p.size_id');
                $join->on('s.vendor_id', '=', DB::raw($masterProduct->vendor_id));
                $join->on('s.div_id', '=', DB::raw($masterProduct->division_id));
                $join->on('s.company_id', '=', DB::raw($masterProduct->company_id));
            })
            ->where('clsvenstyclr', $masterProduct->clsvenstyclr)
            ->where('p.company_id', $masterProduct->company_id)
            ->where('p.wac_code', '<', 9)
            ->where('p.export_flag', '!=', 9)
            ->get();
    }

    public function setCostUpdatedAt($updatedAt)
    {
        $this->cost_updated_at = $updatedAt;

        return $this;
    }

    public static function getQueryForCsvExport()
    {
        return self::query()
            ->select(
                [
                    'p.id',
                    'ip_description',
                    'wac_code',
                    'ip_clsvensty',
                    'ip_clsvenstyclr',
                    'p.sku',
                    'p.gtin',
                    'color_name',
                    'brand_name',
                    'size_friendly_name',
                    'export_flag',
                    'footbed_id',
                    'actual_costs',
                    'last_valued_cost',
                    'original_price',
                    'current_price',
                    'p.company_id',
                    'p.department_id',
                    'p.division_id',
                    'p.vendor_id',
                    DB::raw('if(original_price != current_price,"on_sale","full_price") price_status'),
                    'iq.qty as ndcd_oh',
                    'ds.qty as ds_oh'
                ])
            ->from('products as p')
            ->join('inventory_quantities as iq', function ($join) {
                $join->on('iq.sku', '=', 'p.sku');
                $join->on('iq.company_id', '=', 'p.company_id');
            })
            ->leftJoin('dropship_inventory as ds', 'ds.gtin', '=', 'p.gtin')
            ->join('colors as c', function ($join) {
                $join->on('c.clsvenstyclr', '=', 'p.ip_clsvenstyclr');
                $join->on('c.company_id', '=', 'p.company_id');
            })
            ->join('vendors as v', function($join) {
                $join->on('v.company_id', '=', 'p.company_id');
                $join->on('v.vendor_id', '=', 'p.vendor_id');
            })
            ->join('sizes as s', function($join) {
                $join->on('s.vendor_id', '=', 'p.vendor_id');
                $join->on('s.size_id', '=', 'p.size_id');
                $join->on('s.div_id', '=', 'p.division_id');
                $join->on('s.company_id', '=', 'p.company_id');
            })
            ->orderBy('p.id');
    }

    public static function getProductsSubscriptionSizes($clsvenstyclrs)
    {
        $size = [];
        $width = [];
        $footbed = [];
        $gender = [];
        $products = self::select(
            's.size_friendly_name as size',
            's.size_width as width',
            'products.footbed_id as footbed',
            'mp.gender as gender'
        )
            ->join('master_products as mp', function($join) {
                $join->on('products.clsvenstyclr', '=', 'mp.clsvenstyclr');
                $join->on('products.company_id', '=', 'mp.company_id');
            })
            ->leftJoin('sizes as s', function ($join) {
                $join->on('products.company_id', '=', 's.company_id');
                $join->on('products.division_id', '=', 's.div_id');
                $join->on('products.vendor_id', '=', 's.vendor_id');
                $join->on('products.size_id', '=', 's.size_id');
            })
            ->whereIn('products.clsvenstyclr', $clsvenstyclrs)
            ->get();

        foreach ($products as $product)
        {
            if(!empty($product->size)) {
                $size[] = $product->size;
            }
            if(!empty($product->width)) {
                $width[] = $product->width;
            }
            if(!empty($product->footbed)) {
                $footbed[] = $product->footbed;
            }
            if(!empty($product->gender)) {
                $gender[] = $product->gender;
            }
        }

        $size = array_unique($size);
        $width = array_unique($width);
        $footbed = array_unique($footbed);
        $gender = array_unique($gender);
        sort($size);
        sort($width);
        sort($footbed);
        sort($gender);

        return ['size' => $size, 'width' => $width, 'gender' => $gender, 'footbed' => $footbed];
    }

    public function isVirtual(): bool{
        $virtualProductWacCode = 6;
        $virtualProductExportFlag = 20;
        if ($this->getCompanyId() === '02' &&
            $this->getExportFlag() === $virtualProductExportFlag &&
            $this->getWacCode() === $virtualProductWacCode) {
            return true;
        }
        return false;
    }

    /*
    |--------------------------------------------------------------------------
    | RELATIONS
    |--------------------------------------------------------------------------
    */

    public function storeVariant()
    {
        return $this->hasOne(StoreVariant::class);
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES
    |--------------------------------------------------------------------------
    */

    /*
    |--------------------------------------------------------------------------
    | ACCESORS
    |--------------------------------------------------------------------------
    */

    /*
    |--------------------------------------------------------------------------
    | MUTATORS
    |--------------------------------------------------------------------------
    */
}
