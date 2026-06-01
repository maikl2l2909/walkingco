<?php

namespace App\Services\Subscriptions;


interface SubscriptionsInterface
{
    public function getSubscriptions(array $params = []);

    public function getContractCustomers(array $params = []);

    public function getContracts(array $params);

    public function getSubscription($id);

    public function createSubscription(array $data);

    public function updateSubscription($id, array $data);

    public function onCancelContract($id);

    public function onPauseContract($id);

    public function onChargeContract($id);

    public function onUpdateContract($id, array $data);
}