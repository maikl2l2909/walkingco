<?php

namespace App\Services\Subscriptions;

use App\Services\HttpClient\Client;

class Api implements SubscriptionsInterface
{
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    public function getSubscriptions(array $params = [])
    {
        return $this->client->get('subscriptions', $params);
    }

    public function getContractCustomers(array $params = [])
    {
        return $this->client->get('contracts/customers', $params);
    }

    public function getSubscription($id)
    {
        return $this->client->get('subscriptions/'.$id);
    }

    public function createSubscription(array $params)
    {
        return $this->client->post('subscriptions', $params);
    }

    public function updateSubscription($id, array $params)
    {
        return $this->client->put('subscriptions/'.$id, $params);
    }

    public function getContracts(array $params)
    {
        return $this->client->get('contracts?q='.$params['q']);
    }

    public function onCancelContract($id)
    {
        return $this->client->post('contracts/'.$id.'/cancel', []);
    }

    public function onPauseContract($id)
    {
        return $this->client->post('contracts/'.$id.'/pause', []);
    }

    public function onChargeContract($id)
    {
        return $this->client->post('contracts/'.$id.'/charge', []);
    }

    public function onUpdateContract($id, array $data)
    {
        return $this->client->put('contracts/'.$id, $data);
    }

    public function getStoresWithPublicToken()
    {
        return $this->client->get('stores-with-public-token');
    }
}