<?php
namespace App\Services\Shiphero;

use GraphQL\Client as GQClient;

class Client extends GQClient
{
    public function __construct(string $endpointUrl, array $authorizationHeaders = [])
    {
        parent::__construct($endpointUrl, $authorizationHeaders);
    }

    public function setAccessToken(string $token)
    {
        $this->authorizationHeaders = ['Authorization' => 'Bearer '.$token];
    }
}