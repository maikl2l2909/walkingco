<?php

namespace App\Services\StoreCollections;

use App\Models\ShopifyStoreCollection;
use App\Services\Logger\Collection as Logger;
use App\Services\Shopify\Api;
use App\Services\Shopify\Exception\NotCriticalApiException;
use Illuminate\Config\Repository;

class ShopifyCollection {
    /**
     * @var Logger
     */
    private $logger;
    /**
     * @var Api
     */
    private $api;
    /**
     * @var ShopifyStoreCollection
     */
    private $collection;

    private $config;

    /**
     * ShopifyCollection constructor.
     * @param Api $api
     * @param Logger $logger
     * @param Repository $config
     */
    public function __construct(Api $api, Logger $logger, Repository $config, Products $productsService)
    {
        $this->api    = $api;
        $this->logger = $logger;
        $this->config = $config;
        $this->productsService = $productsService;
    }

    private function init(ShopifyStoreCollection $collection)
    {
        $store = $collection->shopifyStore;
        $this->collection = $collection;
        $threads = $this->config->get('app.collection_sync_threads');
        if($threads > 1){
            $tokenNumber = ($collection->id % $threads) + 1;
            $token = $store->getToken($tokenNumber);
        }else{
            $token = $store->getToken();
        }
        $this->api->setCredentials($store->myshopify_domain, $token);
    }

    public function delete(ShopifyStoreCollection $collection)
    {
        if($collection->getShopifyId()){
            $this->init($collection);
            $this->api->getClient()->delete('custom_collections/'.$collection->getShopifyId());
        }
    }

    /**
     * @param ShopifyStoreCollection $collection
     *
     * @return ShopifyStoreCollection
     * @throws \Exception
     */
    public function sync(ShopifyStoreCollection $collection)
    {
        $this->init($collection);

        $newIds = $this->productsService->getProductIdsByCollectionFilter($collection->toArray());
        $localShopifyIds = $collection->getShopifyProductIds($newIds);

        if ($collection->getShopifyId()) {
            $shopifyCollection = $this->collectionGet($collection->getShopifyId());
        } else {
            $shopifyCollection = $this->collectionCreate($collection);
            $collection->setShopifyCollectionId($this->collectionGetId($shopifyCollection->id))
                ->setHandle($shopifyCollection->handle)
                ->setDescription($shopifyCollection->body_html)
                ->save();
        }

        $remoteShopifyIds = $this->collectionGetProducts([
            'collection_id' => $shopifyCollection->id,
            'fields' => 'id',
            'since_id' => 0,
        ]);
        $productsForAdd = $this->collectionGetProductsForAdd($remoteShopifyIds, $localShopifyIds);
        $productsForRemove = $this->collectionGetProductsForRemove($remoteShopifyIds, $localShopifyIds);

        // sync collection
        $diff = $collection->getDiff($shopifyCollection);
        if ($diff) {
            $this->collectionUpdate($shopifyCollection->id, $diff);
        }
        $this->collectionAddProducts($shopifyCollection->id, $productsForAdd);
        $this->collectionRemoveProducts($shopifyCollection->id, $productsForRemove);
        $this->collectionReorderProducts($shopifyCollection->id, $localShopifyIds);

        return $collection;
    }

    /**
     * @param       $collectionId
     * @param array $data
     *
     * @return mixed|\Psr\Http\Message\ResponseInterface
     * @throws \Exception
     */
    public function updateCustomCollection($collectionId, array $data)
    {
        return $this->api->getClient()
            ->put('custom_collections/'.$collectionId, [
                'custom_collection' => $data
                ]);
    }

    /**
     * @param string $shopifyCollectionId
     *
     * @return mixed
     */
    private function collectionGetId(string $shopifyCollectionId)
    {
        return str_replace(
            'gid://shopify/Collection/',
            '',
            $shopifyCollectionId
        );
    }

    /**
     * @param int $id
     * @return mixed
     * @throws \Exception
     */
    private function collectionGet(int $id)
    {
        $shopifyCollection = $this->api->getClient()
            ->get('custom_collections/'.$id);
        if(empty($shopifyCollection->id))
            throw new \Exception('Collection was not found on Shopify');
        return $shopifyCollection;
    }


    /**
     * @param ShopifyStoreCollection $collection
     * @return string
     * @throws \Exception
     */
    private function collectionCreate(ShopifyStoreCollection $collection)
    {
        $shopifyCollection = $this->api->getClient()->post('custom_collections', [ 'custom_collection' => $collection->getDataForSync()] );
        if(empty($shopifyCollection->id))
            throw new \Exception('Collection was not created on Shopify');

        return $shopifyCollection;
    }

    /**
     * @param $shopifyCollectionId
     * @param array $newProducts
     *
     * @throws \Exception
     */
    private function collectionAddProducts($shopifyCollectionId, array $newProducts)
    {
        $groups = array_chunk($newProducts, 250);

        foreach ($groups as $productsGroup) {
            try{
                $productIds = $this->prepareProductsIdsGQ($productsGroup);

                if ( ! empty($productIds)) {
                    $this->api->getGqlClient()
                        ->collectionAddProducts(
                            'gid://shopify/Collection/'.$shopifyCollectionId,
                            $productIds
                        );
                }
            }catch (NotCriticalApiException $exception){
                $this->logger->error($exception->getMessage());
            }
        }
    }

    /**
     * @param $shopifyCollectionId
     * @param array $removedProducts
     *
     * @throws \Exception
     */
    private function collectionRemoveProducts($shopifyCollectionId, array $removedProducts)
    {
        $groups = array_chunk($removedProducts, 250);

        foreach ($groups as $productGroup) {
            try{
                $productIds = $this->prepareProductsIdsGQ($productGroup);

                if ( ! empty($productIds)) {
                    $this->api->getGqlClient()
                        ->collectionRemoveProducts(
                            'gid://shopify/Collection/'.$shopifyCollectionId,
                            $productIds
                        );
                }
            }catch (NotCriticalApiException $exception){
                $this->logger->error($exception->getMessage());
            }
        }
    }

    /**
     * @param       $shopifyCollectionId
     * @param array $orderedIds
     */
    private function collectionReorderProducts($shopifyCollectionId, array $orderedIds = []) : void
    {
        if($this->collection->selfSorted() && $orderedIds){
            $moves = [];
            foreach ($orderedIds as $index => $id) {
                $moves[] = [
                    'id' => "gid://shopify/Product/{$id}",
                    'newPosition' => "{$index}"
                ];
            }
            $orderedProducts = array_chunk($moves, 250);
            foreach ($orderedProducts as $productsGroup) {
                try {
                    if ( ! empty($orderedProducts)) {
                        $this->api->getGqlClient()
                            ->collectionReorderProducts(
                                'gid://shopify/Collection/'.$shopifyCollectionId,
                                $productsGroup
                            );
                    }
                } catch (\Exception $exception) {
                    $this->logger->error('Reordering of products is failed', [
                        'Error message' => $exception->getMessage(),
                    ]);
                }
            }
        }
    }

    /**
     * @param array $products
     *
     * @return array
     */
    private function prepareProductsIdsGQ(array $products)
    {
        $productIds = [];
        foreach ($products as $product) {
            $productIds[] = 'gid://shopify/Product/'.$product;
        }

        return $productIds;
    }

    /**
     * @param array $params
     *
     * @return array
     * @throws \Exception
     */
    private function collectionGetProducts(array $params)
    {
        $collectionProductsIds = [];
        $this->api->getClient()->eachPage('products', function ($products) use (&$collectionProductsIds) {
            foreach ($products as $product) {
                $collectionProductsIds[] = $product->id;
            }
        }, $params);

        return $collectionProductsIds;
    }

    /**
     * @param array $shopifyCollectionProductIds
     * @param array $storeProductIds
     *
     * @return array
     */
    private function collectionGetProductsForRemove(array $shopifyCollectionProductIds, array $storeProductIds)
    {
        return array_diff($shopifyCollectionProductIds, $storeProductIds);
    }

    /**
     * @param array $shopifyCollectionProductIds
     * @param array $storeProductIds
     *
     * @return array
     */
    private function collectionGetProductsForAdd(array $shopifyCollectionProductIds, array $storeProductIds)
    {
        return array_diff($storeProductIds, $shopifyCollectionProductIds);
    }

    /**
     * @param int $id
     * @param array $diff
     * @return mixed
     * @throws \Exception
     */
    private function collectionUpdate(int $id, array $diff = [])
    {
        $diff['id'] = $id;
        $shopifyCollection = $this->api->getClient()
            ->put('custom_collections/'.$id, [ 'custom_collection' => $diff]);
        if(empty($shopifyCollection->id))
            throw new \Exception('Collection was not updated on Shopify');
        return $shopifyCollection;
    }

    private function prepareOrderedProducts() : array
    {
        $shopifyProductsIdsWithOrder = $this->collection->getOrderedProducts();

        $moves = [];
        foreach ($shopifyProductsIdsWithOrder as $index => $item) {
            $pos = $index + 1;
            $moves[] = [
                'id' => "gid://shopify/Product/{$item->shopify_product_id}",
                'newPosition' => $item->order ? strval($item->order) : "{$pos}"
            ];
        }

        return array_chunk($moves, 250);
    }

    public function setApiCredentials($domain, $token){
        $this->api->setCredentials($domain, $token);
    }

    /**
     * @param int $collectionId
     * @param array $dbProductIds
     * @return void
     * @throws \Exception
     */
    public function update(int $collectionId, array $dbProductIds){
        $storeCollectionProducts = $this->collectionGetProducts([
            'collection_id' => $collectionId,
            'fields' => 'id',
            'since_id' => 0,
        ]);
        $productsForAdd = $this->collectionGetProductsForAdd($storeCollectionProducts, $dbProductIds);
        $productsForRemove = $this->collectionGetProductsForRemove($storeCollectionProducts, $dbProductIds);

        $this->collectionAddProducts($collectionId, $productsForAdd);
        $this->collectionRemoveProducts($collectionId, $productsForRemove);
    }
}
