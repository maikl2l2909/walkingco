<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Collection as ModelCollection;

/**
 * Class StoreProduct
 * @package App\Models
 *
 * @mixin Builder
 */
class StoreProduct extends Model
{
    protected static $unguarded = true;
    protected $table = 'store_products';
    public const UPDATED_AT = null;

    public function store()
    {

        return $this->belongsTo(ShopifyStore::class);
    }

    public function storeVariants()
    {
        return $this->hasMany(StoreVariant::class, 'store_product_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id', 'id');
    }

    public function collections()
    {
        return $this->belongsToMany(ShopifyStoreCollection::class, 'product_shopify_collection');
    }

    public function getProductHandles($shopId)
    {
        $storeHandles = $this->select('shopify_handle')->where('store_id', $shopId)->get()->toArray();
        $storeProductsHandles = [];
        if (!empty($storeHandles)) {
            foreach ($storeHandles as $item) {
                array_push($storeProductsHandles, $item['shopify_handle']);
            }
        }

        return $storeProductsHandles;
    }

    public function getProduct(int $shopId, string $handle)
    {
        $product = $this->where('store_id', '=', $shopId)
            ->where('shopify_handle', '=', $handle)
            ->whereNull('shopify_product_id')
            ->first();

        return $product;
    }

    public function getFulfilledProduct($shopId, $handle)
    {
        return $this->where('store_id', $shopId)
            ->where('shopify_handle', '=', $handle)
            ->first();
    }

    public static function getUniqueHandle($productHandle, $clsvenstyclr, $storeId)
    {
        $handle = self::where('shopify_handle', $productHandle)->where('store_id', $storeId)->first();
        if ($handle) {
            return $productHandle . "-{$clsvenstyclr}";
        } else {
            return $productHandle;
        }
    }

    public function setUnpublished()
    {
        $this->published = false;
        $this->last_pushed_at = (Carbon::now())->toDateTimeString();
        $this->save();
    }

    public static function createProduct($storeId, $productId, $shopifyProduct)
    {
        return self::create([
            'store_id' => $storeId,
            'product_id' => $productId,
            'shopify_product_id' => $shopifyProduct->id,
            'shopify_handle' => $shopifyProduct->handle,
            'published' => true,
            'deleted' => false,
            'last_pushed_at' => (Carbon::now())->toDateTimeString(),
        ]);
    }

    public static function updateLastPushedAtByShopifyProductId($shopifyProductId)
    {
        return tap(self::where('shopify_product_id', $shopifyProductId)->first())
            ->update(['last_pushed_at' => (Carbon::now())->toDateTimeString()]);
    }

    /**
     * @param array $params
     *
     * @return Collection
     */
    public static function getByParams($params = [])
    {
        $selectedFields = [
            'sp.id',
            'sp.product_id',
            'sp.shopify_product_id',
            'mp.product_name as name',
            'i.image_1 as image',
        ];

        /** @var Builder $query */
        $query = self::from('store_products as sp')
            ->join('master_products as mp', 'sp.product_id', '=', 'mp.id')
            ->leftJoin('images as i', 'mp.ip_clsvenstyclr', '=', 'i.clsvenstyclr');

        if (!empty($params['store_id'])) {
            $query->where('sp.store_id', $params['store_id']);
        }

        if (!empty($params['q'])) {
            $query->where('mp.product_name', 'like', '%' . $params['q'] . '%');
        }

        if (!empty($params['optional_collection_id'])) {
            $query->leftJoin('product_shopify_collection as psc', function ($join) use ($params) {
                $join->on('sp.id', '=', 'psc.store_product_id');
                $join->on('psc.shopify_store_collection_id', '=', DB::raw($params['optional_collection_id']));
            });
            $selectedFields[] = "IF(psc.id IS NULL, false, IF(psc.shopify_store_collection_id={$params['optional_collection_id']}, true, false)) as selected";
        }

        if (!empty($params['page']) && !empty('limit')) {
            $query->offset($params['limit'] * ($params['page'] - 1))
                ->take($params['limit']);
        }

        if (!empty($params['ids'])) {
            $query->whereIn('sp.id', $params['ids'])
                ->orderByRaw('FIELD(sp.id,' . implode(',', $params['ids']) . ')');
        }

        /** @var Collection $storeProducts */
        $storeProducts = $query->select(DB::raw(implode(', ', $selectedFields)))->distinct()->get();

        if (!empty($params['ids'])) {
            $pids = $storeProducts->pluck('product_id');
            $productsData = Product::getVariantsData($pids);

            foreach ($storeProducts as $product) {
                if (key_exists($product->product_id, $productsData)) {
                    $product->data = $productsData[$product->product_id];
                }
            }
        }

        return $storeProducts;
    }

    /**
     * @param array $filter
     *
     * @return array
     */
    public static function getIdsByCollectionFilter($filter = []): array
    {
        //todo filter shopify_product_id is null on join
        switch ($filter['type']) {
            case 'manual':
                $sql = self::getSqlForManualType($filter);
                break;
            case 'automated':
                $sql = self::getSqlForAutomatedType($filter);
                break;
            case 'automated_sql':
                $sql = self::getSqlForAutomatedSqlType($filter);
                break;
            case 'automated_csv':
                $sql = self::getSqlFroAutomatedCsvType($filter);
                break;
        }

        $sql = self::addOrderingAndGroupingForSqlQuery($sql, $filter);
        $result = DB::select($sql);
        $ids = array_map(function ($item) {
            return $item->id;
        }, $result);

        return $ids ?? [];
    }

    /**
     * @param array $filter
     *
     * @return string
     */
    private static function getSqlForManualType(array $filter): string
    {
        $groupBy = ['sp.id', 'p.current_price'];
        /** @var Builder $query */
        $query = self::select('sp.id', DB::raw('MIN(p.current_price) as price'))
            ->from('store_products as sp')
            ->join('master_products as mp', 'sp.product_id', '=', 'mp.id')
            ->join('products as p', function ($join) {
                $join->on('mp.company_id', '=', 'p.company_id');
                $join->on('mp.clsvenstyclr', '=', 'p.clsvenstyclr');
            })
            ->leftJoin('product_shopify_collection as psc', function($join) use ($filter) {
                $join->on('sp.id', '=', 'psc.store_product_id');
                if (!empty($filter['id'])) {
                    $join->on('psc.shopify_store_collection_id', '=', DB::raw($filter['id']));
                }
            });

        if (self::shouldApplyDownweightFactor($filter)) {
            $query->leftJoin('store_product_collection_revenue as spcr', function($join) use ($filter) {
                $join->on('spcr.store_collection_id', '=', DB::raw($filter['id']))
                    ->on('spcr.store_product_id', '=', 'sp.id');
            });

            if ($filter['sort_order'] === 'best_sellers') {
                $groupBy[] = 'spcr.revenue';
            } else {
                $groupBy[] = 'spcr.d3_margin';
                $groupBy[] = 'spcr.d3_revenue';
                $groupBy[] = 'spcr.d30_margin';
                $groupBy[] = 'spcr.d30_revenue';
            }
        } else {
            $groupBy[] = 'sp.last_revenue';
        }

        $query->whereRaw('sp.store_id=?', [$filter['store_id']])
            ->groupBy($groupBy)
//            ->whereRaw('psc.shopify_store_collection_id=?', [$filter['id']])
            ->toSQL();

        return Str::replaceArray('?', $query->getBindings(), $query->toSql());
    }

    /**
     * @param array $filter
     *
     * @return bool
     */
    private static function shouldApplyDownweightFactor(array $filter) : bool
    {
        return ($filter['sort_order'] === 'best_sellers' || $filter['sort_order'] === 'gross_margin')
            && key_exists('downweight_factor', $filter)
            && isset($filter['downweight_factor'])
            && $filter['downweight_factor'] > 0
            && $filter['downweight_factor'] < 1;
    }

    /**
     * @param $filter
     *
     * @return string
     */
    private static function getSqlForAutomatedType($filter): string
    {
        /** @var Builder $query */
        $query = self::selectRaw('sp.id, MIN(p.current_price) as minprice :field')
            ->from('store_products as sp')
            ->join('master_products as mp', function ($join) {
                $join->on('sp.product_id', '=', 'mp.id');
                $join->on('sp.deleted', '=', DB::raw('0'));
            })
            ->join('products as p', function ($join) {
                $join->on('mp.company_id', '=', 'p.company_id');
                $join->on('mp.clsvenstyclr', '=', 'p.clsvenstyclr');
            })
            ->leftJoin('product_shopify_collection as psc', function($join) use ($filter) {
                $join->on('sp.id', '=', 'psc.store_product_id');
                if (!empty($filter['id'])) {
                    $join->on('psc.shopify_store_collection_id', '=', DB::raw($filter['id']));
                }
            });

        if (self::shouldApplyDownweightFactor($filter)) {
            $query->leftJoin('store_product_collection_revenue as spcr', function($join) use ($filter) {
                $join->on('spcr.store_collection_id', '=', DB::raw($filter['id']))
                    ->on('spcr.store_product_id', '=', 'sp.id');
            });
        }

        $query->whereRaw('sp.store_id=?', [$filter['store_id']])
            ->groupBy(DB::raw('sp.id :groupedField'));

        if (is_string($filter['query'])) {
            $filterQuery = json_decode($filter['query'], true);
            if (is_array($filterQuery)) {
                $filter['query'] = $filterQuery;
            }
        }

        $fields = self::getUniqueQueryFields($filter);

        foreach ($fields as $field) {
            $query = self::fieldTableMapper($field, $query);
        }

        if (is_array($filter['query'])) {
            foreach ($filter['query'] as $row) {
                if (key_exists('isGroup', $row)) {
                    $query = self::addGroupWhereClause($row, $query);
                } else {
                    $query = self::addWhereClause($row, $query);
                }
            }
        }

        $query = $query->toSQL();

        return Str::replaceArray('?', $query->getBindings(), $query->toSql());
    }

    /**
     * @param array $filter
     *
     * @return string
     */
    private static function getSqlForAutomatedSqlType(array $filter): string
    {
        $incomingSql = str_replace(';', '', $filter['query']);

        $query = "SELECT sp.id, MIN(p.current_price), :field :groupBy FROM store_products sp
                        INNER JOIN master_products mp ON mp.id = sp.product_id
                          AND sp.store_id={$filter['store_id']} AND sp.deleted=0 AND sp.quantity > 0
                        LEFT JOIN products p ON mp.company_id=p.company_id AND mp.clsvenstyclr = p.clsvenstyclr AND p.current_price > 0
                        LEFT JOIN product_shopify_collection psc ON sp.id = psc.store_product_id";

        if (!empty($filter['id'])) {
            $query .= " AND psc.shopify_store_collection_id={$filter['id']}";
        }

        if (self::shouldApplyDownweightFactor($filter)) {
            $query .= " LEFT JOIN store_product_collection_revenue spcr ON spcr.store_collection_id={$filter['id']} AND spcr.store_product_id=sp.id ";
        }

        return $query . " {$incomingSql}";
    }

    private static function getSqlFroAutomatedCsvType($filter): string
    {
        $query = "SELECT sp.id, MIN(p.current_price), :field :groupBy FROM store_products sp
                        INNER JOIN master_products mp ON mp.id = sp.product_id
                          AND sp.store_id={$filter['store_id']} AND sp.deleted=0 AND sp.quantity > 0
                        LEFT JOIN products p ON mp.company_id=p.company_id AND mp.clsvenstyclr = p.clsvenstyclr AND p.current_price > 0";

        if (self::shouldApplyDownweightFactor($filter)) {
            $query .= " LEFT JOIN store_product_collection_revenue spcr ON spcr.store_collection_id={$filter['id']} AND spcr.store_product_id=sp.id ";
        }

        if ($filter['sort_order'] === 'manual') {
            $query .= " LEFT JOIN product_shopify_collection psc ON sp.id = psc.store_product_id";
            if (!empty($filter['id'])) {
                $query .= " AND psc.shopify_store_collection_id={$filter['id']}";
            }
        }

        $clsvenstyclrs = null;
        if (key_exists('clsvenstyclrs', $filter)) {
            $clsvenstyclrs = implode(',', $filter['clsvenstyclrs']);
        }

        if (empty($filter['id']) || !empty($clsvenstyclrs)) {
            $query .= " WHERE mp.clsvenstyclr IN ({$clsvenstyclrs})";
        } else {
            $query .= " INNER JOIN custom_collections cc ON cc.clsvenstyclr = mp.clsvenstyclr WHERE cc.shopify_store_collection_id = {$filter['id']}";
        }

        return $query;
    }

    /**
     * @param string $sql
     * @param array $filter
     *
     * @return string
     */
    private static function addOrderingAndGroupingForSqlQuery(string $sql, array $filter): string
    {
        switch ($filter['sort_order']) {
            case 'manual':
                $field = 'psc.order';
                $sort = 'ASC';
                break;
            case 'best_sellers':
                $field = self::isDownweightFactorExist($filter) ? 'spcr.revenue' : 'sp.last_revenue';
//                $field = 'sp.last_revenue';
                $sort = 'DESC';
                break;
            case 'title_asc':
                $field = 'mp.product_name';
                $sort = 'ASC';
                break;
            case 'title_desc':
                $field = 'mp.product_name';
                $sort = 'DESC';
                break;
            case 'price_asc':
                $field = 'p.current_price';
                $sort = 'ASC';
                break;
            case 'price_desc':
                $field = 'p.current_price';
                $sort = 'DESC';
                break;
            case 'quantity_desc':
                $field = 'sp.quantity';
                $sort = 'DESC';
                break;
            case 'date_asc':
                $field = 'sp.created_at';
                $sort = 'ASC';
                break;
            case 'date_desc':
                $field = 'sp.created_at';
                $sort = 'DESC';
                break;
            case 'random':
                $field = '';
                $sort = 'RAND()';
                break;
            case 'gross_margin':
                $field = self::isDownweightFactorExist($filter) ? 'spcr.d30_margin' : 'sp.d30_margin';
//                $filter = 'sp.d30_margin';
                $sort = 'DESC';
                break;
        }

        if ($filter['type'] === 'automated_sql' || $filter['type'] === 'automated_csv') {
            $sql = self::cleanupQueryWithGroupConditionForAutomatedSql($sql, $field, $filter['query']);
        }

        if ($filter['type'] === 'automated' && $filter['sort_order'] === 'manual') {
            $sql = str_replace(':field', ', ' . $field, $sql);
            $sql = str_replace(':groupedField', ', ' . $field, $sql);
        }

        if ($filter['type'] === 'automated' && $filter['sort_order'] === 'best_sellers'
            && self::isDownweightFactorExist($filter)) {
            $sql = str_replace(':field', '', $sql);
            $sql = str_replace(':groupedField', ', ' . $field, $sql);
        }

        if ($filter['type'] === 'automated' && $filter['sort_order'] === 'gross_margin'
            && self::isDownweightFactorExist($filter)) {
            $sql = str_replace(':field', ", spcr.d3_margin, spcr.d3_revenue, spcr.d30_margin, spcr.d30_revenue", $sql);
            $sql = str_replace(':groupedField', ', spcr.d3_margin, spcr.d3_revenue, spcr.d30_margin, spcr.d30_revenue', $sql);
        }

        $sql = self::cleanupQueryFromUnusedPlaceholder($sql);

        if ($filter['type'] !== 'manual' && $filter['sort_order'] === 'manual') {
            $sql .= " ORDER BY CASE WHEN {$field} IS NULL THEN 999 ELSE {$field}  END {$sort}, sp.id DESC";
        } else {
            if ($filter['type'] === 'automated' && $field === 'p.current_price') {
                $sql .= " ORDER BY minprice {$sort}, sp.id DESC";
            } else if ($field === 'spcr.d30_margin') {
                $sql .= " ORDER BY spcr.d3_margin DESC, spcr.d3_revenue DESC, {$field} {$sort}, spcr.d30_revenue DESC, sp.id DESC";
            } else if ($field === 'sp.d30_margin') {
                $sql .= " ORDER BY sp.d3_margin DESC, sp.d3_revenue DESC, {$field} {$sort}, sp.d30_revenue DESC, sp.id DESC";
            } else {
                $sql .= " ORDER BY {$field} {$sort}, sp.id DESC";
            }
        }

        if (!empty($filter['page']) && !empty($filter['limit'])) {
            $offset = ($filter['page'] - 1) * $filter['limit'];
            $sql .= " LIMIT {$filter['limit']} OFFSET {$offset}";
        }

        return $sql;
    }

    private static function isDownweightFactorExist(array $filter)
    {
        return key_exists('downweight_factor', $filter)
            && isset($filter['downweight_factor'])
            && $filter['downweight_factor'] > 0
            && $filter['downweight_factor'] < 1;
    }

    private static function cleanupQueryFromUnusedPlaceholder($sql)
    {
        if (strpos($sql, ':field') !== false) {
            $sql = str_replace(':field', '', $sql);
        }
        if (strpos($sql, ':groupedField') !== false) {
            $sql = str_replace(':groupedField', '', $sql);
        }

        return $sql;
    }

    private static function cleanupQueryWithGroupConditionForAutomatedSql($sql, $field, $query)
    {
        if (stripos($query, 'group by') === false && stripos($sql, 'group by') === false) {
            if (stripos($field, 'spcr.d') !== false) {
                $sql = str_replace(':field', 'MIN(spcr.d3_margin),MIN(spcr.d3_revenue),MIN(spcr.d30_margin),MIN(spcr.d30_revenue)', $sql);
            } else if (stripos($field, 'sp.d') !== false) {
                $sql = str_replace(':field', 'MIN(sp.d3_margin),MIN(sp.d3_revenue),MIN(sp.d30_margin),MIN(sp.d30_revenue)', $sql);
            } else {
                $sql = str_replace(':field', 'MIN(' . $field . ')', $sql);
            }

            if (stripos($field, 'spcr.d') !== false) {
                $sql .= " GROUP BY sp.id, spcr.d3_margin, spcr.d3_revenue, spcr.d30_margin, spcr.d30_revenue";
            } else if (stripos($field, 'sp.d') !== false) {
                $sql .= " GROUP BY sp.id, sp.d3_margin, sp.d3_revenue, sp.d30_margin, sp.d30_revenue";
            } else {
                $sql .= " GROUP BY sp.id, {$field}";
            }

            $sql = str_replace(':groupBy', '', $sql);
        } else {
            $sql = str_replace(':field', 'MIN(' . $field . ')', $sql);
            [, $groupPart] = explode('group by', strtolower($query));
            if (strpos($groupPart, 'having')) {
                [$groupedColumns,] = explode('having', $groupPart);
                $fields = explode(',', $groupedColumns);
            } else {
                $fields = explode(',', $groupPart);
            }

            $insertIntoSelect = '';
            foreach ($fields as $f) {
                if (trim($f) === 'sp.id' || trim($f) === 'p.current_price' || $field === trim($f)) {
                    continue;
                }
                $insertIntoSelect .= ', MIN(' . trim($f) . ')';
            }

            $sql = str_replace(':groupBy', $insertIntoSelect, $sql);
        }

        return $sql;
    }

    /**
     * @param $filter
     *
     * @return array
     */
    private static function getUniqueQueryFields($filter): array
    {
        $fields = [];
        if (is_array($filter['query'])) {
            foreach ($filter['query'] as $row) {
                if (key_exists('isGroup', $row)) {
                    foreach ($row['group'] as $item) {
                        $fields[] = $item['field'];
                    }
                } else {
                    $fields[] = $row['field'];
                }
            }
        }

        return array_unique($fields);
    }

    /**
     * @param array $params
     *
     * @return string
     */
    private static function getMethodNameForClause(array $params): string
    {
        $whereMethod = 'where';

        if (key_exists('addCondition', $params) && strtolower($params['addCondition']) === 'or') {
            $whereMethod = 'orWhere';
        }

        if (!key_exists('group', $params) && $params['field'] === 'on_sale' && !$params['value']) {
            $whereMethod = 'having';
        }

        return $whereMethod;
    }

    /**
     * @param array $parts
     * @param Builder $query
     *
     * @return mixed
     */
    private static function addWhereClause(array $parts, Builder $query)
    {
        $method = self::getMethodNameForClause($parts) . 'Raw';
        $parts = self::prepareQueryParts($parts);

        return $query->{$method}(self::makeWhereClauseExpression($parts));
    }

    /**
     * @param array $group
     * @param Builder $query
     *
     * @return Builder
     */
    private static function addGroupWhereClause(array $group, Builder $query)
    {
        $whereMethod = self::getMethodNameForClause($group);

        $query->{$whereMethod}(function ($q) use ($group) {
            foreach ($group['group'] as $field) {
                self::addWhereClause($field, $q);
            }
        });

        return $query;
    }

    /**
     * @param array $parts
     *
     * @return string
     */
    private static function makeWhereClauseExpression(array $parts): string
    {
        if ($parts['field'] === 'on_sale') {
            return $parts['value'] ? 'p.current_price < p.original_price' : 'sum(p.original_price - p.current_price) <= 0';
        }

        $prefixedField = self::fieldWithPrefix($parts['field']);
        $valueToCompare = self::prepareValueToCompare($parts['field'], $parts['value']);

        switch ($parts['condition']) {
            case '=':
                return "{$prefixedField}='{$valueToCompare}'";
            case '!=':
                return "{$prefixedField}!='{$valueToCompare}'";
            case '>':
                return "{$prefixedField}>'{$valueToCompare}'";
            case '<':
                return "{$prefixedField}<'{$valueToCompare}'";
            case 'starts_with':
                return "{$prefixedField} like '{$valueToCompare}%'";
            case 'ends_with':
                return "{$prefixedField} like '%{$valueToCompare}'";
            case 'contains':
                return "{$prefixedField} like '%{$valueToCompare}%'";
            case 'not_contains':
                return "{$prefixedField} not like '%{$valueToCompare}%'";
            case 'interval':
                $valueToCompare = abs((int)$valueToCompare);
                return "{$prefixedField} BETWEEN DATE_ADD(NOW(), INTERVAL -{$valueToCompare} DAY) and NOW()";
        }
    }

    /**
     * @param $field
     * @param $value
     *
     * @return mixed
     */
    private static function prepareValueToCompare($field, $value)
    {
        $value = str_replace("'", "\'", $value);
        $prefix = 'Category_';
        if ($field === 'category') {
            return stripos($value, $prefix) !== 0 ? $prefix . ucfirst($value) : $value;
        }

        if ($field === 'price') {
            if (strpos($value, '.') == false && strlen($value) > 2) {
                $value = substr($value, 0, strlen($value) - 2) . '.' . substr($value, -2);
            }
        }

        return $value;
    }

    /**
     * @param $field
     *
     * @return string
     */
    private static function fieldWithPrefix($field): string
    {
        switch ($field) {
            case 'product_name':
                return 'mp.' . $field;
            case 'color':
                return 'c.color_name';
            case 'vendor':
                return 'v.brand_name';
            case 'class':
                return 'cl.class_name';
            case 'division':
                return 'dd.division_name';
            case 'department':
                return 'd.department_name';
            case 'tag':
                return 'mp.tags';
            case 'category':
                return 'mp.tags';
            case 'inventory_quantity':
                return 'sp.quantity';
            case 'price':
                return 'p.current_price';
            case 'created_at':
                return 'sp.created_at';
            case 'isr':
                return 'mp.isr';
        }
    }

    private static function prepareQueryParts($parts)
    {
        if ($parts['field'] === 'tag' || $parts['field'] === 'category') {
            if ($parts['condition'] === '=') {
                $parts['condition'] = 'contains';
            } else {
                $parts['condition'] = 'not_contains';
            }
        }

        return $parts;
    }

    /**
     * @param $field
     * @param $query
     *
     * @return mixed
     */
    private static function fieldTableMapper($field, Builder $query)
    {
        switch ($field) {
            case 'product_name':
                return $query; // it's already joined to master_products table
            case 'color':
                return $query->leftJoin('colors as c', function ($join) {
                    $join->on('c.clsvenstyclr', '=', 'p.ip_clsvenstyclr');
                    $join->on('c.company_id', '=', 'p.company_id');
                });
            case 'vendor':
                return $query->leftJoin('vendors as v', function ($join) {
                    $join->on('v.vendor_id', '=', 'mp.vendor_id');
                    $join->on('v.company_id', '=', 'mp.company_id');
                });
            case 'class':
                return $query->leftJoin('classes as cl', function ($join) {
                    $join->on('cl.class_id', '=', 'p.class_id');
                    $join->on('cl.company_id', '=', 'p.company_id');
                    $join->on('cl.division_id', '=', 'p.division_id');
                    $join->on('cl.department_id', '=', 'p.department_id');
                });
            case 'division':
                return $query->leftJoin('divisions as dd', function ($join) {
                    $join->on('dd.division_id', '=', 'p.division_id');
                    $join->on('dd.company_id', '=', 'p.company_id');
                });
            case 'department':
                return $query->leftJoin('departments as d', function ($join) {
                    $join->on('d.department_id', '=', 'p.department_id');
                    $join->on('d.company_id', '=', 'p.company_id');
                    $join->on('d.division_id', '=', 'p.division_id');
                });
            case 'tag':
                return $query; // it's already joined to master_products table
            case 'category':
                return $query; // it's already joined to master_products table
            case 'inventory_quantity':
                return $query; // it's already joined to store_products table
            case 'price':
                return $query; // it's already joined to products table
            case 'created_at':
                return $query; // It's already joined to store_products table
            case 'isr':
                return $query; // It's already joined to store_products table
        }

        return $query;
    }

    public static function getAllIdsByStoreId(int $storeId)
    {
        return self::where('store_id', $storeId)->pluck('id')->toArray();
    }

    public static function resetRevenue(array $ids)
    {
        $chunks = array_chunk($ids, 1000);
        foreach ($chunks as $chunk) {
            self::whereIn('id', $chunk)->update(['last_revenue' => 0]);
        }
    }

    public static function updateRevenue($id, $revenue)
    {
        return self::where('id', $id)->update(['last_revenue' => $revenue]);
    }

    public static function getShopifyIds(array $ids, $storeId)
    {
        $chunks = array_chunk($ids, 1000);
        $shopifyIds = [];
        foreach ($chunks as $chunkIds) {
            $shopifyChunkIds = StoreProduct::whereIn('id', $chunkIds)
                ->whereNotNull('shopify_product_id')
                ->where('store_id', $storeId)
                ->pluck('shopify_product_id', 'id')
                ->toArray();
            foreach ($chunkIds as $id) {
                if (!empty($shopifyChunkIds[$id]))
                    $shopifyIds[] = $shopifyChunkIds[$id];
            }
        }

        return $shopifyIds;
    }

    /**
     * @param string $field
     * @param int $storeId
     * @return array
     */
    public function getAutocompleteOptions(string $field, int $storeId)
    {
        $params = $this->getPrepareParams($field, $storeId);
        $query = $this->where('store_id', $params['storeId'])
            ->join('master_products', 'master_products.id', 'store_products.product_id')
            ->select($params['selectField']);
        if ($params['table']) {
            $query->join($params['table'], function ($join) use ($params) {
                foreach ($params['joinFields'] as $field) {
                    $join->on('master_products.' . $field, $params['table'] . '.' . $field);
                }
            });
        }
        $result = $query->get()->unique($params['selectField'])->pluck($params['selectField'])->toArray();
        switch ($field) {
            case 'tag' :
                $result = $this->getUniqueTags($result);
                break;
            case 'category' :
                $result = $this->getUniqueTags($result, 'Category_');
                break;
        }
        return $result;
    }

    /**
     * @param string $field
     * @param int $storeId
     * @return array
     */
    private function getPrepareParams(string $field, int $storeId): array
    {
        $params = [
            'storeId' => $storeId,
            'table' => $field . 's',
            'selectField' => $field . '_name'
        ];
        switch ($field) {
            case 'vendor' :
                {
                    $params['selectField'] = 'brand_name';
                    $params['joinFields'] = ['vendor_id', 'company_id'];
                }
                break;
            case 'class':
                {
                    $params['table'] = 'classes';
                    $params['joinFields'] = ['class_id', 'division_id', 'department_id', 'company_id'];
                }
                break;
            case 'category':
            case 'tag':
                {
                    $params['table'] = null;
                    $params['selectField'] = 'tags';
                }
                break;
            case 'color':
                $params['joinFields'] = ['clsvenstyclr', 'company_id'];
                break;
            case 'division':
                $params['joinFields'] = ['division_id', 'company_id'];
                break;
            case 'department':
                $params['joinFields'] = ['department_id', 'division_id', 'company_id'];
                break;
        }
        return $params;
    }

    /**
     * @param array $tags
     * @param string $prefix
     * @return array
     */
    public function getUniqueTags(array $tags, string $prefix = ''): array
    {
        $result = [];
        foreach ($tags as $item) {
            $tagArray = explode(',', $item);
            foreach ($tagArray as $tag) {
                if (!in_array($tag, $result)) {
                    if (!$prefix) {
                        $result[] = $tag;
                    } elseif (strpos($tag, $prefix) === 0) {
                        $result[] = $tag;
                    }
                }
            }
        }
        return $result;
    }

    /**
     * @param array $ids
     * @return ModelCollection
     */
    public static function getProductsFeedsByIds(array $ids): ModelCollection
    {
        return self::whereIn('store_products.id', $ids)
            ->select(
                'shopify_stores.domain',
                'store_products.shopify_product_id',
                'store_products.shopify_handle',
                'store_variants.variant_id',
                'store_variants.shopify_variant_id',
                'master_products.product_description',
                'master_products.product_name',
                'master_products.tags',
                'master_products.clsvensty',
                'master_products.clsvenstyclr',
                'vendors.brand_name',
                'products.original_price',
                'products.current_price',
                'products.gtin',
                'products.sku',
                'sizes.size_friendly_name',
                DB::raw('SUM( IF(inventory_quantities.qty IS NULL, 0, inventory_quantities.qty) + IF(dropship_inventory.qty IS NULL, 0, dropship_inventory.qty)) as qty')
            )
            ->join('shopify_stores', 'shopify_stores.id', 'store_products.store_id')
            ->join('store_variants', 'store_variants.store_product_id', 'store_products.id')
            ->join('master_products', 'master_products.id', 'store_products.product_id')
            ->join('vendors', function ($join) {
                $join->on('master_products.vendor_id', '=', 'vendors.vendor_id');
                $join->on('master_products.company_id', '=', 'vendors.company_id');
            })
            ->join('products', function ($join) {
                $join->on('store_variants.variant_id', 'products.id');
            })
            ->leftJoin('inventory_quantities', function ($join) {
                $join->on('inventory_quantities.sku', 'products.sku');
                $join->on('inventory_quantities.company_id', 'products.company_id');
            })
            ->leftJoin('dropship_inventory', 'dropship_inventory.gtin', 'products.gtin')
            ->leftJoin('sizes', function ($join) {
                $join->on('products.company_id', '=', 'sizes.company_id');
                $join->on('products.division_id', '=', 'sizes.div_id');
                $join->on('products.vendor_id', '=', 'sizes.vendor_id');
                $join->on('products.size_id', '=', 'sizes.size_id');
            })
            ->groupBy(['shopify_stores.domain',
                'store_products.shopify_product_id',
                'store_products.shopify_handle',
                'store_variants.variant_id',
                'store_variants.shopify_variant_id',
                'master_products.product_description',
                'master_products.product_name',
                'master_products.tags',
                'master_products.clsvensty',
                'master_products.clsvenstyclr',
                'vendors.brand_name',
                'products.original_price',
                'products.current_price',
                'products.gtin',
                'products.sku',
                'sizes.size_friendly_name'])
            ->get();
    }

    public static function getSubscriptionSizesByIds($ids)
    {
        $size = [];
        $width = [];
        $footbed = [];
        $gender = [];
        $products = self::whereIn('store_products.id', $ids)
            ->select(
                'sizes.size_friendly_name as size',
                'sizes.size_width as width',
                'products.footbed_id as footbed',
                'mp.gender as gender'
            )
            ->join('shopify_stores', 'shopify_stores.id', 'store_products.store_id')
            ->join('store_variants', 'store_variants.store_product_id', 'store_products.id')
            ->join('products', function ($join) {
                $join->on('store_variants.variant_id', 'products.id');
            })
            ->join('master_products as mp', function($join) {
                $join->on('products.clsvenstyclr', '=', 'mp.clsvenstyclr');
                $join->on('products.company_id', '=', 'mp.company_id');
            })
            ->leftJoin('sizes', function ($join) {
                $join->on('products.company_id', '=', 'sizes.company_id');
                $join->on('products.division_id', '=', 'sizes.div_id');
                $join->on('products.vendor_id', '=', 'sizes.vendor_id');
                $join->on('products.size_id', '=', 'sizes.size_id');
            })
            ->limit(100)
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

        $width = array_unique($width);
        $size = array_unique($size);
        $footbed = array_unique($footbed);
        $gender = array_unique($gender);
        sort($size);
        sort($width);
        sort($footbed);
        sort($gender);

        return ['size' => $size, 'width' => $width, 'gender' => $gender, 'footbed' => $footbed];
    }

    public static function getChunkedProducts($storeId, callable $callback, $limit = 250)
    {
        return self::query()
            ->selectRaw("
                store_products.id,
                group_concat(distinct p.sku) as skus,
                group_concat(distinct p.gtin) as gtins,
                sum(p.actual_costs) / count(sv.id) as cost,
                IF(sum(p.original_price) > sum(p.current_price), true, false) as discounted
            ")
            ->join('store_variants as sv', 'sv.store_product_id', '=', 'store_products.id')
            ->join('master_products as mp', 'mp.id', '=', 'store_products.product_id')
            ->join('products as p', 'p.id', '=','sv.variant_id')
            ->where('store_products.store_id', $storeId)
            ->where('mp.product_name', 'not like', '%gift%')
            ->whereNotNull('mp.product_name')
            ->groupBy('store_products.id')
            ->chunk($limit, $callback);
    }

    /**
     * @param Collection $collection
     * @param string     $field
     *
     * @return array
     */
    public static function getUniqueValuesBy(Collection $collection, string $field) : array
    {
        return $collection->pluck($field)
            ->map(function($item) {
                return explode(',', $item);
            })
            ->flatten()
            ->unique()
            ->toArray();
    }

    public static function getByHandleAndStoreId(string $handle, $storeId)
    {
        return self::where('shopify_handle', $handle)
            ->where('store_id', $storeId)
            ->first();
    }

    public function getProductId()
    {
        return $this->product_id;
    }

    public function getId()
    {
        return $this->id;
    }

    public static function getByShopifyId($shopifyId)
    {
        return self::where('shopify_product_id', $shopifyId)->first();
    }

    public static function getByIdsWithProducts($ids)
    {
        return self::with('product')
            ->with(['product.reviews' => function ($q) {
                $q->where('reviews.status', '=', 'published')
                    ->orderBy('reviews.posted_at', 'DESC');
            }])
            ->whereIn('store_products.id', $ids)
            ->get();

    }

    /**
     * @param int $storeId
     * @return array
     */
    public static function getAddonsProductsIdsByShop(int $storeId): array
    {
        return self::select([
            DB::raw('MAX(store_products.shopify_product_id) as shopify_product_id'),
            'store_products.product_id'
        ])
            ->join('addon_group_master_product', 'addon_group_master_product.master_product_id', 'store_products.product_id')
            ->where('store_products.store_id', $storeId)
            ->groupBy('store_products.product_id')
            ->get()->pluck('shopify_product_id')->toArray();
    }
}
