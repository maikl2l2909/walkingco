<?php

namespace App\Services\Customers;


interface CustomersInterface
{
    public function getCustomers(array $params = []);

    public function getCustomer($id);

    public function getCustomersForMerging(array $params);

    public function mergeCustomers(array $data);

    public function createCustomer(array $data);

    public function updateCustomer($id, array $data);

    public function getOfflineStores();

    public function adjustRewardPoints($id, array $data);

    public function cancelRewardCertificates($id, array $data);

    public function updateRewardCertificateStatus($id, array $data);

    public function getTemplates(array $params = []);

    public function getTemplate($id);

    public function updateTemplate($id, array $data);

    public function createRewardCertificate(array $data);

    public function subscribers(array $data);
}