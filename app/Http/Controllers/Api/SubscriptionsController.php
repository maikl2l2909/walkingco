<?php

namespace App\Http\Controllers\Api;

use App\Models\StoreProduct;
use App\Models\Variant;
use App\Models\ShopifyStore;
use App\Models\ShopifyStoreCollection;
use App\Services\Shopify;
use App\Services\Shopify\GraphQL\Api;
use App\Services\Subscriptions\SubscriptionsInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use App\Services\StoreCollections\Products as CollectionProducts;
use App\Traits\SubscriptionMethods;
use Illuminate\Config\Repository;

class SubscriptionsController extends Controller
{
    use SubscriptionMethods;
    /**
     * @var Request
     */
    private $request;

    /**
     * @var SubscriptionsInterface
     */
    private $subscriptions;

    /**
     * @var Repository
     */
    private $config;

    /**
     * @var CollectionProducts
     */
    private $collectionProducts;

    /**
     * SubscriptionsController constructor.
     *
     * @param Request $request
     * @param SubscriptionsInterface $subscriptions
     * @param Repository $config
     * @param CollectionProducts $collectionProducts
     */
    public function __construct(
        Request $request,
        SubscriptionsInterface $subscriptions,
        CollectionProducts $collectionProducts,
        Repository $config
    )
    {
        $this->request = $request;
        $this->subscriptions = $subscriptions;
        $this->collectionProducts = $collectionProducts;
        $this->config = $config;
    }

    public function index(Request $request)
    {
        try {
            $subscriptions = $this->subscriptions->getSubscriptions($request->all());
            return response()->json($subscriptions, 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * @param $id
     *
     * @return JsonResponse
     */
    public function view($id)
    {
        $subscription = [];
        $subscriptionData = $this->subscriptions->getSubscription($id);
        /** @var ShopifyStore $shop */
        $shop = ShopifyStore::getByShopifyDomain($subscriptionData->domain);
        /** @var ShopifyStoreCollection $storeCollection */
        $storeCollection = ShopifyStoreCollection::getById($subscriptionData->collection_id);

        if(!empty($subscriptionData)) {
            $subscription = [
                "id" => $subscriptionData->id,
                "store_id" => $shop->getId(),
                "shopify_variant_id" => $subscriptionData->shopify_variant_id,
                "domain" => $subscriptionData->domain,
                "shopify_product_id" => $subscriptionData->shopify_product_id,
                "title" => $subscriptionData->title,
                "product_title" => $subscriptionData->product_title,
                "description" => $subscriptionData->description,
                "price" => $subscriptionData->price,
                "recurring_interval" => $subscriptionData->recurring_interval,
                "recurring_interval_count" => $subscriptionData->recurring_interval_count,
                "recurrence_type" => $subscriptionData->recurrence_type,
                "fixed_date" => $subscriptionData->fixed_date,
                "active" => $subscriptionData->active,
                "curated_products" => $subscriptionData->curated_products,
                "program_type" => $subscriptionData->program_type,
                "selection_method" => $subscriptionData->selection_method ?? 'random',
                "collection_id" => $subscriptionData->collection_id,
                "collection_title" => $storeCollection ? $storeCollection->getTitle() : null,
                "images" => $this->getImagesArray($subscriptionData)
            ];
        }

        return response()->json($subscription, 200);
    }

    /**
     * @param Request $request
     * @param Shopify $shopifyApi
     * @param Api     $gqlApi
     *
     * @return JsonResponse
     */
    public function save(Request $request, Shopify $shopifyApi, Api $gqlApi) : JsonResponse
    {
        try {
            $result = [];
            $subscription = json_decode($request->data);
            $data = $this->prepareDataForUploadOnShopify($subscription);
            /** @var ShopifyStore $store */
            $store = ShopifyStore::find($subscription->store_id);
            $subscription->domain = $store->myshopify_domain;
            $shopifyApi->setStore($store);
            unset($subscription->store_id);

            if(!empty($subscription->id)) {
                $subscriptionProduct = $shopifyApi->updateSubscriptionProduct($subscription->shopify_product_id, $data);
                $metafieldValue = $this->getOptions($subscription);
                $shopifyApi->updateProductMetafields($subscription->shopify_product_id, $metafieldValue);

                if(empty($subscriptionProduct))
                    throw new \Exception('not updated via shopify API');

                $response2 = $this->subscriptions->updateSubscription($subscription->id, (array)$subscription);
                if(empty($response2))
                    throw new \Exception('not updated via subscriptions API');
            } else {
                $gqlApi->setCredentials($store->getShopifyDomain(), $store->getToken());
                $subscriptionProduct = $shopifyApi->createSubscriptionProduct($data);
                $gqlApi->setProductAsSubscription($subscriptionProduct->id);
                if(empty($subscriptionProduct))
                    throw new \Exception('not created via shopify API');
                $subscription->shopify_product_id = $subscriptionProduct->id;
                $subscription->shopify_variant_id = $subscriptionProduct->variants[0]->id;

                $response2 = $this->subscriptions->createSubscription((array)$subscription);
                if(empty($response2))
                    throw new \Exception('not created via subscriptions API');
                $result['id'] = $response2->id;
            }

            return response()->json($result, 200);
        } catch (\Exception $exception) {
            Log::error('Subscription saving was failed: '.$exception->getMessage());

            return response()->json([
                'message' => 'Subscription saving was failed: '.$exception->getMessage(),
            ], 500);
        }
    }

    /**
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getSelectionOptions(Request $request): JsonResponse
    {
        try {
            $options = $this->getOptions((object)$request->subscription);
            return response()->json($options, 200);
        } catch (\Exception $exception) {
            Log::error('Error while getting selection options: '.$exception->getMessage());

            return response()->json([
                'message' => 'Error while getting selection options: '.$exception->getMessage(),
            ], 500);
        }

    }

    private function getOptions($subscription)
    {
        return $this->getSubscriptionOptions($subscription);
    }

    private function getImagesArray($subscription)
    {
        $images = [];
        foreach ($subscription as $field => $value)
        {
            if(strpos($field, 'image_') !== false && !empty($value)) {
                $images[] =  $value;
            }
        }

        return $images;
    }

    private function prepareDataForUploadOnShopify($subscription)
    {
        $data = [
            'product' => [
                'title'        => $subscription->product_title,
                'body_html'    => $subscription->description,
                'vendor'       => 'WalkingCo',
                'product_type' => 'Subscription',
                'tags'         => 'Subscription',
                'images'       => $this->prepareImagesForUploadOnShopify($subscription->images),
                'status'       => $subscription->active === true ? 'active' : 'draft',  // todo remove
                'published'    => $subscription->active,
                'published_scope' => 'web',
            ]
        ];

        if(!empty($subscription->shopify_product_id)) {
            $data['product']['id'] = $subscription->shopify_product_id;
        } else {
            $data['product']['metafields'] = [
                [
                    "key"        => "subscription_options",
                    "value"      => json_encode($this->getOptions($subscription)),
                    "value_type" => "json_string",
                    "namespace"  => "twc",
                ],
            ];
        }

        $variantData = [
            'title'                => $subscription->product_title,
            'price'                => $subscription->price,
            'sku'                  => 'subscription_'.rand(0,100),
            'taxable'              => false,
            'requires_shipping'    => true,
        ];

        if(!empty($subscription->shopify_variant_id))
            $variantData['id'] = $subscription->shopify_variant_id;

        $data['product']['variants'] = [$variantData];

        return $data;
    }

    private function getSubscriptionOptions($subscription)
    {
        $options = ['size' => [], 'width' => [], 'gender' => [], 'footbed' => []];
        if($subscription->program_type === 'curated_products') {
            $options = Variant::getProductsSubscriptionSizes($subscription->curated_products);
        } elseif ($subscription->program_type === 'system_selection') {
            $collection = ShopifyStoreCollection::find($subscription->collection_id);
            $params = [
                'store_id'   => $collection->store_id,
                'sort_order' => $this->getSelectionSortOrder($subscription->selection_method),
                'type'       => $collection->type,
                'query'      => $collection->query,
                'selection_method' => $subscription->selection_method
            ];
            $storeProductsIds = $this->collectionProducts->getProductIdsByCollectionFilter($params);
            $options = StoreProduct::getSubscriptionSizesByIds($storeProductsIds);
        }

        $options['footbed'] = $this->prepareFootbedOptionsFromNumber($options['footbed']);
        return $options;
    }

    /**
     * @param array $images
     * @return array
     */
    private function prepareImagesForUploadOnShopify(array $images): array
    {
        $prepareImages = [];

        for ($i = 0; $i < count($images); $i++) {
            $prepareImages[] = ['src' => $images[$i][0] === '/' ? 'https:'.$images[$i] : $images[$i]];
        }

        return $prepareImages;
    }
}
