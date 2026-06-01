<?php

namespace App\Services\Orders;


use App\Services\HttpClient\Client;

class Api implements OrdersInterface
{
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    public function importDropshipOrders(array $data)
    {
        $this->client->post('dropship-orders/import', $data);
    }

    public function getVariantsPrice(array  $data)
    {
        return $this->client->post('variants/price', $data);
    }
}