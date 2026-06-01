<?php

namespace App\Models;

use App\Services\StringUtils;
use Backpack\CRUD\CrudTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Class ShopifyStoreCollection
 *
 * @package App\Models
 * @property $id
 * @property $store_id
 * @property $shopify_collection_id
 * @property $handle
 * @property $title
 * @property $description
 * @property $type
 * @property $query
 * @property $sort_order
 * @property $update_frequency
 * @property $last_synced_at
 * @property $created_at
 * @property $updated_at
 * @property $shopifyStore
 */
class ShopifyStoreCollection extends Model
{
    use CrudTrait;

    /**
     * @var string
     */
    protected $table = 'shopify_store_collections';
    /**
     * @var bool
     */
    protected static $unguarded = true;

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function storeProducts()
    {
        return $this->belongsToMany(StoreProduct::class, 'product_shopify_collection')
            ->withTimestamps();
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function shopifyStore()
    {
        return $this->belongsTo(ShopifyStore::class, 'store_id', 'id');
    }

    /**
     * @param array $data
     *
     * @return array
     * @throws \Exception
     */
    private static function sanitizeFields(array $data)
    {
        if(empty($data['title']))
            throw new \Exception('title can not be empty');
        $data['query'] = $data['query'] ?? '';//todo security
        $data['description'] = $data['description'] ?? '';
        if(empty($data['handle']) && !empty($data['title'])){
            $data['handle'] = (new StringUtils())->slugify($data['title']);
        }
        return $data;
    }

    /**
     * @param array $data
     *
     * @return ShopifyStoreCollection
     * @throws \Exception
     */
    public static function createCollection(array $data = [])
    {
        $data = self::sanitizeFields($data);
        $clsvenstyclrs = [];

        if (key_exists('clsvenstyclrs', $data)) {
            $clsvenstyclrs = $data['clsvenstyclrs'];
            unset($data['clsvenstyclrs']);
        }

        /** @var ShopifyStoreCollection $collection */
        $collection = self::query()->create($data);

        if (!empty($clsvenstyclrs)) {
            CustomCollection::createCollection($clsvenstyclrs, $collection->id);
        }

        return $collection;
    }

    /**
     * @param array $data
     *
     * @return ShopifyStoreCollection
     * @throws \Exception
     */
    public static function updateCollection(array $data)
    {
        $clsvenstyclrs = [];

        if (key_exists('clsvenstyclrs', $data)) {
            $clsvenstyclrs = $data['clsvenstyclrs'];
            unset($data['clsvenstyclrs']);
        }

        /** @var ShopifyStoreCollection $collection */
        $collection = self::query()->findOrFail($data['id']);
        $collection->update($data);

        if (!empty($clsvenstyclrs)) {
            CustomCollection::deleteByCollectionId($data['id']);
            CustomCollection::createCollection($clsvenstyclrs, $collection->id);
        } else if ($data['type'] !== 'automated_csv') {
            CustomCollection::deleteByCollectionId($data['id']);
        }

        return $collection;
    }

    /**
     * @param array $data
     * @param array $options
     *
     * @return bool|void
     * @throws \Exception
     */
    public function update(array $data = [], array $options = [])
    {
        $data = self::sanitizeFields($data);
        return parent::update($data, $options);
    }

    public function getTitle()
    {
        return $this->title;
    }

    /**
     * @param $id
     *
     * @return mixed
     */
    public static function getById($id)
    {
        return self::find($id);
    }

    /**
     * @param $id
     *
     * @return $this
     */
    public function setShopifyCollectionId($id)
    {
        $this->shopify_collection_id = $id;

        return $this;
    }

    public function setHandle($handle)
    {
        $this->handle = $handle;

        return $this;
    }

    public function setDescription($description)
    {
        $this->description = $description;

        return $this;
    }

    public function setLastSyncedAt($date)
    {
        $this->last_synced_at = $date;

        return $this;
    }

    public function setLastFailedAt($date)
    {
        $this->last_failed_at = $date;

        return $this;
    }


    /**
     * @return array
     */
    public function getDataForSync() : array
    {
        $collection = [
            'title' => $this->title,
            'handle' => $this->handle,
            'body_html' => $this->description,
            'published' => true,
            'sort_order' => str_replace('_','-', strtolower($this->getSortOrder()))
        ];

        return $collection;
    }

    public function getDiff(\stdClass $shopifyCollection)
    {
        $dataForSync = $this->getDataForSync();
        $diff = [];
        foreach ($dataForSync as $field => $value){
            if(isset($shopifyCollection->{$field}) && $shopifyCollection->{$field} !== $value){
                $diff[$field] = $value;
            }
        }
        if(empty($shopifyCollection->published_at) && !empty($dataForSync['published'])){
            $diff['published'] = $dataForSync['published'];
        }

        return $diff;
    }

    /**
     * @return string
     */
    public function getSortOrder()
    {
        switch ($this->sort_order) {
            case 'best_sellers':
            case 'gross_margin':
            case 'manual':
                return 'MANUAL';
            case 'title_asc':
                return 'ALPHA_ASC';
            case 'title_desc':
                return 'ALPHA_DESC';
            case 'price_asc':
                return 'PRICE_ASC';
            case 'price_desc':
                return 'PRICE_DESC';
            case 'date_asc':
                return 'CREATED';
            case 'date_desc':
                return 'CREATED_DESC';
            default:
                return 'MANUAL';
        }
    }

    public function getOrderedProducts()
    {
        return $this->select('psc.order', 'sp.shopify_product_id')
            ->from('shopify_store_collections as ssc')
            ->join('product_shopify_collection as psc', 'psc.shopify_store_collection_id', '=', 'ssc.id')
            ->join('store_products as sp', 'sp.id', '=', 'psc.store_product_id')
            ->orderBy('psc.order', 'ASC')
            ->get();
    }

    public function selfSorted()
    {
        return in_array($this->sort_order,['best_sellers', 'manual', 'gross_margin']);
    }

    public function resortProducts(string $collectionType, array $ids = [])
    {
        if($ids){
            $rows = ProductShopifyCollection::getByCollectionId($this->id);
            if($collectionType !== 'manual'){
                $oldIds = $rows->map(function ($r){
                    return $r->store_product_id;
                })->toArray();
                $idsTobeRemoved = array_diff($oldIds, $ids);
                $this->storeProducts()->detach($idsTobeRemoved);
                $idsTobeAdded = array_diff($ids, $oldIds);
                $this->storeProducts()->attach($idsTobeAdded);
                $rows = ProductShopifyCollection::getByCollectionId($this->id);
            }

            foreach ($rows as $row){
                try{
                    $newOrder = array_search($row->store_product_id, $ids);
                    if($newOrder!==false){
                        $row->order = ++$newOrder;
                        $row->save();//makes an update only if different
                    }
                }catch (\Exception $exception){}
            }
        }
    }

    public function getShopifyProductIds( array $storeProductIds = [])
    {
        return StoreProduct::getShopifyIds($storeProductIds, $this->store_id);
    }

    public function getShopifyId()
    {
        return $this->shopify_collection_id;
    }

    public static function getNotSyncedForPeriod(int $storeId, int $limit, $period = 'daily')
    {
        $date = new \DateTime();
        $modifier = $period === 'hourly' ? 'hour' : 'day';
        $lastSyncedBefore = $date->modify('- 1 '.$modifier)->format('Y-m-d H:i:s');
        $lastFailedBefore = $date->format('Y-m-d H:i:s');
        return self::where('update_frequency', $period)
            ->where('store_id', $storeId)
            ->where(function ($query) use ($lastSyncedBefore, $lastFailedBefore) {
                $query->where(function ($subquery) use ($lastSyncedBefore, $lastFailedBefore) {
                    $subquery->whereNull('last_synced_at');
                    $subquery->whereNull('last_failed_at');
                });
                $query->orWhere(function ($subquery) use ($lastSyncedBefore, $lastFailedBefore) {
                    $subquery->whereNull('last_synced_at');
                    $subquery->where('last_failed_at', '<', $lastFailedBefore);
                });
                $query->orWhere(function ($subquery) use ($lastSyncedBefore, $lastFailedBefore) {
                    $subquery->where('last_synced_at', '<', $lastSyncedBefore);
                    $subquery->where('last_failed_at', '<', $lastFailedBefore);
                });
                $query->orWhere(function ($subquery) use ($lastSyncedBefore, $lastFailedBefore) {
                    $subquery->where('last_synced_at', '<', $lastSyncedBefore);
                    $subquery->whereNull('last_failed_at');
                });
            })
            ->orderBy('last_synced_at', 'ASC')
            ->limit($limit)
            ->get();
    }

    public static function getCollectionsWithDownweightFactor()
    {
        return self::query()
            ->whereNotNull('downweight_factor')
            ->whereIn('sort_order', ['best_sellers', 'gross_margin'])
            ->get();
    }

    /**
     * @param        $shopId
     * @param string $title
     *
     * @return mixed
     */
    public static function getCollectionByShopIdAndTitle($shopId, string $title)
    {
        return self::where('title', $title)
            ->where('store_id', $shopId)->first();
    }

    public static function createCopyOfSmartCollection($shopId, $vendor)
    {
        return self::create([
            'store_id' => $shopId,
            'handle' => 'brand-' . Str::slugShopifyHandle($vendor),
            'description' => '',
            'shopify_collection_id' => null,
            'title' => ':: BRAND :: ' . strtoupper($vendor),
            'type' => 'automated',
            'query' => json_encode([
                ['field' => 'vendor', 'condition' => '=', 'value' => $vendor],
                ['field' => 'inventory_quantity', 'condition' => '>', 'value' => 0, 'addCondition' => 'and'],
            ]),
            'sort_order' => 'date_desc',
            'update_frequency' => 'daily',
        ]);
    }

    public static function getCollectionsForSubscription($value, $storeId)
    {
        return self::select(
            'id',
            'title as name'
        )
            ->where('store_id', $storeId)
            ->where(function ($query) use ($value) {
                $query->where('title', 'like', '%'.$value.'%');
                $query->orWhere('handle', 'like', '%'.$value.'%');
            })
            ->groupBy('id')
            ->limit(50)
            ->get();
    }
}
