<?php

namespace App\Models;

use App\Models\Warehouse\Warehouse;
use App\Services\Encryptor;
use Backpack\CRUD\CrudTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

/**
 * Class ShopifyStore
 *
 * @package App\Models
 * @property $id
 * @property $myshopify_domain
 * @property $company_id
 * @property $token
 * @property $token_1
 * @property $token_2
 * @property $token_3
 * @property $token_4
 * @property $token_5
 * @property $primary_location_id
 * @property $dropship_location_id
 * @property $pos_location_id
 */
class ShopifyStore extends Model
{
    use CrudTrait;
    /*
   |--------------------------------------------------------------------------
   | GLOBAL VARIABLES
   |--------------------------------------------------------------------------
   */

     protected $primaryKey = 'id';
    // public $timestamps = false;
    // protected $guarded = ['id'];
    // protected $hidden = [];
    // protected $dates = [];

    protected static $unguarded = true;
    protected $table = 'shopify_stores';

    private $encryptor;
    /*
   |--------------------------------------------------------------------------
   | FUNCTIONS
   |--------------------------------------------------------------------------
   */

    public function warehouses(): BelongsToMany
    {
        return $this->belongsToMany(Warehouse::class, 'shopify_store_warehouses', 'shopify_store_id', 'warehouse_id')->withPivot('shopify_location_id');
    }

    public function __construct()
    {
        parent::__construct();
        $this->encryptor = new Encryptor();
    }

    public function getPrimaryLocationId()
    {
        return $this->primary_location_id;
    }

    public function getDropshipLocationId()
    {
        return $this->dropship_location_id;
    }

    public function getShopByShopifyDomain($shopifyDomain)
    {
        return $this->where('myshopify_domain', $shopifyDomain)->first();
    }

    public static function getByShopifyDomain($domain)
    {
        return self::where('myshopify_domain', $domain)->first();
    }

    public function getSalesChannelsIds()
    {
        return $this->select('storefront_api_channel_id')
            ->where('id', $this->id)
            ->whereNotNull('storefront_api_channel_id')
            ->get()
            ->pluck('storefront_api_channel_id')
            ->toArray();
    }

    /**
     * @param null $tokenNumber
     *
     * @return string
     * @throws \Exception
     */
    public function getToken($tokenNumber = null)
    {
        if (empty($tokenNumber)) {
            $token =  $this->token;
        } elseif (is_numeric($tokenNumber) && $tokenNumber > 0) {
            $t = 'token_' . $tokenNumber;
            $token = $this->{$t} ?? null;
        }

        if (empty($token)) {
            throw new \Exception('Token is empty');
        }

        return $this->encryptor->decrypt($token);
    }

    /**
     * @return mixed
     */
    public function getShopifyDomain()
    {
        return $this->myshopify_domain;
    }

    public function getCompanyId()
    {
        return $this->company_id;
    }

    /**
     * @return int
     */
    public function getId() : int
    {
        return $this->id;
    }

    public function getPosLocation()
    {
        return $this->pos_location_id;
    }

    public static function getAllEnabled()
    {
        return self::enabled()->get();
    }

    public static function getAll()
    {
        return self::all();
    }

    public static function getStoresWithDropshipWarehouse()
    {
        return self::where('myshopify_domain', 'like', '%walkingco%')
            ->orWhere('myshopify_domain', 'like', '%footsmart%')
            ->get();
    }

    public function getAllEnabledAsOptions()
    {
        return $this->select('id', 'name')
            ->where('enabled',true)
            ->get()
            ->toArray();
    }

    public function scopeEnabled($query)
    {
        return $query->where('enabled', true);
    }

    /**
     * @param array $pids
     *
     * @return array
     */
    public function getShopifyMasterProducts(array $pids) : array
    {
        $variantsMap = [];
        $shopifyMasterProducts = [];
        $products = Product::prepareMasterProduct($pids, $this->id);
        Variant::prepareVariantsForMasterProduct($pids)->map(function ($variant) use (&$variantsMap) {
            $variantsMap[$variant->pid][] = $variant;
        });

        foreach ($products as $product) {
            $mpVariants = [];
            $productId = $product->id;
            foreach ($variantsMap as $pid => $variants) {
                if ($productId === $pid) {
                    foreach ($variants as $variant) {
                        $mpVariants[] = $variant;
                    }
                }
            }
            for ($i = 1; $i < 10; $i++) {
                if ( ! empty($product['image_'.$i])) {
                    $product['image_'.$i] = Image::getImageLink($product, 'image_'.$i, true);
                }
            }
            $product['variant_image'] = Image::getImageLink($product, 'variant_image', true);
            $product->handle = Str::slugShopifyHandle($product->handle);
            $product->mpVariants = $mpVariants;
            $shopifyMasterProducts[] = new ShopifyMasterProduct($this, $product);
        }

        return $shopifyMasterProducts;
    }

    public static function getPublishedStoreNames(array $publishedIds) : array
    {
        return self::select('name')
            ->whereIn('id', $publishedIds)
            ->get()
            ->map(function ($item) {
                return $item->name;
            })
            ->toArray();
    }

    public static function getStoreById($id)
    {
        return self::where('id', $id)->first();
    }

    public static function getIdByShopifyDomain($domain)
    {
        $store = self::where('myshopify_domain', $domain)->first();

        return !empty($store) ? $store->id : null;
    }

    /*
  |--------------------------------------------------------------------------
  | RELATIONS
  |--------------------------------------------------------------------------
  */
    public function vendors()
    {
        return $this->belongsToMany(Vendor::class, 'shopify_store_vendor', 'store_id', 'vendor_id');
    }

    public function storeProducts()
    {
        return $this->hasMany(StoreProduct::class);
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

    public function setTokenAttribute($value)
    {
        if (strlen($value) < 50) {
            $this->attributes['token'] = $this->encryptor->encrypt($value);
        }
    }

    public function getEncryptedToken($token)
    {
        return $this->encryptor->encrypt($token);
    }

    public static function getByDomainOrAllEnabled(string $domain = null)
    {
        if ($domain) {
            return self::where('myshopify_domain', $domain)->get();
        } else {
            return self::getAllEnabled();
        }
    }

    public function hasRetailLocation()
    {
        return !empty($this->pos_location_id);
    }
}
