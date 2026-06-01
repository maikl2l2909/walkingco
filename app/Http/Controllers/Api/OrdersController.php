<?php

namespace App\Http\Controllers\Api;

use App\Services\Orders\OrdersInterface;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class OrdersController extends Controller
{
    /**
     * @var OrdersInterface
     */
    private $orders;

    /**
     * OrdersController constructor.
     *
     * @param OrdersInterface $orders
     */
    public function __construct(OrdersInterface $orders)
    {
        $this->orders = $orders;
    }

    private function json($data, $code = 200)
    {
        return response()->json( $data, $code);
    }

    public function importDropshipOrders(Request $request)
    {
        try {
            $response = $this->orders->importDropshipOrders($request->all());

            return $this->json($response, 200);
        } catch (\Exception $e) {
            return $this->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
