<?php

namespace App\Services\Stores;

use App\Services\HttpClient\Client;

class Api implements StoresInterface
{
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    public function getStores()
    {
        return $this->client->get('stores');
    }
}