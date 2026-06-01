<?php

namespace App\Http\Controllers\Api;

use App\Services\Stores\StoresInterface;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class StoresController extends Controller
{
    /**
     * @var StoresInterface
     */
    private $stores;


    /**
     * StoresController constructor.
     *
     * @param StoresInterface $stores
     */
    public function __construct(StoresInterface $stores)
    {
        $this->stores = $stores;
    }

    public function getStoresList()
    {
        try {
            $response = $this->stores->getStores();
            return response()->json($response);
        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
