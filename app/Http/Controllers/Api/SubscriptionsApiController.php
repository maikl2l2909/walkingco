<?php

namespace App\Http\Controllers\Api;

use App\Models\ShopifyStore;
use App\Models\StoreVariant;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\ShopifyStoreCollection;
use App\Traits\SubscriptionMethods;
use Illuminate\Support\Facades\Log;
use App\Services\StoreCollections\Products as CollectionProducts;

class SubscriptionsApiController extends Controller
{
    use SubscriptionMethods;
    /**
     * @var CollectionProducts
     */
    private $collectionProducts;

    /**
     * SubscriptionsApiController constructor.
     *
     * @param CollectionProducts $collectionProducts
     */
    public function __construct(CollectionProducts $collectionProducts)
    {
        $this->collectionProducts = $collectionProducts;
    }

    public function getProduct(Request $request)
    {
        $result = [];

        try {
            $subscription = $request->subscription;
            /** @var ShopifyStore $store */
            $store = ShopifyStore::getByShopifyDomain($subscription['domain']);
            $subParams = [
                'sent_skus' => $this->getSentSkusFromBilling($request->billing_attempts),
                'store_id' => $store->getId(),
                'size' => $request->user_selection['size'] ?? '',
                'width' => $request->user_selection['width'] ?? '',
                'gender' => $request->user_selection['gender'] ?? '',
                'footbed' => $this->prepareFootbedOptionsFromString($request->user_selection['footbed'] ?? ''),
            ];

            if ($subscription['program_type'] === 'curated_products') {
                $subParams['all_clsvenstyclrs'] = $subscription['curated_products'];

                if (count($subParams['sent_skus']) >= count($subParams['all_clsvenstyclrs'])) {
                    $subParams['sent_skus'] = $this->getSentSkus($subParams['sent_skus']);
                }

                $variant = StoreVariant::getNextVariantForSubscription($subParams);
            } elseif ($subscription['program_type'] === 'system_selection') {
                $collection = ShopifyStoreCollection::find($subscription['collection_id']);
                $params = [
                    'store_id' => $collection->store_id,
                    'sort_order' => $this->getSelectionSortOrder($subscription['selection_method']),
                    'type' => $collection->type,
                    'query' => $collection->query,
                    'selection_method' => $subscription['selection_method'],
                ];
                $storeProductsIds = $this->collectionProducts->getProductIdsByCollectionFilter($params);
                $subParams['store_products_ids'] = $storeProductsIds;

                if (count($subParams['sent_skus']) >= count($subParams['store_products_ids'])) {
                    $subParams['sent_skus'] = $this->getSentSkus($subParams['sent_skus']);
                }

                $variant = StoreVariant::getNextVariantForSubscription($subParams);
            }
            if ( ! empty($variant)) {
                $result = [
                    'shopify_variant_id' => $variant->shopify_variant_id,
                    'sku' => $variant->sku,
                ];
            }

            return response()->json($result);
        } catch (\Exception $exception) {
            Log::error('Getting subscription product was failed (API error): '.$exception->getMessage());

            return response([
                'message' => 'Getting subscription product was failed: '.$exception->getMessage(),
            ], 500);
        }
    }

    private function getSentSkusFromBilling($billingAttempts)
    {
        return collect($billingAttempts)->reject(function($attempt) {
            return $attempt['status'] !== 'success';
        })->pluck('sku')->unique()->toArray();
    }

    private function getSentSkus($sentSkus)
    {
        $sentSkusUnique = collect($sentSkus)->unique();
        $totalSent = $sentSkusUnique->count();
        $sentSkus = $sentSkusUnique->toArray();
        unset($sentSkus[rand(0, $totalSent - 1)]);

        return $sentSkus;
    }
}
