<?php /** @noinspection SqlNoDataSourceInspection */

namespace App\Models;

use Backpack\CRUD\CrudTrait;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use PDO;
use App\Models\Review;

/**
 * Class Product
 *
 * @package App\Models
 * @property $id
 * @property $clsvensty
 * @property $clsvenstyclr
 * @property $ip_clsvenstyclr
 * @property $ip_clsvensty
 * @property $company_id
 * @property $product_name
 * @property $product_description
 * @property $division_id
 * @property $department_id
 * @property $class_id
 * @property $vendor_id
 * @property $style_id
 * @property $color_id
 * @property $updated_at
 * @property $tags
 * @property $ip_metafield
 * @property $metafield_updated_at
 * @property $images_updated_at
 * @property $publish_changes
 * @property $product_gender_id
 * @property $active
 * @property $available
 * @property $gender
 * @property $addons_group_id
 * @property $addon_required
 * @property boolean $size_matched
 * @property $addon_discount
 */
class Product extends Model
{
    use CrudTrait;

    protected static $unguarded = true;
    protected $table = 'master_products';
    const CREATED_AT = null;
    protected $casts = [
        'active' => 'boolean',
        'addon_required' => 'boolean',
        'addon_discount' => 'float'
    ];

    public function gender()
    {
        return $this->belongsTo(ProductGender::class);
    }

    /*
    |--------------------------------------------------------------------------
    | FUNCTIONS
    |--------------------------------------------------------------------------
    */

    public static function getUniqueRowData($item)
    {
        return [
            'clsvenstyclr' => $item['clsvenstyclr'],
        ];
    }

    public function getId()
    {
        return $this->id;
    }

    public function getClsvenstyclr()
    {
        return $this->clsvenstyclr;
    }

    public function getIpClsvenstyclr()
    {
        return $this->ip_clsvenstyclr;
    }

    public function getIpClsvensty()
    {
        return $this->ip_clsvensty;
    }

    public function getClsvensty()
    {
        return $this->clsvensty;
    }

    public function getCompanyId()
    {
        return $this->company_id;
    }

    public function getAddonsGroupId()
    {
        return $this->addons_group_id;
    }

    public function isAddonRequired()
    {
        return $this->addon_required;
    }

    public function isSizeMatched()
    {
        return $this->size_matched;
    }

    public function getAddonDiscount()
    {
        return $this->addon_discount;
    }

    public function getProductGenderId()
    {
        return $this->product_gender_id;
    }

    public function getProductTags()
    {
        return $this->tags;
    }

    public function setClsvenstyclr(string $clsvenstyclr)
    {
        $this->clsvenstyclr = $clsvenstyclr;

        return $this;
    }

    public function setClsvensty(string $clsvensty)
    {
        $this->clsvensty = $clsvensty;

        return $this;
    }

    public function setProductName($name)
    {
        $this->product_name = $name;

        return $this;
    }

    public function setProductDescription($description)
    {
        $this->product_description = $description;

        return $this;
    }

    public function setTags($tags)
    {
        $this->tags = $tags;

        return $this;
    }

    public function setGender($gender)
    {
        $this->gender = $gender;

        return $this;
    }

    public function setMetafield($metafield)
    {
        $this->ip_metafield = $metafield;

        return $this;
    }

    public function setPublishChanges($status)
    {
        $this->publish_changes = $status;

        return $this;
    }

    public static function getProduct($id)
    {
        $query = self::query()->select(
            'mp.id'
            , 'mp.product_name'
            , 'mp.product_description'
            , 'mp.company_id'
            , 'mp.clsvenstyclr'
            , 'mp.tags'
            , 'mp.active'
            , 'mp.publish_changes'
            , 'mp.product_gender_id'
            , 'mp.addons_group_id'
            , 'mp.addon_required'
            , 'mp.size_matched'
            , 'mp.addon_discount'
            , 'v.brand_name as vendor'
            , DB::raw("concat(concat(trim(dd.division_name),' > '),d.department_name) product_type")
            , DB::raw("if(image_1 = '',null, i.image_1) image_1")
            , DB::raw("if(image_2 = '',null, i.image_2) image_2")
            , DB::raw("if(image_3 = '',null, i.image_3) image_3")
            , DB::raw("if(image_4 = '',null, i.image_4) image_4")
            , DB::raw("if(image_5 = '',null, i.image_5) image_5")
            , DB::raw("if(image_6 = '',null, i.image_6) image_6")
            , DB::raw("if(image_7 = '',null, i.image_7) image_7")
            , DB::raw("if(image_8 = '',null, i.image_8) image_8")
            , DB::raw("if(image_9 = '',null, i.image_9) image_9")
        )
            ->from('master_products as mp')
            ->join('vendors as v', function ($join) {
                $join->on('v.vendor_id', '=', 'mp.vendor_id');
                $join->on('v.company_id', '=', 'mp.company_id');
            })
            ->leftJoin('images as i', 'i.clsvenstyclr', '=', 'mp.ip_clsvenstyclr')
            ->join('departments as d', function ($join) {
                $join->on('d.department_id', '=', 'mp.department_id');
                $join->on('d.company_id', '=', 'mp.company_id');
                $join->on('d.division_id', '=', 'mp.division_id');
            })
            ->join('divisions as dd', function ($join) {
                $join->on('dd.company_id', '=', 'mp.company_id');
                $join->on('dd.division_id', '=', 'mp.division_id');
            })
            ->where('mp.id', $id)
            ->firstOrFail();

        $prodArr = $query->toArray();
        foreach ($prodArr as $key => $value) {
            if (strpos($key, 'image') !== false && ! empty($value)) {
                $query->{$key} = Image::getImageLink(['image_1' => $value],
                    'image_1');
            }
        }

        return $query;
    }

    public static function getVariantsData($ids)
    {
        $query = self::select(
            'mp.id',
            DB::raw('COUNT(p.sku) as variantCount'),
            DB::raw('MIN(p.current_price) as currentPrice'),
            DB::raw('MAX(p.original_price) as originalPrice'),
            DB::raw('SUM( IF(iq.qty IS NULL, 0, iq.qty) + IF(di.qty IS NULL, 0, di.qty)) as qty'),
            DB::raw('SUM(IF(s.size_id IS NOT NULL AND p.wac_code < 9 AND p.export_flag != 9 AND (iq.qty > 0 OR di.qty > 0), 1, 0)) as eligibleCount')
        )
            ->from('master_products as mp')
            ->leftJoin('products as p', function ($join) {
                $join->on('p.company_id', '=', 'mp.company_id');
                $join->on('p.clsvenstyclr', '=', 'mp.clsvenstyclr');
            })
            ->leftJoin('inventory_quantities as iq', function ($join) {
                $join->on('iq.sku', '=', 'p.sku');
                $join->on('iq.company_id', '=', 'p.company_id');
            })
            ->leftJoin('dropship_inventory as di', 'di.gtin', '=', 'p.gtin')
            ->leftJoin('sizes as s', function ($join) {
                $join->on('p.company_id', '=', 's.company_id');
                $join->on('p.division_id', '=', 's.div_id');
                $join->on('p.vendor_id', '=', 's.vendor_id');
                $join->on('p.size_id', '=', 's.size_id');
            })
            ->groupBy('mp.id')
            ->whereIn('mp.id', $ids);

        $additionalData = $query->get()->toArray();
        $additionalDataWithPositiveQty = $query->where(function ($q) {
            $q->where('iq.qty', '>', 0)->orWhere('di.qty', '>', 0);
        })->get()->toArray();

        $orderedAdditionalData = [];
        foreach ($additionalData as $item) {
            $orderedAdditionalData[$item['id']] = [
                'variantCount'  => $item['variantCount'],
                'qty'           => $item['qty'],
                'eligibleCount' => $item['eligibleCount'],
                'currentPrice'  => $item['currentPrice'],
                'originalPrice' => $item['originalPrice'],
            ];
        }
        unset($additionalData);

        foreach ($additionalDataWithPositiveQty as $item) {
            $orderedAdditionalData[$item['id']]['isr'] = round($item['variantCount'] / $orderedAdditionalData[$item['id']]['variantCount'], 3);
        }

        return $orderedAdditionalData;
    }

    public static function getProductEligibleStatus($product, $eligibleVariantsCount) {

        if ($eligibleVariantsCount > 0
            && $product['publish_changes'] === 1
            && !empty($product['product_description'])
            && !empty($product['product_name'])
            && !empty($product['division_name'])
            && !empty($product['brand_name'])
            && !empty($product['class_name'])
            && !empty($product['department_name'])
            && !empty($product['color_name'])
        ) {
            return 'Yes';
        } else {
            return 'No';
        }
    }

    public static function getLastPushedAtData($ids) {
        $lastPushedAtData = self::select(
            'mp.id',
            DB::raw('MIN(sp.last_pushed_at) as time')
            )
            ->from('master_products as mp')
            ->join('store_products as sp', 'sp.product_id', '=', 'mp.id')
            ->whereIn('mp.id', $ids)
            ->groupBy('mp.id')
            ->get();

        $orderedLastPushedAtData = [];
        foreach ($lastPushedAtData as $item) {
            $orderedLastPushedAtData[$item['id']] = $item['time'];
        }
        unset($lastPushedAtData);

        return $orderedLastPushedAtData;
    }

    public function getStores(): array
    {
        return $this->storeProducts->map(function ($storeProduct) {
            return [
                $storeProduct->shopify_handle => $storeProduct->store,
                'published_at'                => $storeProduct->last_pushed_at,
            ];
        })->map(function ($store) {
            foreach ($store as $key => $value) {
                return [
                    $key => [
                        $value['name'] => $value['myshopify_domain'],
                        'published_at' => $store['published_at'],
                    ],
                ];
            }
        })->toArray();
    }

    private static function addImageLink($query)
    {
        foreach ($query as $product) {
            if ($product->image_1) {
                $product->image_1
                    = Image::getImageLink(['image_1' => $product->image_1],
                    'image_1');
            } else {
                $product->image_1 = null;
            }
        }
        return $query;
    }

    public static function productListByTagId ($tagId, $limit, $page, $vendorId = false, $departmentId = false, $productName = false, $availability = false, $classId = false, $withoutTag = false)
    {
        $query = self::query()
            ->select(
                DB::raw('MIN(mp.id) as mpId'),
                DB::raw('mp.clsvensty as id'),
                DB::raw('MIN(i.image_1) as image_1'),
                DB::raw('MIN(mp.product_name) as product_name'),
                DB::raw('MIN(p.current_price) as currentPrice'),
                DB::raw('MAX(p.original_price) as originalPrice')
            )
            ->from('master_products as mp')
            ->leftJoin('product_tags as pt', function ($leftJoin) use ($tagId, $withoutTag) {
                if ($withoutTag) {
                    $leftJoin->on('mp.id', '=', 'pt.product_id')
                        ->where('pt.tag_id', '=', $tagId);
                } else {
                    $leftJoin->on('mp.id', '=', 'pt.product_id');
                }
            })
            ->leftJoin('images as i', 'i.clsvenstyclr', '=', 'mp.ip_clsvenstyclr')
            ->leftJoin('products as p', 'p.clsvenstyclr', '=', 'mp.clsvenstyclr');
            if ($withoutTag) {

            } else {
                $query->where('pt.tag_id', '=', $tagId);
            }
            if ($vendorId) {
                $query->leftJoin('vendors as v', 'mp.vendor_id', '=', 'v.vendor_id')
                ->where('v.id', '=', $vendorId);
            };
            if ($departmentId) {
                $query->leftJoin('departments as d',  function ($join) {
                    $join->on('mp.department_id', '=', 'd.department_id');
                    $join->on('mp.division_id', '=', 'd.division_id');
                })
                    ->where('d.id', '=', $departmentId);
            };
            if ($productName) {
                $query->where('mp.product_name', 'LIKE', '%' . $productName . '%');
            };
            if ($availability) {
                $query->where('mp.availability', '=', '1')
                    ->join('store_products as sp', 'sp.product_id', '=', 'mp.id');
            }
            if ($classId) {
                $query->leftJoin('classes as cl', function ($join) {
                    $join->on('cl.class_id', '=', 'mp.class_id');
                    $join->on('cl.division_id', '=', 'mp.division_id');
                    $join->on('cl.department_id', '=', 'mp.department_id');
                })
                    ->where('cl.id', '=', $classId);
            }
        $query = $query->groupBy('mp.clsvensty')
            ->offset($page * $limit)
            ->limit($limit)
            ->get();
        return self::addImageLink($query);
    }

    public static function getUniqueValueByTagId($tagId, $tableName, $withoutTag = false)
    {
        if ($withoutTag) {
            $query = self::query();
            if ($tableName == 'vendor') {
                $query->select(
                    DB::raw('v.id as value'),
                    DB::raw('concat(v.brand_name, " (", v.id, ")") as label'),
                    DB::raw('v.brand_name as name'))
                    ->from('vendors as v');
            } else if ($tableName == 'department') {
                $query->select(
                    DB::raw('d.id as value'),
                    DB::raw('concat(d.department_name, " (", d.id, ")") as label'),
                    DB::raw('d.department_name as name'))
                    ->from('departments as d');
            } else if ($tableName == 'class') {
                $query->select(
                    DB::raw('cl.id as value'),
                    DB::raw('cl.class_name as label')
                )->from('classes as cl');
            }
        } else {
            $query = self::query()
                ->from('tags as t')
                ->join('product_tags as pt', 't.id', '=', 'pt.tag_id')
                ->join('master_products as mp', 'pt.product_id', '=', 'mp.id');
            if ($tableName == 'vendor') {
                $query->select(
                    DB::raw('v.id as value'),
                    DB::raw('concat(v.brand_name, " (", v.id, ")") as label'),
                    DB::raw('v.brand_name as name'))
                    ->join('vendors as v', 'mp.vendor_id', '=', 'v.vendor_id');
            } else if ($tableName == 'department') {
                $query->select(
                    DB::raw('d.id as value'),
                    DB::raw('concat(d.department_name, " (", d.id, ")") as label'),
                    DB::raw('d.department_name as name'))
                    ->join('departments as d', function ($join) {
                        $join->on('mp.department_id', '=', 'd.department_id');
                        $join->on('mp.division_id', '=', 'd.division_id');
                    });
            } else if ($tableName == 'class') {
                $query->select(
                    DB::raw('cl.id as value'),
                    DB::raw('cl.class_name as label')
                )
                    ->join('classes as cl', function ($join) {
                        $join->on('cl.class_id', '=', 'mp.class_id');
                        $join->on('cl.division_id', '=', 'mp.division_id');
                        $join->on('cl.department_id', '=', 'mp.department_id');
                    });
            }
            $query->where('t.id', '=', $tagId);
        }
        return $query->distinct('value')->get();
    }

    public static function deleteTagInProducts($tagId, $productClsvenstys, $deleteAll = false)
    {
        $queryDelete = self::query()
            ->from('product_tags');
        if ($deleteAll) {
            $queryDelete->whereIn('product_id', function ($query) use ($productClsvenstys) {
                $query->select('id')
                    ->from('master_products')
                    ->whereIn('clsvensty', $productClsvenstys);
            });
        } else {
            $queryDelete->whereIn('product_id', function ($query) use ($productClsvenstys) {
                $query->select('id')
                    ->from('master_products')
                    ->whereIn('clsvensty', $productClsvenstys);
            });
        }
        $queryDelete->where('tag_id', $tagId)
            ->delete();

        return $queryDelete;
    }

    public static function productList(array $params): array
    {
        $query = self::query()->from('master_products as mp')
            ->select('mp.*',
                'i.image_1',
                'd.department_name',
                'v.brand_name',
                'cl.class_name',
                'dv.division_name',
                DB::raw('ANY_VALUE(c.color_name) as color_name')
            )
            ->leftJoin('images as i', 'i.clsvenstyclr', '=', 'mp.ip_clsvenstyclr')
            ->leftJoin('vendors as v', function ($join) {
                $join->on('v.vendor_id', '=', 'mp.vendor_id');
                $join->on('v.company_id', '=', 'mp.company_id');
            })
            ->leftJoin('departments as d', function ($join) {
                $join->on('d.department_id', '=', 'mp.department_id');
                $join->on('d.company_id', '=', 'mp.company_id');
                $join->on('d.division_id', '=', 'mp.division_id');
            })
            ->leftJoin('classes as cl', function ($join) {
                $join->on('cl.class_id', '=', 'mp.class_id');
                $join->on('cl.company_id', '=', 'mp.company_id');
                $join->on('cl.division_id', '=', 'mp.division_id');
                $join->on('cl.department_id', '=', 'mp.department_id');
            })
            ->leftJoin('colors as c', function ($join) {
                $join->on('c.company_id', '=', 'mp.company_id');
                $join->on('c.clsvenstyclr', '=', 'mp.ip_clsvenstyclr');
            })
            ->leftJoin('divisions as dv', function ($join) {
                $join->on('dv.division_id', '=', 'mp.division_id');
                $join->on('dv.company_id', '=', 'mp.company_id');
            })
            ->orderBy('updated_at', $params['sortBy'])
            ->offset($params['limit'] * ($params['page'] - 1))
            ->take($params['limit']);

        if (isset($params['queryValue'])) {
            $query->where(function ($query) use ($params) {
                $query->where('mp.product_name', 'like', "%{$params['queryValue']}%");
                $query->orWhere('mp.tags', 'like', "%{$params['queryValue']}%");
                $query->orWhere('mp.clsvenstyclr', 'like', "%{$params['queryValue']}%");
            });
        }

        if (isset($params['hasImages'])) {
            switch ($params['hasImages']) {
                case 'Yes':
                    $query->where(function ($query) {
                        $query->whereNotNull('i.id')
                            ->where(function ($query) {
                                $query->orWhere('image_1', '!=', '')
                                    ->orWhere('image_2', '!=', '')
                                    ->orWhere('image_3', '!=', '')
                                    ->orWhere('image_4', '!=', '')
                                    ->orWhere('image_5', '!=', '')
                                    ->orWhere('image_6', '!=', '')
                                    ->orWhere('image_7', '!=', '')
                                    ->orWhere('image_8', '!=', '')
                                    ->orWhere('image_9', '!=', '');
                            });
                    });
                    break;
                case 'No':
                    $query->where(function ($query) {
                        $query->whereNull('i.id')
                            ->orWhere(function ($query) {
                                $query->where('image_1', '!=', '')
                                    ->where('image_2', '!=', '')
                                    ->where('image_3', '!=', '')
                                    ->where('image_4', '!=', '')
                                    ->where('image_5', '!=', '')
                                    ->where('image_6', '!=', '')
                                    ->where('image_7', '!=', '')
                                    ->where('image_8', '!=', '')
                                    ->where('image_9', '!=', '');
                            });
                    });
                    break;
            }
        }

        if (isset($params['missingColor'])) {
            $query->whereNull('c.color_name');
        }

        if (isset($params['inDraft'])) {
            switch ($params['inDraft']) {
                case 'Yes':
                    $query->where('mp.publish_changes', false);
                    break;
                case 'No':
                    $query->where('mp.publish_changes', true);
                    break;
            }
        }

        if (isset($params['notPublished'])) {
            $query->leftJoin('store_products as sp', 'sp.product_id', '=', 'mp.id')
                ->whereNull('sp.id');
        }

        if (isset($params['hasOnlyOneImage'])) {
            $query->whereRaw("IF(image_1 IS NULL or image_1 = '', 0, 1)
					+ IF(image_1 IS NULL or image_2 = '', 0, 1)
					+ IF(image_3 IS NULL or image_3 = '', 0, 1)
					+ IF(image_4 IS NULL or image_4 = '', 0, 1)
					+ IF(image_5 IS NULL or image_5 = '', 0, 1)
					+ IF(image_6 IS NULL or image_6 = '', 0, 1)
					+ IF(image_7 IS NULL or image_7 = '', 0, 1)
					+ IF(image_8 IS NULL or image_8 = '', 0, 1)
					+ IF(image_9 IS NULL or image_9 = '', 0, 1) = 1");
        }

        if (isset($params['hasDescription'])) {
            switch ($params['hasDescription']) {
                case 'Yes':
                    $query->where(function ($query) {
                        $query->whereNotNull('mp.product_description')
                            ->orWhere('mp.product_description', '!=', '');
                    });
                    break;
                case 'No':
                    $query->where(function ($query) {
                        $query->whereNull('mp.product_description')
                            ->orWhere('mp.product_description', '=', '');
                    });
                    break;
            }
        }

        if (isset($params['hasInventory'])) {
            switch ($params['hasInventory']) {
                case 'Yes':
                    $query->where('mp.availability', 1);
                    break;
                case 'No':
                    $query->where('mp.availability', 0);
                    break;
            }
        }

        if (isset($params['hasTitle'])) {
            switch ($params['hasTitle']) {
                case 'Yes':
                    $query->where('mp.product_name', '!=', '');
                    break;
                case 'No':
                    $query->where('mp.product_name', '=', '');
                    break;
            }
        }

        if (isset($params['hasEligible'])) {
            $query->leftJoin('master_product_quantities as mpq', function ($join) {
                $join->on('mpq.product_id', '=', 'mp.id');
            });

            switch ($params['hasEligible']) {
                case 'Yes':
                    $query->where([
                        ['mp.publish_changes', '=', 1],
                        ['mp.product_description', '<>', ''],
                        ['dv.division_name', '<>', ''],
                        ['v.brand_name', '<>', ''],
                        ['cl.class_name', '<>', ''],
                        ['d.department_name', '<>', ''],
                        ['c.color_name', '<>', ''],
                        ['mpq.eligible_quantity', '>', 0]
                    ])->whereNotNull([
                        'mp.product_description',
                        'dv.division_name',
                        'v.brand_name',
                        'cl.class_name',
                        'd.department_name',
                        'c.color_name']
                    );
                    break;
                case 'No':
                    $query->where('mp.publish_changes', '!=', 1)
                        ->orWhere('mp.product_description', '=', '')
                        ->orWhere('dv.division_name', '=', '')
                        ->orWhere('v.brand_name', '=', '')
                        ->orWhere('cl.class_name', '=', '')
                        ->orWhere('d.department_name', '=', '')
                        ->orWhere('c.color_name', '=', '')
                        ->orWhere('dv.division_name', '=', null)
                        ->orWhere('v.brand_name', '=', null)
                        ->orWhere('cl.class_name', '=', null)
                        ->orWhere('cl.class_name', '=', null)
                        ->orWhere('d.department_name', '=', null)
                        ->orWhere('c.color_name', '=', null)
                        ->orWhere('mpq.eligible_quantity', '<', 1);
                    break;
            }
        }

        if (isset($params['hasManualTags'])) {
            $query->leftJoin('product_tags as pt', function ($join) {
                $join->on('pt.product_id', '=', 'mp.id');
            });
            switch ($params['hasManualTags']) {
                case 'Yes':
                    $query->whereNotNull('pt.product_id');
                    break;
                case 'No':
                    $query->whereNull('pt.product_id');
                    break;
            }
        }

        if (isset($params['title'])) {
            if ($params['title'] === "''" || $params['title'] === '""') {
                $query->where('mp.product_name', '=', '');
            } else {
                $query->where('mp.product_name', 'like', "%{$params['title']}%");
            }
        }

        if (isset($params['companyId'])) {
            $query->where('mp.company_id', $params['companyId']);
        }

        if (isset($params['divisionName'])) {
            $query->where(function ($query) use ($params) {
                self::prepareWhereClause($query, $params['divisionName'],
                    'dv.division_name');
            });
        }

        if (isset($params['departmentName'])) {
            $query->where(function ($query) use ($params) {
                self::prepareWhereClause($query, $params['departmentName'],
                    'd.department_name');
            });
        }

        if (isset($params['className'])) {
            $query->where(function ($query) use ($params) {
                self::prepareWhereClause($query, $params['className'],
                    'cl.class_name');
            });
        }

        if (isset($params['vendorName'])) {
            $exactMatch = isset($params['exactMatch']) ? $params['exactMatch'] : false;
            if ($exactMatch) {
                $query->join('master_product_quantities as mpq', 'mpq.product_id', '=', 'mp.id')
                    ->where('mpq.eligible_quantity', '>', 0);
            }
            $query->where(function ($query) use ($params, $exactMatch) {
                self::prepareWhereClause($query, $params['vendorName'],
                    'v.brand_name', $exactMatch);
            });
        }

        if (isset($params['sizeId'])) {
            $query->join('products as p', function ($join) {
                $join->on('p.company_id', '=', 'mp.company_id');
                $join->on('p.clsvenstyclr', '=', 'mp.clsvenstyclr');
            })->where('p.size_id', $params['sizeId']);
        }

        if (isset($params['tagId'])) {
            $query->join('product_tags as pt', 'pt.product_id', '=', 'mp.id')
                ->join('tags', 'pt.tag_id', '=', 'tags.id')
                ->where('tags.id', $params['tagId']);
        }

        if (isset($params['tagName'])) {
            $query->join('product_tags as pt', 'pt.product_id', '=', 'mp.id')
                ->join('tags', 'pt.tag_id', '=', 'tags.id')
                ->where('tags.name', 'like', "%{$params['tagName']}%");
        }

        if (isset($params['tagGroupId'])) {
            $query->join('product_tags as pt', 'pt.product_id', '=', 'mp.id')
                ->join('tags', 'pt.tag_id', '=', 'tags.id')
                ->join('tag_groups as tg', 'tg.id', '=', 'tags.tag_group_id')
                ->where('tg.id', $params['tagGroupId']);
        }

        if (isset($params['sizeFamilyId']) || isset($params['sizeFamilyName']) || isset($params['sizeName'])) {
            $query->join('products as p', function ($join) {
                $join->on('p.company_id', '=', 'mp.company_id');
                $join->on('p.clsvenstyclr', '=', 'mp.clsvenstyclr');
            })->join('sizes as s', function ($join) {
                $join->on('p.company_id', '=', 's.company_id');
                $join->on('p.division_id', '=', 's.div_id');
                $join->on('p.vendor_id', '=', 's.vendor_id');
                $join->on('p.size_id', '=', 's.size_id');
            });

            if(isset($params['sizeFamilyId'])) {
                $query->where('s.size_family_id', $params['sizeFamilyId']);
            }

            if(isset($params['sizeName'])) {
                $query->where('s.size_friendly_name', $params['sizeName']);
            }

            if(isset($params['sizeFamilyName'])) {
                $query->join('size_families as sf', function ($join) {
                    $join->on('sf.id', '=', 's.size_family_id');
                    $join->on('sf.company_id', '=', 's.company_id');
                })->where('sf.name', $params['sizeFamilyName']);
            }
        }

        if (isset($params['colorFamilyId'])) {
            $query->join('colors', function ($join) {
                $join->on('mp.company_id', '=', 'colors.company_id');
                $join->on('mp.ip_clsvenstyclr', '=', 'colors.clsvenstyclr');
            })->join('color_families as cf', function ($join) {
                $join->on('colors.company_id', '=', 'cf.company_id');
                $join->on('colors.color_name', '=', 'cf.color_name');
            })->where('cf.id', $params['colorFamilyId']);
        }

        if (isset($params['colorFamilyName'])) {
            $query->join('colors', function ($join) {
                $join->on('mp.company_id', '=', 'colors.company_id');
                $join->on('mp.ip_clsvenstyclr', '=', 'colors.clsvenstyclr');
            })->join('color_families as cf', function ($join) {
                $join->on('colors.company_id', '=', 'cf.company_id');
                $join->on('colors.color_name', '=', 'cf.color_name');
            });

            $query->where(function ($query) use ($params) {
                self::prepareWhereClause($query, $params['colorFamilyName'],
                    'cf.color_family_name');
            });
        }

        if (isset($params['styleId'])) {
            $query->where('mp.style_id', $params['styleId']);
        }

        if (isset($params['colorName'])) {
            $query->where(function ($query) use ($params) {
                self::prepareWhereClause($query, $params['colorName'],
                    'c.color_name');
            });
        }

        if (isset($params['clsvenstyclr'])) {
            $query->where('mp.clsvenstyclr', $params['clsvenstyclr']);
        }

        if (isset($params['departmentId'])) {
            $query->where('mp.department_id', $params['departmentId']);
        }

        if (isset($params['divisionId'])) {
            $query->where('mp.division_id', $params['divisionId']);
        }

        if (isset($params['classId'])) {
            $query->where('mp.class_id', $params['classId']);
        }

        if (isset($params['classId'])) {
            $query->where('mp.class_id', $params['classId']);
        }

        if (isset($params['vendorId'])) {
            $query->where('mp.vendor_id', $params['vendorId']);
        }

        if (isset($params['sizeId'])
            || isset($params['sizeFamilyId'])
            || isset($params['colorFamilyId'])
            || isset($params['hasManualTags'])
            || isset($params['hasEligible'])
            || isset($params['colorFamilyName'])
            || isset($params['sizeName'])
            || isset($params['sizeFamilyName'])
            || isset($params['tagId'])
            || isset($params['tagGroupId'])
            || isset($params['tagName'])
        ) {
            $query = $query->groupBy('clsvenstyclr', 'company_id')->get();
        } else {
            $query = $query->get();
        }

        foreach ($query as $product) {
            if ($product->image_1) {
                $product->image_1
                    = Image::getImageLink(['image_1' => $product->image_1],
                    'image_1');
            } else {
                $product->image_1 = null;
            }
        }

        return $query->toArray();
    }

    private static function prepareWhereClause(
        $query,
        $searchString,
        $columnForSearch,
        $exactMatch = false
    ) {
        $searchArr = array_map(function ($item) {
            return trim($item);
        }, explode(',', $searchString));
        $index = 0;
        foreach ($searchArr as $search) {
            if ($index === 0) {
                if ($exactMatch) {
                    $query->where($columnForSearch, $search);
                } else {
                    $query->where($columnForSearch, 'like', "%{$search}%");
                }
                $index++;
            } else {
                if ($exactMatch) {
                    $query->orWhere($columnForSearch, $search);
                    continue;
                }
                $query->orWhere($columnForSearch, 'like', "%{$search}%");
            }
        }
    }

    public static function updateQuantity()
    {
        $pdo = DB::connection()->getPdo();
        $pdo->exec("
            UPDATE master_products mp
                    INNER JOIN
                (SELECT
                    IF(SUM( IF(
						(p.company_id=\"02\" AND p.export_flag=20 AND p.wac_code=\"06\")
						OR
						(IF(iq.qty IS NULL, 0, iq.qty) + IF(di.qty IS NULL, 0, di.qty))>0,
						  1,
						  0)
					  )>0, true, false) AS availability,
                        p.clsvenstyclr,
                        p.company_id,
                        ROUND(SUM(IF(iq.qty = 0 or iq.qty is null, 0, 1) or IF(di.qty = 0 or di.qty is null, 0, 1) or IF(p.company_id=\"02\" AND p.export_flag=20 AND p.wac_code=\"06\", 1, 0)) / COUNT(p.id), 3) as isr
                FROM
                    products p
                LEFT JOIN inventory_quantities iq ON iq.company_id = p.company_id
                    AND iq.sku = p.sku
                LEFT JOIN dropship_inventory di ON di.gtin = p.gtin
                GROUP BY clsvenstyclr , company_id) AS t1 ON t1.clsvenstyclr = mp.clsvenstyclr
                    AND t1.company_id = mp.company_id
            SET
                mp.availability = t1.availability,
                mp.isr = t1.isr;
        ");

        $pdo->exec("
            UPDATE store_products sp
                        INNER JOIN
                    (SELECT
                       SUM( IF(
						p.company_id=\"02\" AND p.export_flag=20 AND p.wac_code=\"06\", 1000,
						IF(iq.qty IS NULL, 0, iq.qty) + IF(di.qty IS NULL, 0, di.qty))
					  ) AS quantity,
                            mp.id,
                            mp.company_id
                    FROM
                        master_products mp
                    INNER JOIN products p on p.clsvenstyclr=mp.clsvenstyclr and p.company_id=mp.company_id
                    LEFT JOIN inventory_quantities iq ON iq.company_id = p.company_id
                        AND iq.sku = p.sku
                    LEFT JOIN dropship_inventory di ON di.gtin = p.gtin
                    GROUP BY mp.id, mp.company_id) AS t1 ON t1.id = sp.product_id
                SET
                    sp.quantity = t1.quantity;
        ");

    }

    public static function updateProduct($id, $data)
    {
        /** @var Product $product */
        $product = self::query()->findOrFail($id);
        $product->fill([
            'product_name' => $data['product_name'],
            'product_description' => $data['product_description'],
            'active' => (int)$data['visibility'],
            'product_gender_id' => $data['gender'],
            'addons_group_id' => $data['addons_group_id'] == 0 ? null : $data['addons_group_id'],
            'addon_required' => $data['addon_required'],
            'size_matched' => $data['size_matched'],
            'addon_discount' => (100 - $data['addon_discount']) / 100,
            'publish_changes' => self::saveActionMapToPublishChanges($data['save_action']),
        ]);

        $dirtyFields = $product->getDirty();

        if (self::arrayKeysExists(['product_description', 'product_name', 'product_gender_id'], $dirtyFields) && !empty($product->getClsvensty())) {
            Product::query()
                ->where('clsvensty', $product->getClsvensty())
                ->update([
                    'product_description' => $data['product_description'],
                    'product_name' => $data['product_name'],
                    'product_gender_id' => $data['gender'],
                ]);
        }

        $product->save();

        return $product;
    }

    protected static function arrayKeysExists(array $keys, array $arr): bool
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $arr)) {
                return true;
            }
        }
        return false;
    }

    public static function setAddonsByClsvensty(string $clsvensty, array $data)
    {
        return self::query()
            ->where('clsvensty', $clsvensty)
            ->update($data);
    }

    private static function saveActionMapToPublishChanges($action)
    {
        if ($action === 'save_as_draft') {
            return false;
        } else {
            if ($action === 'save_and_publish') {
                return true;
            }
        }
    }

    public static function getVariants($id, $companyId)
    {
        return self::select(
            'p.id',
            'p.sku',
            'c.color_name',
            's.size_friendly_name as size',
            's.size_width as width',
            'p.current_price',
            'p.original_price',
            'p.last_valued_cost',
            DB::raw("if(iq.qty>0,iq.qty,if(ds.qty>0,ds.qty,0)) quantity")
        )
            ->from('master_products as mp')
            ->join('products as p', function ($join) {
                $join->on('p.company_id', '=', 'mp.company_id');
                $join->on('p.clsvenstyclr', '=', 'mp.clsvenstyclr');
            })
            ->leftJoin('inventory_quantities as iq', function ($join) {
                $join->on('iq.sku', '=', 'p.sku');
                $join->on('iq.company_id', '=', 'p.company_id');
            })
            ->leftJoin('dropship_inventory as ds', 'ds.gtin', '=', 'p.gtin')
            ->leftJoin('sizes as s', function ($join) {
                $join->on('s.size_id', '=', 'p.size_id');
                $join->on('s.vendor_id', '=', 'p.vendor_id');
                $join->on('s.company_id', '=', 'p.company_id');
                $join->on('s.div_id', '=', 'p.division_id');
            })
            ->leftJoin('colors as c', function ($join) {
                $join->on('c.company_id', '=', 'mp.company_id');
                $join->on('c.clsvenstyclr', '=', 'mp.ip_clsvenstyclr');
            })
            ->where('mp.id', $id)
            ->where('p.company_id', $companyId)
            ->get();
    }

    public function getManualTags()
    {
        return $this->from('master_products as mp')
            ->selectRaw("
                mp.clsvenstyclr,
                ifnull(group_concat(concat(concat(tg.name,\"_\"),t.name)),'__error_tag needed') tags,
                t.id
            ")
            ->join('product_tags as pt', 'pt.product_id', '=', 'mp.id')
            ->join('tags as t', 't.id', '=', 'pt.tag_id')
            ->join('tag_groups as tg', 'tg.id', '=', 't.tag_group_id')
            ->where('mp.id', '=', $this->id)
            ->groupBy('mp.clsvenstyclr', 't.id')
            ->get()
            ->map(function ($tag) {
                if (strpos($tag['tags'], 'Season_') !== false) {
                    $tag['tags'] = str_replace('Season_', '__season_',
                        $tag['tags']);
                }
                if (strpos($tag['tags'], 'Collection_') !== false) {
                    $tag['tags'] = str_replace('Collection_', '__collection_',
                        $tag['tags']);
                }

                return $tag;
            })
            ->toArray();
    }

    public static function getTags(array $clsvenstyclrList)
    {
        $list = implode(',', $clsvenstyclrList);
        $query = <<<EOT
        select mp.clsvenstyclr, ifnull(group_concat(concat(concat(tg.name,"_"),t.name)),'__error_tag needed') tags
        from master_products mp
        STRAIGHT_JOIN product_tags pt on mp.id=pt.product_id
        STRAIGHT_JOIN tags t on pt.tag_id=t.id
        STRAIGHT_JOIN tag_groups tg on t.tag_group_id=tg.id
        where mp.clsvenstyclr in ({$list})
        group by 1
EOT;
        $tags = self::executeQuery($query);

        $tagsArr = [];
        if ( ! empty($tags)) {
            foreach ($tags as $tag) {
                if (strpos($tag['tags'], 'Collection_') !== false) {
                    $eTags = explode(',', $tag['tags']);
                    for ($i = 0; $i < count($eTags); $i++) {
                        if (strpos($tag['tags'], 'Collection_') !== false) {
                            $eTags[$i] = str_replace('Collection_',
                                '__collection_', $eTags[$i]);
                        }
                    }
                    $tag['tags'] = implode(',', $eTags);
                } else {
                    if (strpos($tag['tags'], 'Season_') !== false) {
                        $eTags = explode(',', $tag['tags']);
                        for ($i = 0; $i < count($eTags); $i++) {
                            if (strpos($tag['tags'], 'Season_') !== false) {
                                $eTags[$i] = str_replace('Season_', '__season_',
                                    $eTags[$i]);
                            }
                        }
                        $tag['tags'] = implode(',', $eTags);
                    }
                }

                $tagsArr[$tag['clsvenstyclr']] = $tag['tags'];
            }
        }

        return $tagsArr;
    }

    public static function getColorNumberTags(array $clsvenstyclrList)
    {
        $clsvenstyList = array_unique(array_map(function ($item) {
            return substr($item, 0, 13);
        }, $clsvenstyclrList));

        $clsvenstyclrOnStore = self::select('mp.clsvenstyclr')
            ->distinct()
            ->from('master_products as mp')
            ->join('store_products as sp', 'sp.product_id', '=', 'mp.id')
            ->whereIn('mp.clsvensty', $clsvenstyList)
            ->get()
            ->pluck('clsvenstyclr')
            ->toArray();

        $rows = self::selectRaw('group_concat(clsvenstyclr) clsvenstyclrList, count(clsvensty) number')
            ->whereIn('clsvensty', array_unique($clsvenstyList))
            ->whereIn('clsvenstyclr', $clsvenstyclrOnStore)
            ->where('availability', true)
            ->groupBy('clsvensty', 'company_id')
            ->get();

        $tagsArr = [];
        foreach ($clsvenstyclrList as $clsvenstyclr) {
            foreach ($rows as $item) {
                if (strpos($item->clsvenstyclrList, $clsvenstyclr) !== false) {
                    $tagsArr[$clsvenstyclr] = '__colors number_'.$item->number;
                    break;
                }
            }
        }

        return $tagsArr;
    }

    public static function getColorAndSizeTags(array $clsvenstyclrList)
    {
            $list  = implode(',', $clsvenstyclrList);
            $query = <<<EOT
            SELECT
                p.clsvenstyclr,
                p.wac_code,
                p.company_id,
                p.export_flag,
                di.qty as dropship_qty,
                iq.qty as inventory_qty,
                CONCAT('color_', LOWER(cf.color_family_name)) color_tag,
                CONCAT('size_', LOWER(sf.name)) size_tag,
                CONCAT('width_', s.size_width) width_tag
            FROM
                products p
                    LEFT JOIN
                dropship_inventory di ON di.gtin = p.gtin
                    LEFT JOIN
                inventory_quantities iq ON iq.company_id = p.company_id
                    AND iq.sku = p.sku
                    STRAIGHT_JOIN
                sizes s ON s.size_id = p.size_id
                    AND s.vendor_id = p.vendor_id
                    AND s.div_id = p.division_id
                    AND s.company_id = p.company_id
                    STRAIGHT_JOIN
                size_families sf ON sf.id = s.size_family_id
                    STRAIGHT_JOIN
                colors c ON c.clsvenstyclr = p.ip_clsvenstyclr
                    AND c.company_id = p.company_id
                    STRAIGHT_JOIN
                color_families cf ON cf.color_name = c.color_name
                    AND cf.company_id = c.company_id
            WHERE
                p.clsvenstyclr IN ({$list});
EOT;

        $tags = self::executeQuery($query);

        $colorSizeTags = [];

        foreach ($clsvenstyclrList as $clsvenstyclr) {
            $productTags = array_filter($tags,
                function ($item) use ($clsvenstyclr) {
                    return $item['clsvenstyclr'] === $clsvenstyclr;
                });

            foreach ($productTags as $tag) {

                if (key_exists($clsvenstyclr, $colorSizeTags)) {
                    $colorSizeTags[$clsvenstyclr] .= ','.$tag['color_tag'];
                } else {
                    $colorSizeTags[$clsvenstyclr] = $tag['color_tag'];;
                }

                $isRealProductHasQuantity = $tag['dropship_qty'] || $tag['inventory_qty'];
                $isBigDogSpecialProduct = $tag['company_id'] === '02' && $tag['wac_code'] === 6 && $tag['export_flag'] === 20;
                if ($isRealProductHasQuantity || $isBigDogSpecialProduct) {
                    $sizeTag = $tag['size_tag'];
                    switch ($tag['width_tag']) {
                        case 'width_W':
                            $widthTag = 'width_Wide';
                            break;
                        case 'width_XW':
                            $widthTag = 'width_Extra-Wide';
                            break;
                        case 'width_XXW':
                            $widthTag = 'width_Extra-Extra-Wide';
                            break;
                        case 'width_N':
                            $widthTag = 'width_Narrow';
                            break;
                        case 'width_XN':
                            $widthTag = 'width_Extra-Narrow';
                            break;
                        case 'width_XXN':
                            $widthTag = 'width_Extra-Extra-Narrow';
                            break;
                        case 'width_M':
                            $widthTag = 'width_Medium';
                            break;
                        default:
                            $widthTag = 'width_Regular';
                    }

                    $size = str_replace('size_', '', $sizeTag);
                    $width = str_replace('width_', '', $widthTag);
                    $sizeWidthTag = "zzz__size-width_{$size}-{$width}";

                    $colorSizeTags[$clsvenstyclr] .= ','.$sizeTag.','.$widthTag
                        .','.$sizeWidthTag;
                }

            }
        }

        foreach ($colorSizeTags as $clsvenstyclr => $tagsRow) {
            $colorSizeTags[$clsvenstyclr] = implode(',',
                array_unique(explode(',', $tagsRow)));
        }

        return $colorSizeTags;
    }

    public static function getGenderTags(array $clsvenstyclrList)
    {
        $genders = self::selectRaw("concat('gender_',lower(pg.gender)) as tag, mp.clsvenstyclr, mp.gender")
            ->from('master_products as mp')
            ->join('product_genders as pg', 'pg.id', '=', 'mp.product_gender_id')
            ->whereIn('clsvenstyclr', $clsvenstyclrList)
            ->get();

        return $genders->pluck('tag', 'clsvenstyclr')->toArray();
    }

    public static function getVendorTags(array $clsvenstyclrList)
    {
        $tags = self::select(
            'mp.clsvenstyclr',
            'v.company_id',
            'v.vendor_id',
            DB::raw("concat('brand_', v.brand_name) as vendor_tag"))
            ->from('master_products as mp')
            ->join('vendors as v', function ($join) {
                $join->on('mp.company_id', '=', 'v.company_id');
                $join->on('mp.vendor_id', '=', 'v.vendor_id');
            })
            ->whereIn('mp.clsvenstyclr', $clsvenstyclrList)
            ->get()->toArray();

        $vTags = [];
        if ( ! empty($tags)) {
            foreach ($tags as $tag) {
                if (strpos(strtolower($tag['vendor_tag']), 'brand_abeo')
                    === 0
                ) {
                    $tag['vendor_tag'] = 'brand_Abeo';
                }
                $vTags[$tag['clsvenstyclr']] = $tag['vendor_tag'];
            }
        }

        return $vTags;
    }

    /**
     * @param array $clsvenstyclr
     *
     * @return array
     */
    public static function getSalesStatusTags(array $clsvenstyclr): array
    {
        $salesStatusTags = array_fill_keys($clsvenstyclr, '__onsale_no');
        $variants = Variant::from('products as p')
            ->select("p.clsvenstyclr")
            ->leftJoin('master_products as mp', function ($join) {
                $join->on('p.company_id', '=', 'mp.company_id');
                $join->on('p.clsvenstyclr', '=', 'mp.clsvenstyclr');
            })
            ->whereRaw('p.current_price < p.original_price')
            ->whereIn('p.clsvenstyclr', $clsvenstyclr)
            ->where('mp.availability', '1')
            ->groupBy('p.clsvenstyclr')
            ->get()
            ->toArray();

        foreach ($variants as $variant) {
            $salesStatusTags[$variant['clsvenstyclr']] = '__onsale_yes';
        }

        return $salesStatusTags;
    }

    public static function getFootConditionMetatarsalTags($clsvenstyclrList, $title = 'Metatarsal')
    {
        $footConditionMetatarsalTags = self::select('mp.clsvenstyclr')
            ->from('master_products as mp')
            ->whereIn("mp.clsvenstyclr", $clsvenstyclrList)
            ->where("mp.product_name", "like", "%$title%")
            ->get()
            ->pluck('clsvenstyclr')
            ->toArray()
        ;

        return array_fill_keys($footConditionMetatarsalTags, 'Foot Condition_Metatarsal');
    }

    /**
     * @param array $clsvenstyclr
     *
     * @return array
     */
    public static function getFinalSaLesTags(array $clsvenstyclr): array
    {
        $variants = Variant::from('products as p')
            ->select("p.clsvenstyclr")
            ->whereRaw("p.current_price LIKE '%.97'")
            ->whereIn('p.clsvenstyclr', $clsvenstyclr)
            ->groupBy('p.clsvenstyclr')
            ->get()
            ->pluck('clsvenstyclr')
            ->toArray();
        $tagsArr = array_fill_keys($variants, 'HR-gift-card-only,HR-mail-only');

        return $tagsArr;
    }

    private static function addTags($resultArr, $tags, $addErrorTag = false)
    {
        $temp = $resultArr;
        foreach ($tags as $key => $value) {
            if (key_exists($key, $resultArr)) {
                if ($addErrorTag) {
                    if (strpos($temp[$key], 'Category_') === false) {
                        $temp[$key] .= ', '.$value.', __error_tag needed';
                    } else {
                        $temp[$key] .= ','.$value;
                    }
                } else {
                    $temp[$key] .= ','.$value;
                }
            } else {
                if ($addErrorTag) {
                    $temp[$key] = '__error_tag needed, '.$value;
                } else {
                    $temp[$key] = $value;
                }
            }
        }

        return $temp;
    }

    public static function getTagsByClsvenstyclr(
        $clsvenstyclrList,
        $withManual = true
    ): array {
        $tagsArr = [];

        $colorAndSizeTags = self::getColorAndSizeTags($clsvenstyclrList);
        $genderTags = self::getGenderTags($clsvenstyclrList);
        $vendorTags = self::getVendorTags($clsvenstyclrList);
        $colorNumberTags = self::getColorNumberTags($clsvenstyclrList);
        $salesStatusTags = self::getSalesStatusTags($clsvenstyclrList);
        $footConditionMetatarsalTags = self::getFootConditionMetatarsalTags($clsvenstyclrList);
        //$hrTags = self::getFinalSaLesTags($clsvenstyclrList);

        if ($withManual) {
            $tags = self::getTags($clsvenstyclrList);
            $tagsArr = self::addTags($tagsArr, $tags);
        }

        $tagsArr = self::addTags($tagsArr, $colorAndSizeTags);
        $tagsArr = self::addTags($tagsArr, $genderTags, true);
        $tagsArr = self::addTags($tagsArr, $vendorTags);
        $tagsArr = self::addTags($tagsArr, $colorNumberTags);
        $tagsArr = self::addTags($tagsArr, $salesStatusTags);
        $tagsArr = self::addTags($tagsArr, $footConditionMetatarsalTags);
        //$tagsArr = self::addTags($tagsArr, $hrTags);

        return self::sortTags($tagsArr);
    }

    private static function sortTags($tagsArr)
    {
        $result = [];
        foreach ($tagsArr as $key => $tagLine) {
            $tags = explode(',', $tagLine);
            $trimmedTags = array_map(function ($tag) {
                return trim($tag);
            }, $tags);
            sort($trimmedTags, SORT_NATURAL | SORT_FLAG_CASE);
            $result[$key] = implode(",", $trimmedTags);
        }

        return $result;
    }

    public static function updateTagsByClsvenstyclr(array $clsvenstyclrList)
    {
        $tagsArr = self::getTagsByClsvenstyclr($clsvenstyclrList);
        $products = self::select('id', 'clsvenstyclr', 'tags')
            ->whereIn('clsvenstyclr', array_keys($tagsArr))
            ->get();

        foreach ($products as $product) {
            if ($product->tags !== $tagsArr[$product->clsvenstyclr]) {
                $product->update([
                    'tags' => $tagsArr[$product->clsvenstyclr],
                ]);
            }
        }
    }

    public function updateTags($removedTags, $newTags)
    {
        $products = $this->query()
            ->where('clsvensty', $this->getClsvensty())
            ->get(['id', 'clsvenstyclr', 'tags', 'company_id']);
        $productIds = $products->pluck('id')->toArray();

        if ( ! empty($removedTags)) {
            DB::table('product_tags')
                ->whereIn('product_id', $productIds)
                ->whereIn('tag_id', $removedTags)
                ->delete();
        }
        if ( ! empty($newTags)) {
            foreach ($productIds as $productId) {
                foreach ($newTags as $tagId) {
                    $rows[] = [
                        'product_id' => $productId,
                        'tag_id'     => $tagId,
                    ];
                }
            }

            DB::table('product_tags')
                ->insertOrIgnore($rows);
        }

        foreach ($products as $product) {
            $tags = static::getTagsByClsvenstyclr([$product->clsvenstyclr],
                $product->company_id);
            $product->update([
                'tags' => $tags[$product->clsvenstyclr],
            ]);
        }

    }

    private static function executeQuery($query, $type = PDO::FETCH_ASSOC)
    {
        $pdo = DB::connection()->getPdo();
        $sth = $pdo->prepare($query);
        $sth->execute();
        $result = $sth->fetchAll($type);

        return $result;
    }

    private function getClsvenstyclrListFromTags($companyId, $categoriesGroup)
    {
        $clsvenstyclrArr = [];
        $groupId = ProductTagGroup::getGroupIdByName($companyId, 'Category');
        foreach ($categoriesGroup as $group) {
            $whereClause = '';
            foreach ($group as $category) {
                $whereClause .= " t.product_tag_name = \"${category}\" OR";
            }
            if ($whereClause) {
                $whereClause = substr($whereClause, 0,
                    strlen($whereClause) - 2);
            }
            $groupLength = count($group);

            $query = <<<EOT
select mp.clsvenstyclr from master_products mp
STRAIGHT_JOIN twc_producttagxref tr on mp.clsvenstyclr = tr.clsvenstyclr and tr.company_id="{$companyId}"
STRAIGHT_JOIN twc_producttag t on t.group_id={$groupId} and tr.product_tag_id = t.product_tag_id and ({$whereClause})
group by mp.clsvenstyclr
having count(mp.clsvenstyclr) = {$groupLength}
EOT;
            $clsvenstyclrArr[] = self::executeQuery($query);
        }

        if (empty($clsvenstyclrArr)) {
            return [];
        }

        $result = [];
        foreach ($clsvenstyclrArr as $item) {
            foreach ($item as $clsvenstyclr) {
                array_push($result, $clsvenstyclr['clsvenstyclr']);
            }
        }

        return array_unique($result);
    }

    public function getClsvenstyclrList($companyId, $storeId, $categoriesGroup)
    {
        $clsvenstyclrList = $this->getClsvenstyclrListFromTags($companyId,
            $categoriesGroup);
        $list = $this->select('mp.clsvenstyclr')
            ->distinct()
            ->from('master_products as mp')
            ->join('products as p', function ($join) {
                $join->on('p.clsvenstyclr', '=', 'mp.clsvenstyclr');
                $join->on('p.company_id', '=', 'mp.company_id');
            })
            ->join('vendors as v', function ($join) {
                $join->on('v.vendor_id', '=', 'mp.vendor_id');
                $join->on('v.company_id', '=', 'mp.company_id');
            })
            ->join('shopify_store_vendor as ssv', 'ssv.vendor_id', '=', 'v.id')
            ->leftJoin('inventory_quantities as iq', function ($join) {
                $join->on('iq.sku', '=', 'p.sku');
                $join->on('iq.company_id', '=', 'p.company_id');
            })
            ->leftJoin('dropship_inventory as di', 'di.gtin', '=', 'p.gtin')
            ->leftJoin('store_products as sp', 'sp.product_id', '=', 'mp.id')
            ->whereIn('mp.clsvenstyclr', $clsvenstyclrList)
            ->where('p.wac_code', '<', 9)
            ->where('p.export_flag', '!=', 9)
            ->where('mp.company_id', '=', $companyId)
            ->where('ssv.store_id', $storeId)
//            ->where(function($query) {
//                $query->where('iq.qty', '>', 0);
//                $query->orWhere('di.qty', '>', 0);
//            })
            ->where('mp.product_name', '!=', '')
            ->whereNotNull('mp.product_description')
            ->whereNull('sp.id')
            ->groupBy('mp.clsvenstyclr')
            ->get()
            ->map(function ($item) {
                return $item->clsvenstyclr;
            })
            ->toArray();

        return $list;
    }

    public function getClsvenstyclrListForStore(
        $companyId,
        $storeId,
        $limit = 5000
    ) {
        $query = "select t1.clsvenstyclr from (select distinct `mp`.`clsvenstyclr`
             from `master_products` as `mp`
             inner join `products` as `p` on `p`.`clsvenstyclr` = `mp`.`clsvenstyclr` and `p`.`company_id` = `mp`.`company_id`
             inner join `vendors` as `v` on `v`.`vendor_id` = `mp`.`vendor_id` and `v`.`company_id` = `mp`.`company_id`
             inner join `shopify_store_vendor` as `ssv` on `ssv`.`vendor_id`=`v`.`id`
             left join `inventory_quantities` as `iq` on `iq`.`sku` = `p`.`sku` and `iq`.`company_id` = `p`.`company_id`
             left join `dropship_inventory` as `di` on `di`.`gtin` = `p`.`gtin`
             left join `store_products` as `sp` on `sp`.`product_id` = `mp`.`id` and `sp`.`store_id` = {$storeId}
             where `mp`.`company_id` = '{$companyId}'
             and (`iq`.`qty` > 0 or `di`.`qty` > 0)
             and `mp`.`product_name` != ''
             and `mp`.`product_description` is not null
             and `sp`.`id` is null
             and `ssv`.`store_id` = {$storeId}
             and  `p`.`wac_code` < 9
             and `p`.`export_flag` != 9
             group by `mp`.`clsvenstyclr`)
             as t1 limit {$limit}";

        $result = self::executeQuery($query);
        $list = array_map(function ($item) {
            return $item['clsvenstyclr'];
        }, $result);

        return $list;
    }

    public function getProductsForUpload($clsvenstyclrList, $shopId)
    {
        $list = implode(', ', $clsvenstyclrList);
        $query = <<<EOT
select
	/* meta fields */
     if(c.color_name = 'no color',null,c.color_name) color
    , mp.id
    , p.class_id
    , p.vendor_id
    , p.style_id
    , p.color_id
    , p.footbed_id
    , p.clsvensty
    , p.clsvenstyclr
    , p.company_id
    , p.sku
    , if(iq.qty>0,'WMS',if(ds.qty>0,'Fulfilled By',0)) "Fulfillment Type"

	/* shopify product data */
	, replace(lower(concat(concat(concat(v.brand_name,' '),concat(mp.product_name,' ')),c.color_name)),' ','-') url_key
	, mp.product_name "product_title"
	, mp.product_description "description"
	, mp.tags
	, d.ava_tax_code tax_code
	, v.brand_name vendor
	, concat(concat(trim(dd.division_name),' > '),d.department_name) product_type
	, if(image_1 = '',null,i.image_1) image_1
	, if(image_2 = '',null,i.image_2) image_2
	, if(image_3 = '',null,i.image_3) image_3
	, if(image_4 = '',null,i.image_4) image_4
	, if(image_5 = '',null,i.image_5) image_5
	, if(image_6 = '',null,i.image_6) image_6
	, if(image_7 = '',null,i.image_7) image_7
	, if(image_8 = '',null,i.image_8) image_8
	, if(image_9 = '',null,i.image_9) image_9

     /* shopify variant data */
	, if(image_1 = '',null,i.image_1) variant_image
	, if(p.current_price = p.original_price,p.original_price,p.current_price) price
	, if(p.current_price < p.original_price,p.original_price,null) compare_at_price
	, p.last_valued_cost cost
	, if(iq.qty>0,iq.qty,if(ds.qty>0,ds.qty,0)) QUANTITY
	, p.sku sku
	, p.gtin Barcode
	/* shopify variant options */
	, s.size_friendly_name size
	, s.size_width width

from master_products mp
    STRAIGHT_JOIN products p on mp.company_id = p.company_id and mp.clsvenstyclr=p.clsvenstyclr
	STRAIGHT_JOIN sizes s on s.size_id = p.size_id and s.vendor_id = mp.vendor_id and s.div_id = mp.division_id and s.company_id = mp.company_id -- 122,063
	STRAIGHT_JOIN colors c on c.clsvenstyclr = mp.ip_clsvenstyclr and c.company_id = mp.company_id -- 130,360
	STRAIGHT_JOIN classes cl on cl.class_id = mp.class_id and cl.company_id = mp.company_id and cl.division_id = mp.division_id and cl.department_id = mp.department_id -- 131,110
	STRAIGHT_JOIN vendors v on v.vendor_id = mp.vendor_id and v.company_id = mp.company_id -- 131,110
	STRAIGHT_JOIN departments d on d.department_id = mp.department_id and d.company_id = mp.company_id and d.division_id = mp.division_id -- 131,110
	STRAIGHT_JOIN divisions dd on dd.company_id = mp.company_id and dd.division_id = mp.division_id
	inner join images i on i.clsvenstyclr = mp.ip_clsvenstyclr
	left join inventory_quantities iq on iq.sku = p.sku and iq.company_id = p.company_id
	left join dropship_inventory ds on ds.gtin = p.gtin
where mp.clsvenstyclr in ({$list})
    /*and (`iq`.`qty` > 0 or `ds`.`qty` > 0) */
	order by mp.clsvenstyclr
EOT;

        $result = self::executeQuery($query);

        return $result;
    }

    public function skuList(
        int $wacCode,
        string $clsvenstyclr,
        string $companyId
    ): array {
        $sku = $this->select('p.sku')
            ->from('master_products as mp')
            ->join('products as p', function ($join) {
                $join->on('p.clsvenstyclr', '=', 'mp.clsvenstyclr');
                $join->on('p.company_id', '=', 'mp.company_id');
            })
            ->join('sizes as s', function ($join) {
                $join->on('s.size_id', '=', 'p.size_id');
                $join->on('s.vendor_id', '=', 'p.vendor_id');
                $join->on('s.div_id', '=', 'p.division_id');
                $join->on('s.company_id', '=', 'p.company_id');
            })
            ->where('p.wac_code', '<', $wacCode)
            ->where('p.export_flag', '!=', 9)
            ->where('mp.clsvenstyclr', $clsvenstyclr)
            ->where('mp.company_id', $companyId)
            ->get()
            ->map(function ($item) {
                return $item->sku;
            })
            ->toArray();

        return $sku;
    }

    private static function productsByVendorQuery($vendor)
    {
        return self::where('vendor_id', $vendor->vendor_id)
            ->where('company_id', $vendor->company_id);
    }

    public static function productsAmountByVendor($vendor)
    {
        return self::productsByVendorQuery($vendor)->count();
    }

    public static function productsIdsByVendor($vendor)
    {
        return self::productsByVendorQuery($vendor)->select('id')
            ->get()
            ->map(function ($item) {
                return $item->id;
            })->toArray();
    }

    /**
     *
     *
     * @param $storeId
     *
     * @return array of products ids
     */
    public static function getChangedPids($storeId): array
    {
        $query = <<<EOT
            SELECT
                MAX(mp.id) id
            FROM
                master_products mp
                    STRAIGHT_JOIN
                vendors v ON v.vendor_id = mp.vendor_id
                    AND v.company_id = mp.company_id
                    STRAIGHT_JOIN
                shopify_store_vendor ssv ON ssv.vendor_id = v.id
                    AND ssv.store_id = $storeId
                    STRAIGHT_JOIN
                images i ON mp.ip_clsvenstyclr = i.clsvenstyclr
                    STRAIGHT_JOIN
                products p ON mp.clsvenstyclr = p.clsvenstyclr
                    AND mp.company_id = p.company_id
                    STRAIGHT_JOIN
                colors c ON c.clsvenstyclr = mp.ip_clsvenstyclr
                    AND c.company_id = mp.company_id
                    STRAIGHT_JOIN
                classes cl ON cl.class_id = mp.class_id
                    AND cl.company_id = mp.company_id
                    AND cl.division_id = mp.division_id
                    AND cl.department_id = mp.department_id
                    STRAIGHT_JOIN
                departments d ON d.department_id = mp.department_id
                    AND d.company_id = mp.company_id
                    AND d.division_id = mp.division_id
                    STRAIGHT_JOIN
                divisions dd ON dd.company_id = mp.company_id
                    AND dd.division_id = mp.division_id
                    STRAIGHT_JOIN
                sizes s ON s.company_id = p.company_id
                    AND s.div_id = p.division_id
                    AND s.vendor_id = p.vendor_id
                    AND s.size_id = p.size_id
                    LEFT JOIN
                inventory_quantities iq ON p.sku = iq.sku
                    AND p.company_id = iq.company_id
                    LEFT JOIN
                dropship_inventory di ON p.gtin = di.gtin
                    LEFT JOIN
                store_products sp ON sp.product_id = mp.id
                    AND sp.store_id = $storeId
            WHERE
                ((sp.id IS NULL AND (iq.qty > 0 OR di.qty > 0 OR mp.company_id='02'))
                  OR mp.updated_at > sp.last_pushed_at
                  )
                    AND mp.product_description != ''
                    AND product_description IS NOT NULL
                    AND mp.product_name != ''
                    AND p.wac_code < 9
                    AND p.export_flag != 9
                    AND mp.publish_changes = 1
            GROUP BY mp.id;
EOT;

        $result = self::executeQuery($query);
        $pids = [];
        array_map(function ($item) use (&$pids) {
            $pids[] = $item['id'];
        }, $result);

        return $pids;
    }

    public static function prepareMasterProduct($ids, $storeId)
    {
        return self::from('master_products as mp')
            ->selectRaw("
                if(c.color_name = 'no color',null,c.color_name) color,
                mp.id,
                mp.class_id,
                mp.vendor_id,
                mp.style_id,
                mp.color_id,
                mp.clsvensty,
                mp.clsvenstyclr,
                mp.company_id,
                replace(lower(concat(concat(concat(v.brand_name,' '),concat(mp.product_name,' ')),c.color_name)),' ','-') handle,
                mp.product_name title,
                mp.product_description body_html,
                mp.tags,
                mp.images_updated_at,
                mp.active,
                v.brand_name vendor,
                concat(concat(trim(dd.division_name),' > '),d.department_name) product_type,
                if(image_1 = '',null,i.image_1) image_1,
                if(image_2 = '',null,i.image_2) image_2,
                if(image_3 = '',null,i.image_3) image_3,
                if(image_4 = '',null,i.image_4) image_4,
                if(image_5 = '',null,i.image_5) image_5,
                if(image_6 = '',null,i.image_6) image_6,
                if(image_7 = '',null,i.image_7) image_7,
                if(image_8 = '',null,i.image_8) image_8,
                if(image_9 = '',null,i.image_9) image_9,
                if(image_1 = '',null,i.image_1) variant_image
                ")
            ->with([
                'storeProducts' => function ($query) use ($storeId) {
                    $query->where('store_products.store_id', '=', $storeId)
                        ->with('storeVariants');
                },
            ])
            ->join('vendors as v', function ($join) {
                $join->on('v.vendor_id', '=', 'mp.vendor_id');
                $join->on('v.company_id', '=', 'mp.company_id');
            })
            ->join('divisions as dd', function ($join) {
                $join->on('dd.division_id', '=', 'mp.division_id');
                $join->on('dd.company_id', '=', 'mp.company_id');
            })
            ->join('departments as d', function ($join) {
                $join->on('d.department_id', '=', 'mp.department_id');
                $join->on('d.company_id', '=', 'mp.company_id');
                $join->on('d.division_id', '=', 'mp.division_id');
            })
            ->join('colors as c', function ($join) {
                $join->on('c.clsvenstyclr', '=', 'mp.ip_clsvenstyclr');
                $join->on('c.company_id', '=', 'mp.company_id');
            })
            ->leftJoin('images as i', 'i.clsvenstyclr', '=', 'mp.ip_clsvenstyclr')
            ->whereIn('mp.id', $ids)
            ->where('mp.product_name', '!=', '')
            ->whereNotNull('mp.product_description')
            ->get();
    }

    public static function getDataForParentSkusFile()
    {
        $query = <<< EOT
        select
        distinct p.clsvensty parent_sku,
        p.style_id style_number,
        p.clsvenstyclr stylecolor_parent,
        mp.product_name,
        if(image_1 = '',null, i.image_1) image_1,
        if(image_2 = '',null, i.image_2) image_2,
        if(image_3 = '',null, i.image_3) image_3,
        if(image_4 = '',null, i.image_4) image_4,
        if(image_5 = '',null, i.image_5) image_5,
        if(image_6 = '',null, i.image_6) image_6,
        if(image_7 = '',null, i.image_7) image_7,
        if(image_8 = '',null, i.image_8) image_8,
        if(image_9 = '',null, i.image_9) image_9,
        'shoes, womens shoes, abeo, walking shoes' item_type_keyword,
        'Shoes, Handbags, and Eyewear (New)' Category,
        mp.product_description "description",
        '' as feature_bullet_1,
        '' as feature_bullet_2,
        '' as feature_bullet_3,
        if(v.brand_name like '%%ABEO %%','ABEO',v.brand_name) Manufacturer,
        trim(dd.division_name) "Category/Item Type" ,
        mp.tags search_terms,
        if(lower(if(di.company_id = 02,if(di.division_id in (1,2,3),replace(trim(di.division_name),"'",''),'Unisex'),if(di.division_id = 3,'womens',if(di.division_id = 4,'mens',if(di.division_id = 1, 'kids','Unisex'))))) = "womens", 'Clothing, Shoes & Jewelry/Women/Shoes','Clothing, Shoes & Jewelry/Men/Shoes') browse_tree,
        c.color_name,
        cf.color_family_name,
        d.ava_tax_code as tax_code
    from products p
        STRAIGHT_JOIN master_products mp on mp.clsvenstyclr = p.clsvenstyclr and mp.company_id = p.company_id
        STRAIGHT_JOIN departments d on d.department_id = p.department_id and d.company_id = p.company_id and d.division_id = p.division_id
        STRAIGHT_JOIN vendors v on v.vendor_id = mp.vendor_id and v.company_id = mp.company_id and (v.brand_name like '%%ABEO%%' or v.feed_channel_advisor=1)
        STRAIGHT_JOIN images i on i.clsvenstyclr = p.ip_clsvenstyclr
        STRAIGHT_JOIN divisions dd on dd.division_id = mp.division_id and dd.company_id = mp.company_id
        STRAIGHT_JOIN divisions di on di.division_id = mp.division_id and di.division_id in (2,3,4) and di.company_id in ('01')
        STRAIGHT_JOIN colors c on c.clsvenstyclr = mp.ip_clsvenstyclr and c.company_id = mp.company_id
        STRAIGHT_JOIN color_families cf on cf.color_name = c.color_name and cf.company_id = c.company_id
        STRAIGHT_JOIN inventory_quantities iq on iq.sku = p.sku and iq.company_id = p.company_id and iq.qty > 0 and iq.qty is not null
    where
        p.sku in (select distinct sku from inventory_quantities where qty > 2)
        and p.wac_code < 9 and p.export_flag != 9 and mp.product_name != '' and mp.product_description is not null
EOT;

        $data = self::executeQuery($query);

        return $data;
    }

    public static function refreshUpdatedAt(
        string $mappingTable,
        $mappingTableRowId
    ) {
        $query = self::from('master_products as mp');

        switch ($mappingTable) {
            case 'classes':
                $query->join($mappingTable,
                    function ($join) use ($mappingTable) {
                        $join->on($mappingTable.'.class_id', '=',
                            'mp.class_id');
                        $join->on($mappingTable.'.company_id', '=',
                            'mp.company_id');
                        $join->on($mappingTable.'.division_id', '=',
                            'mp.division_id');
                        $join->on($mappingTable.'.department_id', '=',
                            'mp.department_id');
                    });
                break;
            case 'colors':
                $query->join($mappingTable,
                    function ($join) use ($mappingTable) {
                        $join->on($mappingTable.'.company_id', '=',
                            'mp.company_id');
                        $join->on($mappingTable.'.clsvenstyclr', '=',
                            'mp.clsvenstyclr');
                    });
                break;
            case 'departments':
                $query->join($mappingTable,
                    function ($join) use ($mappingTable) {
                        $join->on($mappingTable.'.company_id', '=',
                            'mp.company_id');
                        $join->on($mappingTable.'.division_id', '=',
                            'mp.division_id');
                        $join->on($mappingTable.'.department_id', '=',
                            'mp.department_id');
                    });
                break;
            case 'divisions':
                $query->join($mappingTable,
                    function ($join) use ($mappingTable) {
                        $join->on($mappingTable.'.company_id', '=',
                            'mp.company_id');
                        $join->on($mappingTable.'.division_id', '=',
                            'mp.division_id');
                    });
                break;
            case 'sizes':
                $query->join('products as p', function ($join) {
                    $join->on('p.company_id', '=', 'mp.company_id');
                    $join->on('p.clsvenstyclr', '=', 'mp.clsvenstyclr');
                })
                    ->join($mappingTable, function ($join) use ($mappingTable) {
                        $join->on($mappingTable.'.size_id', '=', 'p.size_id');
                        $join->on($mappingTable.'.vendor_id', '=',
                            'mp.vendor_id');
                        $join->on($mappingTable.'.div_id', '=',
                            'mp.division_id');
                        $join->on($mappingTable.'.company_id', '=',
                            'mp.company_id');
                    });
                break;
        }

        $query->where($mappingTable.'.id', $mappingTableRowId)
            ->update([
                'updated_at' => (Carbon::now())->toDateTimeString(),
            ]);
    }

    public static function getIpClsvenstyclrById($id)
    {
        $product = self::select('ip_clsvenstyclr')->find($id);

        return $product->ip_clsvenstyclr;
    }

    public static function getChunkedMetafields(Callable $callback)
    {
        return self::selectRaw("
            if(c.color_name = 'no color',null,c.color_name) color
            , master_products.id
            , master_products.class_id
            , master_products.vendor_id
            , master_products.style_id
            , master_products.color_id
            , master_products.clsvensty
            , master_products.clsvenstyclr
            , master_products.company_id
            , master_products.addons_group_id
            , master_products.addon_required
            , master_products.addon_discount
            , master_products.ip_metafield
            , addon_groups.heading as addon_title
        ")
            ->distinct()
            ->join('colors as c', function ($join) {
                $join->on('c.company_id', '=', 'master_products.company_id');
                $join->on('c.clsvenstyclr', '=',
                    'master_products.ip_clsvenstyclr');
            })
            ->leftJoin('addon_groups', 'addon_groups.id', 'master_products.addons_group_id')
          //->whereIn('master_products.clsvenstyclr', ['3288014141068070'/*'3288014141068070', '3288014141068148'*/])
          //->where('master_products.id', 19671) // test product
            ->chunk(1000, $callback);
    }

    /**
     * @param $shopId
     * @param $changedAfter
     *
     * @return array
     */
    public static function getIdsWhereMetafieldChanged(
        $shopId,
        $changedAfter
    ): array {
        $query = "SELECT
                        mp.id
                    FROM
                        master_products AS mp
                            INNER JOIN
                        store_products AS sp ON sp.product_id = mp.id
                            AND sp.store_id = $shopId
                    WHERE
                        mp.metafield_updated_at > '$changedAfter'
                ";
        $result = self::executeQuery($query);

        $ids = [];
        array_map(function ($item) use (&$ids) {
            array_push($ids, $item['id']);
        }, $result);

        return $ids;
    }

    public static function getIdsWhereMetafieldUpdated($shopId)
    {
        return self::from('master_products as mp')
            ->select('mp.id')
            ->join('store_products', 'store_products.product_id', '=', 'mp.id')
            ->where('store_products.store_id', '=', $shopId)
            ->where(function ($query) {
                $query->where('mp.metafield_updated_at', '>', DB::raw('store_products.metafield_synced_at'))
                    ->orWhereNull('store_products.metafield_synced_at');
            })
            ->get()
            ->pluck('id')
            ->toArray();
    }

    /**
     * @param array $groupIds
     * @param       $storeId
     *
     * @return mixed
     */
    public static function getMetafieldsByIds($groupIds, $storeId)
    {
        return StoreProduct::select('mp.ip_metafield', 'store_products.shopify_product_id', 'store_products.id')
            ->join('master_products as mp', function ($join) use ($storeId) {
                $join->on('store_products.product_id', '=', 'mp.id');
                $join->on('store_products.store_id', '=', DB::raw($storeId));
            })
            ->whereIn('mp.id', $groupIds)
            ->get();
    }

    public static function updateProductTime($clsvenstyclr)
    {
        $product = self::where('clsvenstyclr', $clsvenstyclr)
            ->first();

        if ($product) {
            $product->images_updated_at = Carbon::now();
            $product->save();
        }
    }

    public static function updateProductTimeByIpClsvenstyclr($ipClsvenstyclr)
    {
        self::where('ip_clsvenstyclr', $ipClsvenstyclr)->update(['images_updated_at' => Carbon::now()]);
    }

    public static function getByIpClsvenstyclr($clsvenstyclr)
    {
        return self::where('ip_clsvenstyclr', $clsvenstyclr)
            ->first();
    }

    public static function getProductByClsvenstyclr($clsvenstyclr) {
        return self::query()->where('clsvenstyclr', $clsvenstyclr)
            ->first();
    }

    public static function getProductWithVariants($clsvenstyclr, $companyId)
    {
        return self::select('mp.*', 'p.id as vid', 'p.sku')
            ->from('master_products as mp')
            ->join('products as p', function ($join) {
                $join->on('p.company_id', '=', 'mp.company_id');
                $join->on('p.clsvenstyclr', '=', 'mp.clsvenstyclr');
            })
            ->where('mp.ip_clsvenstyclr', $clsvenstyclr)
            ->where('mp.company_id', $companyId)
            ->get();
    }

    public static function getProductName($clsvensty, $companyId)
    {
        return self::query()
            ->select('product_name')
            ->where('ip_clsvensty', $clsvensty)
            ->where('company_id', $companyId)
            ->first();
    }

    public static function getDescription($clsvenstyclr, $companyId)
    {
        return self::query()
            ->select('product_description')
            ->where('ip_clsvenstyclr', $clsvenstyclr)
            ->where('company_id', $companyId)
            ->first();
    }

    public static function getProductDataById($id)
    {
        return self::query()
            ->select('clsvenstyclr', 'company_id', 'division_id', 'vendor_id')
            ->where('id', $id)
            ->first();
    }

    public static function searchProductBySku(string $sku)
    {
        return self::query()
            ->select('mp.*')
            ->from('master_products as mp')
            ->join('products as p', function($join) {
                $join->on('p.company_id', '=', 'mp.company_id')
                    ->on('p.clsvenstyclr', '=', 'mp.clsvenstyclr');
            })
            ->where('p.sku', $sku)
            ->first();
    }

    public function setImagesUpdatedAt($date)
    {
        $this->images_updated_at = $date;

        return $this;
    }

    public static function getRelatedAddons($groupId)
    {
        return self::query()
            ->from('master_products as mp')
            ->select([
                'mp.product_name',
                'p.sku',
                'p.size_id',
                's.size_friendly_name',
                'sf.name',
                'mp.addons_group_id',
                'mp.addon_required',
                'o.size_id as addon_size_id',
                'o.addons_group_id as oag',
                'o.product_name as addon_name',
                'o.sku as addon_sku',
                'o.qty as addon_qty',
                'o.original_price',
                'o.size_matched'
            ])->join('products as p', function($join) {
                $join->on('p.clsvenstyclr', '=', 'mp.clsvenstyclr');
                $join->on('p.company_id', '=', 'mp.company_id');
            })
            ->join('sizes as s', function($join) {
                $join->on('s.size_id', '=', 'p.size_id');
                $join->on('s.company_id', '=', 'p.company_id');
                $join->on('s.vendor_id', '=', 'p.vendor_id');
                $join->on('s.div_id', '=', 'p.division_id');
            })
            ->join('inventory_quantities', 'inventory_quantities.sku', 'p.sku')
            ->where('inventory_quantities.qty', '>', 0)
            ->join('size_families as sf', 'sf.id', '=', 's.size_family_id')
            ->join(DB::raw("(
                		select
            			mp.product_name
            			, mp.addons_group_id
            			, mp.size_matched
            			, p.sku
            			, s.size_id
            			, p.original_price
            			, s.size_friendly_name
            			, sf.name
            			, iq.qty
            			, p.division_id div_id
            		from addon_group_master_product agm
            		    straight_join master_products mp on agm.master_product_id = mp.id and agm.addon_group_id = {$groupId}
            			inner join products p on p.clsvenstyclr = mp.clsvenstyclr
            			inner join sizes s on s.size_id = p.size_id and s.company_id = p.company_id and s.vendor_id = p.vendor_id and s.div_id = p.division_id
            			inner join size_families sf on sf.id = s.size_family_id
            			inner join inventory_quantities iq on iq.sku = p.sku
                ) o"), function($join){
                    $join->on(function($join) {
                        $join->on('s.size_friendly_name', '=', 'o.size_friendly_name');
                        $join->orOn(function($join) {
                            $join->on('o.size_matched', '=', DB::raw(1));
                            $join->on('mp.addon_required', '=', DB::raw(0));
                        });
                    });
                    $join->on(function($join) {
                        $join->on('o.div_id', '=', 'p.division_id')
                            ->orOn(function($join) {
                                $join->on('o.div_id', '!=', DB::raw(1));
                                $join->on('o.div_id', '!=', DB::raw(3));
                                $join->on('o.div_id', '!=', DB::raw(4));
                                $join->on(function ($join) {
                                    $join->on('p.division_id', '=', DB::raw(3))
                                        ->orOn('p.division_id', '=', DB::raw(4));
                                });
                            });
                    });
                })
            ->where('mp.company_id', '01')
            ->where('mp.addons_group_id', $groupId)
            ->get();
    }

    public static function getAddon($clsvenstyclr)
    {
        return self::query()
            ->from('master_products as mp')
            ->select(['mp.id', 'mp.product_name', 'p.original_price', 'v.brand_name', 'mp.clsvenstyclr', DB::raw("if(i.image_1 = '',null, i.image_1) image")])
            ->join('products as p', function($join) {
                $join->on('p.clsvenstyclr', '=', 'mp.clsvenstyclr');
                $join->on('p.company_id', '=', 'mp.company_id');
            })
            ->join('vendors as v', function($join) {
                $join->on('v.company_id', '=', 'mp.company_id');
                $join->on('v.vendor_id', '=', 'mp.vendor_id');
            })
            ->leftJoin('images as i', 'i.clsvenstyclr', '=', 'mp.ip_clsvenstyclr')
            ->where('mp.clsvenstyclr', $clsvenstyclr)
            ->groupBy(['mp.id', 'mp.product_name', 'p.original_price', 'v.brand_name', 'mp.clsvenstyclr', 'image'])
            ->get();
    }

    public static function getCuratedProductsData($clsvenstyclrs)
    {
        $result = self::query()
            ->from('master_products as mp')
            ->select(
                'mp.product_name as name',
                'mp.id as product_id',
                'mp.clsvenstyclr',
                DB::raw("if(i.image_1 = '',null, i.image_1) image"),
                DB::raw('MIN(p.current_price) as currentPrice'),
                DB::raw('MAX(p.original_price) as originalPrice')
            )
            ->leftJoin('products as p', function ($join) {
                $join->on('p.company_id', '=', 'mp.company_id');
                $join->on('p.clsvenstyclr', '=', 'mp.clsvenstyclr');
            })
            ->leftJoin('images as i', 'i.clsvenstyclr', '=', 'mp.ip_clsvenstyclr')
            ->whereIn('mp.clsvenstyclr', $clsvenstyclrs)
            ->groupBy(['product_id', 'mp.clsvenstyclr', 'image'])
            ->get();

        foreach ($result as $product) {
            if ($product->image) {
                $product->image = Image::getImageLink(['image' => $product->image],
                    'image');
            } else {
                $product->image = null;
            }
        }

        return $result;
    }

    public static function getProductsForSubscription($value, $storeId)
    {
        return self::select(
            'mp.id',
            'mp.product_name as name',
            'mp.clsvenstyclr'
        )
            ->from('master_products as mp')
            ->join('store_products as sp', 'sp.product_id', '=', 'mp.id')
            ->where([
                ['sp.store_id', $storeId],
                ['mp.active', 1]
            ])
            ->where(function ($query) use ($value) {
                $query->where('mp.product_name', 'like', '%'.$value.'%');
                $query->orWhere('mp.clsvenstyclr', 'like', '%'.$value.'%');
                $query->orWhere('mp.tags', 'like', '%'.$value.'%');
            })
            ->groupBy('mp.id')
            ->limit(50)
            ->get();
    }

    /*
   |--------------------------------------------------------------------------
   | RELATIONS
   |--------------------------------------------------------------------------
   */
    public function storeProducts()
    {
        return $this->hasMany(StoreProduct::class);
    }

    public function addonGroups()
    {
        return $this->belongsToMany(AddonGroup::class, 'addon_group_master_product', 'master_product_id', 'addon_group_id');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class, 'clsvensty', 'clsvensty');
    }

    public function reviewsByClsvensty()
    {
        return $this->hasMany(Review::class, 'clsvensty', 'clsvensty');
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
