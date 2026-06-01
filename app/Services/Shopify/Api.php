<?php

namespace App\Services\Shopify;

use App\Services\Shopify\GraphQL\Api as ApiGQ;
use Els\Shopify\Api as ApiRest;

class Api {
    private $client;
    private $gqlClient;

    /**
     * Api constructor.
     *
     * @param ApiRest     $api
     * @param GraphQL\Api $apiGQ
     */
    public function __construct(ApiRest $api, ApiGQ $apiGQ)
    {
        $this->client    = $api;
        $this->gqlClient = $apiGQ;
    }

    public function setCredentials($domain, $token)
    {
        $this->client->setCredentials($domain, $token);
        $this->gqlClient->setCredentials($domain, $token);
    }

    /**
     * @return ApiRest
     * @throws \Exception
     */
    public function getClient()
    {
        if(!$this->client)
            throw new \Exception('API Credentials were not set');
        return $this->client;
    }

    /**
     * @return ApiGQ
     * @throws \Exception
     */
    public function getGqlClient()
    {
        if(!$this->gqlClient)
            throw new \Exception('API Credentials were not set');
        return $this->gqlClient;
    }

    /**
     * @param       $collectionId
     * @param array $params
     *
     * @return mixed
     * @throws \Exception
     */
    public function getCollection($collectionId, $params = [])
    {
        $collection = $this->getClient()->get("custom_collections/{$collectionId}", $params);

        if(empty($collection['id']))
            throw new \Exception('Shopify collection was not found');

        return $collection;
    }
}