<?php

namespace App\Http\Controllers\Api;

use App\Models\Warehouse\Warehouse;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class WarehousesController extends Controller
{
    public function getAllWarehouses(): JsonResponse
    {
        $data = Warehouse::query()->get();
        return response()->json($data);
    }
}
