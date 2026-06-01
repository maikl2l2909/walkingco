<?php

namespace App\Services\Customers;

use App\Services\HttpClient\Client;
use function GuzzleHttp\Psr7\build_query;

class Api implements CustomersInterface
{
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    public function getCustomers(array $params = [])
    {
        return $this->client->get('customers', $params);
    }

    public function getCustomer($id)
    {
        return $this->client->get('customers/'.$id);
    }

    public function getCustomersForMerging(array $params)
    {
        $query = build_query($params);

        return $this->client->get('customers/merging/search?'.$query);
    }

    public function mergeCustomers(array $data)
    {
        return $this->client->post('customers/merge', $data);
    }

    public function createCustomer(array $params)
    {
        return $this->client->post('customers', $params);
    }

    public function updateCustomer($id, array $params)
    {
        return $this->client->put('customers/'.$id, $params);
    }

    public function getOfflineStores()
    {
        return $this->client->get('offline-stores');
    }

    public function adjustRewardPoints($id, array $data)
    {
        return $this->client->post('customers/'.$id.'/reward_points_adjust', $data);
    }

    public function getTemplates(array $params = [])
    {
        return $this->client->get('templates', $params);
    }

    public function getTemplate($id)
    {
        return $this->client->get('templates/'.$id);
    }

    public function updateTemplate($id, array $params)
    {
        return $this->client->put('templates/'.$id, $params);
    }
    public function cancelRewardCertificates($id, array $data)
    {
        return $this->client->post('reward_certificates/' . $id . '/cancel', $data);
    }

    public function createRewardCertificate(array $data)
    {
        return $this->client->post('reward_certificates', $data);
    }

    public function updateRewardCertificateStatus($id, array $data)
    {
        return $this->client->post('reward_certificates/'. $id . '/status', $data);
    }

    public function subscribers(array $data)
    {
        return $this->client->post('subscribers', $data);
    }
}