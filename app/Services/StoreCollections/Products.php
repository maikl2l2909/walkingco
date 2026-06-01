<?php

namespace App\Services\StoreCollections;

use App\Models\Image;
use App\Models\StoreProduct;

class Products {

    public function getProductIdsByCollectionFilter(array $filter): array
    {
        $productsIds = StoreProduct::getIdsByCollectionFilter($filter);

        return $productsIds;
    }

    public function getProductsByParams(array $params)
    {
        $storeProducts = StoreProduct::getByParams($params);

        foreach ($storeProducts as $product) {
            $product->image = Image::getLink($product->image);
        }

        return $storeProducts;
    }
}