<?php

namespace App\Services\Gglobal;

//use GuzzleHttp\Client;
use App\Services\Gglobal\Client;
use Swagger\Client\Api\ItemMasterApi;
use Swagger\Client\Configuration;
use Swagger\Client\Model\Pagination;

class Api
{
    private $client;

    private $auth;

    public function __construct(Client $client, Auth $auth)
    {
        $this->client = $client;
        $this->auth = $auth;

        $this->client->setCredentials($this->auth->getAccessToken());
    }

    public function getProducts(array $params = [])
    {
        $response = $this->client->get('itemMaster', $params);
        return $response->rows ?? [];
    }

    public function createProducts($body)
    {
        return $this->client->post('itemMaster/bulk', $body);
    }

    public function createPurchaseOrder(array $data)
    {
        return $this->client->post('shippingNotice', $data);
    }
}