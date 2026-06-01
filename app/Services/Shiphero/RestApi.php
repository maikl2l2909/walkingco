<?php

namespace App\Services\Shiphero;

use GuzzleHttp\Client;
use GuzzleHttp\RequestOptions;
use Illuminate\Config\Repository;

class RestApi
{
    private $http;

    private $key = '';

    public function __construct(Client $http, Repository $config)
    {
        $this->http        = $http;
        $version = $config->get('app.shiphero_rest_api_version');
        $this->apiUrl = 'https://api-gateway.shiphero.com/'.$version.'/general-api/';
        $this->setKey($config->get('app.shiphero_rest_api_key'));
    }

    public function setKey($key)
    {
        $this->key = $key;
    }

    public function getProducts(array $params = [])
    {
        $url = $this->apiUrl.'get-product?token='.$this->key.'&';
        if($params){
            $url .= http_build_query($params);
        }
        $response = $this->http->request(
            'GET',
            $url,
            [
                RequestOptions::HEADERS     => [
                    'Content-Type' => 'application/json',
                    'x-api-key' => $this->key
                ],
                RequestOptions::HTTP_ERRORS => false,
            ]
        );
        if($response->getStatusCode() >= 400)
            throw new \Exception('API HTTP '.$response->getStatusCode());
        $products = \json_decode($response->getBody());
        if(isset($products->products->results))
            return $products->products->results;
        if(!empty($products->products))
            return $products->products;
        return [];
    }
}