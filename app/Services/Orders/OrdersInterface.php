<?php

namespace App\Services\Orders;

interface OrdersInterface
{
    public function importDropshipOrders(array $data);

    public function getVariantsPrice(array $data);
}