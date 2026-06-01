<?php

namespace App\Http\Controllers\Api;

use App\Models\ProductBundle;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class ProductBundlesController extends Controller
{
    public function index()
    {
        try {
            $productBundles = ProductBundle::getBundles();

            return response()->json($productBundles);
        } catch (\Exception $e) {
            return response()->json($e->getMessage(), 500);
        }
    }
}
