<?php

namespace App\Models;

use App\Traits\ProductMethods;
use Illuminate\Database\Eloquent\Model;
use Backpack\CRUD\CrudTrait;
use Illuminate\Support\Facades\DB;
use function JmesPath\search;
use PDO;

/**
 * Class Vendor
 *
 * @package App\Models
 * @property $vendor_id
 * @property $brand_name
 * @property $company_id
 * @property $updated_at
 * @property $feed_channel_advisor
 *
 */
class Vendor extends Model
{
    use CrudTrait, Importable, ProductMethods;

    /*
    |--------------------------------------------------------------------------
    | GLOBAL VARIABLES
    |--------------------------------------------------------------------------
    */

    protected $table = 'vendors';
    protected $primaryKey = 'id';
    // public $timestamps = false;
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

    private static function getRowData($item)
    {
        return [
            'vendor_id'  => $item['vendor_id'],
            'brand_name' => utf8_encode($item['brand_name']),
            'company_id' => $item['company_id'],
        ];
    }

    private static function getUniqueRowData($item)
    {
        return [
            'company_id' => $item['company_id'],
            'vendor_id'  => $item['vendor_id'],
        ];
    }

    public function getId()
    {
        return $this->vendor_id;
    }

    public static function updateVendorNameByProductId($id, $vendor)
    {
        return self::from('vendors as v')
            ->join('master_products as mp', function ($join) {
                $join->on('v.vendor_id', '=', 'mp.vendor_id');
                $join->on('v.company_id', '=', 'mp.company_id');
            })
            ->where('mp.id', $id)
            ->update([
                'brand_name' => $vendor,
            ]);
    }

    public function updateVendor(int $id, array $vendorData)
    {
        return tap($this->findOrFail($id))->update([
            'vendor_id' => $vendorData['vendor_id'],
            'brand_name' => $vendorData['brand_name'],
            'company_id' => $vendorData['company_id'],
            'feed_channel_advisor' => $vendorData['feed_channel_advisor'],
        ]);
    }

    public static function getAbeoBrand()
    {
        return self::select('id', 'vendor_id', 'brand_name')->where('brand_name', 'like', '%%abeo%%')->get();
    }

    public static function getBrands($search, $companyId)
    {
        return self::query()
            ->select('id', 'vendor_id', 'brand_name')
            ->where('brand_name', 'like', '%'.$search.'%')
            ->where('company_id', $companyId)
            ->get();
    }

    public function triggerChannelFeed($status)
    {
        $this->feed_channel_advisor = $status;

        return $this;
    }

    public static function getStoresMappedToVendors()
    {
        return self::selectRaw("
        id
        , vendor_id
        , brand_name
        , if(brand_name like '%%abeo%%','1,3',
		if(brand_name like '%%acorn%%','3',
		if(brand_name like '%%aetrex%%','3',
		if(brand_name like '%%alegria%%','3',
		if(brand_name like '%%Aravon%%','1,3',
		if(brand_name like '%%BeautiFeel%%','1,3',
		if(brand_name like '%%bernie%%','3',
		if(brand_name like '%%bionica%%','1,3',
		if(brand_name like '%%birken%%','1,3',
		if(brand_name like '%%born%%','1,3',
		if(brand_name like '%%brooks%%','1,3',
		if(brand_name like '%%bzees%%','1,3',
		if(brand_name like '%%clarks%%','1,3',
		if(brand_name like '%%comfortiva%%','3',
		if(brand_name like '%%dansko%%','1,3',
		if(brand_name like '%%tate%%','3',
		if(brand_name like '%%drew%%','1,3',
		if(brand_name like '%%dunham%%','1,3',
		if(brand_name like '%%origns%%','3',
		if(brand_name like '%%earth%%','1,3',
		if(brand_name like '%%spirit%%','1,3',
		if(brand_name like '%%street%%','3',
		if(brand_name like '%%ecco%%','1,3',
		if(brand_name like '%%elastic%%','3',
		if(brand_name like '%%finn%%','1',
		if(brand_name like '%%fitflop%%','1',
		if(brand_name like '%%footsmart%%','3',
		if(brand_name like '%%footworks%%','3',
		if(brand_name like '%%fox river%%','1,3',
		if(brand_name like '%%dunham%%','1,3',
		if(brand_name like '%%geox%%','1,3',
		if(brand_name like '%%gravity%%','1,3',
		if(brand_name like '%%halfinger%%','1,3',
		if(brand_name like '%%hush%%','3',
		if(brand_name like '%%instant%%','3',
		if(brand_name like '%%JJ foot%%','3',
		if(brand_name like '%%jkoda%%','1,3',
		if(brand_name like '%%keen%%','1,3',
		if(brand_name like '%%klogs%%','1,3',
		if(brand_name like '%%artiste%%','1,3',
		if(brand_name like '%%lifestride%%','3',
		if(brand_name like '%%MBT%%','1,3',
		if(brand_name like '%%mephisto%%','1,3',
		if(brand_name like '%%merril%%','1,3',
		if(brand_name like '%%naot%%','1,3',
		if(brand_name like '%%national%%','1,3',
		if(brand_name like '%%natural sould%%','3',
		if(brand_name like '%%naturalizer%%','3',
		if(brand_name like '%%olukai%%','1,3',
		if(brand_name like '%%pedfix%%','1,3',
		if(brand_name like '%%pikolinos%%','1,3',
		if(brand_name like '%%propet%%','1,3',
		if(brand_name like '%%reiker%%','1,3',
		if(brand_name like '%%rockport%%','1,3',
		if(brand_name like '%%homm%%','3',
		if(brand_name like '%%ryka%%','3',
		if(brand_name like '%%saucony%%','1,3',
		if(brand_name like '%%sierra west%%','1,3',
		if(brand_name like '%%simcan%%','3',
		if(brand_name like '%%smartwool%%','1,3',
		if(brand_name like '%%sockwell%%','1,3',
		if(brand_name like '%%sofft%%','1,3',
		if(brand_name like '%%softsports%%','3',
		if(brand_name like '%%softstyles%%','3',
		if(brand_name like '%%sorel%%','1,3',
		if(brand_name like '%%spenco%%','3',
		if(brand_name like '%%spring step%%','1,3',
		if(brand_name like '%%stretchies%%','3',
		if(brand_name like '%%taos%%','1,3',
		if(brand_name like '%%tara%%','1,3',
		if(brand_name like '%%walkin companyg%%','1',
		if(brand_name like '%%trotters%%','1,3',
		if(brand_name like '%%twc%%','1',
		if(brand_name like '%%raffini%%','1,3',
		if(brand_name like '%%cradles%%','1,3',
		if(brand_name like '%%worlds%%','3',
		if(brand_name like '%%zealand%%','1,3',0
		))))))))))))))))))))))))))))))))))))))))))))))))))))))))))))))))))))))))))))
	) site_map")->orderBy('brand_name', 'ASC')->get();
    }

    public static function prepareQuery($itemId)
    {
        return self::select('mp.clsvenstyclr')
            ->join('master_products as mp', function ($join) {
                $join->on('mp.company_id', '=', 'vendors.company_id');
                $join->on('mp.vendor_id', '=', 'vendors.vendor_id');
            })
            ->where('vendors.id', $itemId);
    }

    /**
     * @param array $params
     *
     * @return mixed
     */
    public static function getVendorsStatuses(array $params = [])
    {
        $query = <<<SQL
SELECT 
    brand_name,
    COUNT(DISTINCT mp.clsvenstyclr) products,
    COUNT(DISTINCT IF(product_description IS NULL, mp.clsvenstyclr, NULL)) missing_description,
    COUNT(DISTINCT IF((image_1 IS NULL OR image_1 = '')
                AND (image_2 IS NULL OR image_2 = '')
                AND (image_3 IS NULL OR image_3 = '')
                AND (image_4 IS NULL OR image_4 = '')
                AND (image_5 IS NULL OR image_5 = '')
                AND (image_6 IS NULL OR image_6 = '')
                AND (image_7 IS NULL OR image_7 = '')
                AND (image_8 IS NULL OR image_8 = '')
                AND (image_9 IS NULL OR image_9 = ''),
            mp.clsvenstyclr,
            NULL)) missing_images,
    COUNT(DISTINCT IF(IF(image_1 IS NULL or image_1 = '', 0, 1) 
					+ IF(image_1 IS NULL or image_2 = '', 0, 1) 
					+ IF(image_3 IS NULL or image_3 = '', 0, 1) 
					+ IF(image_4 IS NULL or image_4 = '', 0, 1) 
					+ IF(image_5 IS NULL or image_5 = '', 0, 1) 
					+ IF(image_6 IS NULL or image_6 = '', 0, 1) 
					+ IF(image_7 IS NULL or image_7 = '', 0, 1) 
					+ IF(image_8 IS NULL or image_8 = '', 0, 1) 
					+ IF(image_9 IS NULL or image_9 = '', 0, 1) = 1,
            mp.clsvenstyclr,
            NULL)) has_only_one_image,
    COUNT(IF(publish_changes = 0, 1, NULL)) in_draft,
    COUNT(IF(pub IS NULL, 1, NULL)) not_published,
    COUNT(IF(c.color_name IS NULL, 1, NULL)) missing_color
FROM
    master_products mp
        LEFT JOIN
    images i ON i.clsvenstyclr = mp.ip_clsvenstyclr
        LEFT JOIN
    vendors v ON v.vendor_id = mp.vendor_id AND v.company_id = mp.company_id
        LEFT JOIN
    colors c ON c.clsvenstyclr = mp.ip_clsvenstyclr AND c.company_id = mp.company_id
        LEFT JOIN
    (SELECT 
        product_id, MIN(created_at) pub
    FROM
        store_products
    GROUP BY 1) sp ON mp.id = sp.product_id
        INNER JOIN
    master_product_quantities mpq ON mpq.product_id = mp.id
WHERE
    mpq.eligible_quantity > 0
GROUP BY 1
SQL;

        if (isset($params['sort_by']) && isset($params['order'])) {
            $query .= " ORDER BY {$params['sort_by']} {$params['order']}";
        } else {
            $query .= " ORDER BY not_published DESC";
        }

        if (!empty($params['page']) && !empty($params['limit'])) {
            $offset = ($params['page'] - 1) * $params['limit'];
            $query .= " LIMIT {$params['limit']} OFFSET {$offset}";
        }

        return self::executeQuery($query);
    }

    private static function executeQuery($query, $type = PDO::FETCH_ASSOC)
    {
        $pdo = DB::connection()->getPdo();
        $sth = $pdo->prepare($query);
        $sth->execute();
        $result = $sth->fetchAll($type);

        return $result;
    }

    /*
    |--------------------------------------------------------------------------
    | RELATIONS
    |--------------------------------------------------------------------------
    */

    public function stores()
    {
        return $this->belongsToMany(ShopifyStore::class, 'shopify_store_vendor', 'vendor_id', 'store_id');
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
