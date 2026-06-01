<?php

namespace App\Http\Controllers\Api;

use App\Models\Product;
use Illuminate\Http\Request;
use App\Services\StoreCollections\Products as CollectionProducts;
use App\Http\Controllers\Controller;
use App\Traits\SubscriptionMethods;
use App\Models\ShopifyStoreCollection;

class SubscriptionProductsController extends Controller
{
    use SubscriptionMethods;

    /**
     * @var CollectionProducts
     */
    private $collectionProducts;

    /**
     * SubscriptionImagesController constructor.
     * @param CollectionProducts $collectionProducts
     */
    public function __construct(
        CollectionProducts $collectionProducts
    )
    {
        $this->collectionProducts = $collectionProducts;
    }

    public function searchProducts(Request $request)
    {
        $collections = Product::getProductsForSubscription($request->value, $request->storeId);
        return response()->json($collections);
    }

    public function searchCollections(Request $request)
    {
        $products = ShopifyStoreCollection::getCollectionsForSubscription($request->value, $request->storeId);
        return response()->json($products);
    }

    public function getCuratedProductsData(Request $request)
    {
        return Product::getCuratedProductsData($request->clsvenstyclrs);
    }

    public function getSelectionProductsData(Request $request)
    {
        $collection = ShopifyStoreCollection::find($request->collectionId);
        $params = [
            'store_id'   => $collection->store_id,
            'sort_order' => $this->getSelectionSortOrder($request->selectionMethod),
            'type'       => $collection->type,
            'query'      => $collection->query,
            'selection_method' => $request->selectionMethod
        ];
        $storeProductsIds = $this->collectionProducts->getProductIdsByCollectionFilter($params);

        if (empty($storeProductsIds)) {
            return response()->json([]);
        }

        $storeProducts = $this->collectionProducts->getProductsByParams([
            'ids'              => $storeProductsIds,
            'store_id'         => $collection->store_id,
            'page'             => $request->page,
            'limit'            => $request->productsOnPage
        ]);

        return response()->json($storeProducts);
    }
}
