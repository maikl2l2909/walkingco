<?php
namespace App\Services\Shopify\GraphQL;

use GraphQL\Client as GQClient;

class Client extends GQClient
{
    public function __construct(string $endpointUrl, array $authorizationHeaders = [])
    {
        parent::__construct($endpointUrl, $authorizationHeaders);
    }

    public function setEndpointUrl(string $url)
    {
        $this->endpointUrl = $url;
    }

    public function setAuthorizationHeaders(array $headers)
    {
        $this->authorizationHeaders = $headers;
    }
}