<?php

namespace App\Services;

use App\Models\ResolvedRedirect;
use App\Models\ShopifyMasterProduct;
use App\Models\StoreProduct;
use App\Models\StoreVariant;
use App\Services\Logger\ShopifySync as Logger;
use App\Services\Shopify\Api;

class Shopify
{
    private $api;
    private $log;
    private $store;

    /**
     * Shopify constructor.
     *
     * @param Api    $api
     * @param Logger $log
     */
    public function __construct(Api $api, Logger $log)
    {
        $this->api = $api;
        $this->log = $log;
    }

    public function setStore($store)
    {
        $this->store = $store;
        $this->api->setCredentials($this->store->myshopify_domain, $this->store->getToken());
    }

    public function unpublish($id)
    {
        $this->api->getClient()->put("products/{$id}", [
            'product' => [
                'id'        => $id,
                'published' => false,
            ],
        ]);
    }

    /**
     * @param ShopifyMasterProduct $masterProduct
     * @param                      $shopifyProduct
     * @param array                $salesChannelsIds
     */
    public function update(ShopifyMasterProduct $masterProduct, $shopifyProduct, array $salesChannelsIds)
    {
        $productDifference = $masterProduct->getProductDifference($shopifyProduct);
        $newVariants       = $masterProduct->newVariantsForStore(
            $masterProduct->getProduct()->toArray()['mpVariants'], $shopifyProduct);

        if (empty($productDifference)) {
            StoreProduct::updateLastPushedAtByShopifyProductId($shopifyProduct->id);

            return;
        }

        try {
            $productDifference['id'] = $shopifyProduct->id;
            $updatedShopifyProduct   = $this->api->getClient()->put('products/'.$shopifyProduct->id, [
                'product' => $productDifference,
            ]);

            if (key_exists('published', $productDifference) && !empty($salesChannelsIds)) {
                $this->toggleStoreChannel($salesChannelsIds, $shopifyProduct->id, $productDifference['published']);
            }

            if (empty($updatedShopifyProduct->id)) {
                throw new \Exception('Not updated via API');
            }

            $storeProduct = StoreProduct::updateLastPushedAtByShopifyProductId($shopifyProduct->id);

            foreach ($newVariants as $variant) {
                $uploadedVariant = $this->getShopifyVariantBySku($updatedShopifyProduct->variants, $variant->sku);
                if ( ! is_null($uploadedVariant)) {
                    StoreVariant::createVariant($storeProduct->id, $variant->vid, $uploadedVariant);
                }
            }
        } catch (\Exception $exception) {
            $this->log->error('Update shopify product failed.', [
                'Shopify product ID' => $shopifyProduct->id,
                'Error message' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * @param $salesChannelsIds
     * @param $shopifyProductId
     * @param $isPublish
     *
     * @throws \Exception
     */
    private function toggleStoreChannel($salesChannelsIds, $shopifyProductId, $isPublish)
    {
        $this->api->getGqlClient()->salesChannelToggle($shopifyProductId, $salesChannelsIds, $isPublish);
    }

    /**
     * @throws \Exception
     */
    public function getSalesChannelsIds()
    {
        $publications = $this->api->getGqlClient()->getPublicationsIds();

        return array_map(function($publication) {
            return $publication['node']['id'];
        }, $publications);
    }

    /**
     * @param ShopifyMasterProduct $product
     * @param array                $salesChannelsIds
     */
    public function create(ShopifyMasterProduct $product, array $salesChannelsIds)
    {
        try {
            $shopifyProduct = $this->api->getClient()->post('products', $product->getProductForUpload());

            if(empty($shopifyProduct->id))
                throw new \Exception('Not created via API');

            if (!empty($salesChannelsIds)) {
                $this->api->getGqlClient()->salesChannelToggle($shopifyProduct->id, $salesChannelsIds);
            }

            $storeProduct = StoreProduct::createProduct($this->store->id, $product->getId(), $shopifyProduct);
            $variants = $product->getVariants();

            foreach ($variants as $variant) {
                $shopifyVariant = $this->getShopifyVariantBySku($shopifyProduct->variants, $variant->sku);
                if ( ! is_null($shopifyVariant)) {
                    StoreVariant::createVariant($storeProduct->id, $variant->vid, $shopifyVariant);
                }
            }
        } catch (\Exception $e) {
            $this->log->error('Failed to create product on Shopify store.', [
                'MasterProduct ID' => $product->getId(),
                'Error message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * @param $product
     *
     * @return mixed|\Psr\Http\Message\ResponseInterface
     * @throws \Exception
     */
    public function createSubscriptionProduct($product)
    {
        $shopifyProduct = $this->api->getClient()->post('products', (array)$product);

        if(empty($shopifyProduct->id))
            throw new \Exception('Subscription product not created via API');

        return $shopifyProduct;
    }

    /**
     * @param $shopifyProductId
     * @param $product
     *
     * @return mixed|\Psr\Http\Message\ResponseInterface
     * @throws \Exception
     */
    public function updateSubscriptionProduct($shopifyProductId, $product)
    {
        $updatedShopifyProduct = $this->api->getClient()->put('products/'.$shopifyProductId, $product);
        if (empty($updatedShopifyProduct->id)) {
            throw new \Exception('Not updated subscription product via API');
        }

        return $updatedShopifyProduct;
    }

    private function getShopifyVariantBySku($shopifyVariants, $sku)
    {
        $shopifyVariant = array_filter($shopifyVariants, function ($item) use ($sku) {
            return $item->sku === $sku;
        });

        if (empty($shopifyVariant)) {
            return null;
        } else {
            return array_pop($shopifyVariant);
        }
    }

    /**
     * @param ResolvedRedirect $redirect
     *
     * @return ResolvedRedirect|mixed
     * @throws \Exception
     */
    public function createRedirect(ResolvedRedirect $redirect)
    {
        $redirect = $this->api->getClient()->post('redirects', [
            'redirect' => [
                'path' => $redirect->from,
                'target' => $redirect->to,
            ]
        ]);

        if (empty($redirect->id)) {
            throw new \Exception('Redirect was not created on the shopify store');
        }

        return $redirect;
    }

    /**
     * @param $shopifyProductId
     * @param $metafield
     *
     * @throws \Exception
     */
    public function updateProductMetafields($shopifyProductId, array $metafield)
    {
        $metafields = [
            "key"        => "subscription_options",
            "value"      => json_encode($metafield),
            "value_type" => "json_string",
            "namespace"  => "twc"
        ];

        $this->api->getClient()
            ->post('products/'.$shopifyProductId.'/metafields', [
                'metafield' => $metafields
            ]);
    }
}