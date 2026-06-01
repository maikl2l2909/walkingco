<?php

namespace App\Http\Controllers\Api;

use App\Services\Csv;
use App\Services\StoreCollections\Products;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class StoreProductsController extends Controller
{
    /**
     * @var Request
     */
    private $request;


    /**
     * StoreProductsController constructor.
     *
     * @param Request $request
     */
    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function getStoreProducts(Products $products)
    {
        $params = $this->request->all();

        $storeProducts = $products->getProductsByParams($params);

        return response()->json($storeProducts);
    }

    /**
     * @param Products $products
     * @param Csv      $csv
     *
     * @return \Illuminate\Http\JsonResponse
     * @throws \League\Csv\Exception
     */
    public function searchProducts(Products $products, Csv $csv)
    {
        $formData = $this->request->all();
        $filter = json_decode($formData['data'], true);

        if ($this->request->has('clsvenstyclrs')) {
            $content = $csv->getContent($this->request->file('clsvenstyclrs'), 'clsvenstyclr');
            $filter['clsvenstyclrs'] = collect($content)->pluck('clsvenstyclr')->toArray();
        }

        $storeProductsIds = $products->getProductIdsByCollectionFilter($filter);

        if (empty($storeProductsIds)) {
           return response()->json([]);
        }

        $storeProducts = $products->getProductsByParams([
            'ids'      => $storeProductsIds,
            'store_id' => $filter['store_id'],
        ]);

        return response()->json($storeProducts);
    }
}
