<?php

namespace App\Http\Controllers\Api;

use App\Models\Variant;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class VariantsController extends Controller
{
    public function variantsInfo(Request $request)
    {
        try {
            if ($request->has('skus')) {
                $sizesBySku = Variant::getSizesBy('sku', $request->get('skus'));
            }

            if ($request->has('gtins')) {
                $sizesByGtin = Variant::getSizesBy('gtin', $request->get('gtins'));
            }

            return response()->json([
                'sizesBySku' => $sizesBySku ?? [],
                'sizesByGtin' => $sizesByGtin ?? [],
            ]);
        } catch (\Exception $exception) {
            return response()->json([
                'error' => $exception->getMessage()
            ], 500);
        }
    }

    public function variantsNames(Request $request)
    {
        try {
            $names = Variant::getNames($request->all());

            return response()->json([
                'namesBySku' => $names->pluck('product_name', 'sku')->toArray(),
                'namesByGtin' => $names->pluck('product_name', 'gtin')->toArray(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
